# Integration Onboarding Guide

## Purpose

This document explains how to register a customer integration once Factorial and Odoo credentials are available.

## Important Security Rule

Never paste real credentials into markdown files, code, seeders, tests, GitHub issues, or commit history.

Credentials must be entered through:

- Local `.env` for local development
- Admin backoffice encrypted provider connection form
- Fly.io secrets for production environment variables
- GitHub secrets for CI/CD tokens only

## Step 1 - Create Tenant

In backoffice:

```text
/admin/tenants/create
```

Required fields:

- Tenant name
- Slug
- Status
- Adapter key

Example:

```text
Name: Customer 001
Slug: customer-001
Adapter: default
```

## Step 2 - Create Factorial Provider Connection

In backoffice:

```text
/admin/tenants/{tenant}/providers/create
```

Provider type:

```text
factorial
```

Required fields:

- Base URL
- API token / OAuth credentials depending on Factorial auth method
- Environment: test / production

Actions:

- Save encrypted credentials
- Click "Test connection"
- Store connection test result

## Step 3 - Create Odoo Provider Connection

Provider type:

```text
odoo
```

Expected Odoo version:

```text
Odoo.sh v17
```

Required fields will depend on the chosen Odoo API method.

Likely fields:

- Base URL
- Database name
- Username
- API key or password
- Authentication method

Actions:

- Save encrypted credentials
- Click "Test connection"
- Store connection test result

## Step 4 - Configure Sync Flows

Create or enable:

```text
Employees Odoo → Factorial
Projects Factorial → Odoo
Tasks Factorial → Odoo
Time Tracking Factorial → Odoo
```

For each flow define:

- Source provider
- Destination provider
- Source of truth
- Direction
- Mode: manual first, scheduled later
- Enabled/disabled

## Step 5 - Configure Circuit Breakers

Minimum rules:

- Max error rate
- Max records changed
- Max records disabled
- Critical field change requires approval
- Max consecutive provider failures

## Step 6 - Dry Run

Run dry-run first.

Required checks:

- Employees matched by email
- No duplicate employees
- Required fields present
- Payloads valid
- No risky mass disable
- No unexpected large updates

## Step 7 - Execute Initial Load

Only after dry-run is reviewed.

The initial load must create a sync_run and sync_run_items.

All external API calls must be logged with redacted payloads.

## Step 8 - Enable Scheduled Sync

Only enable scheduled sync after initial load succeeds.

## Step 9 - Monitor

Use dashboard:

- Sync runs
- Failed items
- Provider API logs
- Circuit breaker events
