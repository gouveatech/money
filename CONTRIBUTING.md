# Contributing

Thanks for considering a contribution to GouveaTech Money.

## Development setup

- PHP 8.1 or newer (the CI matrix covers PHP 8.1 through 8.5).
- Composer 2.

```bash
composer install
composer lint
composer test
composer analyse
```

The library has no required runtime packages. Tests use deterministic decimal strings and never contact payment services or use customer data.

## Changes

- Keep monetary arithmetic in decimal strings; do not introduce float conversions.
- Preserve immutability and currency checks.
- Add a focused regression test for behavior changes.
- Update both README files when public API or limits change.
- Do not add a runtime dependency without explaining why it is essential.

Open an issue before proposing a change that alters public API semantics. Pull requests should describe the behavior, limits, and test results.
