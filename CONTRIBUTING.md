# Contributing to Ups!time

Thanks for wanting to help. Small fixes and big features are equally welcome.

## Setup

```bash
git clone https://github.com/<your-fork>/upstime.git
cd upstime
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo data, admin@example.com / password
npm install
composer run dev
```

`php artisan upstime:admin` creates a real admin user.

## Guidelines

- **Database portability.** Development uses SQLite and production uses Postgres. Use Eloquent or the query builder only, and do date math in PHP instead of database-specific SQL functions.
- **Translations.** Every user-facing string must exist in both `lang/tr` and `lang/en`. Never hard-code text in Blade or PHP.
- **UI.** Keep it slim, flat and mobile-first, and make sure it works in light and dark mode.
- **No new dependencies** without discussing it in an issue first.

### Code style

The project uses [Laravel Pint](https://laravel.com/docs/pint):

```bash
vendor/bin/pint            # fix
vendor/bin/pint --test     # check only (CI runs this)
```

### Tests

```bash
php artisan test
php artisan test --filter=SomeTest
```

New features and bug fixes should come with a PHPUnit test. Tests use an in-memory SQLite database.

### Adding a language

1. Copy `lang/en` to `lang/<code>` and translate it.
2. Add `'<code>' => 'Native name'` to `locales` in `config/upstime.php`.
3. Open a pull request.

## Pull request flow

1. Open an issue first for larger changes so we can agree on the approach.
2. Fork the repo and create a branch from `main` (`fix/short-description` or `feat/short-description`).
3. Make your change, run Pint and the tests.
4. Open a pull request and fill in the template. Keep PRs focused: one topic per PR.
5. CI must be green. A maintainer will review and may ask for changes.

## Reporting bugs and security issues

Use the issue templates for bugs and feature requests. For security problems, please do not open a public issue; contact the maintainer privately through GitHub.

By contributing you agree that your work is released under the [MIT license](LICENSE).
