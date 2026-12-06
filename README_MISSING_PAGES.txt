BEEDSBERRY - MISSING PAGES IMPLEMENTATION

INSTALLATION
1. Back up your current BeedsBerry project and database.
2. Replace your existing project files with the files in this package (or merge the files if you have made newer changes).
3. Keep your database connection details in config.php unchanged if they are already correct for your hosting environment.
4. Open phpMyAdmin, select/import the existing beedsberry_db database, then run beedsberry_missing_pages_migration.sql ONCE.
   The migration adds order delivery/payment fields and creates the products table with starter catalogue items.
5. Visit beedsberryHome.php.

NEW CUSTOMER PAGES
- profile.php
- change-password.php
- my-orders.php
- order-details.php

NEW ADMIN PAGES
- dashboard.php (order/revenue overview)
- admin-orders.php and admin-order-details.php
- admin-customers.php
- admin-products.php
- admin-messages.php
- admin-accounts.php (read-only account listing)

IMPORTANT NOTES
- Customer order tracking is based on the existing orders/order_items/users tables.
- Delivery address, contact number, and payment method are saved on new orders after the SQL migration.
- Admin order statuses supported: pending, confirmed, in_production, ready, completed.
- Product Management updates the products catalogue shown on products.php. The order customizer continues to calculate its own customization total; product catalogue prices are display prices and are not automatically used as the customizer's base price.
- Admin account creation remains restricted; there is no public administrator registration page.
- Test on a local/staging copy before deploying to a live site.
