<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\Routing;

use Nowo\YopassBundle\Tests\Integration\ClientApi\ClientApiKernelTestCase;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

use function json_encode;

use const JSON_PARTIAL_OUTPUT_ON_ERROR;

/**
 * Through the real router: the key of an old share link leaves the query string before the router logs the address, in
 * every spelling of the path that the router matches.
 */
final class EncodedShareLinkTest extends ClientApiKernelTestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function links(): iterable
    {
        yield 'plain' => ['/share/00000000-0000-4000-8000-000000000001', true];
        yield 'encoded letter of the fixed part' => ['/shar%65/00000000-0000-4000-8000-000000000001', true];
        yield 'encoded hyphen of the id' => ['/share/00000000%2D0000-4000-8000-000000000001', true];
        yield 'encoded twice' => ['/shar%2565/00000000-0000-4000-8000-000000000001', false];
    }

    #[DataProvider('links')]
    public function testTheKeyNeverReachesTheRouterLog(string $path, bool $redirected): void
    {
        $this->boot(apiOn: false);
        self::assertNotNull($this->kernel);

        $request  = Request::create($path . '?decrypt_key=REDACTED-TEST-KEY', 'GET', [], [], [], ['HTTP_HOST' => 'localhost']);
        $response = $this->kernel->handle($request);
        $this->kernel->terminate($request, $response);

        self::assertSame($redirected ? 303 : 404, $response->getStatusCode());
        self::assertSame($redirected ? $path . '#decrypt_key=REDACTED-TEST-KEY' : null, $response->headers->get('Location'));

        foreach ($this->service('logger', SecretCapturingLogger::class)->records as $record) {
            self::assertStringNotContainsString('Matched route', $record['message']);
            if ($redirected) {
                self::assertStringNotContainsString('REDACTED-TEST-KEY', (string) json_encode($record, JSON_PARTIAL_OUTPUT_ON_ERROR));
            }
        }
    }
}
