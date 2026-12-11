<?php

declare(strict_types=1);

namespace Phil\SpamProtectionBundle\Tests\Unit\Fixture;

use Override;
use Phil\SpamProtectionBundle\Application\SubmissionRateLimiter;

/**
 * Accepts `limit` submissions per form and client, and records them; what former keys used adds to the count.
 */
final class CountingRateLimiter implements SubmissionRateLimiter
{
    /** @var array<string, int> */
    public array $counts = [];

    /** @var list<string> the former keys read, as `scope|client` */
    public array $formerRead = [];

    public function __construct(
        private readonly int $limit,
    ) {
    }

    #[Override]
    public function consume(string $scope, string $client, array $formerClients = []): bool
    {
        $usedBefore = 0;

        foreach ($formerClients as $former) {
            $this->formerRead[] = $scope.'|'.$former;
            $usedBefore += $this->counts[$scope.'|'.$former] ?? 0;
        }

        $key = $scope.'|'.$client;
        $this->counts[$key] = ($this->counts[$key] ?? 0) + 1;

        return $this->counts[$key] + $usedBefore <= $this->limit;
    }
}
