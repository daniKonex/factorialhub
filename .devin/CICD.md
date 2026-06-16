# CI/CD

## Goal

Deploy automatically to Fly.io only when code is pushed to `main` and all tests pass.

## GitHub Actions

Create:

```text
.github/workflows/ci.yml
.github/workflows/deploy.yml
```

Alternatively, use a single workflow with separate jobs:

- test
- deploy

The deploy job must depend on the test job.

## Required GitHub Secrets

```text
FLY_API_TOKEN
```

Fly.io recommends using `superfly/flyctl-actions/setup-flyctl` in GitHub Actions and authenticating with `FLY_API_TOKEN`. Use a deploy-scoped token where possible, not a broad short-lived auth token.

## Example GitHub Action

```yaml
name: CI/CD

on:
  push:
    branches:
      - main
  pull_request:

jobs:
  tests:
    runs-on: ubuntu-latest

    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_DATABASE: factorialhub_test
          MYSQL_ROOT_PASSWORD: root
        ports:
          - 3306:3306
        options: >-
          --health-cmd="mysqladmin ping -h 127.0.0.1 -uroot -proot"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=10

    env:
      APP_ENV: testing
      APP_KEY: base64:PLACEHOLDER_FOR_CI_OR_GENERATE_IN_WORKFLOW
      DB_CONNECTION: mysql
      DB_HOST: 127.0.0.1
      DB_PORT: 3306
      DB_DATABASE: factorialhub_test
      DB_USERNAME: root
      DB_PASSWORD: root
      CACHE_STORE: array
      SESSION_DRIVER: array
      QUEUE_CONNECTION: sync

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, intl, pdo_mysql, bcmath, curl, zip
          coverage: none

      - name: Install dependencies
        run: composer install --no-interaction --prefer-dist --no-progress

      - name: Prepare environment
        run: |
          cp .env.example .env
          php artisan key:generate

      - name: Run migrations
        run: php artisan migrate:fresh --force

      - name: Run Pint
        run: ./vendor/bin/pint --test

      - name: Run tests
        run: php artisan test

  deploy:
    needs: tests
    if: github.ref == 'refs/heads/main' && github.event_name == 'push'
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v4

      - name: Setup Flyctl
        uses: superfly/flyctl-actions/setup-flyctl@master

      - name: Deploy to Fly.io
        run: flyctl deploy --remote-only
        env:
          FLY_API_TOKEN: ${{ secrets.FLY_API_TOKEN }}
```

## Fly.io

Required project files:

```text
fly.toml
Dockerfile
.dockerignore
```

Recommended Fly.io processes:

- app
- worker

Example:

```toml
[processes]
app = ""
worker = "php artisan queue:work --sleep=3 --tries=3 --timeout=120"
```

## Database Migrations in Deployment

Decide explicitly between:

1. Running migrations manually after deploy.
2. Running migrations as part of release command.
3. Running migrations through a controlled admin command.

Recommended for Phase 1:

Use Fly release command for safe migrations once the app stabilizes.

Example:

```toml
[deploy]
release_command = "php artisan migrate --force"
```

## Deployment Rule

Never deploy if tests fail.

Never deploy from feature branches.

Pull requests should run tests but not deploy.
