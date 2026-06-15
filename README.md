# Product Inventory API

A REST API for managing products, categories and suppliers, built with Laravel 11.
Reads are public; writes are protected with Sanctum token auth. Product list/detail
responses are cached in Redis, and the OpenAPI docs are generated automatically.

## Stack

- Laravel 11 (PHP 8.4)
- MySQL 8
- Redis (cache)
- Nginx + PHP-FPM, orchestrated with Docker Compose

## Getting started

You'll need Docker Desktop running. The whole thing comes up with a single command:

```bash
cd Q2-solution
make setup
```

`make setup` copies `.env`, builds the containers, installs dependencies, generates the
app key, runs the migrations and seeds some sample data. Once it finishes the API is at
http://localhost:8000.

If you'd rather do it by hand:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

There's a `make help` if you want to see the other shortcuts (`make test`, `make fresh`,
`make shell`, etc.).

The host ports are mapped to 3307 for MySQL and 6380 for Redis so they don't clash with
anything already running locally; the app itself is on 8000.

## Authentication

Register or log in to get a token, then send it as a bearer token on write requests.
The seeder creates a user you can use straight away: `test@example.com` / `password`.

```bash
# get a token
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -d "email=test@example.com&password=password"

# use it
curl -X POST http://localhost:8000/api/products \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d "category_id=1&name=Widget&sku=w-001&price=19.99&stock_quantity=50"
```

## Endpoints

| Method | Path | Auth | Description |
|--------|------|------|-------------|
| POST | `/api/register` | – | Register, returns a token |
| POST | `/api/login` | – | Log in, returns a token |
| POST | `/api/logout` | yes | Revoke the current token |
| GET | `/api/products` | – | List with filtering and pagination |
| GET | `/api/products/{id}` | – | Single product |
| POST | `/api/products` | yes | Create |
| PUT/PATCH | `/api/products/{id}` | yes | Update |
| DELETE | `/api/products/{id}` | yes | Soft delete |
| GET | `/api/categories` | – | List categories |
| GET | `/api/suppliers` | – | List suppliers |

The product list accepts these query parameters:

`category_id`, `price_min`, `price_max`, `in_stock` (0/1), `low_stock` (threshold),
`active` (0/1), `search`, `sort_by` (name|price|stock_quantity|created_at),
`sort_dir` (asc|desc), `per_page`, `page`.

For example:

```
GET /api/products?category_id=1&price_min=10&price_max=100&in_stock=1&sort_by=price
```

## API docs

OpenAPI docs are generated from the code (form requests, resources, type hints) by
Scramble — no annotations to maintain. They live at http://localhost:8000/docs/api,
and protected routes are marked as requiring a bearer token.

## Testing

Tests run against a separate `inventory_testing` MySQL database (created automatically
by Docker) and use `RefreshDatabase` so each test starts clean.

```bash
make test
# or: docker compose exec app php artisan test
```

## A few design notes

- **Prices are `DECIMAL(10,2)`, never floats** — floating point can't represent money
  exactly, which leads to rounding bugs.
- **Caching invalidation is scoped to what actually changed.** Writing a product clears
  the product and category caches (the category list carries a `products_count`), but
  not the supplier cache, since supplier output doesn't depend on products.
- **The product/supplier link is a proper pivot table** (`product_supplier`) following
  Laravel's naming convention, so the many-to-many relationship needs no extra config.
- **Soft deletes** keep deleted products out of normal queries while preserving history.

## Project layout

```
app/
  Http/Controllers/Api   Auth, Product, Category, Supplier controllers
  Http/Requests          Form request validation
  Http/Resources         API response shaping
  Models                 Product, Category, Supplier
database/
  migrations             Schema
  seeders / factories    Sample data
docker/                  Dockerfile, nginx and mysql config
docs/erd.excalidraw      Entity-relationship diagram
tests/Feature            Endpoint tests
```
