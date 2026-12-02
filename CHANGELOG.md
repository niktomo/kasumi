# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-02

Includes the fixes released in 1.0.3.

### Changed (BREAKING)
- Minimum PHP version raised from 8.2 to **8.3**. Users on PHP 8.2 should stay on `^1.0`.
- **Laravel 12 support dropped**; `illuminate/support` is now `^13.0` (Laravel 13's own minimum is PHP 8.3). Users on Laravel 12 should stay on `^1.0`.
- `Scrambler`, `ChecksumEncoder` and `ScrambledValue` are now `final readonly class`. Public API and behaviour are unchanged; dynamic properties can no longer be attached to their instances.
- `Base36Encoder::decode()` accepts only the canonical form produced by `encode()` — exactly 14 lowercase base36 characters, each half ≤ 2³²−1 — and throws `InvalidArgumentException('Invalid encoded ID.')` otherwise. Previously uppercase letters, other characters (ignored with a deprecation notice) and out-of-range halves were accepted, so one ID had several valid string forms.
- The salt must be an odd integer in **[1, 4294967295]**. Larger and negative values used to be silently truncated to 32 bits, making different salts produce identical output; they are now rejected.
- The `Encoder` container binding now follows `kasumi.encoder` (it was always `Base36Encoder`), and the configured encoder is resolved through the container.

### Added
- `Scrambler::unscramble(string $encoded): int` (also on the `Kasumi` facade) restores an integer from its string form with the scrambler's own encoder. It throws `InvalidArgumentException` for strings that `scramble()` could not have produced.
- Custom encoders with constructor dependencies can be set in `kasumi.encoder`; decorators such as `ChecksumEncoder` receive `Base36Encoder` as their inner encoder through contextual binding.

### Fixed
- `kasumi:salt:generate` only treats an active `KASUMI_SCRAMBLE_SALT=` line as an existing salt (commented-out lines and keys such as `OLD_KASUMI_SCRAMBLE_SALT` are ignored) and no longer inserts a blank line when appending. It no longer relies on `assert()`.

### Changed
- `Scrambler` computes the salt's modular inverse in 4 Newton iterations instead of 31; 4 already fix all 32 bits, so the output is unchanged.
- Class constants now declare their types (`private const int …`), a PHP 8.3 feature that 1.0.2 had removed for 8.2 compatibility.
- Methods that implement an interface or override a parent method carry `#[\Override]`. PHPStan's `checkMissingOverrideMethodAttribute` is enabled so a missing attribute fails CI.
- CI matrix is now PHP 8.3 / 8.4 / 8.5 / 8.6 on Laravel 13 (PHP 8.2 / Laravel 12 jobs and the PHPUnit 11.5 pin removed); `orchestra/testbench` is `^11.0`; `phpunit/phpunit` is `^12.5|^13.0`: PHPUnit 13 needs PHP 8.4.1+, so PHP 8.3 runs PHPUnit 12.5 and PHP 8.4 and later run PHPUnit 13.
- Pint enforces `declare_strict_types`, so a PHP file without `declare(strict_types=1)` fails `pint --test` in CI and `pint` adds it. `config/kasumi.php`, the only file without it, now declares it.
- README (en/ja): requirements updated to PHP ^8.3 (tested on 8.3–8.6) and Laravel ^13.0; the dependency-injection example uses `unscramble()` instead of decoding by hand with a fixed `Base36Encoder`.
- `ChecksumEncoder` is documented as catching typos and accidental modification, not forgery: the checksum is not keyed, so anyone who knows the algorithm can compute it.
- Tests: Unit tests verify behaviour only (no reading of public properties, no reliance on the checksum's internal layout — every single-character change is checked); Feature tests cover wiring only, with case analysis moved to Unit tests. Test methods use the `#[Test]` attribute instead of the `test_` prefix.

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
