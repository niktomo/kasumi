# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.3] - 2026-12-02

### Fixed
- `Encoder` was always bound to `Base36Encoder` while the `Scrambler` used `kasumi.encoder`. With `ChecksumEncoder` configured, an injected `Encoder` silently decoded the `Scrambler`'s 19-character strings into other values. `Encoder` now resolves the configured class; the `Scrambler` resolves its encoder as before, so scrambled strings do not change.
- `kasumi:salt:generate` only treats an active `KASUMI_SCRAMBLE_SALT=` line as existing. A commented-out line made it warn that the salt would change, ask for confirmation, and then replace nothing while reporting success; the salt is now appended.

### Changed
- CI also runs on the `1.x` maintenance branch.

## [1.0.2] - 2026-03-29

### Fixed
- PHP 8.2 compatibility: removed typed class constants (PHP 8.3+ syntax) from `ChecksumEncoder` and tests.

### Added
- Laravel 13 support (`illuminate/support` `^12.0|^13.0`).

## [1.0.1] - 2026-03-28

### Changed
- README (en/ja): clarify that Kasumi is obfuscation, not encryption — document the 32-bit salt brute-force risk and the need for independent server-side authorization.

## [1.0.0] - 2026-03-28

### Added
- `Scrambler` — involutory 63-bit integer scrambler (`f(f(x)) = x`) using modular multiplicative inverse + bit reversal. No bcmath or GMP required.
- `Base36Encoder` — encodes scrambled values as 14-character zero-padded base36 strings (0–9, a–z).
- `ChecksumEncoder` — decorator that wraps any `Encoder` and adds tamper detection via a 5-character base36 checksum (2-char prefix + 3 filler chars inserted at fixed positions). Output is 19 characters when wrapping `Base36Encoder`.
- `ScrambledValue` — value object representing a scrambled result; implements `Stringable` and provides `toInt()`.
- Laravel service provider with auto-discovery, `Kasumi` facade, and `kasumi.encoder` config key to switch between `Base36Encoder` and `ChecksumEncoder`.
- `php artisan kasumi:salt:generate` — generates an odd integer salt and writes it to `.env`. Supports `--show` and `--force` options.
- PHPStan level 8 compliance across all source and test files.
- GitHub Actions CI matrix across PHP 8.2, 8.3, and 8.4.
