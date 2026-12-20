# blackcube/lockbot — LLM index

**Role:** proof of work captcha that a Yii3 application adds to itself: the `Captcha` (generate a challenge `{algorithm, salt, hash}`, verify a solution, read back the line a form posts) and two PSR-15 handlers the application routes. Not a server: the application declares the routes and the form. The browser side is `@blackcube/lockbot` (service) or `@blackcube/aurelia-lockbot` (attribute on the form); the same captcha for NestJS is `@blackcube/nestjs-lockbot`.

## Package card

| | |
|---|---|
| Package | `blackcube/lockbot` (`composer.json:2`) |
| Namespace | `Blackcube\Lockbot` (`composer.json:40-44`) |
| Classes | `Captcha` (`src/Captcha.php:28`), `Algorithm` (`src/Algorithm.php:21-27`), `Handlers\LockbotChallengeHandler` (`src/Handlers/LockbotChallengeHandler.php:26`), `Handlers\LockbotSolutionHandler` (`src/Handlers/LockbotSolutionHandler.php:34`) |
| Defaults | `minSecretNumber` 0, `maxSecretNumber` 1000000, `Algorithm::SHA256` (`src/Captcha.php:38-44`, `config/common/di.php:20-22`) |
| Requires | PHP ^8.2, `psr/http-message` ^2.0, `psr/http-server-handler` ^1.0, `psr/log` ^3.0, `yiisoft/data-response` ^2.2, `yiisoft/log` ^2.2 (`composer.json:27-34`) |
| Yii config | config-plugin (`config/configuration.php:11-19`): `config/common/params.php` (block `blackcube/lockbot`, all `null`), `config/common/di.php` (`Captcha` from the params, `null` → default); the handlers are autowired |
| Same captcha elsewhere | `@blackcube/nestjs-lockbot` (NestJS module, npm, GitHub `blackcubeio/nestjs-lockbot`) |
| Browser side | `@blackcube/lockbot` (npm, GitHub `blackcubeio/nodejs-lockbot`), `@blackcube/aurelia-lockbot` (npm, GitHub `blackcubeio/aurelia-lockbot`) |
| License | BSD-3-Clause |

## Rules

- The contract: `hash = hash_hmac(algorithm, (string) number, salt)` — the salt is the KEY, the number in decimal is the MESSAGE (`src/Captcha.php:74`, `:87`). The browser side uses the same order; reversing it breaks every client.
- The algorithm is one of `Algorithm`, read without its case (`src/Captcha.php:53`); anything else throws `InvalidArgumentException('Unsupported algorithm: <name>')` (`src/Captcha.php:55`), WebCrypto names (`SHA-256`) included.
- `setAlgorithm()` mutates the instance (`src/Captcha.php:50-60`): the challenges generated afterwards use it. `LockbotSolutionHandler` calls it with the algorithm of the posted solution (`src/Handlers/LockbotSolutionHandler.php:58`) on the `Captcha` it was given.
- A wrong solution is `false`, never an exception: `verifySolution()` (`src/Captcha.php:83-92`), `unserializeSolution()` → `null` (`src/Captcha.php:101-121`), `LockbotSolutionHandler` → `{"captcha": false}` with status 200.
- `antiReplay()` then `preCheckValidity()` run BEFORE the HMAC; either `false` refuses without computing it (`src/Captcha.php:86`).
- The range is not checked when the `Captcha` is built: `minSecretNumber > maxSecretNumber` throws a `ValueError` from `random_int()` in `generateChallenge()` (`src/Captcha.php:69`).
- The package declares no route: the application routes the handlers, any path.

## Parts

| File | Content | Read when |
|---|---|---|
| `captcha.md` | `Captcha`: constructor, the four public methods, the contract, the form line, the algorithm, the three extension points. | before generating or verifying a challenge, or extending the captcha |
| `handlers.md` | The HTTP contract of the two handlers: request, accepted fields, answers, logging, dependencies. | before routing or calling the handlers |
| `integration.md` | Composer, config-plugin, params, DI, routes, the body parser, the browser side, tests and their references. | before plugging the package in or running its tests |
| `extension.md` | What extends (the three protected methods, a class in place of `Captcha`), what does not, how a change is made. | before changing or extending the package |
