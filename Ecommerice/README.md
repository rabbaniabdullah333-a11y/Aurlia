# Aurelia | Luxury eCommerce Store (Shopify Plus-Style)

A premium, database-driven luxury eCommerce platform built using **PHP 8+**, **MySQL**, **Tailwind CSS**, and **AJAX** (with PDO parameters for maximum security).

---

## 1. Folder Structure

```
Ecommerice/
├── database.sql                # Complete MySQL schema & seed data
├── index.php                   # Home Page (Hero, Brand marquee, Countdown)
├── shop.php                    # Shop Catalog (Prepared queries, sorting)
├── product.php                 # Product Details (Gallery zoom, specs table, WhatsApp order)
├── cart.php                    # Shopping Cart (Coupons validation, Shipping rates)
├── checkout.php                # Secure Checkout (COD, Stripe & PayPal mock validation)
├── dashboard.php               # Customer Account Hub (Orders tracker, addresses list)
├── sitemap.xml                 # SEO sitemap
├── robots.txt                  # Search index rules
├── includes/
│   ├── db.php                  # PDO database connector
│   ├── auth.php                # Authentication helper (sessions, password verify, CSRF)
│   ├── header.php              # Sticky glassmorphic navbar (dynamic counts)
│   └── footer.php              # Premium footer (AJAX newsletter subscribe)
├── api/
│   ├── cart.php                # AJAX Cart Actions (add, remove, update)
│   ├── wishlist.php            # AJAX Wishlist toggle
│   ├── subscribe.php           # AJAX Newsletter database inserts
│   └── search.php              # AJAX Live suggestions search
├── uploads/                    # Product images upload folder
└── assets/
    ├── css/
    │   └── style.css           # Styling (luxury fonts, glassmorphism, animations)
    └── js/
        └── app.js              # Frontend AJAX request dispatcher
```

---

## 2. Local XAMPP Setup Guide

1. **Move Project**:
   - Copy the `Ecommerice` folder and paste it into your local XAMPP web root directory, typically:
     `C:\xampp\htdocs\Ecommerice`

2. **Start Services**:
   - Open the **XAMPP Control Panel** and start both **Apache** and **MySQL** services.

3. **Import Database**:
   - Open your web browser and navigate to: `http://localhost/phpmyadmin/`
   - Click on **New** in the left sidebar to create a new database.
   - Name the database exactly: **`luxury_store`** (Collation: `utf8mb4_unicode_ci`).
   - Click on the **Import** tab at the top.
   - Click **Choose File** and select the `database.sql` file located in the root of the project.
   - Click **Go** at the bottom to execute and import all 12 tables and seed data.

4. **Run Application**:
   - In your web browser, navigate to: `http://localhost/Ecommerice/index.php`

---

## 3. Account Access Credentials

To test the system immediately, you can log in using these default accounts:

* **VIP Customer Account**:
  - **Email**: `user@luxury.com`
  - **Password**: `user123`
  - **Features**: Track orders, save wishlists, manage profile settings.

* **Administrator Account**:
  - **Email**: `admin@luxury.com`
  - **Password**: `admin123`
  - **Features**: Add, edit, or delete catalog items with image file uploads; moderate comments; manage coupons; change order shipping tracking statuses.

---

## 4. Payment Integrations & Testing

The checkout system supports three gateways:
- **Cash on Delivery (COD)**: Records the order with status "Pending" and payment method "COD".
- **Stripe Credit Card**: Checks that a 16-digit card number, CVV, and expiry date are provided. Records the order with status "Paid".
- **PayPal Checkout**: Simulates authentication, checking out, and recording the transaction.

---

## 5. WhatsApp Concierge Ordering

On each product page, a green **Order on WhatsApp** button generates a pre-formatted checkout text link:
`https://wa.me/923477128889?text=...`
This builds a detailed checkout string with the product's title, price, quantity, size, color, and total order value, connecting the customer directly to your sales department.

---

## 6. cPanel Production Deployment Guide

1. **Upload Files**:
   - Compress the `Ecommerice` folder into a `.zip` archive.
   - Log in to your hosting **cPanel**, open the **File Manager**, and navigate to your domain's document root (typically `public_html`).
   - Upload the `.zip` file and extract it.

2. **Configure Production Database**:
   - In cPanel, navigate to **MySQL Database Wizard**.
   - Create a database, database user, and a secure password.
   - Assign the user **All Privileges** to the database.
   - Go to phpMyAdmin in cPanel, select the new database, and import the `database.sql` file.

3. **Update Database Credentials**:
   - Edit the file `/includes/db.php` on the server:
     ```php
     $host = 'localhost'; // Usually localhost
     $db   = 'your_cpanel_db_name';
     $user = 'your_cpanel_db_user';
     $pass = 'your_cpanel_secure_password';
     ```
   - Save the file. Your production environment is now live!
