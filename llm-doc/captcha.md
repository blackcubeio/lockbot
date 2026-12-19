# lockbot — Captcha

`Blackcube\Lockbot\Captcha` (`src/Captcha.php:28`). Given by the container from the params (`config/common/di.php:16-25`), or built directly.

## Constructor

`__construct(int $minSecretNumber = 0, int $maxSecretNumber = 1000000, Algorithm|string $algorithm = Algorithm::SHA256)` (`src/Captcha.php:38-44`). The range is kept as is; the algorithm goes through `setAlgorithm()` and may throw.

## Public methods

| Method | Lines | Answers | Behaviour |
|---|---|---|---|
| `setAlgorithm(Algorithm\|string $algorithm): void` | `src/Captcha.php:50-60` | — | A string is lower-cased and read with `Algorithm::tryFrom()`; unknown → `InvalidArgumentException('Unsupported algorithm: <name>')` (line 55). Changes the instance. |
| `generateChallenge(): array` | `src/Captcha.php:65-76` | `array{algorithm: string, salt: string, hash: string}` | Salt = `bin2hex(random_bytes(32))` (line 67) through `secureSalt()` (line 68); number = `random_int(min, max)` (line 69), not kept; hash = `hash_hmac(algorithm, (string) number, salt)` (line 74). |
| `verifySolution(string $salt, string $hash, int $solution): bool` | `src/Captcha.php:83-92` | `bool` | `antiReplay($hash)` and `preCheckValidity($salt)` first (line 86); then the HMAC of the solution with the algorithm of the instance (line 87), compared with `hash_equals` (line 88). |
| `unserializeSolution(string $serializedSolution): ?array` | `src/Captcha.php:101-121` | `array{salt: string, hash: string, solution: int, algorithm: string}` or `null` | Splits on `:` (line 104); exactly 4 parts (line 105); non-empty salt and hash, number `ctype_digit` (leading zeros accepted: `007` → 7), algorithm read without case (lines 109-110). The algorithm answered is the lower-case value. |

## The form line

`<salt>:<hash>:<solution>:<algorithm>`, written by `stringifySolution()` of `@blackcube/lockbot` and by the `lockbot-security` attribute of `@blackcube/aurelia-lockbot`. Read back, then verified with the algorithm it names:

```php
$isVerified = false;
$solution = $captcha->unserializeSolution($line);
if ($solution !== null) {
    $captcha->setAlgorithm($solution['algorithm']);
    $isVerified = $captcha->verifySolution($solution['salt'], $solution['hash'], $solution['solution']);
}
```

## Extension points

Protected, no-op here; see `extension.md`.

| Method | Lines | Called | Default |
|---|---|---|---|
| `antiReplay(string $hash): bool` | `src/Captcha.php:126-129` | first in `verifySolution()` | `true` |
| `preCheckValidity(string $salt): bool` | `src/Captcha.php:134-137` | after `antiReplay()` | `true` |
| `secureSalt(string $salt): string` | `src/Captcha.php:142-145` | in `generateChallenge()`, before the HMAC | the salt unchanged |

## Algorithm

`enum Algorithm: string` (`src/Algorithm.php:21-27`): `SHA1 = 'sha1'`, `SHA256 = 'sha256'`, `SHA384 = 'sha384'`, `SHA512 = 'sha512'`. The value is both the name sent to the browser and the name `hash_hmac()` takes.

## Do / do not

- Do set the algorithm of the solution before `verifySolution()` when it comes from a form line: the instance verifies with its own algorithm.
- Do keep `maxSecretNumber` equal to the `max` the browser side searches up to (default 1000000 on both sides).
- Do not catch exceptions to detect a wrong solution: a wrong solution is `false` or `null`.
- Do not change the HMAC order or the line format without changing the browser side and `@blackcube/nestjs-lockbot` in the same release.
