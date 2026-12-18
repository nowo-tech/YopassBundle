<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Settings;

/**
 * Declared settings of the bundle (REQ-RUNTIME-004 rule 5), the same list as the table in docs/CONFIGURATION.md: every
 * leaf of the `nowo_yopass` configuration tree (a test keeps the two in step).
 *
 * - `source: port`: runtime settings served by {@see YopassConfigProviderInterface}; they may come from the database
 *   (`env_only` false). `key` is the Instance Settings field name (section {@see self::SECTION}); `config` is the
 *   configuration path whose value applies when no override is stored.
 * - `source: config`: env-only settings (`env_only` true), read from the bundle configuration when the container is
 *   built and never from the database. `why` is the REQ-RUNTIME-004 rule 6 class of the exclusion.
 *
 * `config` is the `nowo_yopass` configuration path (`*` is a prototype key; list and map nodes are one setting). The bundle
 * owns no secret a database could hold, so no setting is flagged secret.
 */
final class YopassSettings
{
    /** Instance Settings section name of the runtime settings (key prefix `yopass.`). */
    public const SECTION = 'yopass';

    public const LIST_PAGE_SIZE = 'list_page_size';

    /** {@see self::SETTINGS} `source` of the settings served by {@see YopassConfigProviderInterface}. */
    public const SOURCE_PORT = 'port';

    /** {@see self::SETTINGS} `source` of the env-only settings. */
    public const SOURCE_CONFIG = 'config';

    /** Plain display or business value: DB-capable. */
    public const WHY_DISPLAY = 'display';

    /** Compile-time wiring: whether a service, listener, route, mapping or class exists, or which one. */
    public const WHY_WIRING = 'wiring';

    /** Security control (access, tenancy, encryption, data integrity or deletion). */
    public const WHY_SECURITY = 'security';

    /** Resource limit, timeout, rate limit or batch size. */
    public const WHY_LIMIT = 'limit';

    /** UI value (labels, classes, templates, icons, locales) kept env-only for now (owner question). */
    public const WHY_UI = 'ui';

    /**
     * Every setting: type, default, secret, env_only, source, configuration path and the class of the setting.
     *
     * @var array<string, array{type: string, default: array<mixed>|bool|int|string|null, secret: bool, env_only: bool, source: string, config: string, why: string}>
     */
    public const SETTINGS = [
        'accepted_user_classes'                           => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'accepted_user_classes', 'why' => self::WHY_SECURITY],
        'access_log.enabled'                              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'access_log.enabled', 'why' => self::WHY_SECURITY],
        'access_log.repository'                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'access_log.repository', 'why' => self::WHY_SECURITY],
        'client_api.audience_policy'                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.audience_policy', 'why' => self::WHY_WIRING],
        'client_api.context_header'                       => ['type' => 'string', 'default' => 'X-Yopass-Context', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.context_header', 'why' => self::WHY_WIRING],
        'client_api.context_policy'                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.context_policy', 'why' => self::WHY_SECURITY],
        'client_api.idempotency_ttl'                      => ['type' => 'string', 'default' => '24 hours', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.idempotency_ttl', 'why' => self::WHY_LIMIT],
        'client_api.limits.creates_per_person_per_minute' => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.limits.creates_per_person_per_minute', 'why' => self::WHY_LIMIT],
        'client_api.limits.logout_per_token_per_minute'   => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.limits.logout_per_token_per_minute', 'why' => self::WHY_LIMIT],
        'client_api.limits.per_ip_per_minute'             => ['type' => 'int', 'default' => 300, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.limits.per_ip_per_minute', 'why' => self::WHY_LIMIT],
        'client_api.limits.per_token_per_minute'          => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.limits.per_token_per_minute', 'why' => self::WHY_LIMIT],
        'client_api.limits.writes_per_token_per_minute'   => ['type' => 'int', 'default' => 30, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.limits.writes_per_token_per_minute', 'why' => self::WHY_LIMIT],
        'client_api.module_name'                          => ['type' => 'string', 'default' => 'yopass', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.module_name', 'why' => self::WHY_WIRING],
        'client_api.prefix'                               => ['type' => 'string', 'default' => '/api', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.prefix', 'why' => self::WHY_WIRING],
        'client_api.principal_resolver'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.principal_resolver', 'why' => self::WHY_SECURITY],
        'client_api.token_revoker'                        => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'client_api.token_revoker', 'why' => self::WHY_SECURITY],
        'conflict_response.commit_tracking'               => ['type' => 'enum', 'default' => 'bundle', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'conflict_response.commit_tracking', 'why' => self::WHY_WIRING],
        'conflict_response.retry_after'                   => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'conflict_response.retry_after', 'why' => self::WHY_LIMIT],
        'conflict_response.status'                        => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'conflict_response.status', 'why' => self::WHY_SECURITY],
        'csp.wasm_unsafe_eval'                            => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'csp.wasm_unsafe_eval', 'why' => self::WHY_SECURITY],
        'dashboard_route'                                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'dashboard_route', 'why' => self::WHY_WIRING],
        'database.collection'                             => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.collection', 'why' => self::WHY_WIRING],
        'database.connection'                             => ['type' => 'string', 'default' => 'default', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.connection', 'why' => self::WHY_WIRING],
        'database.document_manager'                       => ['type' => 'string', 'default' => 'default', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.document_manager', 'why' => self::WHY_WIRING],
        'database.driver'                                 => ['type' => 'enum', 'default' => 'doctrine_orm', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.driver', 'why' => self::WHY_SECURITY],
        'database.entity_manager'                         => ['type' => 'string', 'default' => 'default', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.entity_manager', 'why' => self::WHY_WIRING],
        'database.mapping'                                => ['type' => 'enum', 'default' => 'attribute', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.mapping', 'why' => self::WHY_WIRING],
        'database.platform'                               => ['type' => 'enum', 'default' => 'postgresql', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.platform', 'why' => self::WHY_SECURITY],
        'database.private_document_manager'               => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.private_document_manager', 'why' => self::WHY_WIRING],
        'database.private_entity_manager'                 => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.private_entity_manager', 'why' => self::WHY_WIRING],
        'database.repository'                             => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'database.repository', 'why' => self::WHY_WIRING],
        'events.after_host_commit'                        => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'events.after_host_commit', 'why' => self::WHY_WIRING],
        'file_handler'                                    => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'file_handler', 'why' => self::WHY_WIRING],
        'firewall'                                        => ['type' => 'string', 'default' => 'main', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'firewall', 'why' => self::WHY_SECURITY],
        'max_ciphertext_bytes'                            => ['type' => 'int', 'default' => 700000, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'max_ciphertext_bytes', 'why' => self::WHY_LIMIT],
        'max_secret_chars'                                => ['type' => 'int', 'default' => 524288, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'max_secret_chars', 'why' => self::WHY_LIMIT],
        'public_firewall_paths'                           => ['type' => 'list', 'default' => ['^/share'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'public_firewall_paths', 'why' => self::WHY_SECURITY],
        'public_rate_limit.enabled'                       => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'public_rate_limit.enabled', 'why' => self::WHY_LIMIT],
        'public_rate_limit.interval_seconds'              => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'public_rate_limit.interval_seconds', 'why' => self::WHY_LIMIT],
        'public_rate_limit.limit'                         => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'public_rate_limit.limit', 'why' => self::WHY_LIMIT],
        'routes.create.name'                              => ['type' => 'string', 'default' => 'nowo_yopass_create', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.create.name', 'why' => self::WHY_WIRING],
        'routes.create.path'                              => ['type' => 'string', 'default' => '/tools/yopass/create', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.create.path', 'why' => self::WHY_WIRING],
        'routes.created.name'                             => ['type' => 'string', 'default' => 'nowo_yopass_created', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.created.name', 'why' => self::WHY_WIRING],
        'routes.created.path'                             => ['type' => 'string', 'default' => '/tools/yopass/{id}/created', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.created.path', 'why' => self::WHY_WIRING],
        'routes.delete.name'                              => ['type' => 'string', 'default' => 'nowo_yopass_delete', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.delete.name', 'why' => self::WHY_WIRING],
        'routes.delete.path'                              => ['type' => 'string', 'default' => '/tools/yopass/{id}/delete', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.delete.path', 'why' => self::WHY_WIRING],
        'routes.delete_all.name'                          => ['type' => 'string', 'default' => 'nowo_yopass_delete_all', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.delete_all.name', 'why' => self::WHY_WIRING],
        'routes.delete_all.path'                          => ['type' => 'string', 'default' => '/tools/yopass/delete-all', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.delete_all.path', 'why' => self::WHY_WIRING],
        'routes.extend.name'                              => ['type' => 'string', 'default' => 'nowo_yopass_extend', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.extend.name', 'why' => self::WHY_WIRING],
        'routes.extend.path'                              => ['type' => 'string', 'default' => '/tools/yopass/{id}/extend', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.extend.path', 'why' => self::WHY_WIRING],
        'routes.manage.name'                              => ['type' => 'string', 'default' => 'nowo_yopass_index', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.manage.name', 'why' => self::WHY_WIRING],
        'routes.manage.path'                              => ['type' => 'string', 'default' => '/tools/yopass', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.manage.path', 'why' => self::WHY_WIRING],
        'routes.preview.name'                             => ['type' => 'string', 'default' => 'nowo_yopass_preview', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.preview.name', 'why' => self::WHY_WIRING],
        'routes.preview.path'                             => ['type' => 'string', 'default' => '/tools/yopass/{id}/preview', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.preview.path', 'why' => self::WHY_WIRING],
        'routes.public_consume.name'                      => ['type' => 'string', 'default' => 'nowo_yopass_public_consume', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.public_consume.name', 'why' => self::WHY_WIRING],
        'routes.public_consume.path'                      => ['type' => 'string', 'default' => '/share/{id}/consume', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.public_consume.path', 'why' => self::WHY_WIRING],
        'routes.public_show.name'                         => ['type' => 'string', 'default' => 'nowo_yopass_public_share', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.public_show.name', 'why' => self::WHY_WIRING],
        'routes.public_show.path'                         => ['type' => 'string', 'default' => '/share/{id}', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.public_show.path', 'why' => self::WHY_WIRING],
        'routes.revoke.name'                              => ['type' => 'string', 'default' => 'nowo_yopass_revoke', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.revoke.name', 'why' => self::WHY_WIRING],
        'routes.revoke.path'                              => ['type' => 'string', 'default' => '/tools/yopass/{id}/revoke', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'routes.revoke.path', 'why' => self::WHY_WIRING],
        'security.access_checker'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.access_checker', 'why' => self::WHY_SECURITY],
        'security.access_roles'                           => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.access_roles', 'why' => self::WHY_SECURITY],
        'security.allow_unauthenticated'                  => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.allow_unauthenticated', 'why' => self::WHY_SECURITY],
        'security.roles.admin'                            => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.roles.admin', 'why' => self::WHY_SECURITY],
        'security.roles.create'                           => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.roles.create', 'why' => self::WHY_SECURITY],
        'security.roles.list'                             => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.roles.list', 'why' => self::WHY_SECURITY],
        'security.roles.revoke'                           => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security.roles.revoke', 'why' => self::WHY_SECURITY],
        'security_headers.enabled'                        => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'security_headers.enabled', 'why' => self::WHY_SECURITY],
        'shares.default_expiration'                       => ['type' => 'string', 'default' => '1h', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.default_expiration', 'why' => self::WHY_SECURITY],
        'shares.default_max_reads'                        => ['type' => 'int', 'default' => 1, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.default_max_reads', 'why' => self::WHY_SECURITY],
        'shares.expiration_options.*.id'                  => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.expiration_options.*.id', 'why' => self::WHY_SECURITY],
        'shares.expiration_options.*.interval'            => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.expiration_options.*.interval', 'why' => self::WHY_SECURITY],
        'list_page_size'                                  => ['type' => 'int', 'default' => 20, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'shares.list_page_size', 'why' => self::WHY_DISPLAY],
        'shares.max_reads_options'                        => ['type' => 'list', 'default' => [1, 3, 10], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.max_reads_options', 'why' => self::WHY_SECURITY],
        'shares.retention.enabled'                        => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.retention.enabled', 'why' => self::WHY_SECURITY],
        'shares.retention.max_age'                        => ['type' => 'string', 'default' => '1 month', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'shares.retention.max_age', 'why' => self::WHY_SECURITY],
        'sharing.allow_custom_password'                   => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sharing.allow_custom_password', 'why' => self::WHY_SECURITY],
        'sharing.allow_embed_in_url'                      => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sharing.allow_embed_in_url', 'why' => self::WHY_SECURITY],
        'sharing.default_embed_in_url'                    => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sharing.default_embed_in_url', 'why' => self::WHY_SECURITY],
        'sharing.default_encryption'                      => ['type' => 'enum', 'default' => 'auto', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sharing.default_encryption', 'why' => self::WHY_SECURITY],
        'sharing.min_password_length'                     => ['type' => 'int', 'default' => 8, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sharing.min_password_length', 'why' => self::WHY_SECURITY],
        'sharing.show_remember_notice'                    => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'sharing.show_remember_notice', 'why' => self::WHY_SECURITY],
        'table_prefix'                                    => ['type' => 'string', 'default' => 'yopass_', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'table_prefix', 'why' => self::WHY_WIRING],
        'user_class'                                      => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'user_class', 'why' => self::WHY_SECURITY],
        'user_mapping'                                    => ['type' => 'enum', 'default' => 'relation', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'user_mapping', 'why' => self::WHY_SECURITY],
        'web_ui.create_mode'                              => ['type' => 'enum', 'default' => 'page', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.create_mode', 'why' => self::WHY_WIRING],
        'web_ui.enabled'                                  => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.enabled', 'why' => self::WHY_WIRING],
        'web_ui.icons.create_tab_file'                    => ['type' => 'string', 'default' => 'tabler:file-upload', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.icons.create_tab_file', 'why' => self::WHY_UI],
        'web_ui.icons.create_tab_text'                    => ['type' => 'string', 'default' => 'tabler:file-text', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.icons.create_tab_text', 'why' => self::WHY_UI],
        'web_ui.layout_template'                          => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.layout_template', 'why' => self::WHY_UI],
        'web_ui.list_routes'                              => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.list_routes', 'why' => self::WHY_WIRING],
        'web_ui.path_prefix'                              => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.path_prefix', 'why' => self::WHY_WIRING],
        'web_ui.public_layout_template'                   => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.public_layout_template', 'why' => self::WHY_UI],
        'web_ui.templates.created'                        => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.templates.created', 'why' => self::WHY_UI],
        'web_ui.templates.manage'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.templates.manage', 'why' => self::WHY_UI],
        'web_ui.templates.public'                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'web_ui.templates.public', 'why' => self::WHY_UI],
        'runtime_settings.source'                         => ['type' => 'enum', 'default' => 'config', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'runtime_settings.source', 'why' => self::WHY_WIRING],
    ];

    /**
     * Every declared setting.
     *
     * @return array<string, array{type: string, default: array<mixed>|bool|int|string|null, secret: bool, env_only: bool, source: string, config: string, why: string}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys (Instance Settings field names) of the settings the port serves.
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        $keys = [];
        foreach (self::SETTINGS as $key => $setting) {
            if ($setting['source'] === self::SOURCE_PORT) {
                $keys[] = $key;
            }
        }

        return $keys;
    }
}
