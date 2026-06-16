# FactorialHub System Architecture

## Overview

FactorialHub is a multi-tenant integration middleware that connects Factorial HR with external business systems (starting with Odoo). It is designed to be an official Factorial Marketplace integration partner.

## High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                         Client Layer                                  │
├─────────────────────────────────────────────────────────────────────┤
│  ┌───────────────┐  ┌───────────────┐  ┌───────────────────────┐  │
│  │   Admin UI    │  │   REST API    │  │  Factorial Marketplace │  │
│  │   (Metronic)  │  │   (Public)    │  │       (OAuth)          │  │
│  └───────────────┘  └───────────────┘  └───────────────────────┘  │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                      FactorialHub Platform                            │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │                    API Gateway Layer                          │  │
│  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │  │
│  │  │  Tenant     │  │   Rate      │  │     Auth/Authz        │  │  │
│  │  │  Resolver   │  │  Limiter    │  │    (JWT/OAuth)        │  │  │
│  │  └─────────────┘  └─────────────┘  └─────────────────────┘  │  │
│  └──────────────────────────────────────────────────────────────┘  │
│                                                                     │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │                   Application Layer                           │  │
│  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │  │
│  │  │    Sync     │  │   Entity    │  │      Audit            │  │  │
│  │  │   Engine    │  │   Mapping   │  │     Engine            │  │  │
│  │  └─────────────┘  └─────────────┘  └─────────────────────┘  │  │
│  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │  │
│  │  │  Provider   │  │    Job      │  │    Circuit          │  │  │
│  │  │   Layer     │  │   Queue     │  │    Breaker          │  │  │
│  │  └─────────────┘  └─────────────┘  └─────────────────────┘  │  │
│  └──────────────────────────────────────────────────────────────┘  │
│                                                                     │
│  ┌──────────────────────────────────────────────────────────────┐  │
│  │                    Provider Implementations                     │  │
│  │  ┌─────────────────┐  ┌─────────────────┐  ┌───────────────┐  │  │
│  │  │  Factorial      │  │      Odoo       │  │  Future: SAP  │  │  │
│  │  │  Provider       │  │   Provider      │  │   Business    │  │  │
│  │  │                 │  │                 │  │   Central     │  │  │
│  │  └─────────────────┘  └─────────────────┘  └───────────────┘  │  │
│  └──────────────────────────────────────────────────────────────┘  │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                         Data Layer                                    │
├─────────────────────────────────────────────────────────────────────┤
│  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────────┐ │
│  │  Platform DB    │  │  Tenant DBs     │  │       Cache         │ │
│  │  (MySQL)        │  │  (MySQL)        │  │      (Redis)        │ │
│  └─────────────────┘  └─────────────────┘  └─────────────────────┘ │
└─────────────────────────────────────────────────────────────────────┘
```

## Core Components

### 1. Multi-Tenant Architecture

**Platform Database** (`factorialhub_platform`):
- `tenants`: Tenant registry
- `users`: Admin users
- `provider_configs`: Global provider settings
- `system_settings`: Platform configuration

**Tenant Database** (`factorialhub_tenant_{id}`):
- `entity_mappings`: Field-level mappings
- `sync_jobs`: Sync execution history
- `sync_logs`: Detailed operation logs
- `audit_logs`: Immutable audit trail
- `circuit_breakers`: Provider health status

### 2. Provider Abstraction Layer

**Contracts** (`app/Contracts/Provider/`):
- `ProviderInterface`: Base provider contract
- `SyncableInterface`: Sync operation contract
- `AuthenticatableInterface`: Authentication contract

**Core Providers** (`app/Providers/Core/`):
- `FactorialProvider`: Factorial API client
- `OdooProvider`: Odoo XML-RPC/JSON-RPC client

**Tenant Adapters** (`app/Providers/Adapters/{Tenant}/`):
- `FactorialAdapter`: Tenant-specific Factorial logic
- `OdooAdapter`: Tenant-specific Odoo logic

### 3. Sync Engine

**Components**:
- `SyncEngine`: Orchestrates sync operations
- `SyncStrategy`: Defines sync patterns (pull, push, bidirectional)
- `IdempotencyService`: Fingerprint-based deduplication
- `Queue Jobs`: Async processing

**Sync Lifecycle**:
1. **Schedule**: Cron-triggered or API-triggered
2. **Fetch**: Retrieve from source system
3. **Transform**: Apply entity mappings
4. **Validate**: Check data integrity
5. **Push**: Send to target system
6. **Audit**: Log operation details

### 4. Entity Mapping System

**Mapping Types**:
- Field-level mappings with transformers
- Matching keys for entity resolution
- Directional sync configuration

**Transformers**:
- `DirectTransformer`: 1:1 mapping
- `ConcatTransformer`: Combine fields
- `FormatTransformer`: Date/number formatting
- `LookupTransformer`: Value translation
- `CustomTransformer`: Adapter-specific logic

### 5. Audit and Logging

**Audit Trail** (`audit_logs` table):
- Immutable event log
- All CRUD operations
- Sync operation history
- Authentication events

**Application Logs**:
- Structured logging with PSR-3
- Log levels: debug, info, warning, error
- Correlation IDs for request tracing

## API Architecture

### Authentication
- **API Keys**: Server-to-server
- **JWT**: User sessions
- **OAuth 2.0**: Marketplace integration (Phase 2)

### Endpoints

**Tenant Management**:
- `GET /api/v1/tenants`
- `POST /api/v1/tenants`
- `GET /api/v1/tenants/{id}`
- `PUT /api/v1/tenants/{id}`

**Provider Configuration**:
- `GET /api/v1/providers`
- `POST /api/v1/providers/configure`
- `GET /api/v1/providers/{id}/status`

**Entity Mappings**:
- `GET /api/v1/mappings`
- `POST /api/v1/mappings`
- `PUT /api/v1/mappings/{id}`

**Sync Operations**:
- `POST /api/v1/sync/trigger`
- `GET /api/v1/sync/jobs`
- `GET /api/v1/sync/jobs/{id}`

**Audit**:
- `GET /api/v1/audit/logs`
- `GET /api/v1/audit/entity/{type}/{id}`

## Data Flow Examples

### Employee Sync (Odoo → Factorial)

```
Odoo ──fetch──► Provider Layer ──transform──► Mapping Engine ──push──► Factorial
                  │                               │
                  ▼                               ▼
            Sync Job Queue                  Audit Logger
```

1. Sync job scheduled
2. OdooProvider fetches employees
3. MappingEngine applies field mappings
4. IdempotencyService checks fingerprints
5. FactorialProvider creates/updates employees
6. AuditLogger records operation

### Project Sync (Factorial → Odoo)

```
Factorial ──fetch──► Provider Layer ──transform──► Mapping Engine ──push──► Odoo
```

## Technology Stack

- **Framework**: Laravel 11.x
- **Database**: MySQL 8.0
- **Cache/Queue**: Redis
- **Frontend**: Metronic Admin Theme
- **Deployment**: Fly.io
- **Queue Workers**: Laravel Horizon (optional)

## Security

1. **Data Isolation**: Database-per-tenant
2. **Encryption**: At-rest (DB) and in-transit (TLS)
3. **Secrets**: Fly.io secrets management
4. **Audit**: Immutable audit trail
5. **Rate Limiting**: Per-tenant quotas

## Scalability

1. **Horizontal**: Multiple queue workers
2. **Database**: Read replicas for queries
3. **Caching**: Redis for mapping cache
4. **Queue**: Priority queues for critical syncs

## References

- [ADR-001: Multi-Tenant Architecture](../adr/001-multi-tenant-architecture.md)
- [ADR-002: Provider Abstraction Layer](../adr/002-provider-abstraction.md)
- [ADR-003: Sync Engine Architecture](../adr/003-sync-engine.md)
- [ADR-006: API-First Architecture](../adr/006-api-first-architecture.md)
