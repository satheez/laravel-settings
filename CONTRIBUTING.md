# Contributing

## Local Setup

```bash
composer install
```

## Quality Checks

Run the complete local verification:

```bash
composer check
```

Run coverage separately:

```bash
composer test-coverage
```

Code must pass Laravel Pint, PHPStan at maximum level, and the full Pest suite.
Behavior changes require tests covering successful, edge, and failure paths.

## Pull Requests

- Keep changes focused.
- Document public behavior changes.
- Update `UPGRADING.md` for breaking changes.
- Update `CHANGELOG.md` for user-visible changes.
- Include a concise summary and test plan.

Do not include generated build output, local environment files, or secrets.
