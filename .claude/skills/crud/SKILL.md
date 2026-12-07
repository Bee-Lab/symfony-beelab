---
name: crud
description: Scaffold a full CRUD for a Doctrine entity across the Domain, Application, Infrastructure and Presentation layers. Use when the user asks to add an entity, create a CRUD, scaffold a resource, or runs /crud. Generates the entity and its XML mapping, command and query bus messages plus handlers, repository interface and implementation, filter criteria, forms, controller, Twig templates and a functional test.
---

# Scaffold a CRUD

Generates ~25 files across the four layers for one entity. Reusable: run it for every new
entity, not just the first.

`reference/` holds a complete worked example for a `Product` entity with a `name` (string,
unique) and a `price` (int), laid out exactly as it lands in the project. **Read the
reference files before writing anything** and follow them structurally. They are the spec;
this document only covers the substitutions and the wiring.

## 1. Collect inputs

| Input | Example | Used for |
| --- | --- | --- |
| `Entity` | `Product` | StudlyCase singular. Class names, namespaces |
| `entity` | `product` | snake_case. Template dir, validation file, form block prefix, filter key |
| `entities` | `products` | snake_case plural. Route path |
| fields | `name:string:unique`, `price:int` | entity properties, mapping, form, validation |

Ask for the fields if not given. For each: name, PHP type, nullable, unique, and whether it
belongs on the list table and the filter form.

Derived names, all mechanical:

- route prefix `/{entities}`, route name prefix `{entity}_`
- alias in DQL is the first letter of `Entity`, lowercased (`AbstractRepository::getAlias()`
  does this). If two entities collide on that letter, set `protected static string $alias`
  explicitly on the repository.

## 2. Files to generate

Mirror `reference/`. Every path below is relative to the project root.

**Domain** — no framework dependency beyond ramsey/uuid.

- `src/Domain/Entity/{Entity}.php` — `final`, implements `\Stringable`, `public UuidInterface $id`,
  other properties `private(set)`, one `update()` method taking every mutable field. No setters.
- `src/Domain/Repository/{Entity}RepositoryInterface.php` — `add`, `remove`, `get`, `find`, `paginate`.

**Application**

- `src/Application/Command/{Entity}/AbstractCommand.php` — one `public mixed $field = null;`
  per mutable field. `mixed` is deliberate, see §4.
- `src/Application/Command/{Entity}/{Create,Update}Command.php` — extend `AbstractCommand`.
- `src/Application/Command/{Entity}/RemoveCommand.php` — standalone, takes the entity.
- `src/Application/CommandHandler/{Entity}/AbstractHandler.php` — `abstract readonly`, holds the repository.
- `src/Application/CommandHandler/{Entity}/{Create,Update,Remove}Handler.php` — `final readonly`, one `__invoke`.
- `src/Application/Query/{Entity}/{Get,Find,Search}Query.php` — `final readonly`, implement
  `QueryInterface` with an `@implements` docblock naming the return type.
- `src/Application/QueryHandler/{Entity}/AbstractQueryHandler.php` and `{Get,Find,Search}QueryHandler.php`.

**Infrastructure**

- `src/Infrastructure/Repository/{Entity}Repository.php` — extends `AbstractRepository`,
  implements the Domain interface, sets `protected static string $entity`.
- `src/Infrastructure/Repository/Criteria/{Entity}/Abstract{Entity}Criterion.php` — sets `$entityName`.
- `src/Infrastructure/Repository/Criteria/{Entity}/{Entity}{Field}Criterion.php` — one per filterable field.

**Presentation**

- `src/Presentation/Form/{Entity}/AbstractType.php` — extends `AbstractBusType`, builds the
  fields, sets `getBlockPrefix()`. **Must call `parent::buildForm()`**, that is what attaches
  the bus dispatch listener.
- `src/Presentation/Form/{Entity}/{Create,Update,Remove}Type.php` — only `configureOptions`.
- `src/Presentation/Form/{Entity}/FilterType.php` — extends `AbstractFilterType`, all fields `required => false`.
- `src/Presentation/Controller/{Entity}Controller.php` — extends the project's
  `Presentation\Controller\AbstractController`.

**Config, templates, tests**

- `config/doctrine/entity/{Entity}.orm.xml`
- `config/validation/{entity}.xml`
- `templates/{entity}/{list,view,create,update,remove}.html.twig`
- `tests/Controller/{Entity}ControllerTest.php`

## 3. Wiring

No `services.yaml` edit is needed. `config/services.yaml` already registers
`Application\CommandHandler\`, `Application\QueryHandler\`, `Infrastructure\`, `Presentation\`
and `Domain\Repository\` by PSR-4 prefix, tags criteria via `_instanceof`, and aliases
`QueryBusInterface`. New files are picked up automatically.

The repository interface resolves to its implementation through Symfony's
single-implementation aliasing, which is why `Domain\Repository\` is registered at all: the
interface has to be a known type for the alias to be created. Add a second implementation
(an in-memory test double, say) and the type becomes ambiguous and autowiring fails. Alias
it explicitly in `config/services.yaml` at that point.

### First entity only

Two placeholders in the skeleton exist purely to keep an empty directory from breaking the
boot. Both go away with the first real entity.

1. Uncomment the `mappings` block in `config/packages/doctrine.yaml`. Doctrine has
   `auto_mapping: false`, so with the block commented out no entity is mapped at all and
   everything fails with a confusing "class is not a valid entity" error.
2. Delete `config/validation/validation.xml` once `config/validation/{entity}.xml` is
   written. That file is an empty placeholder that keeps `config/validation/` non-empty for
   the validator mapping path; it maps nothing and is dead weight the moment a real file
   sits beside it.

```bash
rm config/validation/validation.xml
```

## 4. Things that look wrong but are not

**`public mixed $field = null` on the command.** The form binds raw submitted input to the
command *before* validation runs. A typed `int $price` would throw a TypeError on `"abc"`
instead of producing a validation error. `mixed` lets the constraint report it.

**No `<generator>` in the XML mapping.** Doctrine ORM 3 changed `ClassMetadata::$generatorType`
to default to `GENERATOR_TYPE_NONE`, so omitting the element gives assigned ids, which is
what a constructor-minted UUID needs. Under ORM 2 the default was `AUTO` and this would
silently become `IDENTITY`. Do not add `<generator strategy="NONE"/>`; it is redundant.

**Validation constraints target `AbstractCommand`, not the entity.** The form binds to the
command, so that is where the constraints have to live. One file per entity in
`config/validation/`, named after the snake_case entity. The entity itself carries no
constraints.

**The controller never calls `dispatch()`.** `PUGX\BusFormBundle`'s `AbstractBusType` adds a
`POST_SUBMIT` listener that dispatches the command on the command bus when the form is
valid, and converts a `\DomainException` or `\InvalidArgumentException` thrown by the
handler into a form error. That is why the controller only checks `isSubmitted() && isValid()`
and redirects.

**No explicit flush.** `command.bus` has `messenger.middleware.doctrine_transaction`, which
wraps the handler in a transaction and flushes. Handlers call `persist`/`remove` via the
repository and nothing else. `UpdateHandler` does not even do that: mutating the managed
entity is enough.

**The flash message is a static property.** `CommandFlashListener` reads `$command::$success`
(or `$info`) off the handled message after `EventMiddleware` dispatches `CommandEvent`. Set
`public static string $success` on every command that should flash. Omit it for commands
that should not.

**`{% types %}` in the list template.** Twig type hints for static analysis. Keep the
double-backslash form: `{% types {product: '\\Domain\\Entity\\Product'} %}`.

## 5. After generating

```bash
make dbupdate
make lint
make test
```

`make dbupdate` picks up the new mapping. `make lint` runs php-cs-fixer, PHPStan level 8
with strict rules, and twig-cs-fixer over the generated code; fix whatever it reports rather
than relaxing the config.

Then add a link to the new list route wherever the project's navigation lives
(`templates/layout.html.twig` in a fresh project).

The generated test assumes fixtures exist for the filter and 404 cases. Either add a fixture
under `tests/Fixtures/` (and uncomment the block in `config/services_test.yaml` if this is
the first one) or trim the test to what passes on an empty database. Do not leave a failing
test behind.

## 6. Trimming

Not every entity needs all of it. Drop what does not apply, but keep the layering:

- read-only resource → skip the Command, CommandHandler, Form and the create/update/remove templates
- no list filtering → skip `FilterType` and the `Criteria/` classes, and have the controller
  pass `[]` as filters
- no delete → skip `RemoveCommand`, `RemoveHandler`, `RemoveType`, `remove.html.twig` and the route
