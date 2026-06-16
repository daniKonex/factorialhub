# FactorialHub Deployment Guide

## Local Development Setup

### Prerequisites
- Docker & Docker Compose
- Git

### Quick Start

```bash
# Clone repository
git clone <repository-url>
cd factorialHub

# Setup environment
cp .env.example .env

# Start services
docker compose up -d

# Install dependencies
docker compose exec app composer install

# Generate app key
docker compose exec app php artisan key:generate

# Run migrations and seeders
docker compose exec app php artisan migrate:fresh --seed

# Run tests
docker compose exec app php artisan test
```

### Local URLs
- Application: http://localhost:8000
- Admin Dashboard: http://localhost:8000/admin

### Default Local Credentials
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@konex.local | password |
| Operator | operator@konex.local | password |
| Viewer | viewer@konex.local | password |

## Fly.io Deployment

### Required Fly.io Secrets

Set these secrets using `flyctl secrets set`:

```bash
# Application Key (generate with: php artisan key:generate --show)
flyctl secrets set APP_KEY=base64:your-generated-key

# Database Connection
flyctl secrets set DB_PLATFORM_HOST=your-db-host
flyctl secrets set DB_PLATFORM_PORT=3306
flyctl secrets set DB_PLATFORM_DATABASE=factorialhub_platform
flyctl secrets set DB_PLATFORM_USERNAME=your-db-user
flyctl secrets set DB_PLATFORM_PASSWORD=your-db-password

# Redis
flyctl secrets set REDIS_HOST=your-redis-host
flyctl secrets set REDIS_PASSWORD=your-redis-password

# Optional: Provider Credentials (set per tenant via API)
# These should NOT be hardcoded - use the API to configure providers
```

### Deploy to Fly.io

```bash
# Initial setup
flyctl launch --name factorialhub --region mad

# Deploy
flyctl deploy

# Run migrations manually (if needed)
flyctl ssh console -C "php artisan migrate --force --database=platform"
```

## GitHub Actions CI/CD

### Required GitHub Secrets

Set these in your GitHub repository (Settings > Secrets and variables > Actions):

| Secret | Description |
|--------|-------------|
| `FLY_API_TOKEN` | Fly.io API token (get with `flyctl tokens create`) |

### Workflow Behavior

**Pull Requests:**
- Run PHPUnit tests
- Run Laravel Pint (code style)
- Run PHPStan (static analysis)
- Run `composer audit` (security check)
- No deployment

**Push to main:**
- All tests and checks
- Deploy to Fly.io (only if all checks pass)
- Run database migrations via release command

### Fly.io Release Command

The `fly.toml` includes:
```toml
[deploy]
  release_command = "php artisan migrate --force --database=platform"
```

This runs migrations automatically on each deploy before the new code starts serving traffic.

## Production Checklist

- [ ] Set strong `APP_KEY` secret
- [ ] Configure production database (Fly.io MySQL or external)
- [ ] Configure Redis (Fly.io Redis or external)
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Configure log aggregation (Fly.io provides `LOG_CHANNEL=stderr`)
- [ ] Set up monitoring/alerting
- [ ] Configure backup strategy for database
- [ ] Set real provider credentials via API (not in code/secrets)

## Security Notes

1. **No real credentials in code**: All seeders use fake/placeholder credentials
2. **Encrypted credential storage**: Provider credentials are encrypted at rest
3. **API-first**: All operations go through authenticated API
4. **Multi-tenancy**: Database-per-tenant isolation
5. **Audit logging**: All operations are logged

## Troubleshooting

### Docker issues
```bash
# Reset everything
docker compose down -v
docker compose up -d --build

# View logs
docker compose logs -f app
```

### Fly.io issues
```bash
# View logs
flyctl logs

# SSH into app
flyctl ssh console

# Restart app
flyctl apps restart
```

## Architecture

- **App Server**: Apache + PHP-FPM (port 8080)
- **Queue Workers**: Background process for sync jobs
- **Scheduler**: Cron-like process for scheduled tasks
- **Database**: MySQL 8.0 (platform + tenant databases)
- **Cache/Queue**: Redis

See `/docs/architecture/system-overview.md` for more details.
