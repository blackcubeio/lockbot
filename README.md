# blackcube/lockbot

Proof of work captcha for Yii3: the application issues a challenge, the browser computes its way to the number behind
it, the application verifies it. No image, no third party. The package gives the `Captcha` and the two handlers the
application routes.

Documentation: [docs/](docs/index.md) for developers, [llm-doc/](llm-doc/index.md) for LLMs — both shipped in the
package.

## Installation

```bash
composer require blackcube/lockbot
```

The configuration plugin registers `Captcha` in the container, with the `blackcube/lockbot` params of the
application.

## Usage

```php
use Blackcube\Lockbot\Handlers\LockbotChallengeHandler;
use Blackcube\Lockbot\Handlers\LockbotSolutionHandler;
use Yiisoft\Router\Route;

Route::get('/lockbot/challenge')->action(LockbotChallengeHandler::class)->name('lockbot.challenge'),
Route::post('/lockbot/solution')->action(LockbotSolutionHandler::class)->name('lockbot.solution'),
```

A form that carries the solution in a field reads it back in its own handler:

```php
$isVerified = false;
$solution = $captcha->unserializeSolution($form->getCaptcha());   // <salt>:<hash>:<solution>:<algorithm>
if ($solution !== null) {
    $captcha->setAlgorithm($solution['algorithm']);
    $isVerified = $captcha->verifySolution($solution['salt'], $solution['hash'], $solution['solution']);
}
```

| Topic | | |
|---|---|---|
| Captcha | `generateChallenge`, `verifySolution`, `unserializeSolution`, `setAlgorithm`; extending it | [docs/captcha.md](docs/captcha.md) |
| Handlers | `LockbotChallengeHandler`, `LockbotSolutionHandler`: routes, requests, answers | [docs/handlers.md](docs/handlers.md) |

## Related packages

| Package | |
|---|---|
| [`@blackcube/nestjs-lockbot`](https://www.npmjs.com/package/@blackcube/nestjs-lockbot) ([GitHub](https://github.com/blackcubeio/nestjs-lockbot)) | the same captcha for a NestJS application |
| [`@blackcube/lockbot`](https://www.npmjs.com/package/@blackcube/lockbot) ([GitHub](https://github.com/blackcubeio/nodejs-lockbot)) | the browser side: a service that solves the challenge |
| [`@blackcube/aurelia-lockbot`](https://www.npmjs.com/package/@blackcube/aurelia-lockbot) ([GitHub](https://github.com/blackcubeio/aurelia-lockbot)) | the browser side for Aurelia 2: an attribute on the form |

## Tests

```bash
composer install
vendor/bin/codecept build
vendor/bin/codecept run
```

Reference challenges with the number that solves them, no mock. See [docs/installation.md](docs/installation.md).

## License

BSD-3-Clause, see [LICENSE.md](LICENSE.md).
