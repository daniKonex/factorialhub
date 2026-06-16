# Local Development Setup

## Goal

Any developer or AI coding agent must be able to run the project locally with predictable commands.

## Required tooling

- PHP 8.3+
- Composer
- Docker Desktop or equivalent
- Node.js / npm if Vite assets are used
- MySQL via Docker
- Redis optional

## docker-compose.yml

Create a local compose setup with:

- app optional
- mysql
- redis optional
- mailpit optional

Minimum:

```yaml
services:
  mysql:
    image: mysql:8.0
    ports:
      - "3306:3306"
    environment:
      MYSQL_DATABASE: factorialhub
      MYSQL_ROOT_PASSWORD: root
      MYSQL_USER: factorialhub
      MYSQL_PASSWORD: secret
    volumes:
      - mysql_data:/var/lib/mysql

  redis:
    image: redis:7
    ports:
      - "6379:6379"

volumes:
  mysql_data:
```

## .env.example

Must include placeholders for:

```text
APP_NAME=FactorialHub
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=factorialhub
DB_USERNAME=factorialhub
DB_PASSWORD=secret

QUEUE_CONNECTION=database
CACHE_STORE=database

FACTORIAL_BASE_URL=
ODOO_BASE_URL=
```

Do not commit real credentials.

## Setup Commands

```bash
cp .env.example .env
docker compose up -d
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

## Seeded Users

Seed the following users:

```text
admin@konex.local / password
operator@konex.local / password
viewer@konex.local / password
```

Roles:

- admin: full access
- operator: can trigger syncs and retry failed items
- viewer: read-only

## Seeded Tenant

Create a demo tenant:

```text
Tenant name: Demo Customer
Slug: demo-customer
Adapter: default
```

Create provider connection placeholders:

- Factorial Demo
- Odoo Demo

Provider credentials must be empty or fake in seeders.

## Seeded Sync Flows

Create disabled sync flows:

- Employees: Odoo → Factorial
- Projects: Factorial → Odoo
- Tasks: Factorial → Odoo
- Time Tracking: Factorial → Odoo

## Backoffice URL

```text
http://localhost:8000/admin
```
