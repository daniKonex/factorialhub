# ADR-005: Audit and Logging System

## Status
Accepted

## Context
FactorialHub requires comprehensive audit trails for compliance, debugging, and operational transparency. Every entity change and sync operation must be traceable to a user or system process.

## Decision
We will implement a **Dual-Layer Logging System**:

1. **Application Logs**: Structured logging for debugging
2. **Audit Trail**: Immutable event log for compliance

### Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    Audit Event Sources                    │
├─────────────────────────────────────────────────────────┤
│  API Requests  │  Sync Operations  │  Admin Actions       │
│  Data Changes  │  Auth Events      │  System Events       │
└─────────────────────────────────────────────────────────┘
                            │
              ┌─────────────┼─────────────┐
              ▼             ▼             ▼
    ┌─────────────────┐ ┌─────────┐ ┌──────────────┐
    │  AuditLogger    │ │ AppLog  │ │ ErrorTracker │
    │  (Immutable)    │ │ (Debug) │ │ (Alerts)     │
    └─────────────────┘ └─────────┘ └──────────────┘
```

### Audit Event Schema

```php
{
    "id": "uuid",
    "tenant_id": "uuid",
    "event_type": "entity_created|entity_updated|entity_deleted|sync_started|sync_completed|auth_login|auth_logout",
    "entity_type": "employee|project|task|sync_job",
    "entity_id": "string",
    "actor_type": "user|system|api_key|sync_job",
    "actor_id": "string",
    "action": "create|update|delete|sync|login|logout",
    "payload": {
        "before": {},
        "after": {},
        "metadata": {}
    },
    "ip_address": "192.168.1.1",
    "user_agent": "Mozilla/5.0...",
    "timestamp": "2024-01-15T10:30:00Z",
    "correlation_id": "uuid"
}
```

### Traceability Requirements

Every entity must store:

1. `created_by`: User/system that created the entity
2. `updated_by`: Last user/system to modify
3. `created_at`: Timestamp
4. `updated_at`: Timestamp
5. `version`: Optimistic locking version

### Immutable Audit Log

- Audit records are **append-only**
- No updates or deletes permitted
- Retention policy: 7 years (configurable)
- Archive to cold storage after 90 days

## Consequences

### Positive
- Complete audit trail for compliance
- Forensic analysis capability
- Data lineage tracking
- Security incident investigation

### Negative
- Database storage overhead
- Write amplification
- Query performance impact on large datasets

## Implementation

1. **AuditObserver**: Eloquent model observer for automatic event capture
2. **AuditMiddleware**: API request auditing
3. **SyncAuditLogger**: Sync operation auditing
4. **AuditQueryService**: Read-optimized audit queries

## Retention and Archival

| Data Type | Hot Storage | Cold Storage | Retention |
|-----------|-------------|--------------|-----------|
| Audit Events | 90 days | S3/Glacier | 7 years |
| Application Logs | 30 days | Log aggregator | 1 year |
| Sync Logs | 90 days | S3 | 2 years |

## References
- [ADR-001: Multi-Tenant Architecture](./001-multi-tenant-architecture.md)
- [ADR-003: Sync Engine Architecture](./003-sync-engine.md)
