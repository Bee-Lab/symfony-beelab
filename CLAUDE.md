# symfony-beelab

Symfony 7.4 / PHP 8.5 skeleton, Docker-first, layered `src/`. Replace this line with the
project name and a one-line description once bootstrapped.

New project? Run `/bootstrap` (`.claude/skills/bootstrap/`).

## Everything runs in Docker

Never run `php`, `composer`, `npm` or `bin/console` on the host. Every command goes through
the `Makefile`, which wraps `docker compose exec php`.

| Target | Does |
| --- | --- |
| `make start` / `make stop` | bring the stack up / down |
| `make build` | rebuild the images |
| `make console <cmd>` | `bin/console <cmd> --profile -v` |
| `make bash` | shell inside the php container |
| `make dbupdate` | create + sync the dev **and** test schema |
| `make load` | load fixtures (test env) |
| `make test` | PHPUnit, stops on first failure |
| `make coverage` | PHPUnit with HTML coverage in `var/build` |
| `make asset` | `encore dev --watch` (blocking) |
| `make npm` / `make npm-update` | frontend deps |
| `make lint` | all linters, keeps going and aggregates the exit code |
| `make deploy` | Deployer, `production` host |

App: `http://<project>.local:8080`. phpMyAdmin: `http://<project>.local:8080/phpmyadmin`.

## Layout

`src/` is PSR-4 mapped with four roots and **no project namespace prefix**:

- `Domain\` — entities, value objects, repository *interfaces*, domain exceptions. No
  framework dependency.
- `Application\` — command and query messages plus their handlers, and the `QueryBusInterface`.
- `Infrastructure\` — `Kernel`, repository implementations, filter criteria, messenger
  middleware, event listeners, the query bus.
- `Presentation\` — controllers, forms, Twig extensions.

Tests are `Tests\` → `tests/`.

Adding an entity means touching all four. Use `/crud <Entity>`; it generates the whole set
and its reference example is the spec for how these layers fit together.

## Commands and queries

Two messenger buses, both synchronous (`config/packages/messenger.yaml`):

- `command.bus` — the default bus. Middleware: `EventMiddleware` then
  `messenger.middleware.doctrine_transaction`. Handlers never flush; the transaction
  middleware does. `EventMiddleware` dispatches a `CommandEvent`, which
  `CommandFlashListener` turns into a flash message by reading `$command::$success` or
  `$command::$info`.
- `query.bus` — reached through `Application\Bus\QueryBusInterface::ask()`, never injected
  directly. `UnpackExceptionMiddleware` rethrows the handler's real exception instead of
  Messenger's `HandlerFailedException`, so `framework.exceptions` can map
  `Doctrine\ORM\NoResultException` to a 404.

Handlers are registered by the `Application\CommandHandler\` and
`Application\QueryHandler\` blocks in `config/services.yaml`, with `autoconfigure: false`
and an explicit bus tag. Anything matching `*/Abstract*` is excluded, which is how the
per-entity `AbstractHandler` base classes stay out of the container.

Controllers do not dispatch commands. Forms extend `PUGX\BusFormBundle`'s `AbstractBusType`,
which dispatches on `POST_SUBMIT` when the form is valid and converts a `\DomainException`
or `\InvalidArgumentException` from the handler into a form error. A form type that
overrides `buildForm()` must call `parent::buildForm()` or nothing is ever dispatched.

Repository interfaces live in Domain and resolve to their Infrastructure implementation via
Symfony's single-implementation aliasing. That is why `config/services.yaml` registers
`Domain\Repository\`. A second implementation makes the type ambiguous and requires an
explicit alias.

## Doctrine

- `auto_mapping: false`. Mappings are **XML**, not attributes, under
  `config/doctrine/entity/` (prefix `Domain\Entity`) and `config/doctrine/value_object/`
  (prefix `Domain\ValueObject`). The `mappings` block in `config/packages/doctrine.yaml` is
  commented out until the first entity exists — uncomment it then.
- No migrations. Schema is applied with `doctrine:schema:update --force`, wrapped by
  `make dbupdate`.
- Validation is XML too: `config/validation/`, one file per entity, named after the
  snake_case entity. Constraints target the `Application\Command\<Entity>\AbstractCommand`,
  not the entity, because that is what the form binds to.
- `config/validation/validation.xml` is an empty placeholder that keeps the directory
  non-empty for the validator mapping path. Delete it once a real validation file exists.
  Same idea as the commented-out `mappings` block: both guard against an empty directory at
  boot, and both are meant to disappear with the first entity.
- UUIDs via `ramsey/uuid-doctrine`.

## Config and env

`runtime.disable_dotenv: true` in `composer.json`. There are **no `.env` files**. `APP_ENV`,
`APP_DEBUG`, `APP_SECRET`, `APP_DATABASE_URL`, `APP_MAILER_URL` come from the container
environment in `docker-compose.yaml`; in production they come from the nginx vhost. Adding a
new env var means editing `docker-compose.yaml`, not creating a `.env`.

## Adding a bundle

Flex applies the package's recipe on install, and those recipes assume a stock Symfony
layout. They skip files that already exist, so the curated configs are safe, but they will
create what this skeleton deliberately does not have and append to shared files.

After any `composer require`, run `git status --short` and `git diff --no-ext-diff`:

- **Modified** — usually `.gitignore`. Watch for a recipe adding `/var/`, which re-ignores
  `var/.gitkeep`. Restore with `git checkout --` unless the added hunk is actually wanted.
- **New** — delete anything under a stock layer name (`src/Entity`, `src/Controller`,
  `src/Repository`, `src/DataFixtures`), any dotenv file, any `*.dist.*` duplicate of a
  config we already curate, and any `config/routes/*.yaml` that belongs under
  `config/routes/dev/`.

Register the bundle's config where the skeleton keeps it, not where the recipe put it.

## Tests

- `Beelab\TestBundle\Test\WebTestCase`, `self::$client` is set up for you.
- `dama/doctrine-test-bundle` wraps each test in a transaction and rolls it back. Do not
  write manual DB teardown.
- Test DB is the dev DB with a `_test` suffix (`dbname_suffix` in `doctrine.yaml`).
- Fixtures live in `tests/Fixtures/`; register them by uncommenting the block in
  `config/services_test.yaml`.
- `KERNEL_CLASS` is `Infrastructure\Kernel`. Deprecations are fatal
  (`SYMFONY_DEPRECATIONS_HELPER=max[self]=0`).
- Mark functional tests with `#[Group('functional')]` and methods with `#[Test]`.

## Before committing

`make lint` must pass. It runs php-cs-fixer (`@Symfony` + `@PHP8x5Migration`, risky rules
on, no `declare(strict_types=1)`), PHPStan level 8 with `phpstan-strict-rules`, stylelint,
eslint, twig-cs-fixer, plus `lint:twig` and `lint:yaml`.

`make cs` and `make twigcs` fix in place; `make stan` only reports.

php-cs-fixer is not a Composer dependency: `bin/php-cs-fixer` is the official PHAR,
gitignored. On a fresh checkout download it from
`https://github.com/PHP-CS-Fixer/PHP-CS-Fixer/releases/latest/download/php-cs-fixer.phar`.

## Deploy

Deployer 8, `deploy.php`, `recipe/symfony.php`. Assets are compiled locally and uploaded as
a tarball, then the schema update runs against the URL scraped out of the remote nginx
vhost. Two releases are kept. `.gitattributes` `export-ignore` rules decide what reaches
the server — add dev-only files there.
