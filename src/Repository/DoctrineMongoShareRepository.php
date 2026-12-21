<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Repository;

use DateTimeImmutable;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\MongoDBException;
use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\Persistence\ManagerRegistry;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\DeleteResult;
use MongoDB\UpdateResult;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Creator\CreatorReferenceResolverInterface;
use Nowo\YopassBundle\Doctrine\YopassDocumentManager;
use Nowo\YopassBundle\Document\SecureShareDocument;
use Nowo\YopassBundle\Entity\SecureShare;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;

use function is_int;
use function is_string;
use function preg_match;

/**
 * Doctrine MongoDB ODM implementation for MongoDB deployments.
 */
final readonly class DoctrineMongoShareRepository implements ShareRepositoryInterface, CreatorIdShareRepositoryInterface, CiphertextBlankingShareRepositoryInterface, StateFilteringShareRepositoryInterface, LimitsExtendingShareRepositoryInterface
{
    use ResolvesDocumentManagerTrait;

    /** MongoDB's binary string comparison, whatever default collation the collection has (REQ-SEC-006). */
    private const EXACT_COLLATION = ['locale' => 'simple'];

    private ClockInterface $clock;

    /**
     * Creates the repository and its clock; the creator resolver turns a non-entity user into a reference before the
     * creator queries. The bundle passes its own document manager (`$ownManager`, 1.22.0 opt-in, the only mode since
     * 2.0): every call goes through it and the application's manager is never flushed. Constructed by hand without it,
     * the repository works on `$documentManager`.
     *
     * @param ManagerRegistry|null $registry ignored since 2.0 (it replaced a closed application manager in the removed
     *                                       host mode); removed in 3.0
     * @param string|null $managerName ignored since 2.0, see `$registry`; removed in 3.0
     */
    // @phpstan-ignore constructor.unusedParameter, constructor.unusedParameter (the 1.x host-mode arguments are ignored since 2.0, removed in 3.0)
    public function __construct(
        private DocumentManager $documentManager,
        ?ClockInterface $clock = null,
        ?ManagerRegistry $registry = null,
        ?string $managerName = null,
        private ?CreatorReferenceResolverInterface $creators = null,
        private ?YopassDocumentManager $ownManager = null,
    ) {
        $this->clock = $clock ?? new Clock();
    }

    /**
     * Refreshes an already managed document, so a share changed by another worker is never mapped from a stale identity map.
     */
    public function find(string $id): ?SecureShare
    {
        $dm       = $this->dm();
        $document = $dm->find(SecureShareDocument::class, $id);
        if (!$document instanceof SecureShareDocument) {
            return null;
        }

        try {
            $dm->refresh($document);
        } catch (MongoDBException) { // @phpstan-ignore catch.neverThrown (DocumentPersister::refresh() throws it, undeclared)
            // 2.5.1: a managed document deleted by another worker meanwhile (a refused extension looks it up again).
            $dm->detach($document);

            return null;
        }

        return $this->toEntity($document);
    }

    /**
     * Atomically consumes one read of an available share; returns null when it is not available.
     */
    public function consumeReadIfAvailable(string $id): ?SecureShare
    {
        $now = $this->now();

        /** @var SecureShareDocument|null $document */
        $document = $this->dm()->createQueryBuilder(SecureShareDocument::class)
            ->findAndUpdate()
            ->returnNew(true)
            ->field('_id')->equals($id)
            ->field('revokedAt')->equals(null)
            ->field('expiresAt')->gt($now)
            ->field('readsLeft')->gt(0)
            ->field('readsLeft')->inc(-1)
            ->getQuery()
            ->execute();

        if (!$document instanceof SecureShareDocument) {
            return null;
        }
        $share = $this->toEntity($document);
        if ($share->getReadsLeft() <= 0) {
            // 2.5.0 (Q-YC-14): the last read blanks the stored ciphertext (a second conditional write right after the
            // read; no read can match the share any more). The share returned still holds it for this reader.
            $this->dm()->createQueryBuilder(SecureShareDocument::class)
                ->updateOne()
                ->field('_id')->equals($id)
                ->field('readsLeft')->lte(0)
                ->field('ciphertext')->set('')
                ->getQuery()
                ->execute();
        }

        return $share;
    }

    /**
     * 2.5.1 (ZMT-v-L2): one conditional update (`readsLeft + delta`, new `maxReads`) where the share is not revoked, not
     * blanked (a last read meanwhile) and still has its max reads; the share then takes the stored state.
     */
    public function raiseMaxReads(SecureShare $share, int $maxReads): bool
    {
        $oldMaxReads = $share->getMaxReads();
        if ($maxReads <= $oldMaxReads) {
            return false;
        }

        return $this->applied(
            $this->writable($share)
                ->field('maxReads')->equals($oldMaxReads)
                ->field('readsLeft')->inc($maxReads - $oldMaxReads)
                ->field('maxReads')->set($maxReads),
            $share,
        );
    }

    /**
     * 2.5.1 (ZMT-v-L2): one conditional update of the expiration where the share is not revoked, not blanked and its
     * stored expiration is earlier; the share then takes the stored state.
     */
    public function extendExpiration(SecureShare $share, DateTimeImmutable $expiresAt): bool
    {
        return $this->applied(
            $this->writable($share)->field('expiresAt')->lt($expiresAt)->field('expiresAt')->set($expiresAt),
            $share,
        );
    }

    /**
     * 2.5.2 (ZMU-L2): both limits in one conditional update, with the conditions of {@see raiseMaxReads()} and
     * {@see extendExpiration()} together, so a raise is never stored when the extension is refused.
     */
    public function extendLimits(SecureShare $share, int $maxReads, DateTimeImmutable $expiresAt): bool
    {
        $oldMaxReads = $share->getMaxReads();
        if ($maxReads <= $oldMaxReads) {
            return false;
        }

        return $this->applied(
            $this->writable($share)
                ->field('maxReads')->equals($oldMaxReads)
                ->field('expiresAt')->lt($expiresAt)
                ->field('readsLeft')->inc($maxReads - $oldMaxReads)
                ->field('maxReads')->set($maxReads)
                ->field('expiresAt')->set($expiresAt),
            $share,
        );
    }

    /**
     * 2.5.0 (Q-YC-14): blanks the ciphertext of every expired, revoked or consumed share in one update.
     */
    public function blankUnreadable(DateTimeImmutable $now): int
    {
        $builder = $this->dm()->createQueryBuilder(SecureShareDocument::class)->updateMany();
        $builder->field('ciphertext')->notEqual('');
        $builder->addOr($builder->expr()->field('revokedAt')->notEqual(null));
        $builder->addOr($builder->expr()->field('expiresAt')->lte($now));
        $builder->addOr($builder->expr()->field('readsLeft')->lte(0));
        $result = $builder->field('ciphertext')->set('')->getQuery()->execute();

        return $result instanceof UpdateResult ? $result->getModifiedCount() : 0;
    }

    /**
     * Returns all shares created by the given user.
     */
    public function findByCreator(object $creator): array
    {
        $value = $this->creator($creator);
        if (is_string($value)) {
            /** @var iterable<SecureShareDocument> $exact */
            $exact = $this->creatorQuery($value)->sort('createdAt', 'desc')->getQuery($this->exactOptions($value))->execute();

            return $this->exactShares($exact, $value);
        }

        /** @var list<SecureShareDocument> $documents */
        $documents = $this->dm()->getRepository(SecureShareDocument::class)->findBy(
            ['creator' => $value],
            ['createdAt' => 'DESC'],
        );

        return array_map($this->toEntity(...), $documents);
    }

    /**
     * Counts the shares created by the given user.
     */
    public function countByCreator(object $creator): int
    {
        $value  = $this->creator($creator);
        $result = $this->creatorQuery($value)
            ->count()
            ->getQuery($this->exactOptions($value))
            ->execute();

        if (is_int($result)) {
            return $result;
        }

        return 0;
    }

    /**
     * Returns one page of shares created by the given user.
     */
    public function findByCreatorPaginated(object $creator, int $limit, int $offset): array
    {
        $value = $this->creator($creator);
        /** @var iterable<SecureShareDocument> $documents */
        $documents = $this->creatorQuery($value)
            ->sort('createdAt', 'desc')
            ->limit($limit)
            ->skip($offset)
            ->getQuery($this->exactOptions($value))
            ->execute();

        // execute() returns a cursor iterator, not an array (array_map() threw a TypeError before 1.16).
        return $this->exactShares($documents, $value);
    }

    /**
     * 2.5.0 (ZMT-M3): counts the creator's active or inactive shares at `$now` in the query.
     */
    public function countByCreatorInState(object $creator, bool $active, DateTimeImmutable $now): int
    {
        $value  = $this->creator($creator);
        $result = $this->inState($this->creatorQuery($value), $active, $now)
            ->count()
            ->getQuery($this->exactOptions($value))
            ->execute();

        return is_int($result) ? $result : 0;
    }

    /**
     * 2.5.0 (ZMT-M3): one page of the creator's active or inactive shares at `$now`, newest first, filtered and cut in
     * the query (only the page is loaded).
     */
    public function findByCreatorInStatePaginated(object $creator, bool $active, DateTimeImmutable $now, int $limit, int $offset): array
    {
        $value = $this->creator($creator);
        /** @var iterable<SecureShareDocument> $documents */
        $documents = $this->inState($this->creatorQuery($value), $active, $now)
            ->sort('createdAt', 'desc')
            ->limit($limit)
            ->skip($offset)
            ->getQuery($this->exactOptions($value))
            ->execute();

        return $this->exactShares($documents, $value);
    }

    /**
     * Deletes the shares of the given user created before a date; returns the number removed.
     */
    public function removeByCreatorOlderThan(object $creator, DateTimeImmutable $before): int
    {
        $value = $this->creator($creator);
        if (is_string($value)) {
            return $this->deleteByCreatorId($value, $before);
        }

        /** @var iterable<SecureShareDocument> $documents */
        $documents = $this->dm()->createQueryBuilder(SecureShareDocument::class)
            ->field('creator')->equals($value)
            ->field('createdAt')->lt($before)
            ->getQuery()
            ->execute();

        return $this->removeDocuments($documents);
    }

    /**
     * Deletes every share of the given user; returns the number removed.
     */
    public function removeAllByCreator(object $creator): int
    {
        $value = $this->creator($creator);
        if (is_string($value)) {
            return $this->deleteByCreatorId($value);
        }

        /** @var iterable<SecureShareDocument> $documents */
        $documents = $this->dm()->createQueryBuilder(SecureShareDocument::class)
            ->field('creator')->equals($value)
            ->getQuery()
            ->execute();

        return $this->removeDocuments($documents);
    }

    /**
     * Deletes all shares created before a date; returns the number removed.
     */
    public function removeOlderThan(DateTimeImmutable $before): int
    {
        /** @var iterable<SecureShareDocument> $documents */
        $documents = $this->dm()->createQueryBuilder(SecureShareDocument::class)
            ->field('createdAt')->lt($before)
            ->getQuery()
            ->execute();

        return $this->removeDocuments($documents);
    }

    /**
     * Schedules a share for persistence.
     */
    public function persist(SecureShare $share): void
    {
        $existing = $this->dm()->find(SecureShareDocument::class, $share->getId());
        $document = $existing instanceof SecureShareDocument
            ? $this->syncDocument($existing, $share)
            : $this->fromEntity($share);

        $this->dm()->persist($document);
    }

    /**
     * Schedules a share for removal.
     */
    public function remove(SecureShare $share): void
    {
        $document = $this->dm()->find(SecureShareDocument::class, $share->getId());

        if ($document instanceof SecureShareDocument) {
            $this->dm()->remove($document);
        }
    }

    /**
     * Writes pending share changes to storage.
     */
    public function flush(): void
    {
        $this->dm()->flush();
    }

    private function fromEntity(SecureShare $share): SecureShareDocument
    {
        return SecureShareDocument::fromShare($share);
    }

    private function syncDocument(SecureShareDocument $document, SecureShare $share): SecureShareDocument
    {
        return $document->syncFrom($share);
    }

    private function toEntity(SecureShareDocument $document): SecureShare
    {
        return $document->toShare();
    }

    /**
     * @param iterable<SecureShareDocument> $documents
     */
    private function removeDocuments(iterable $documents): int
    {
        $count = 0;

        foreach ($documents as $document) {
            $this->dm()->remove($document);
            ++$count;
        }

        return $count;
    }

    /**
     * Returns all shares created by the user with this id (1.18.0).
     */
    public function findByCreatorId(string $creatorId): array
    {
        return $this->findByCreator(new CreatorId($creatorId));
    }

    /**
     * Counts the shares created by the user with this id (1.18.0).
     */
    public function countByCreatorId(string $creatorId): int
    {
        return $this->countByCreator(new CreatorId($creatorId));
    }

    /**
     * Deletes every share of the user with this id at once, without flushing the document manager (1.18.0).
     */
    public function removeAllByCreatorId(string $creatorId): int
    {
        $value = $this->creator(new CreatorId($creatorId));
        if (is_string($value)) {
            return $this->deleteByCreatorId($value);
        }

        // Relation mapping: one delete query, applied at once (the caller's document manager is not flushed, rule 6).
        $result = $this->dm()->createQueryBuilder(SecureShareDocument::class)
            ->remove()
            ->field('creator')->equals($value)
            ->getQuery()
            ->execute();

        return $result instanceof DeleteResult ? $result->getDeletedCount() : 0;
    }

    /**
     * Id mapping: deletes the user's shares with one raw `deleteMany` (no flush, rule 6), also matching the creator
     * values a relation-mapped install stored before the switch (an int id or an ObjectId instead of the string id,
     * LQ-Y-L2), so "delete all", the retention purge and GDPR erasure never leave secrets behind.
     */
    private function deleteByCreatorId(string $creatorId, ?DateTimeImmutable $before = null): int
    {
        $filter = ['creator' => ['$in' => self::storedCreatorValues($creatorId)]];
        if ($before instanceof DateTimeImmutable) {
            $filter['createdAt'] = ['$lt' => new UTCDateTime($before)];
        }

        return $this->dm()->getDocumentCollection(SecureShareDocument::class)->deleteMany($filter, ['collation' => self::EXACT_COLLATION])->getDeletedCount();
    }

    /**
     * The creator query. For a creator id (id mapping) it runs with {@see exactOptions()}, the binary `simple` collation
     * (REQ-SEC-006, since 1.20.4), so a case-insensitive default collation a host gave the collection never makes `AbC`
     * match `abc` (MongoDB compares strings byte for byte by default). The exact match happens before `limit` / `skip`.
     */
    private function creatorQuery(object|string $value): Builder
    {
        return $this->dm()->createQueryBuilder(SecureShareDocument::class)->field('creator')->equals($value);
    }

    /**
     * 2.5.0 (ZMT-M3): restricts a query to the shares active at `$now` (not revoked, not expired, a read left) or to
     * every other share.
     */
    private function inState(Builder $builder, bool $active, DateTimeImmutable $now): Builder
    {
        if ($active) {
            $builder->field('revokedAt')->equals(null);
            $builder->field('expiresAt')->gt($now);
            $builder->field('readsLeft')->gt(0);

            return $builder;
        }
        $builder->addOr($builder->expr()->field('revokedAt')->notEqual(null));
        $builder->addOr($builder->expr()->field('expiresAt')->lte($now));
        $builder->addOr($builder->expr()->field('readsLeft')->lte(0));

        return $builder;
    }

    /**
     * 2.5.1: an update of this share that matches only while it is not revoked and still holds a ciphertext.
     */
    private function writable(SecureShare $share): Builder
    {
        return $this->dm()->createQueryBuilder(SecureShareDocument::class)
            ->updateOne()
            ->field('_id')->equals($share->getId())
            ->field('revokedAt')->equals(null)
            ->field('ciphertext')->notEqual('');
    }

    /**
     * 2.5.1: runs a conditional update; when it matched, the managed document is reloaded and the share takes the
     * stored state (so the extender's save writes nothing stale). False when it matched nothing or the share is gone.
     */
    private function applied(Builder $builder, SecureShare $share): bool
    {
        $result = $builder->getQuery()->execute();
        if (!$result instanceof UpdateResult || $result->getModifiedCount() === 0) {
            return false;
        }

        // 2.5.2 (ZNX-I1): deleted by another worker right after the update: nothing to extend any more (not_found).
        $stored = $this->find($share->getId());
        if (!$stored instanceof SecureShare) {
            return false;
        }
        $share->refreshFrom($stored);

        return true;
    }

    /**
     * Options of a creator query ({@see creatorQuery()}): the binary `simple` collation for a creator id.
     *
     * @return array<string, mixed>
     */
    private function exactOptions(object|string $value): array
    {
        return is_string($value) ? ['collation' => self::EXACT_COLLATION] : [];
    }

    /**
     * Maps the documents to shares; for a creator id, only those whose stored id is exactly `$value` (`===`).
     *
     * @param iterable<SecureShareDocument> $documents
     *
     * @return list<SecureShare>
     */
    private function exactShares(iterable $documents, object|string $value): array
    {
        $shares = [];
        foreach ($documents as $document) {
            $share = $this->toEntity($document);
            if (!is_string($value) || $share->getCreatorId() === $value) {
                $shares[] = $share;
            }
        }

        return $shares;
    }

    /**
     * Every BSON value a creator id may be stored as: the string, plus its int or ObjectId form from before an
     * id-mapping switch.
     *
     * @return list<int|ObjectId|string>
     */
    public static function storedCreatorValues(string $creatorId): array
    {
        $values = [$creatorId];
        // REQ-SEC-006 item 5 (1.20.4): `\z` (a `$` also accepted `7\n`), and an ObjectId's own lower-case form only
        if (preg_match('/^[1-9][0-9]{0,17}\z/', $creatorId) === 1) {
            $values[] = (int) $creatorId;
        }
        if (preg_match('/^[0-9a-f]{24}\z/', $creatorId) === 1) {
            $values[] = new ObjectId($creatorId);
        }

        return $values;
    }

    /**
     * The value compared with the stored creator: the reference (relation mapping) or the plain id (id mapping).
     */
    private function creator(object $creator): object|string
    {
        return CreatorId::unwrap($this->creators?->reference($creator) ?? $creator);
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
