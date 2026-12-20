# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Changed

- Requires `yiisoft/log` ^2.2 next to `psr/log`, as the other Yii packages of Blackcube.
- The tests build their PSR-7 requests with `httpsoft/http-message` instead of `nyholm/psr7`.

## [1.0.0] - 2026-12-19

Initial release.

- `Captcha`: generates a proof of work challenge `{algorithm, salt, hash}` (`generateChallenge`), verifies a solution
  (`verifySolution`), reads back the line a form posts (`unserializeSolution`); `sha1`, `sha256`, `sha384`, `sha512`.
- Extension points for a stricter captcha: `secureSalt`, `antiReplay`, `preCheckValidity`.
- PSR-15 handlers to route in the application: `LockbotChallengeHandler` (JSON challenge) and
  `LockbotSolutionHandler` (JSON verdict).
- Yii configuration plugin: `Captcha` registered in the container from the `blackcube/lockbot` params.
- Documentation: `docs/` for developers, `llm-doc/` for LLMs, shipped in the package.
- Tested against reference challenges and the number that solves them, no mock. PHP 8.2 or later.
