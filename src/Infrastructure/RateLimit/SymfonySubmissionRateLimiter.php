<?php

declare(strict_types=1);

namespace Phil\SpamProtectionBundle\Infrastructure\RateLimit;

use Override;
use Phil\SpamProtectionBundle\Application\SubmissionRateLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The rate limit of a Symfony rate limiter the application configures, counted per form and per client key.
 *
 * After a rotation of the secret, what the client used under its former keys adds to what it uses under the new one:
 * the former keys are read with a request of no token, and the submission passes only while the new key has as many
 * tokens left as they used. No window lets a client through twice its limit by straddling the rotation.
 */
final readonly class SymfonySubmissionRateLimiter implements SubmissionRateLimiter
{
    public function __construct(
        private RateLimiterFactoryInterface $factory,
    ) {
    }

    #[Override]
    public function consume(string $scope, string $client, array $formerClients = []): bool
    {
        $usedBefore = 0;

        foreach ($formerClients as $former) {
            $kept = $this->factory->create($scope.'|'.$former)->consume(0);
            $usedBefore += $kept->getLimit() - $kept->getRemainingTokens();
        }

        // Counted before the sum is checked, so that concurrent submissions never pass together: one refused by the
        // sum alone still costs its token under the new key.
        $counted = $this->factory->create($scope.'|'.$client)->consume();

        return $counted->isAccepted() && $counted->getRemainingTokens() >= $usedBefore;
    }
}
