# The captcha

One class, `Captcha`: it generates a challenge, verifies a solution and reads back the line a form posts. The
container gives it, built from the params (see [installation.md](installation.md)).

```php
use Blackcube\Lockbot\Captcha;

$captcha = new Captcha(minSecretNumber: 0, maxSecretNumber: 1000000, algorithm: 'sha256');
```

## Methods

| Method | Answers | Role |
|---|---|---|
| `generateChallenge()` | `array{algorithm, salt, hash}` | a new challenge |
| `verifySolution($salt, $hash, $solution)` | `bool` | `true` when `hash` is the HMAC of `solution` keyed by `salt` |
| `unserializeSolution($line)` | `array{salt, hash, solution, algorithm}` or `null` | the line a form posts, read back |
| `setAlgorithm($algorithm)` | `void` | the algorithm of the next challenges and verifications |

## Generating a challenge

```php
$challenge = $captcha->generateChallenge();
// ['algorithm' => 'sha256', 'salt' => '<64 hexadecimal characters>', 'hash' => '<hexadecimal HMAC>']
```

The secret number is drawn at random between `minSecretNumber` and `maxSecretNumber`, both included; it is not kept.
The salt is 32 random bytes in hexadecimal, passed through `secureSalt()` (see below) before it is used.

## The contract

```
hash = HMAC(algorithm, key: salt, message: the secret number in decimal)
```

That is `hash_hmac($algorithm, (string) $number, $salt)`. The browser tries every number from `0` until its own HMAC
equals `hash`; the number it stops on is the solution.

## Verifying a solution

```php
$isVerified = $captcha->verifySolution($salt, $hash, $solution);
```

The HMAC is computed again with the algorithm of the `Captcha` and compared in constant time. A wrong number, a
wrong salt or another algorithm answer `false`.

## The line a form posts

The browser writes its solution on one line in a field of the form: `<salt>:<hash>:<solution>:<algorithm>`
(`stringifySolution()` of `@blackcube/lockbot`, the `lockbot-security` attribute of `@blackcube/aurelia-lockbot`).

```php
$isVerified = false;
$solution = $captcha->unserializeSolution($form->getCaptcha());
if ($solution !== null) {
    $captcha->setAlgorithm($solution['algorithm']);
    $isVerified = $captcha->verifySolution($solution['salt'], $solution['hash'], $solution['solution']);
}
```

It answers `['salt' => string, 'hash' => string, 'solution' => int, 'algorithm' => string]`, or `null` when the line
is not a solution: not four parts, an empty salt or hash, a number that is not made of digits only, an unknown
algorithm. The algorithm it answers is always one `setAlgorithm()` accepts.

## The algorithm

`Algorithm::SHA1`, `SHA256`, `SHA384`, `SHA512`, or their values `'sha1'`, `'sha256'`, `'sha384'`, `'sha512'`, read
without their case (`'SHA512'` is accepted). Any other name — `'md5'`, the WebCrypto `'SHA-256'` — throws
`InvalidArgumentException: Unsupported algorithm: <name>`.

`setAlgorithm()` changes the instance: the challenges it generates afterwards use the new algorithm too.

## Extending the captcha

`Captcha` verifies that the work was done. It does not know whether the challenge is one it issued, nor whether it has
already been answered. Three protected methods are there for a class that does; here they do nothing.

| Method | Called | Returning |
|---|---|---|
| `secureSalt(string $salt): string` | when a challenge is generated | the salt sent to the browser |
| `antiReplay(string $hash): bool` | first, when a solution is verified | `false` to refuse a challenge already answered |
| `preCheckValidity(string $salt): bool` | after `antiReplay()` | `false` to refuse a salt not issued here, or issued too long ago |

When either check answers `false`, the HMAC is not computed and the solution is refused.

The extending class is registered in place of `Captcha` in the container; the two handlers use it as they are.
