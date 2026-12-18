<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\Persistence\Mapping\RuntimeReflectionService;
use Nowo\YopassBundle\Doctrine\SecureShareMetadataListener;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * 2.5.0: the client API idempotency table follows `table_prefix`, names its indexes after it and compares its key
 * columns byte for byte where the platform's default collation does not.
 */
final class ClientIdempotencyMappingTest extends TestCase
{
    public function testTheTableNameIndexesAndBinaryKeyColumns(): void
    {
        foreach ([[new MySQL80Platform(), ['charset' => 'utf8mb4', 'collation' => 'utf8mb4_0900_bin']], [new SQLitePlatform(), []]] as [$platform, $options]) {
            $metadata = new ClassMetadata(ClientIdempotencyRecord::class);
            $metadata->initializeReflection(new RuntimeReflectionService());
            (new AttributeDriver([]))->loadMetadataForClass(ClientIdempotencyRecord::class, $metadata);

            $connection = $this->createStub(Connection::class);
            $connection->method('getDatabasePlatform')->willReturn($platform);
            $connection->method('getParams')->willReturn([]);
            $em = $this->createStub(EntityManagerInterface::class);
            $em->method('getConnection')->willReturn($connection);

            (new SecureShareMetadataListener('app_secure_shares', 'App\\Entity\\User', null, 'relation', null, 'app_client_idempotency'))->loadClassMetadata(new LoadClassMetadataEventArgs($metadata, $em));

            self::assertSame('app_client_idempotency', $metadata->getTableName());
            self::assertSame([
                'app_client_idempotency_created_at_idx' => ['columns' => ['created_at']],
                'app_client_idempotency_user_idx'       => ['columns' => ['user_id']],
            ], $metadata->table['indexes']);
            foreach (['tokenId', 'idempotencyKey', 'userId'] as $field) {
                self::assertSame($options, $metadata->fieldMappings[$field]->options ?? []);
            }
            self::assertSame(['tokenId', 'idempotencyKey'], $metadata->getIdentifierFieldNames());
        }
    }

    public function testWithoutAConfiguredNameTheMappedNameStays(): void
    {
        $metadata = new ClassMetadata(ClientIdempotencyRecord::class);
        $metadata->initializeReflection(new RuntimeReflectionService());
        (new AttributeDriver([]))->loadMetadataForClass(ClientIdempotencyRecord::class, $metadata);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getConnection')->willThrowException(new RuntimeException('no server'));

        (new SecureShareMetadataListener('yopass_secure_shares', 'App\\Entity\\User'))->loadClassMetadata(new LoadClassMetadataEventArgs($metadata, $em));

        self::assertSame('yopass_client_idempotency', $metadata->getTableName());
    }
}
