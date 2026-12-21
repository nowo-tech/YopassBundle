<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function is_string;
use function rawurldecode;
use function str_starts_with;

use const JSON_UNESCAPED_SLASHES;

/**
 * The client API's answers outside the controller (2.5.0): the error envelope of {@see YopassClientApiException}
 * (FR-YC-090), the JSON `404 not_found` / `405 method_not_allowed` + `Allow` of an unmatched path under the API prefix
 * (FR-YC-093, the router's own exceptions, so no catch-all route is added), and the hardening headers on every answer
 * under the prefix: `Cache-Control: no-store, private`, `Pragma: no-cache`, `X-Content-Type-Options: nosniff`,
 * `Referrer-Policy: no-referrer` and `X-Request-Id`.
 *
 * Registered only while the API is on. Stateless.
 */
final readonly class YopassClientApiListener
{
    /** Before the framework's error listener renders an HTML page. */
    public const EXCEPTION_PRIORITY = 16;

    /**
     * @param string $pathPrefix `<client_api.prefix>/yopass/v1`
     */
    public function __construct(
        private YopassClientRequestId $requestIds,
        private string $pathPrefix,
    ) {
    }

    public function onException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!$this->isApi($request)) {
            return;
        }

        $failure = $event->getThrowable();
        if ($failure instanceof YopassClientApiException) {
            $event->setResponse($this->answer($request, $failure));

            return;
        }
        if ($failure instanceof MethodNotAllowedHttpException) {
            $event->setResponse($this->answer($request, new YopassClientApiException(
                Response::HTTP_METHOD_NOT_ALLOWED,
                'method_not_allowed',
                ['Allow' => (string) ($failure->getHeaders()['Allow'] ?? '')],
            )));

            return;
        }
        if ($failure instanceof NotFoundHttpException && !is_string($request->attributes->get('_route'))) {
            $event->setResponse($this->answer($request, new YopassClientApiException(Response::HTTP_NOT_FOUND, 'not_found')));
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$this->isApi($request)) {
            return;
        }

        $headers = $event->getResponse()->headers;
        $headers->set('Cache-Control', 'no-store, private');
        $headers->set('Pragma', 'no-cache');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'no-referrer');
        $headers->set(YopassClientRequestId::HEADER, $this->requestIds->idOf($request));
    }

    /**
     * The error envelope `{"ok": false, "error": <code>, "request_id": <id>, …extra}`.
     */
    public function answer(Request $request, YopassClientApiException $failure): JsonResponse
    {
        $response = new JsonResponse(null, $failure->status, $failure->headers);
        $response->setEncodingOptions($response->getEncodingOptions() | JSON_UNESCAPED_SLASHES);
        $response->setData(['ok' => false, 'error' => $failure->error, 'request_id' => $this->requestIds->idOf($request)] + $failure->extra);

        return $response;
    }

    /**
     * Whether the request is the API's: one of its routes matched, or the path, decoded once as the router decodes it,
     * is under the API prefix (a path no route matched, and a host's own route there).
     */
    public function isApi(Request $request): bool
    {
        $route = $request->attributes->get('_route');
        if (is_string($route) && str_starts_with($route, YopassClientApiRouteLoader::NAME_PREFIX)) {
            return true;
        }
        $path = rawurldecode($request->getPathInfo());

        return $path === $this->pathPrefix || str_starts_with($path, $this->pathPrefix . '/');
    }
}
