# The handlers

Two PSR-15 handlers, routed by the application, one route each, any path:

```php
use Blackcube\Lockbot\Handlers\LockbotChallengeHandler;
use Blackcube\Lockbot\Handlers\LockbotSolutionHandler;
use Yiisoft\Router\Route;

Route::get('/lockbot/challenge')->action(LockbotChallengeHandler::class)->name('lockbot.challenge'),
Route::post('/lockbot/solution')->action(LockbotSolutionHandler::class)->name('lockbot.solution'),
```

| Handler | Request | Answer |
|---|---|---|
| `LockbotChallengeHandler` | any | JSON `{"algorithm": string, "salt": string, "hash": string}` |
| `LockbotSolutionHandler` | a parsed body with `salt`, `hash`, `solution` and `algorithm` | JSON `{"captcha": bool}` |

Both use the `Captcha` of the container: an extended `Captcha` registered in its place is used as it is.

## LockbotChallengeHandler

Answers `generateChallenge()` of the `Captcha` as JSON, status `200`. It reads nothing from the request.

## LockbotSolutionHandler

Reads `salt`, `hash`, `solution` and `algorithm` from the parsed body, sets the algorithm of the `Captcha`, and
answers `{"captcha": true}` when `verifySolution()` does, `{"captcha": false}` otherwise. Always status `200`.

| Field | Accepted |
|---|---|
| `salt`, `hash` | a non-empty string |
| `solution` | an integer `0` or more, or a string of digits only |
| `algorithm` | `sha1`, `sha256`, `sha384`, `sha512`, any case; missing or empty means `sha256` |

A body that is not a solution is answered `{"captcha": false}`: no body, a missing field, a negative or decimal
number, an unknown algorithm. An unknown algorithm is also logged as a warning, when the container gives a
`LoggerInterface`.

The body is the parsed body of the request: a form post is parsed by PHP, a JSON body (what `verifySolution()` of
`@blackcube/lockbot` sends) needs the request body parser of the application (`yiisoft/request-body-parser`).

A form that carries the solution in a field does not need this handler: its own handler reads the field with
`unserializeSolution()` (see [captcha.md](captcha.md)).
