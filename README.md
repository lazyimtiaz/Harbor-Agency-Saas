# Harbor

Harbor is a multi-tenant agency workspace for clients, projects, invoices, and subscriptions.

A team is an agency organization. Every client, project, task, and invoice belongs to one team. Route bindings and policies reject records from any other team.

## Roles

- Agency owner (`owner`): billing, members, clients, projects, invoices
- Project manager (`admin`): clients, projects, tasks, invoices
- Employee (`member`): assigned projects and tasks
- Client (`client`): portal progress, deliverable approval, invoice download

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Demo logins use password `password`:

- `owner@harbor.test`
- `manager@harbor.test`
- `employee@harbor.test`
- `client@harbor.test`
- `other@harbor.test` belongs to a second agency

PostgreSQL is the application database. Redis backs queues, cache, and Reverb. On Windows, run `php artisan queue:work` because Horizon needs `pcntl`. Docker Compose runs Nginx, PHP-FPM, Horizon, Reverb, PostgreSQL, and Redis.

Stripe keys are optional. Without them, owners can change plans locally and the billing page says checkout needs keys. Webhook tests sign fixture payloads with `STRIPE_WEBHOOK_SECRET`.

## API

`POST /api/v1/tokens` issues a Sanctum token. Agency routes live under `/api/v1/{team}/...` and require that token. Invoice creation and payment recording require an `Idempotency-Key` header. The OpenAPI document is `public/openapi.yaml`.

## Tests

```bash
php artisan test
vendor/bin/phpstan analyse
```
