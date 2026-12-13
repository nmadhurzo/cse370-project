# Organic Store: Organic Food E-commerce for Bangladesh

[![tests](https://github.com/nmadhurzo/cse370-project/actions/workflows/tests.yml/badge.svg)](https://github.com/nmadhurzo/cse370-project/actions/workflows/tests.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)

A full-stack online shop for organic food in Bangladesh, built with Laravel for the **CSE370** course project.
Customers browse farm products, fill a cart, check out with Cash on Delivery or (simulated) bKash/Nagad, and track their orders.
Shop staff manage orders, products, stock and customers from an admin panel with sales analytics.

> "Organic Store" is a placeholder name. Prices are in Bangladeshi Taka (৳).
> bKash and Nagad payments are **simulated**: no real money moves and no real payment service is contacted.

![Home page](docs/screenshots/home.jpg)

## Screenshots

| Catalogue | Product page |
|---|---|
| ![Catalogue](docs/screenshots/products.jpg) | ![Product page](docs/screenshots/product.jpg) |
| **Cart with the bill** | **Order page** |
| ![Cart](docs/screenshots/cart.jpg) | ![Order page](docs/screenshots/order.jpg) |
| **Admin dashboard** | **Admin order view** |
| ![Admin dashboard](docs/screenshots/admin-dashboard.jpg) | ![Admin order view](docs/screenshots/admin-order.jpg) |

<p align="center"><img src="docs/screenshots/mobile.jpg" alt="Store on a phone" width="260"></p>

## Features

### For customers
- **Accounts:** sign up, log in, edit profile, change password.
- **Catalogue:** 7 categories and 29 products with photos, search, price and stock filters, and sorting.
- **Cart without page reloads:** quantities are capped at the stock available.
- **Bill:** a clear breakdown of subtotal, VAT, delivery charge and total in the cart and at checkout.
- **Delivery to all 64 districts:** the charge depends on the zone (Inside Dhaka ৳60, Dhaka suburbs ৳100, Outside Dhaka ৳130).
- **Checkout:** saved addresses, Cash on Delivery, or simulated bKash/Nagad with a retry or switch-to-COD option.
- **Orders:** an order list with tabs and an order page with a status timeline.
  - Customers can cancel while an order is Pending or Confirmed, giving a reason. The stock goes back on sale and a paid online payment is marked refunded.
- **PDF invoices:** numbered `INV-YYYY-NNNNNN`, restarting each year.
- **Auto-cancel:** unpaid bKash/Nagad orders are cancelled after 24 hours and their stock is released. The pay-by time is shown to the customer.

### For admins (`/admin`)
- **Dashboard:**
  - Sales, orders, average order and new customers for 7, 30 or 90 days, compared with the previous period.
  - A daily sales chart, the split by payment method, top products, low-stock alerts and recent orders.
- **Orders:**
  - Search and filter orders.
  - Move them one step at a time: Pending → Confirmed → Processing → Shipped → Delivered. Every change is recorded in the order's history.
  - Online orders can't be confirmed until paid. Delivering a COD order marks the cash as collected.
- **Products:** add and edit products with photo upload, hide or show them in the store, and feature them on the home page. Products that were ever ordered can't be deleted.
- **Stock:** restocks and corrections, each with a reason. Every change goes into a stock history, and stock can never go below zero.
- **Customers:** a searchable list with spend and order counts, and a page for each customer with their addresses and orders.
- **VAT rates:** a VAT % per category, added on top of prices. Placed orders keep the rate they were charged.

### Under the hood
- **Locking:** stock, orders, payments and invoices are updated inside database transactions with row locks. Two people can't buy the last unit, and an order can't be both paid and cancelled.
- **Order records:** orders keep their own copies of prices, VAT, addresses and product names, so later edits don't change past orders.
- **Timezone:** all times are Bangladesh time (`Asia/Dhaka`).

## Tech stack

| Part | Used |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Database | MySQL 8 |
| Frontend | Blade templates, Bootstrap 5.3 and Bootstrap Icons (from a CDN, no build step), a little plain JavaScript |
| PDF | barryvdh/laravel-dompdf |
| Tests | PHPUnit (220+ feature tests), run on every push with GitHub Actions |

## Getting started

### Requirements
- PHP 8.3 or newer, with the `pdo_mysql`, `gd` and `mbstring` extensions
- Composer
- MySQL 8

### Setup

1. Clone the project and install the PHP packages:
   ```bash
   git clone https://github.com/nmadhurzo/cse370-project.git
   cd cse370-project
   composer install
   ```
2. Create the environment file and an app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Create two MySQL databases, one for the app and one for the tests:
   ```sql
   CREATE DATABASE organic_ecommerce;
   CREATE DATABASE organic_ecommerce_test;
   ```
   Then set `DB_USERNAME` and `DB_PASSWORD` in `.env` to a MySQL user that can use both.
4. Create the tables and fill them with sample data, then link the photo folder:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   The seed data includes:
   - all 64 districts with their delivery zones
   - the products, with their photos
   - one admin and sample customers
   - over 100 sample orders spread over the last 90 days, so the dashboard has data
5. Start the site:
   ```bash
   php artisan serve
   ```
   Then open http://localhost:8000.

To let unpaid bKash/Nagad orders cancel themselves automatically, keep Laravel's scheduler running in a second terminal:
```bash
php artisan schedule:work
```
You can also run the check by hand with `php artisan orders:cancel-unpaid`.

### Demo accounts

These exist only in your local database after seeding:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| Customer | `customer@example.com` | `password` |

You can also sign up as a new customer from the site.

### Running the tests

```bash
php artisan test
```
The tests use the `organic_ecommerce_test` database (set in `phpunit.xml`) and reset it on every run, so your normal data is never touched.

## Configuration notes

- **VAT:** every category starts at 0%. Set the real rates under **Admin → VAT rates** after checking them with the National Board of Revenue or an accountant.
- **Payment time limit:** set `UNPAID_ONLINE_ORDER_HOURS` in `.env` (default 24).
- **Delivery charges:** each zone's charge comes from the seed data in `database/seeders/DeliveryZoneSeeder.php`.
- **Before going live:** set `APP_ENV=production` and `APP_DEBUG=false`, and connect real bKash/Nagad payment gateways in place of the simulation.

## Project structure (main parts)

```
app/Actions/           Business steps: PlaceOrder, CancelOrder, CompleteSimulatedPayment,
                       UpdateOrderStatus, AdjustStock, IssueInvoice
app/Http/Controllers/  Store pages, plus Admin/ for the admin panel
app/Models/            Product, Category, Cart, Order, Payment, Invoice, StockMovement, ...
app/Enums/             Order status, payment method and status, stock movement type
database/seeders/      Sample data, plus photos/ (the product photos)
resources/views/       Blade templates (store, checkout, orders, admin, PDF invoice)
public/css/store.css   All styling
public/js/cart.js      Add to cart without reloading
docs/screenshots/      Screenshots used in this README
tests/Feature/         Feature tests for every flow
```

## Photo credits

The product photos come from [Wikimedia Commons](https://commons.wikimedia.org/) under CC BY, CC BY-SA and CC0 licences.
Each photographer and licence is listed on the site's **Photo credits** page (`/photo-credits`), with the data in `config/photo_credits.php`.
They illustrate each kind of product and are not photos of any real shop's stock.
