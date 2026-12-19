# lockbot — Extension

`Captcha` verifies that the work was done, nothing more: it does not know whether it issued the challenge, nor whether the challenge was already answered. A stricter captcha extends it; the handlers do not change.

## Extending Captcha

Three protected methods (`src/Captcha.php:126-145`), no-op here:

| Method | Called | Return |
|---|---|---|
| `secureSalt(string $salt): string` | in `generateChallenge()`, on the random salt, before the HMAC (`src/Captcha.php:68`) | the salt sent to the browser; it is the key of the HMAC |
| `antiReplay(string $hash): bool` | first in `verifySolution()` (`src/Captcha.php:86`) | `false` refuses a challenge already answered |
| `preCheckValidity(string $salt): bool` | after `antiReplay()` (`src/Captcha.php:86`) | `false` refuses a salt not issued here, or too old |

The extending class is registered under `Captcha::class` in the DI of the application, in place of `config/common/di.php`; `LockbotChallengeHandler` and `LockbotSolutionHandler` receive it as they are. The salt answered by `secureSalt()` travels in the challenge and comes back in the form line: whatever it carries must survive `:` splitting (`src/Captcha.php:104`), so it must not contain `:`.

The tests show each point overridden by an anonymous class (`tests/Unit/CaptchaCest.php:175-231`).

## Changing the package

In this order:

1. A change of the contract (HMAC order, line format, JSON of the handlers) is made in `@blackcube/lockbot` and `@blackcube/nestjs-lockbot` in the same release; take new challenges from the PHP for `ReferenceSolutions`.
2. Change `src/`.
3. `vendor/bin/codecept run`: every reference challenge stays verified.
4. Document it in the page of `docs/` and the part of `llm-doc/` it belongs to, and in `README.md` if the table of topics changes.

Conventions of the existing code to copy: one exit per method (a result variable, one `return`), explicit comparisons (`=== true`, `!== null`), arrays developed one entry per line, string concatenation with spaced `.`, a docblock that states the rule.

## Not extensible

| Element | Reason |
|---|---|
| algorithms | the four cases of `Algorithm`; the browser side has the same four |
| HMAC order | key = salt, message = number: the browser side depends on it |
| form line | `<salt>:<hash>:<solution>:<algorithm>`, written by the browser side |
| routes | none in the package: the application routes the handlers |
| answers of the handlers | always `200`, JSON; the verdict is the body |
