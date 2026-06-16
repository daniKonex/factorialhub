# FactorialHub

> Multi-tenant integration middleware for Factorial HR and ERP systems

## Overview

FactorialHub is a multi-tenant integration middleware that connects Factorial HR with external business systems (starting with Odoo 17). It is designed to be an official Factorial Marketplace integration partner.

### Key Features

- **Multi-Tenant Architecture**: Database-per-tenant with complete data isolation
- **Provider Abstraction Layer**: Reusable provider implementations with tenant-specific adapters
- **Idempotent Sync Engine**: Fingerprint-based deduplication prevents duplicate operations
- **API-First Architecture**: RESTful API consumed by both external integrations and admin dashboard
- **Audit & Compliance**: Immutable audit trail for all operations
- **Fly.io Deployment**: Containerized deployment with horizontal scaling support

## Architecture

```
┌──────────────────────────────────────────────────────────────┐
│                     Client Layer                              │
├──────────────────────────────────────────────────────────────┤
│  Admin UI  │  REST API  │  Factorial Marketplace (OAuth)    │
└──────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌──────────────────────────────────────────────────────────────┐
│                   FactorialHub Platform                       │
│  ┌─────────────┐  ┌─────────────┐  ┌───────────────────────┐  │
│  │   Sync      │  │   Entity    │  │      Audit          │  │
│  │   Engine    │  │   Mapping   │  │     Engine          │  │
│  └─────────────┘  └─────────────┘  └───────────────────────┘  │
│  ┌─────────────┐  ┌─────────────┐                            │
│  │  Factorial  │  │    Odoo     │  │  Future Providers     │  │
│  │  Provider   │  │  Provider   │  │  (SAP, Business Ctr)  │  │
│  └─────────────┘  └─────────────┘                            │
└──────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌──────────────────────────────────────────────────────────────┐
│                         Data Layer                            │
│  Platform DB (tenants, users) │  Tenant DBs (mappings, logs) │
└──────────────────────────────────────────────────────────────┘
```

## Project Structure

```
├── app/
│   ├── Console/            # Artisan commands
│   ├── Contracts/          # Interfaces (Provider, Sync, Audit)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/        # REST API controllers
│   │   │   └── Admin/      # Admin dashboard controllers
│   │   ├── Middleware/     # Tenant resolution middleware
│   │   └── Resources/      # API resources
│   ├── Models/
│   │   ├── Platform/       # Tenant, User, ProviderConfig
│   │   └── Tenant/         # EntityMapping, SyncJob, SyncLog, AuditLog
│   ├── Providers/
│   │   └── Core/           # FactorialProvider, OdooProvider
│   ├── Services/
│   │   ├── Audit/          # AuditService
│   │   ├── Sync/           # SyncEngine, IdempotencyService, MappingEngine
│   │   └── Tenant/         # TenantContext
│   └── Jobs/               # Queue jobs
├── config/
│   ├── tenancy.php         # Multi-tenant configuration
│   └── sync.php            # Sync engine configuration
├── database/
│   ├── migrations/
│   │   ├── platform/       # Platform database migrations
│   │   └── tenant/         # Tenant database migrations
├── docs/
│   ├── adr/                # Architecture Decision Records
│   └── architecture/       # System documentation
├── routes/
│   ├── api.php             # REST API routes
│   ├── admin.php           # Admin dashboard routes
│   └── web.php             # Web routes
├── docker/
│   └── apache.conf         # Apache configuration for Fly.io
├── Dockerfile              # Production container
└── fly.toml                # Fly.io deployment config
```

## Quick Start

### Prerequisites

- PHP 8.3+
- MySQL 8.0+
- Composer
- Redis (for cache/queue)

### Installation

```bash
# Clone the repository
git clone <repository-url> factorialhub
cd factorialhub

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database connections in .env
DB_HOST=127.0.0.1
DB_DATABASE=factorialhub_platform
DB_USERNAME=root
DB_PASSWORD=your_password

# Run platform migrations
php artisan migrate --database=platform --path=database/migrations/platform

# Create first tenant
php artisan tinker
>>> \App\Models\Platform\Tenant::create(['name' => 'Acme Corp', 'slug' => 'acme', 'database_name' => 'factorialhub_tenant_1']);

# Serve the application
php artisan serve
```

## API Endpoints

### Health Check
```
GET /api/health
```

### Tenants (Admin Only)
```
GET    /api/admin/tenants
POST   /api/admin/tenants
GET    /api/admin/tenants/{id}
PUT    /api/admin/tenants/{id}
DELETE /api/admin/tenants/{id}
POST   /api/admin/tenants/{id}/regenerate-api-key
```

### Providers (Tenant-Scoped)
```
GET    /api/providers
POST   /api/providers
GET    /api/providers/types
GET    /api/providers/{id}
PUT    /api/providers/{id}
DELETE /api/providers/{id}
POST   /api/providers/{id}/test
```

### Entity Mappings
```
GET    /api/mappings
POST   /api/mappings
GET    /api/mappings/transformers
GET    /api/mappings/{id}
PUT    /api/mappings/{id}
DELETE /api/mappings/{id}
POST   /api/mappings/{id}/activate
POST   /api/mappings/{id}/archive
POST   /api/mappings/{id}/preview
```

### Sync Operations
```
GET    /api/sync/jobs
GET    /api/sync/jobs/{id}
POST   /api/sync/trigger
GET    /api/sync/jobs/{id}/logs
POST   /api/sync/jobs/{id}/cancel
```

### Audit Logs
```
GET /api/audit/logs
GET /api/audit/logs/{id}
GET /api/audit/entity/{entityType}/{entityId}
GET /api/audit/event-types
GET /api/audit/export
```

## Deployment

### Fly.io

```bash
# Install Fly.io CLI
brew install flyctl

# Login
flyctl auth login

# Create app
flyctl apps create factorialhub

# Set secrets
flyctl secrets set APP_KEY=$(php artisan key:generate --show)
flyctl secrets set DB_PLATFORM_HOST=your-db-host
flyctl secrets set DB_PLATFORM_PASSWORD=your-db-password

# Deploy
flyctl deploy
```

## Documentation

- [Architecture Decision Records](./docs/adr/)
- [System Architecture](./docs/architecture/system-overview.md)

## License

Proprietary - Konex Systems
