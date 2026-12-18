<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

use function str_contains;

/**
 * The client API's routes (2.5.0, FR-YC-002, FR-YC-003): imported once by the host (routing type {@see self::TYPE}) and
 * mounted at `<client_api.prefix>/yopass/v1` (default `/api/yopass/v1`). Exactly the eight allowlisted routes; with no
 * principal resolver configured the API is off and the import yields no route at all (deny by default).
 *
 *     # config/routes/nowo_yopass_client_api.yaml
 *     nowo_yopass_client_api:
 *         resource: .
 *         type: nowo_yopass_client_api
 *
 * The bundle registers nothing else under `<prefix>/yopass*`; a v2 would be `<prefix>/yopass/v2`.
 */
final class YopassClientApiRouteLoader extends Loader
{
    /** The routing type of the import. */
    public const TYPE = 'nowo_yopass_client_api';

    /** The path segment and version of the API under the prefix. */
    public const SEGMENT = '/yopass/v1';

    /** The prefix of the route names. */
    public const NAME_PREFIX = 'nowo_yopass_api_v1_';

    /** The share id requirement of the routes (checked again, as a lower-case UUID, by the controller). */
    private const ID = '[^/]+';

    /**
     * The eight routes: name suffix => [method, path, controller action].
     *
     * @var array<string, array{string, string, string}>
     */
    public const ROUTES = [
        'options'       => ['GET', '/options', 'options'],
        'shares_list'   => ['GET', '/shares', 'list'],
        'shares_create' => ['POST', '/shares', 'create'],
        'shares_show'   => ['GET', '/shares/{id}', 'show'],
        'shares_extend' => ['POST', '/shares/{id}/extend', 'extend'],
        'shares_revoke' => ['POST', '/shares/{id}/revoke', 'revoke'],
        'shares_delete' => ['DELETE', '/shares/{id}', 'delete'],
        'logout'        => ['POST', '/logout', 'logout'],
    ];

    /**
     * @param bool $enabled whether the API is on (a principal resolver is configured)
     * @param string $pathPrefix `<client_api.prefix>/yopass/v1`
     */
    public function __construct(
        private readonly bool $enabled,
        private readonly string $pathPrefix,
    ) {
        parent::__construct();
    }

    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        // A new collection per call: no state kept for FrankenPHP worker mode.
        $routes = new RouteCollection();
        if (!$this->enabled) {
            return $routes;
        }

        foreach (self::ROUTES as $name => [$method, $path, $action]) {
            $routes->add(self::NAME_PREFIX . $name, new Route(
                $this->pathPrefix . $path,
                ['_controller' => YopassClientApiController::class . '::' . $action, '_format' => 'json'],
                str_contains($path, '{id}') ? ['id' => self::ID] : [],
                [],
                '',
                [],
                [$method],
            ));
        }

        return $routes;
    }

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return $type === self::TYPE;
    }
}
