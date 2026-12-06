# BoujeeBox — Fashion & Lifestyle Storefront

BoujeeBox began as a single-page fashion, beauty, lifestyle, and accessories storefront. The original UI is retained and now has an initial PHP/MySQL backend for product catalogue data and order requests.

> **Status: storefront + order-request backend foundation.** The cart UI is browser-side, while checkout submissions are validated and priced against the MySQL product catalogue. Orders are stored as **pending requests**. There is no payment gateway, customer account system, email confirmation, or staff order-management dashboard.

## Technology

### Frontend
- HTML5, CSS3, JavaScript
- Tailwind CSS via CDN
- Font Awesome and Google Fonts

### Backend
- PHP 8.1+
- MySQL 8+
- MySQLi with prepared statements
- Session-based CSRF token

## Implemented

- Existing responsive storefront, collections, product cards, and cart sidebar
- Product catalogue API backed by MySQL
- CSRF token endpoint for checkout sessions
- Checkout modal integrated with the cart
- Server-side validation of customer details and cart quantities
- Server-side product/price lookup; browser-submitted prices are not trusted
- Transactional order and order-item persistence
- Inventory locking and stock decrement within the transaction
- Pending order status; no payment is taken
- Database schema and synthetic product seed data
- PHP syntax validation workflow

## Repository structure

```text
shoppingweb.html       Existing storefront and cart UI
config/database.php    Environment-based MySQL connection
api/
  csrf.php             Checkout CSRF token
  products.php         Active product catalogue
  checkout.php         Validated transactional order request
database/schema.sql    Tables and sample product inventory
```

## Local setup

1. Install XAMPP with PHP 8.1+ and MySQL 8+.
2. Place the repository inside XAMPP's `htdocs` directory.
3. Start Apache and MySQL.
4. Import `database/schema.sql` using phpMyAdmin.
5. Configure the environment variables below for the Apache/PHP process.
6. Open `http://localhost/BoujeeBox/shoppingweb.html`.

### Database environment

| Variable | Local development default |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `boujeebox` |
| `DB_USER` | `root` |
| `DB_PASSWORD` | empty on a standard local XAMPP setup |

Do not commit real credentials. Configure them in your local server environment.

## API endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `api/products.php` | Return active catalogue products |
| GET | `api/csrf.php` | Create/read a session checkout token |
| POST | `api/checkout.php` | Validate cart and create a pending order |

### Checkout request

The browser submits customer name, email, product IDs, and quantities. The server reloads each product's current price from MySQL, checks inventory, calculates the total in integer cents, and writes the order plus order items in one transaction.

The checkout response confirms only that an order request was recorded. It does not represent a paid or confirmed purchase.

## Security and operational boundaries

- SQL writes and product lookups use prepared statements.
- Checkout uses a session-bound CSRF token.
- Server-side validation enforces quantity and field limits.
- Product prices are derived from the database, not trusted from the browser.
- Inventory is locked and decremented transactionally.
- This is a learning/demo application. It has no payment processing, authentication, customer order history, admin authorization, production-grade rate limiting, or privacy/retention workflow.
- Do not enter real payment information or deploy publicly before a security review.

## Roadmap

1. **Current:** MySQL product catalogue, cart checkout request, transactional inventory updates.
2. Add product/category management and a staff order dashboard with authentication.
3. Add customer accounts, order history, and email notifications.
4. Add automated PHP/MySQL integration tests and browser end-to-end tests.
5. Integrate a payment provider only in sandbox mode, with verified webhook handling and order-state reconciliation.

**Project status:** Frontend storefront with an initial PHP/MySQL order-request backend; not a production e-commerce platform.
