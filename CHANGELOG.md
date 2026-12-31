# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `phil/spam-protection-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.4.5-alpha - 2026-12-31

### Fixed

- Symfony Flex no longer removes the proof-of-work controller from `assets/controllers.json` when another package is
  installed: the package has the keyword `symfony-ux`, by which Flex knows the packages with controllers. If yours is
  gone, forms with a proof of work are held: put the entry back as in
  [the installation](doc/installation.md#the-stimulus-controller).
- With AssetMapper, the bundle maps its own `assets/src` as `@phil/spam-protection-bundle`: an application that added the
  path itself can remove it.

## 0.4.4-alpha - 2026-12-26

### Changed

- The development requirements accept `phil/rate-limit-bundle` 0.4, the minor version its main branch opens, as well as
  0.3.3.
- Accepts `phil/rate-limit` 0.2, the minor version its main branch opens, as well as 0.1.3.

## 0.4.3-alpha - 2026-12-22

### Security

- Requires `phil/rate-limit` 0.1.3-alpha, its latest security release; earlier versions are no longer accepted.

## 0.4.2-alpha - 2026-12-16

### Security

- Requires `symfony/form` and `symfony/http-foundation` 8.2.2: the security releases of Symfony of 2026-12-16 fix the
  advisories on the earlier versions, which are no longer accepted. The advisories fixed: `symfony/form`
  `CVE-2026-151734` and `CVE-2026-149616`; `symfony/http-foundation` `CVE-2026-149603` (high), `CVE-2026-149628` (high),
  `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`, `CVE-2026-151222` and
  `CVE-2026-150267`.

## 0.4.1-alpha - 2026-12-15

### Security

- `token_expired` always weighs the threshold, as `token_missing`, `token_forged` and `token_replayed` do, and the
  configuration refuses a weight for it: an expired token is never claimed, so that with a lighter `token_expired` the
  same token was accepted again on every submission. A configuration that weighed `token_expired` is refused; remove
  that weight.
- A token sent too fast is claimed, as one on time is: with a lighter `too_fast`, the same token was accepted again
  and again until its minimum delay had passed. Sent again, it raises `token_replayed`.

## 0.4.0-alpha - 2026-12-11

### Added

- The configuration `previous_secrets`: the secrets `secret` replaced, newest first, seven at most. They still read
  the tokens signed under them, through `TokenCodec` of `phil/spam-protection` 0.2, so that rotating the secret keeps
  the forms already rendered; `SubmissionInspector::configured()` takes them as its last argument.
- `ClientKey` takes the previous secrets after the active one, and `ClientKey::former()` gives the keys the client had
  under them; `Submission::$formerClients` carries them to the rate limit.
- With phil/rate-limit-bundle, a held submission is reported to its common channel of abuse as
  `spam_protection.refused`, with the scope, the signals and the score; the channel names the client by its
  anonymized network. `SpamProtectionTypeExtension` takes the reporter and the request stack as its last arguments.

### Changed

- `SubmissionRateLimiter::consume()` takes a third parameter, `array $formerClients = []`: a limiter of your own adds
  it. `SymfonySubmissionRateLimiter` reads each former key with a request of no token and adds what they used to what
  the new key used: no window lets a client through twice its limit by straddling a rotation of the secret. A
  submission refused by that sum alone still costs its token under the new key.
- Reporting to the common channel of abuse needs `phil/rate-limit-bundle` 0.3, the first version with `AbuseReporter`.

## 0.3.2-alpha - 2026-12-01

### Security

- Requires `phil/spam-protection` 0.1.2-alpha, which signs a token under a key HKDF derives from the secret, no longer
  under the secret itself; earlier versions are no longer accepted.

## 0.3.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency (`symfony/translation-contracts` 3.8), and of each development
  requirement (`doctrine/orm` 3.8, `doctrine/dbal` 4.6).

### Security

- `CacheUsedTokens` no longer puts the nonce in clear in the key of its lock or of its cache item: both use the SHA-256
  of the nonce, so a lock store or a shared pool that logs or lists its keys never sees a token's nonce.
- The key a client's submissions are counted by was the HMAC of its network under the secret itself,
  `%kernel.secret%` by default, the same hash other bundles kept for the same address. `ClientKey` derives its key by
  HKDF-SHA256 under `phil_spam_protection.client_key` (`ClientKey::USAGE`). The counts start again at the update.

## 0.3.0-alpha - 2026-11-20

In the `prod` environment, the container build fails without
`used_tokens.connection` or `used_tokens.lock_factory`.

### Added

- `PhilSpamProtectionBundle::assertConcurrencySafeStore()` and `PhilSpamProtectionBundle::UNSAFE_STORE`, its message.
- Weighted refusals: `Application\RefusalPolicy` and the configuration `refusal`, its `threshold` and the `weights` of
  the signals, which add up, a score that reaches the threshold refusing; a signal not listed weighs the threshold, and
  `token_missing`, `token_forged` and `token_replayed` always do. `PhilSpamProtectionBundle::weighableSignals()`.
- `Verdicts::of()` and `SpamProtectionTypeExtension` take a `RefusalPolicy` as their last argument; a submission
  accepted with signals below the threshold is logged at the `info` level.

### Changed

- In the `prod` environment, the cache pool alone is refused as the store of used tokens: the container build fails,
  and the application does not boot, until `used_tokens.connection` names a Doctrine connection or
  `used_tokens.lock_factory` a lock factory on a store every web server shares. `single_server` does not lift it. The
  pool alone, in memory or in files, is accepted in every other environment.
- The log of a refused submission gives its score and the threshold beside its signals.
- The Node tests resolve `@hotwired/stimulus` to their stub with a synchronous hook given to `module.registerHooks()`,
  on the loading thread, instead of `module.register()`, which Node deprecates (DEP0205).

### Security

- By default, the used tokens were kept in the cache pool without a lock, even in production: two simultaneous
  submissions of one token could both pass, such as a form posted twice by a robot that solved one proof of work.

## 0.2.0-alpha - 2026-11-17

In the `prod` environment, a limiter whose storage is local to each server fails the
container build, and a token whose claim the pool did not keep is refused.

### Added

- `single_server`, false by default: accepts in the `prod` environment a limiter whose storage is local to the server,
  for an application on one server.

### Changed

- `phil/rate-limit` joins `require`: the bundle adds its `RateLimitGuard` and hands it the limiter named by
  `rate_limiter`.

### Security

- `CacheUsedTokens` refuses a claim the pool did not keep: under a lock, the claim is what `save()` answers; without
  one, a `save()` that answers `false`, or a marker that cannot be read back, refuses the token. A pool that refused
  the write let the same token be accepted again; a pool that keeps nothing now refuses every token.
- In the `prod` environment, a limiter named by `rate_limiter` whose storage is local to each server fails the container
  build, unless `single_server` is true: such a limiter let a client spend the limit once per server.

## 0.1.1-alpha - 2026-11-14

### Added

- `Infrastructure\Doctrine\DbalUsedTokens`: used tokens in a table, where each claim is one atomic insert on the
  primary key of the nonce, so two simultaneous submissions of one token never both pass; `purge()` forgets the
  expired rows. Its table, `Infrastructure\Doctrine\UsedTokensTable`, joins the schema the ORM generates for its
  connection through `Infrastructure\Doctrine\UsedTokensSchemaListener`.
- `CacheUsedTokens` takes an optional lock factory of the Symfony Lock component: given one, each claim reads and
  writes under the lock of its nonce, and is atomic on a lock store every web server shares.
- The configuration `used_tokens.connection` and `used_tokens.lock_factory` choose those stores; the service
  `Application\UsedTokens` is an alias of the store chosen. The documentation recommends one of them in production,
  with the measure of the window the pool alone leaves.

### Changed

- `SubmissionInspector` receives the store through the `Application\UsedTokens` alias instead of the
  `CacheUsedTokens` service. Without `used_tokens`, the store and its behaviour stay those of 0.1.0-alpha.

## 0.1.0-alpha - 2026-11-11

### Added

- `SubmissionInspector`, with the `UsedTokens` and `SubmissionRateLimiter` ports.
- `Verdicts`: an inspection as a `Verdict` of `phil/bot-detection-bundle`.
- `CacheUsedTokens`, used tokens in a PSR-6 pool, which reads its claim back and refuses a claim another submission
  overwrote.
- A Symfony rate limiter adapter and a keyed client key, which hashes an IPv6 address as its `/64` and an
  IPv4-mapped one as its IPv4 address, so rotating addresses inside a `/64` does not escape the rate limit.
- The configuration: `content.maximum_length` (20,000 characters by default, `~` for no bound), with the `too_long`
  signal, and `content.maximum_links`, where `~` sets no limit. A content field that is not valid UTF-8 is held as
  `malformed`, never a server error.
- The `spam_protection` option of every form; English and French messages. A protected form shown again after a
  submission renders the token issued for that request, beside its challenge, and an empty proof.
- The browser's proof of work, a Stimulus controller declared in `assets/package.json`, tested with Node: it computes
  SHA-256 synchronously and yields to the browser after each frame of work.
- The documentation in `doc/`, one file per topic, indexed by the README: the remaining window and atomic stores of
  used tokens, measured timings in the difficulty table, and an extension-points example that converts an
  inspection with `Verdicts::of()`.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
