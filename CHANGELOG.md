# Changelog

What changes in `aoaite/bunny-hash-php` from one version to the next, in the
form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); the versions
follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

To be released as 1.1.0. Codes made with 1.0 stay the same.

### Added

- `hashToSymbols()`: the code as a list with one symbol per position, to show
  the symbols one at a time or to spell the code out by their names.
- `InvalidHashException`, thrown when `reverse()` gets a code it cannot read. It
  extends `ArithmeticError`, so code that catches that keeps working.
- `hash()` takes an integer as well as a string of digits.
- A README, the MIT licence file and this changelog.

### Changed

- Requires PHP 8.4 or later. On an older PHP, Composer keeps installing 1.0.
- Requires `aoaite/base-encoders-php` 1.1 or later, which brings six more encoders.
- The messages of the errors are spelled correctly and say "Multiplier", as the
  README does. The constructor's parameter is still named `$multiplicator`.
- The multiplier and the offset are left out of the stack trace of an error
  thrown while a `BunnyHash` is made, so a wrong setting no longer carries them
  into a log.
- `reverse()`, `getCapacity()` and `getOffset()` are described as returning numeric
  strings, for projects that are analysed with PHPStan.
- The protected property `$offset` is declared `string` instead of `?string`. This
  matters only to a class that extends `BunnyHash` and declares it again.
- An installed package no longer contains the tests.

### Fixed

- `reverse()` refuses characters outside the encoder's alphabet. 1.0 read them as
  a wrong number: `wrkyja` instead of `WRKYJA`, for example.
- Strings that are not whole numbers, such as `'26.9'`, are refused as the number,
  the multiplier and the offset. 1.0 accepted them, and the code it made for
  `'26.9'` led back to another number.
- An empty string as the offset is refused. It counted as `null`, so a missing
  setting silently became half the capacity. Pass `null` to get that.
- A scale set with `bcscale()` elsewhere in the application no longer changes the
  codes.

## [1.0.1] - 2024-11-16

### Fixed

- Requires `aoaite/base-encoders-php` `^1.0` instead of its development branch,
  so the package can be installed in a project that takes stable versions only.

## [1.0.0] - 2024-11-16

The first version: `hash()` turns a number into a code of a fixed length, and
`reverse()` turns the code back into the number.
