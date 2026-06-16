# FactorialHub - Product Requirements Document

## Overview

FactorialHub is a multi-tenant integration middleware managed by Konex.

The product must not be implemented as a one-off Odoo × Factorial integration. It must be designed as a reusable platform for multiple Factorial customers, multiple providers, and customer-specific adapters.

The first supported third-party provider is Odoo 17 on Odoo.sh.

The long-term goal is to become a Factorial Marketplace integration partner.

## Phase 1 Business Use Cases

### 1. E-learning enablement

The first customer does not currently use Factorial. Employees will be loaded into Factorial from Odoo so they can access Factorial e-learning functionality.

FactorialHub must provide:

- Employee initial load from Odoo to Factorial.
- Employee incremental sync from Odoo to Factorial.
- Learning analytics API exposed by FactorialHub.
- KPI aggregation from one or more Factorial APIs.

### 2. Project Management

Project management is part of Phase 1.

Source of Truth:

- Factorial

Direction:

- Factorial → Odoo

Entities:

- Projects
- Tasks / subprojects
- Employee assignments
- Time tracking

## Entity Ownership

Every entity and every sync flow must declare a source of truth.

| Domain | Source of Truth | Direction |
|---|---|---|
| Employees | Odoo | Odoo → Factorial |
| Projects | Factorial | Factorial → Odoo |
| Tasks / Subprojects | Factorial | Factorial → Odoo |
| Time Tracking | Factorial | Factorial → Odoo |
| Learning KPIs | Factorial | FactorialHub API consumer reads from FactorialHub |

## Employee Matching

Initial matching key:

- email

However, FactorialHub must store permanent internal mappings:

- tenant_id
- entity_type
- odoo_id
- factorial_id
- email
- last_seen_at
- source_hash
- destination_hash

Email is only the initial matching key. The system must not rely exclusively on email forever because emails can change.

## Non-negotiable requirements

- Multi-tenant from day one.
- API-first design.
- Internal dashboard in the same Laravel repo.
- Every sync run must be auditable.
- Every API call to external providers must be logged safely.
- Secrets must never be logged in plain text.
- All sync operations must be idempotent.
- Initial loads must support dry-run mode.
- Initial loads must be manually triggerable from the backoffice.
- Risky sync operations must trigger circuit breakers.
- API integration flows must be heavily tested.
- Backoffice UI tests are lower priority.
- Customer-specific logic must live in adapters, not in provider code.
- The system must be prepared for future Factorial Marketplace / Integrations Framework support.
