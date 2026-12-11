<?php

declare(strict_types=1);

namespace Phil\SpamProtectionBundle\Infrastructure\Http;

use SensitiveParameter;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The key a client's submissions are counted by: an HMAC-SHA256 of its network under the application's secret.
 * The address itself is never kept nor logged, and the key cannot be turned back into it without the secret.
 *
 * **One key per client network, not per address.** An IPv4 address is its own network. An IPv6 host is given a
 * whole `/64` and can pick a new address in it for each request, so an IPv6 address counts as its `/64`: rotating
 * inside it does not escape the rate limit. An IPv4 address written as IPv6 (`::ffff:203.0.113.7`) counts as the
 * IPv4 address it carries.
 *
 * **A rotation keeps the counts.** The active secret keys the hash a submission is counted by; the secrets it
 * replaced give the hashes the same client was counted by before, whose counts add to the new one.
 */
final readonly class ClientKey
{
    /** The usage label the key is derived under, by HKDF-SHA256, from the secret given. */
    public const string USAGE = 'phil_spam_protection.client_key';

    /** The key of this usage alone: no other usage of the same secret gives the same hash. */
    private string $key;

    /** @var list<string> the keys of the secrets the active one replaced */
    private array $formerKeys;

    /** The twelve leading bytes of an IPv4 address mapped into IPv6. */
    private const string IPV4_MAPPED_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    public function __construct(
        private RequestStack $requests,
        #[SensitiveParameter]
        string $secret,
        #[SensitiveParameter]
        string ...$previous,
    ) {
        $this->key = $this->derive($secret);
        $this->formerKeys = array_values(array_map($this->derive(...), $previous));
    }

    /**
     * The key of the current request's client, or `null` outside a request or without an address.
     */
    public function current(): ?string
    {
        $address = $this->requests->getCurrentRequest()?->getClientIp();

        return null === $address ? null : hash_hmac('sha256', self::network($address), $this->key);
    }

    /**
     * The keys the current request's client had under the secrets the active one replaced, newest first; empty outside
     * a request, without an address or without a former secret.
     *
     * @return list<string>
     */
    public function former(): array
    {
        $address = $this->requests->getCurrentRequest()?->getClientIp();

        if (null === $address) {
            return [];
        }

        $network = self::network($address);

        return array_map(static fn (string $key): string => hash_hmac('sha256', $network, $key), $this->formerKeys);
    }

    /**
     * The network an address counts as: the IPv4 address itself, the IPv4 address an IPv6 one maps, or the `/64` of
     * any other IPv6 address. What is not an IP address is kept as it is.
     */
    public static function network(string $address): string
    {
        $packed = false === filter_var($address, \FILTER_VALIDATE_IP) ? false : inet_pton($address);

        if (false === $packed) {
            return $address;
        }

        if (16 === \strlen($packed) && str_starts_with($packed, self::IPV4_MAPPED_PREFIX)) {
            $packed = substr($packed, 12);
        }

        $network = 4 === \strlen($packed) ? inet_ntop($packed) : inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8));

        if (false === $network) {
            return $address;
        }

        return 4 === \strlen($packed) ? $network : $network.'/64';
    }

    private function derive(#[SensitiveParameter] string $secret): string
    {
        return hash_hkdf('sha256', $secret, 32, self::USAGE);
    }
}
