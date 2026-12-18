<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The five client API budgets (2.5.0, FR-YC-050, Q-YC-2): fixed-window framework rate limiters on a cache pool shared
 * across workers. A budget set to 0 has no limiter (null). The numbers are published by `GET /options` `limits`.
 */
final readonly class YopassClientRateLimits
{
    /**
     * @param array{per_ip_per_minute: int, per_token_per_minute: int, writes_per_token_per_minute: int, creates_per_person_per_minute: int, logout_per_token_per_minute: int} $numbers
     */
    public function __construct(
        public array $numbers,
        public ?RateLimiterFactoryInterface $perIp = null,
        public ?RateLimiterFactoryInterface $perToken = null,
        public ?RateLimiterFactoryInterface $writesPerToken = null,
        public ?RateLimiterFactoryInterface $createsPerPerson = null,
        public ?RateLimiterFactoryInterface $logoutPerToken = null,
    ) {
    }
}
