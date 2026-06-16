# ADR-003: Sync Engine Architecture

## Status
Accepted

## Context
FactorialHub must synchronize data bidirectionally between Factorial and external systems (starting with Odoo). Sync operations must be idempotent, traceable, and resilient to failures.

## Decision
We will implement a **Queue-Based Sync Engine** using Laravel's queue system with the following components:

### Core Components

1. **SyncJob Model**: Tracks sync execution
2. **SyncLog Model**: Detailed operation logging
3. **SyncEngine Service**: Orchestrates sync operations
4. **SyncStrategy Interface**: Defines sync patterns
5. **IdempotencyService**: Ensures idempotent operations

### Sync Patterns

```php
interface SyncStrategyInterface
{
    public function pull(SourceProvider $source, array $options): array;
    public function push(TargetProvider $target, array $entities): array;
    public function bidirectional(
        SourceProvider $source, 
        TargetProvider $target, 
        array $options
    ): SyncResult;
}
```

### Idempotency Mechanism

Every sync operation generates a deterministic fingerprint:

```php
$fingerprint = hash('sha256', json_encode([
    'source_id' => $sourceEntity->getId(),
    'source_type' => get_class($sourceEntity),
    'target_type' => $targetType,
    'mapping_hash' => $this->getMappingHash(),
    'content_hash' => $this->calculateContentHash($sourceEntity),
]));
```

### Queue Architecture

1. **SyncJobQueued**: Initiates sync process
2. **FetchEntitiesJob**: Retrieves entities from source
3. **TransformEntityJob**: Maps and transforms entities
4. **PushEntityJob**: Pushes to target system
5. **AuditLogJob**: Records operation details

## Consequences

### Positive
- Asynchronous processing prevents timeouts
- Automatic retry with exponential backoff
- Detailed audit trail for compliance
- Horizontal scalability via queue workers

### Negative
- Eventual consistency model
- Queue infrastructure required
- Debugging complexity increases

## Resilience Patterns

1. **Circuit Breaker**: Temporarily disable failing providers
2. **Retry with Backoff**: Exponential backoff for transient failures
3. **Dead Letter Queue**: Store permanently failed operations
4. **Graceful Degradation**: Continue sync for non-critical errors

## Idempotency Guarantees

1. Same source entity + same mapping = same fingerprint
2. Duplicate fingerprints are skipped with "already_processed" status
3. Content hash detects actual changes vs. metadata-only changes
4. Conflicts are logged with `conflict_detected` status

## References
- [ADR-002: Provider Abstraction Layer](./002-provider-abstraction.md)
- [ADR-005: Audit and Logging System](./005-audit-logging.md)
