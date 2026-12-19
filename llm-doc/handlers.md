# lockbot — Handlers

Two classes implementing `Psr\Http\Server\RequestHandlerInterface` directly. The application routes them, one route each, any path. Both answer through `Yiisoft\DataResponse\ResponseFactory\JsonResponseFactory`.

## LockbotChallengeHandler

`src/Handlers/LockbotChallengeHandler.php:26`. Constructor (lines 28-32): `JsonResponseFactory`, `Captcha`.

| | |
|---|---|
| Request | anything; nothing is read (`handle`, lines 34-37) |
| Answer | `200`, JSON `{"algorithm": string, "salt": string, "hash": string}`: `generateChallenge()` of the `Captcha` |

## LockbotSolutionHandler

`src/Handlers/LockbotSolutionHandler.php:34`. Constructor (lines 38-44): `JsonResponseFactory`, `Captcha`, `?LoggerInterface` (a `NullLogger` when none).

`handle` (lines 46-72):

1. `getParsedBody()` (line 49); not an array → `{"captcha": false}`.
2. Fields (lines 51-54): `salt`, `hash`, `algorithm` through `getStringParam` (non-empty string, else `null`, lines 74-79); `solution` through `getSolutionParam` (an `int` ≥ 0, or a string of digits cast to `int`, else `null`, lines 81-92).
3. `salt`, `hash` and `solution` all set (line 56) → `setAlgorithm($algorithm ?? Algorithm::SHA256)` (line 58), then `verifySolution()` (line 59).
4. `InvalidArgumentException` from `setAlgorithm` → warning `Lockbot solution refused` with the algorithm and the exception (lines 60-65); the answer stays `false`.
5. Answer (lines 69-71): `200`, JSON `{"captcha": bool}`.

| Body | Answer |
|---|---|
| the right `salt`, `hash`, `solution`, with or without `algorithm` (missing or empty → `sha256`) | `{"captcha": true}` |
| a wrong number, another algorithm | `{"captcha": false}` |
| no body, a missing field, a negative or decimal number, an unknown algorithm | `{"captcha": false}` (unknown algorithm also logged) |

The parsed body: a form post is parsed by PHP; a JSON body (sent by `verifySolution()` of `@blackcube/lockbot`) needs the request body parser of the application (`yiisoft/request-body-parser`).

## Do / do not

- Do route `LockbotSolutionHandler` only when the browser asks for a verdict; a form carrying the line verifies it in its own handler (`captcha.md`).
- Do not expect a status other than `200` from either handler: the verdict is in the body.
