# Seeders

## Required Seeders

Create the following seeders:

```text
RoleSeeder
UserSeeder
TenantSeeder
ProviderConnectionSeeder
SyncFlowSeeder
CircuitBreakerSeeder
DemoSyncRunSeeder
```

## Users

Seed:

```text
admin@konex.local
operator@konex.local
viewer@konex.local
```

Default password:

```text
password
```

Use hashed passwords.

## Demo Data

Create enough demo data to make the backoffice useful.

Required:

- 1 tenant
- 2 provider connections
- 4 sync flows
- sample successful sync run
- sample failed sync run
- sample blocked sync run
- sample sync run items
- sample provider API logs
- sample circuit breaker event

## Safety

Seeders must never contain real Factorial or Odoo credentials.

Credentials in seeders must be fake placeholders.
