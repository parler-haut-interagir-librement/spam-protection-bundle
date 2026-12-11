# Reference

| Type | Role |
|---|---|
| `PhilSpamProtectionBundle` | The bundle class: its configuration and services. |
| `Application\Verdicts` | An inspection as the `Verdict` of `phil/bot-detection-bundle`, under a `RefusalPolicy`. |
| `Application\RefusalPolicy` | The weights of the signals and the threshold that refuses: `weightOf()`, `score()`, `refuses()`; `ALWAYS_REFUSED`. |
| `Application\SubmissionInspector` | Issues a form's protection and inspects a submission. |
| `Application\Protection`, `Application\Submission` | What a rendered form carries; what a submission brings back. |
| `Application\UsedTokens`, `Application\SubmissionRateLimiter` | The ports. |
| `Infrastructure\Cache\CacheUsedTokens` | Used tokens in a PSR-6 pool, under a Symfony lock when one is given. |
| `Infrastructure\Doctrine\DbalUsedTokens` | Used tokens in a table, one atomic insert per claim; `purge()`, `insertion()`. |
| `Infrastructure\Doctrine\UsedTokensTable` | The table of `DbalUsedTokens`: `NAME`, `NONCE_LENGTH`, `configure()`. |
| `Infrastructure\Doctrine\UsedTokensSchemaListener` | Adds that table to the schema the ORM generates for its connection. |
| `Infrastructure\RateLimit\SymfonySubmissionRateLimiter` | The rate limit over a Symfony rate limiter. |
| `Infrastructure\Http\ClientKey` | The keyed hash of the client's network (IPv4 address, or IPv6 `/64`); `network()` gives that network; `current()` under the active secret, `former()` under the secrets it replaced. |
| `Infrastructure\Form\SpamProtectionTypeExtension` | The `spam_protection` option of every form. |

The signals, tokens, timing, proof of work and content rules are `phil/spam-protection`'s, under
`Phil\SpamProtection`.
