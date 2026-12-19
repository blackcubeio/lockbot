# Documentation — blackcube/lockbot

Lockbot is a proof of work captcha. The application picks a secret number, sends its HMAC and the key of that HMAC;
the browser tries the numbers one after the other until its own HMAC is the same, and posts the number it stopped on.
No image, no third party: the price of a form is a few seconds of computation, paid by the browser.

This package is what a Yii3 application adds to issue and verify the challenges: the `Captcha` and two PSR-15
handlers. The browser side is `@blackcube/lockbot` (or `@blackcube/aurelia-lockbot`).

## What this package gives you

```
  Yii3 application, with this package                          browser (@blackcube/lockbot)
  GET  route → LockbotChallengeHandler   → {algorithm, salt, hash}   →  getChallenge(url), solveChallenge(challenge)
  form field  ← <salt>:<hash>:<solution>:<algorithm>                 ←  stringifySolution(solution)
              → $captcha->unserializeSolution(), verifySolution()
  POST route → LockbotSolutionHandler    → {"captcha": bool}         ←  verifySolution(url, solution)
```

## Contents

| File | Topic |
|---|---|
| [installation.md](installation.md) | Install, the configuration plugin, the params, the tests |
| [captcha.md](captcha.md) | Generating a challenge, verifying a solution, reading the form line, the algorithm, extending the captcha |
| [handlers.md](handlers.md) | The two handlers: routes, requests, answers, what is refused |

## When to use what

| You want to… | Use |
|---|---|
| Protect a form | route `LockbotChallengeHandler`; in the handler of the form, `unserializeSolution()` then `verifySolution()` |
| A verdict without a form | route `LockbotSolutionHandler` |
| More or less work for the browser | the `maxSecretNumber` param |
| Refuse a challenge answered twice, or not issued here | extend `Captcha`: `antiReplay()`, `preCheckValidity()`, `secureSalt()` |

## Conventions

- **The application routes, the package handles.** The package declares no route; the application chooses the paths.
- **`false` is "not verified".** `verifySolution()` answers a boolean; `unserializeSolution()` answers `null` for a
  line that is not a solution. A wrong solution never throws.
- **The algorithm is named as the client sees it**: `sha1`, `sha256`, `sha384`, `sha512`, read without its case. Any
  other name is refused.
- **Same numbers as the browser.** The tests replay challenges solved by the browser side: see
  [installation.md](installation.md).
