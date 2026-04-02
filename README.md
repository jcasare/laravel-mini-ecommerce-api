# Mini Payment & Order API

A RESTful API for a simple digital product ordering and payment system built with Laravel 13 and Sanctum.

## Requirements

- PHP 8.3+
- Composer 2.x
- MySQL 8.x

## Setup

```bash
# 1. Clone the repository
git clone https://github.com/jcasare/laravel-mini-ecommerce-api.git
cd laravel-mini-ecommerce-api

# 2. Install dependencies
composer install

# 3. Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# 4. Configure your database in .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=mini_payment_api
# DB_USERNAME=root
# DB_PASSWORD=

# 5. Run migrations and seed sample products
php artisan migrate --seed

# 6. Install Sanctum API scaffolding (if not already installed)
php artisan install:api

# 7. Start the development server
php artisan serve
```

The API will be available at `http://localhost:8000/api`.

## Authentication

All protected endpoints require the header:

```
Authorization: Bearer <token>
```

Tokens are returned by the register and login endpoints.

## API Endpoints

### Auth

| Method | URI              | Description       | Auth |
|--------|------------------|-------------------|------|
| POST   | `/api/register`  | Register new user | No   |
| POST   | `/api/login`     | Login             | No   |
| POST   | `/api/logout`    | Logout            | Yes  |

### Products

| Method | URI                      | Description       | Auth |
|--------|--------------------------|-------------------|------|
| GET    | `/api/products`          | List all products | No   |
| GET    | `/api/products/{id}`     | View product      | No   |

### Orders

| Method | URI                    | Description        | Auth |
|--------|------------------------|--------------------|------|
| POST   | `/api/orders`          | Create an order    | Yes  |
| GET    | `/api/orders`          | List user's orders | Yes  |
| GET    | `/api/orders/{id}`     | View single order  | Yes  |

### Payments

| Method | URI                      | Description     | Auth |
|--------|--------------------------|-----------------|------|
| POST   | `/api/payments`          | Pay for order   | Yes  |
| GET    | `/api/payments/{id}`     | View payment    | Yes  |

## Example Requests

### Register

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### Login

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### Create Order

```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "products": [
      {"product_id": 1, "quantity": 2},
      {"product_id": 3, "quantity": 1}
    ]
  }'
```

### Pay for Order

```bash
curl -X POST http://localhost:8000/api/payments \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "order_id": 1,
    "amount": 105.97
  }'
```

## Testing with Postman

### Setup

1. Start the server: `php artisan serve`
2. All endpoints use `http://localhost:8000/api/...` — **don't forget the `/api` prefix**

### Global Headers

Set these on **every request**:

| Header         | Value              |
|----------------|--------------------|
| `Accept`       | `application/json` |
| `Content-Type` | `application/json` |

For authenticated requests, go to the **Authorization** tab, select **Bearer Token**, and paste the token you got from register or login.

### Test Flow

#### 1. Register — `POST http://localhost:8000/api/register`

Body (raw JSON):
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```
Expected: **201** — Copy the `token` from the response for authenticated requests.

#### 2. Login — `POST http://localhost:8000/api/login`

Body:
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```
Expected: **200** — Returns a new token.

#### 3. List Products — `GET http://localhost:8000/api/products`

No auth required. No body.

Expected: **200** — 10 seeded products with pagination.

#### 4. View Single Product — `GET http://localhost:8000/api/products/1`

No auth required.

Expected: **200** — Wireless Mouse, price 29.99.

#### 5. Create Order — `POST http://localhost:8000/api/orders`

Auth: Bearer Token

Body:
```json
{
    "products": [
        {"product_id": 1, "quantity": 2},
        {"product_id": 3, "quantity": 1}
    ]
}
```
Expected: **201** — total_amount = 105.97, status = pending. Note the `id` for next steps.

#### 6. List User Orders — `GET http://localhost:8000/api/orders`

Auth: Bearer Token

Expected: **200** — Your orders with nested products.

#### 7. View Single Order — `GET http://localhost:8000/api/orders/1`

Auth: Bearer Token

Expected: **200** — Order with products and payments.

#### 8. Pay for Order — `POST http://localhost:8000/api/payments`

Auth: Bearer Token

Body:
```json
{
    "order_id": 1,
    "amount": 105.97
}
```
Expected: **201** — status = success, reference = PAY-XXXXXXXXXXXXXXXX.

#### 9. Verify Order is Paid — `GET http://localhost:8000/api/orders/1`

Auth: Bearer Token

Expected: **200** — status = paid, payment nested in response.

#### 10. Duplicate Payment (should fail) — `POST http://localhost:8000/api/payments`

Auth: Bearer Token. Same body as step 8.

Expected: **422** — "Order is not in a payable state."

#### 11. Wrong Payment Amount

First create a new order (repeat step 5), then:

`POST http://localhost:8000/api/payments`

Auth: Bearer Token

Body:
```json
{
    "order_id": 2,
    "amount": 50.00
}
```
Expected: **422** — "Payment amount must match the order total."

#### 12. Insufficient Stock — `POST http://localhost:8000/api/orders`

Auth: Bearer Token

Body:
```json
{
    "products": [
        {"product_id": 7, "quantity": 999}
    ]
}
```
Expected: **422** — "Insufficient stock for product: External SSD 1TB."

#### 13. Unauthenticated Access — `GET http://localhost:8000/api/orders`

Remove the Bearer Token.

Expected: **401** — "Unauthenticated."

#### 14. Non-existent Route — `GET http://localhost:8000/api/nonexistent`

Expected: **404** — "The requested resource was not found."

#### 15. Logout — `POST http://localhost:8000/api/logout`

Auth: Bearer Token

Expected: **200** — "Logged out successfully." Token is now revoked; further requests with it return 401.

## Design Decisions & Assumptions

- **MySQL** is used as the database for production-grade enum support and proper row locking.
- **`unit_price`** is stored in the order-product pivot table to snapshot the price at order time — if a product's price changes later, existing orders are unaffected.
- **Stock is decremented** at order creation time using `lockForUpdate()` to prevent overselling under concurrent requests.
- **Payment reference** is auto-generated server-side (`PAY-XXXXXXXXXXXXXXXX`) for security — clients cannot set it.
- **Payment simulation** always succeeds. In production, this would integrate with a real payment gateway.
- **Duplicate payments** are prevented — once an order has a successful payment, further payment attempts are rejected.
- **Authorization** is enforced at the controller level — users can only view/pay for their own orders.
