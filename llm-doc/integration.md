# lockbot — Integration

## Split

- Package: the `Captcha`, its configuration for the container, the two handlers. No route, no view, no storage.
- Application: the params, the routes, the form and its field, the request body parser for JSON, and — for a stricter captcha — the class that extends `Captcha` and where it keeps what it remembers.

## Installation

```bash
composer require blackcube/lockbot
```

The archive excludes `tests`, `codeception.yml`, `composer.lock` and the dot files (`.gitattributes`); `docs/`, `llm-doc/`, `config/`, `src/` and `CHANGELOG.md` are shipped.

## Configuration plugin

| File | Content |
|---|---|
| `config/configuration.php:11-19` | `params` → `common/params.php`, `di` → `common/di.php` |
| `config/common/params.php` | `'blackcube/lockbot' => ['minSecretNumber' => null, 'maxSecretNumber' => null, 'algorithm' => null]` |
| `config/common/di.php:16-25` | `Captcha` built with the params, `null` → 0, 1000000, `Algorithm::SHA256` |

`config/params.php` of the application overrides the block:

```php
'blackcube/lockbot' => [
    'minSecretNumber' => 0,
    'maxSecretNumber' => 1000000,
    'algorithm' => 'sha256',
],
```

An unknown algorithm throws when the container builds the `Captcha`; a range out of order throws a `ValueError` at the first `generateChallenge()`.

## Routes

```php
use Blackcube\Lockbot\Handlers\LockbotChallengeHandler;
use Blackcube\Lockbot\Handlers\LockbotSolutionHandler;
use Yiisoft\Router\Route;

Route::get('/lockbot/challenge')->action(LockbotChallengeHandler::class)->name('lockbot.challenge'),
Route::post('/lockbot/solution')->action(LockbotSolutionHandler::class)->name('lockbot.solution'),
```

The paths are the application's; the browser side receives them as URLs (`getChallenge(url)`, `verifySolution(url, solution)` of `@blackcube/lockbot`; `challengeUrl` of `@blackcube/aurelia-lockbot`).

## Browser side

| Browser | This package |
|---|---|
| `getChallenge(url)` | `LockbotChallengeHandler` |
| `solveChallenge(challenge, max)` | `max` = `maxSecretNumber` |
| `stringifySolution(solution)` → form field | `unserializeSolution()` + `setAlgorithm()` + `verifySolution()` in the handler of the form |
| `verifySolution(url, solution)` (JSON) | `LockbotSolutionHandler` + request body parser |

## Tests

- Codeception, suite `Unit` (`tests/Unit.suite.yml`, module `Asserts`): `tests/Unit/CaptchaCest.php` (12 tests) and `tests/Unit/HandlersCest.php` (6 tests), 18 tests and 63 assertions on 2026-12-19. No database, no network, no environment variable, no mock; the handlers get real PSR-7 requests from `httpsoft/http-message`.
- Reference: `tests/Support/ReferenceSolutions.php`, 3 challenges of `Captcha(0, 50, algorithm)->generateChallenge()` — `sha1` → 25, `sha256` → 19, `sha512` → 3 — with the number WebCrypto found for each one. The same challenges are in the tests of `@blackcube/lockbot` and `@blackcube/nestjs-lockbot`.

```bash
composer install
vendor/bin/codecept build
vendor/bin/codecept run
```

A reference challenge is a measurement, not an expectation written by hand: never edit one to make a test pass. A red test means the PHP no longer agrees with the browser side.
