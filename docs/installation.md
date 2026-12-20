# Installation

## Composer

```bash
composer require blackcube/lockbot
```

PHP 8.2 or later. Depends on `yiisoft/data-response` (the JSON answers), `yiisoft/log` and `psr/log`,
`psr/http-message` and `psr/http-server-handler`.

## The configuration plugin

The package ships a configuration for `yiisoft/config` (`config/configuration.php`):

| File | Gives |
|---|---|
| `config/common/params.php` | the `blackcube/lockbot` params, all `null` |
| `config/common/di.php` | `Captcha` in the container, built from the params; `null` means the default |

The two handlers need no definition: the container builds them.

## Params

`config/params.php` of the application:

```php
'blackcube/lockbot' => [
    'minSecretNumber' => 0,
    'maxSecretNumber' => 1000000,   // the work asked to the browser: it tries the numbers up to this one
    'algorithm' => 'sha256',        // sha1, sha256, sha384 or sha512
],
```

| Param | Default | Role |
|---|---|---|
| `minSecretNumber` | `0` | the lowest secret number of a challenge |
| `maxSecretNumber` | `1000000` | the highest one; the browser side has to search up to it |
| `algorithm` | `'sha256'` | the algorithm of the challenges, as an `Algorithm` or its value |

An unknown algorithm throws `InvalidArgumentException` when the `Captcha` is built. A `minSecretNumber` above
`maxSecretNumber` throws a `ValueError` when a challenge is generated.

## Routes

The application routes the two handlers, any path: see [handlers.md](handlers.md). A JSON body posted to
`LockbotSolutionHandler` needs the request body parser of the application (`yiisoft/request-body-parser`).

## Tests

```bash
composer install
vendor/bin/codecept build
vendor/bin/codecept run
```

The tests need no database, no network and no environment variable. The handlers are called with PSR-7 requests
(`httpsoft/http-message`, development only).

| Reference | Cases |
|---|---|
| `tests/Support/ReferenceSolutions.php` | 3 challenges of `Captcha(0, 50, algorithm)`, `sha1`, `sha256` and `sha512`, with the number WebCrypto found for each one |

The other tests check the rules: another number or another algorithm is refused, a generated challenge has exactly
one solution in its range, two challenges differ, the algorithm is read without its case, the form line and what it
refuses, the extension points, the answers of the handlers. A reference challenge is a measurement: it is never
edited to make a test pass. A red test means the PHP no longer agrees with the browser side.
