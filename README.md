# Usra | أُسَر

A marketplace for home-based businesses. Each family gets its own store and a dashboard to manage products, stock, orders and invoices, while customers browse stores, order and track their orders.

**Live site:** https://usra.cu.ma/ &nbsp;·&nbsp; **Portfolio:** https://genaa06.github.io/Portfolio/Profile/

![Usra merchant dashboard](https://genaa06.github.io/Portfolio/Profile/assets/web/usra-dashboard.webp)

## The problem

Many home-based businesses sell over WhatsApp and social media with no way to organise orders, stock or invoices, and customers struggle to find and compare them.

## What I did

- Built the full merchant section: dashboard, products, inventory, orders and invoices.
- Designed and built the site footer.
- Deployed the platform to hosting.

## Features

- Three roles with separate permissions: **admin**, **merchant** and **customer**
- Merchant dashboard with total sales, orders and a daily sales chart
- Low-stock alerts
- Cart, checkout and an invoice for every order, with order tracking
- Smart assistant that suggests production quantities and forecasts demand

## Tech

| Area | Used |
|---|---|
| Backend | PHP (no framework), PDO with prepared statements |
| Database | MySQL, 13 related tables |
| Frontend | HTML, CSS, JavaScript, Bootstrap (responsive, Arabic RTL) |
| Charts | Chart.js |

## Run it locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Unzip `productive-familie.zip` and copy the `productive-families` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** → choose `database/database.sql` → **Go**. This creates the `productive_families` database with sample data.
4. Open http://localhost/productive-families/database/seed_passwords.php once to hash the sample account passwords.
5. Open http://localhost/productive-families/

Database settings are in `config/database.php` (XAMPP defaults: user `root`, no password).
