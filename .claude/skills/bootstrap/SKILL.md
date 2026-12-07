---
name: bootstrap
description: Bootstrap a new project from the symfony-beelab skeleton. Use when the user asks to start, create or set up a new project from this skeleton, or when they run /bootstrap. Takes a project name, replaces the "customize" placeholder everywhere, rewrites composer.json and package.json metadata, strips the licence, cleans up what the Symfony Flex recipes generate, and brings the Docker stack up.
---

# Bootstrap a new project from the symfony-beelab skeleton

One-shot procedure. Run it once on a fresh copy of the skeleton, then delete this skill
(step 15). Do not run it on the skeleton repo itself.

Order matters. The baseline commit (step 8) has to land **before** `composer install`
(step 10), because the recipe cleanup in step 11 is driven by `git status` against that
commit. Do not reorder.

## 0. Guard

Refuse to continue if either check fails.

```bash
git remote get-url origin 2>/dev/null; grep -c '"name": "beelab/symfony-beelab"' composer.json
```

- If `origin` is `Bee-Lab/symfony-beelab`, this is the skeleton itself. Stop and tell the
  user to clone or `composer create-project` into a new directory first.
- If the grep returns `0`, the project was already bootstrapped. Stop and ask what they
  actually want.

Also establish which path they took, it changes steps 8, 10 and 11:

- **git clone** — no `vendor/`, no `composer.lock`, recipes have not run yet. Normal path.
- **`composer create-project`** — no `.git`, and the recipes already ran during install.
  See the note at the end of step 11.

## 1. Collect inputs

Ask for anything not already given. Do not guess the slug.

| Input | Rule | Default |
| --- | --- | --- |
| `SLUG` | lowercase, `^[a-z][a-z0-9-]*$`. Becomes the DB name, the docker workdir, the `.local` hostname, the Deployer application name | required |
| `VENDOR` | composer/npm vendor | `beelab` |
| `TITLE` | human readable name, used in README and the Twig `<title>` | `SLUG` title-cased |
| `DESCRIPTION` | one line for `composer.json` | ask |
| `REPO_URL` | git remote of the new project | ask, may be skipped |

Deployer host details (`hostname`, `remote_user`) are usually unknown at this point.
Leave the existing `TODO` markers alone unless the user provides them.

## 2. Replace the `customize` placeholder

`customize` is the placeholder for the project name. It appears in `docker-compose.yaml`,
`deploy.php`, the nginx and php-fpm configs, `config/packages/routing.yaml` and
`config/packages/cache.yaml`.

```bash
git grep -Il customize | xargs sed -i "s/customize/SLUG/g"
```

`git grep -Il` is what keeps this safe: it only walks tracked files and `-I` skips binaries,
so `.git`, `vendor/`, `node_modules/` and the two PNG/ICO files in `public/` are untouched.
Do not use the `find . -type f -exec sed` variant from the wiki.

Verify nothing is left:

```bash
git grep -In customize
```

## 3. Rewrite package metadata

Targeted edits only. A blanket `s/beelab/VENDOR/` would corrupt the
`beelab/test-bundle` dependency and the `Beelab\TestBundle` references in
`config/bundles.php` and `tests/`.

`composer.json`:
- `name` → `VENDOR/SLUG`
- `description` → `DESCRIPTION`
- `authors` → ask the user; drop the skeleton authors

`package.json`:
- `name` → `@VENDOR/SLUG`
- `version` → `0.1.0`
- `author` / `homepage` → the user's

`config/packages/cache.yaml`:
- `prefix_seed: beelab/SLUG` → `VENDOR/SLUG` (step 2 already fixed the second half)

## 4. Strip the licence

Projects built from this skeleton are closed source by default. Only skip this step if the
user says the project is open source, in which case update the LICENSE copyright holder
instead.

```bash
rm LICENSE
```

Then replace, do not delete, the licence keys:

- `composer.json`: `"license": "MIT"` → `"license": "proprietary"`. Deleting the key makes
  `composer validate` warn and makes Composer treat the package as unlicensed.
- `package.json`: `"license": "MIT"` → `"license": "UNLICENSED"`, and add `"private": true`
  next to it so npm refuses to publish it.

## 5. Turn `.gitattributes-dist` into `.gitattributes`

```bash
git mv .gitattributes-dist .gitattributes
```

The skeleton ships it suffixed on purpose: those `export-ignore` rules would strip the
`Makefile`, `docker-compose.yaml` and the tooling configs out of the Packagist archive that
`composer create-project` unpacks. In a real project the rules are wanted, because Deployer
deploys via `git archive` and dev-only files should not reach production.

Add anything project-specific that must not be deployed. `/CLAUDE.md` and `/.claude` are
already listed.

## 6. Branding

- `README.md`: replace it with the new project's onboarding notes. Keep it short: what the
  project is, `make start`, the local URL, `make test`.
- `templates/layout.html.twig`: `{% block title "Beelab" %}` → `TITLE`, and the footer
  copyright line.

## 7. Deploy config

In `deploy.php`:
- `set('repository', ...)` → `REPO_URL` if given
- `setHostname('myhost')` and the two `'myuser'` values keep their `TODO` comments until
  the user has a target server

## 8. Baseline commit

Destructive. Confirm with the user first.

```bash
rm -rf .git && git init -b main && git add -A && git commit -m "🎉 Initial commit from symfony-beelab skeleton"
```

Then add the new remote if `REPO_URL` was given.

This commit is the reference point for step 11. Everything the recipes do afterwards shows
up as a working-tree change against it.

If the project came from `composer create-project` there is no `.git` to remove, but still
run `git init` + commit here so the rest of the procedure has a baseline.

## 9. Hosts file

The dev URL is `http://SLUG.local:8080`, so `SLUG.local` has to resolve. This needs sudo,
so give the user the command rather than running it:

```bash
echo "127.0.0.1 SLUG.local" | sudo tee -a /etc/hosts
```

## 10. Bring the stack up and install vendors

```bash
make build && make start
docker compose exec php composer install
```

Skip `composer install` if the project came from `composer create-project`.

There is no tracked `composer.lock`, so on a fresh clone Composer resolves from
`composer.json` and writes the lock. That is expected. This is also where Symfony Flex
applies the recipes for every `flex-require` and `flex-require-dev` entry, which is what
step 11 cleans up.

## 11. Clean up after the Flex recipes

The recipes assume a stock Symfony layout: `src/Entity`, `src/Kernel.php`, dotenv files,
`templates/base.html.twig`. This skeleton uses none of that. Flex skips files that already
exist, so the curated configs survive, but everything the skeleton deliberately does *not*
have gets created, and a few shared files get appended to.

**`git status` is the authority here, not the table below.** Recipes change over time.

```bash
git status --short
```

### Modified files — restore them

Anything showing as `M` is a curated file a recipe appended to. `.gitignore` is the usual
one: framework-bundle adds `/var/` and `/vendor/`, and the `/var/` line silently re-ignores
`var/.gitkeep`, which the skeleton's `/var/*` + `!var/.gitkeep` pair exists to keep. phpunit
adds `/phpunit.xml` and `/.phpunit.cache/`, which are already covered.

Read the diff, then restore. Because step 8 committed the customised files, this restores
the skeleton's version *with* the placeholder rename applied.

```bash
git diff --no-ext-diff
git checkout -- .gitignore
```

If a recipe added something genuinely useful, keep that hunk rather than the whole file.

### New files — delete the ones that do not fit

```bash
rm -rf .editorconfig .env .env.dev .env.test compose.yaml compose.override.yaml \
  config/preload.php config/routes/framework.yaml config/routes/security.yaml \
  config/routes/web_profiler.yaml phpstan.dist.neon phpunit.dist.xml \
  src/Controller src/DataFixtures src/Entity src/Kernel.php src/Repository \
  templates/base.html.twig tests/bootstrap.php
```

Why each one goes:

| Artefact | From | Reason |
| --- | --- | --- |
| `.env`, `.env.dev`, `.env.test` | flex, phpunit | `runtime.disable_dotenv` is `true`; env comes from `docker-compose.yaml` |
| `compose.yaml`, `compose.override.yaml` | doctrine-bundle | would run a second Postgres alongside the skeleton's `docker-compose.yaml` MySQL |
| `config/preload.php` | framework-bundle | opcache preloading is not wired up here |
| `config/routes/framework.yaml` | framework-bundle | skeleton scopes it to `config/routes/dev/` |
| `config/routes/web_profiler.yaml` | web-profiler-bundle | same, `config/routes/dev/` |
| `config/routes/security.yaml` | security-bundle | logout stub for a firewall the skeleton does not define |
| `phpstan.dist.neon` | phpstan | duplicate of the curated `phpstan.neon` |
| `phpunit.dist.xml` | phpunit | duplicate of the curated `phpunit.xml.dist`, and PHPUnit prefers `phpunit.dist.xml` |
| `tests/bootstrap.php` | phpunit | `phpunit.xml.dist` bootstraps from `vendor/autoload.php` |
| `src/Kernel.php` | framework-bundle | kernel lives at `src/Infrastructure/Kernel.php` |
| `src/Controller`, `src/Entity`, `src/Repository`, `src/DataFixtures` | framework-bundle, doctrine-bundle, fixtures-bundle | wrong layer names; there is no `App\` namespace in the autoload map |
| `templates/base.html.twig` | twig-bundle | skeleton uses `templates/layout.html.twig` |

Keep these, they are new but wanted:

- `composer.lock`, `symfony.lock` — commit both
- `bin/*` — Composer's `bin-dir`, already gitignored except `bin/console`
- `config/packages/csrf.yaml` — form CSRF config split out of `framework.yaml` in Symfony 7.2
- `translations/.gitignore` — keeps the empty `translations/` dir in git

Anything not in either list: show it to the user and ask before deleting.

Re-run `git status --short` and confirm nothing unexpected is left.

**If the project came from `composer create-project`**, the recipes ran before you had a
baseline, so `git status` shows nothing useful. Work off the table instead, and check the
modified-file cases by hand against a throwaway clone of the skeleton:

```bash
git clone --depth 1 git@github.com:Bee-Lab/symfony-beelab.git /tmp/skel && diff -u /tmp/skel/.gitignore .gitignore
```

### Tidy `composer.json`

Once the vendors are installed and the recipes cleaned up, two last edits.

**Move `symfony/flex` to `require-dev`.** Flex is only needed to apply recipes on a dev
machine. Production installs with `--no-dev` and never runs the `auto-scripts`, so it does
not need it. Composer moves the package when it is already in `require`, no prompt with
`--no-interaction`:

```bash
docker compose exec php composer require --dev symfony/flex --no-interaction
```

**Normalize `composer.json`** with the standalone phar of `ergebnis/composer-normalize`, not
a Composer dependency. It lives in `bin/`, which is already gitignored:

```bash
curl -sSLf -o bin/normalize https://github.com/ergebnis/composer-normalize/releases/latest/download/composer-normalize.phar
chmod +x bin/normalize
docker compose exec php bin/normalize
```

It sorts keys and packages and rewrites the lock hash. Run it again after any manual edit of
`composer.json`.

## 12. Frontend and database

```bash
make npm
docker compose exec php npm run build
make dbupdate
```

Use `npm run build`, not `make asset`. `make asset` runs `encore dev --watch`, which
blocks; it is the target for day-to-day work, not for a one-shot bootstrap.

`make dbupdate` creates both the dev and the test database.

## 13. First entity

Ask whether they want a first entity scaffolded now. If yes, invoke the `crud` skill with
the entity name; it generates the entity, its Doctrine XML mapping, the command and query
bus messages and handlers, the repository, forms, controller, templates and a functional
test.

If they decline, say that `/crud <Entity>` is there whenever they want it. Either way the
`crud` skill stays in the project.

Note for the first entity only: `config/packages/doctrine.yaml` ships with its `mappings`
block commented out, because `auto_mapping` is `false` and an empty mapping directory makes
Doctrine fail at boot. The `crud` skill uncomments it.

## 14. Verify

```bash
make test
make lint
curl -sS -o /dev/null -w '%{http_code}\n' http://SLUG.local:8080/
```

`make test` should pass on the skeleton's single `DefaultControllerTest`. The curl should
return `200`.

Report anything that failed. Do not report success on a step you skipped.

## 15. Commit and clean up

Delete this skill; it is a one-shot and it does not belong in the new project. Leave
`.claude/skills/crud` in place, it is used for every entity added later.

```bash
rm -rf .claude/skills/bootstrap
```

Keep `CLAUDE.md`. Update its first line to the new project name, and drop or adjust any
section that no longer applies.

Then commit the vendor state and the cleanup:

```bash
git add -A && git commit -m "🔧 Install vendors and clean up recipe artefacts"
```

## Troubleshooting

- **`make build` fails on the volume mounts.** `docker-compose.yaml` bind-mounts
  `$HOME/.bashrc`, `$HOME/.gitignore`, `$HOME/.vimrc`, `$HOME/.ssh` and
  `$HOME/.composer/cache`. Docker creates a directory when the source is missing, which
  then breaks the container. `touch` the missing files first.
- **Permission errors on `var/`.** The php image creates its user with `HOST_UID: 1000`.
  If the host UID differs, change that build arg in `docker-compose.yaml`.
- **`var/.gitkeep` disappeared from git.** A recipe appended `/var/` to `.gitignore`. See
  step 11.
- **`prefix_seed` collisions.** Two projects sharing a `prefix_seed` share cache
  namespaces. Make sure step 3 actually changed it.
