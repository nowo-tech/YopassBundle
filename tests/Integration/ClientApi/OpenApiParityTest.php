<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Nowo\YopassBundle\ClientApi\YopassClientApiRouteLoader;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Yaml\Yaml;

use function array_keys;
use function array_merge;
use function array_unique;
use function array_values;
use function dirname;
use function file_get_contents;
use function is_array;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function sort;
use function sprintf;
use function strtolower;

/**
 * 2.5.0 (SC-007, FR-YC-080, FR-YC-093): docs/openapi/yopass-client-v1.yaml matches the code both ways — the routes and
 * methods, the error codes (source, spec table, document) and the members of the real `/options` and share answers.
 */
final class OpenApiParityTest extends ClientApiKernelTestCase
{
    public function testRoutesAndMethodsMatchBothWays(): void
    {
        $document = [];
        foreach (self::document()['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                if ($method !== 'parameters') {
                    $document[] = strtolower($method) . ' ' . $path;
                }
            }
        }
        $code = [];
        foreach (YopassClientApiRouteLoader::ROUTES as [$method, $path]) {
            $code[] = strtolower($method) . ' ' . $path;
        }
        sort($document);
        sort($code);

        self::assertSame($code, $document);
    }

    public function testErrorCodesMatchTheSourceAndTheSpec(): void
    {
        $enum = self::document()['components']['schemas']['ErrorCode']['enum'];
        sort($enum);

        // Every code the source can answer: literal refusals plus the codes built from a variable.
        $source = ['conflict_committed', 'forbidden_field', 'method_not_allowed'];
        $files  = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 3) . '/src/ClientApi'));
        foreach ([...$files, new SplFileInfo(dirname(__DIR__, 3) . '/src/EventListener/YopassConflictListener.php')] as $file) {
            if ($file instanceof SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                preg_match_all("/(?:HTTP_[A-Z_]+|\\b[1-5][0-9]{2}), *'([a-z_]+)'/", (string) file_get_contents($file->getPathname()), $found);
                $source = array_merge($source, $found[1]);
            }
        }
        $source = array_unique($source);
        sort($source);
        self::assertSame($source, $enum, 'the source and the document list the same codes');

        // The FR-YC-090 status table of the spec.
        $spec = (string) file_get_contents(dirname(__DIR__, 3) . '/specs/002-client-api/spec.md');
        self::assertSame(1, preg_match('/\| Status \| Codes \|\n\|---\|---\|\n((?:\|[^\n]*\n)+)/', $spec, $table));
        preg_match_all('/\| [0-9]{3} \|([^\n]*)/', $table[1], $rows);
        $listed = [];
        foreach ($rows[1] as $row) {
            // Notes in parentheses name other things (policy features, the conflict code).
            preg_match_all('/`([a-z_]+)`/', (string) preg_replace('/\([^)]*\)/', '', $row), $codes);
            $listed = array_merge($listed, $codes[1]);
        }
        $listed = array_unique($listed);
        sort($listed);
        self::assertSame($enum, $listed, 'the spec table and the document list the same codes');
    }

    public function testTheRealAnswersHoldExactlyTheDocumentedMembers(): void
    {
        $this->boot();
        $schemas = self::document()['components']['schemas'];

        $options = self::json($this->call('GET', 'options'));
        self::assertSame(self::sorted($schemas['Options']['required']), self::sorted(array_keys($options)));

        $row = $this->create();
        self::assertSame(self::sorted($schemas['ShareRow']['required']), self::sorted(array_keys($row)));
        self::assertSame(self::sorted($schemas['ShareList']['required']), self::sorted(array_keys(self::json($this->call('GET', 'shares')))));

        $error = self::json($this->call('GET', 'shares/nope'));
        foreach ($schemas['Error']['required'] as $member) {
            self::assertArrayHasKey($member, $error);
        }
        $unknown = $this->call('GET', 'nothing-here');
        self::assertSame(404, $unknown->getStatusCode());
        self::assertSame('not_found', self::json($unknown)['error']);
        $method = $this->call('PUT', 'options');
        self::assertSame(405, $method->getStatusCode());
        self::assertSame('method_not_allowed', self::json($method)['error']);
    }

    /**
     * @return array<string, mixed>
     */
    private static function document(): array
    {
        $document = Yaml::parseFile(dirname(__DIR__, 3) . '/docs/openapi/yopass-client-v1.yaml');
        self::assertIsArray($document, sprintf('%s parses', 'docs/openapi/yopass-client-v1.yaml'));

        return $document;
    }

    /**
     * @param list<string>|mixed $values
     *
     * @return list<string>
     */
    private static function sorted(mixed $values): array
    {
        $values = is_array($values) ? array_values($values) : [];
        sort($values);

        return $values;
    }
}
