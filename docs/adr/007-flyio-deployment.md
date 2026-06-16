# ADR-007: Fly.io Deployment Strategy

## Status
Accepted

## Context
FactorialHub must be deployed on a platform that supports Laravel, MySQL, and horizontal scaling. Fly.io provides a global edge network and supports multi-region deployment.

## Decision
We will deploy FactorialHub on **Fly.io** with the following architecture:

### Infrastructure Stack

- **Compute**: Fly.io Machines (auto-scaling)
- **Database**: MySQL 8.0 (Fly.io managed or external)
- **Cache/Queue**: Redis (Fly.io Upstash or external)
- **Storage**: Fly.io Volumes for persistent storage

### Deployment Configuration

1. **Multi-Process Fly App**:
   - Web server (Apache with PHP-FPM)
   - Queue workers (Laravel Horizon)
   - Scheduler (Laravel cron)

2. **Environment Strategy**:
   - Production: `factorialhub-prod`
   - Staging: `factorialhub-staging`

3. **Database Strategy**:
   - Platform DB: Managed MySQL instance
   - Tenant DBs: Separate schemas or databases

### Fly.io Configuration

```toml
# fly.toml
app = 'factorialhub'
primary_region = 'mad'

[build]
  dockerfile = "Dockerfile"

[env]
  APP_ENV = "production"
  APP_URL = "https://factorialhub.fly.dev"

[http_service]
  internal_port = 8080
  force_https = true
  auto_stop_machines = 'suspend'
  auto_start_machines = true
  min_machines_running = 1

[[vm]]
  memory = '1gb'
  cpu_kind = 'shared'
  cpus = 2

[processes]
  web = "apache2-foreground"
  worker = "php artisan queue:work --sleep=3 --tries=3 --max-time=3600"
  scheduler = "supercronic /etc/crontab"
```

### Docker Configuration

PHP 8.3+ with Apache, including:
- Laravel required extensions
- Composer
- Node.js (for asset building)
- Supercronic (for cron jobs)

### Secrets Management

All sensitive configuration via Fly.io secrets:
- `APP_KEY`
- `DB_PLATFORM_*`
- `DB_TENANT_*`
- `REDIS_*`
- `FACTORIAL_API_KEY` (platform level)

## Consequences

### Positive
- Global edge deployment
- Automatic scaling
- Simple CLI deployment
- Built-in monitoring

### Negative
- Vendor lock-in
- Learning curve for Fly.io specifics
- Potential cold start latency

## Disaster Recovery

1. **Database Backups**: Daily automated backups
2. **Volume Snapshots**: For persistent storage
3. **Multi-Region**: Secondary region for critical tenants

## References
- [Fly.io Laravel Guide](https://fly.io/docs/laravel/)
- [ADR-001: Multi-Tenant Architecture](./001-multi-tenant-architecture.md)
