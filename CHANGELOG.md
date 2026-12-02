# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - Unreleased

### Changed (BREAKING)
- Minimum PHP version raised from 8.2 to **8.3**. Users on PHP 8.2 should stay on `^1.0`.
- **Laravel 12 support dropped**; `illuminate/support` is now `^13.0` (Laravel 13's own minimum is PHP 8.3). Users on Laravel 12 should stay on `^1.0`.
- `Scrambler`, `ChecksumEncoder` and `ScrambledValue` are now `final readonly class`. Public API and behaviour are unchanged; dynamic properties can no longer be attached to their instances.

### Changed
- Class constants now declare their types (`private const int …`), a PHP 8.3 feature that 1.0.2 had removed for 8.2 compatibility.
- Methods that implement an interface or override a parent method carry `#[\Override]`. PHPStan's `checkMissingOverrideMethodAttribute` is enabled so a missing attribute fails CI.
- CI matrix is now PHP 8.3 / 8.4 / 8.5 on Laravel 13 (PHP 8.2 / Laravel 12 jobs and the PHPUnit 11.5 pin removed); `orchestra/testbench` is `^11.0`.
- README (en/ja): requirements updated to PHP ^8.3 and Laravel ^13.0.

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
