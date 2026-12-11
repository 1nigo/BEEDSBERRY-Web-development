## 🛠️ Running Beedsberry Locally

### Requirements
- **XAMPP** (PHP 8.0 or newer, MySQL/MariaDB). Download it from https://www.apachefriends.org
- **Git** (optional, only for cloning)

### 1. Get the project
Put the project folder inside XAMPP's `htdocs` folder. Clone it there:
```bash
cd C:\xampp\htdocs
git clone https://github.com/1nigo/BEEDSBERRY-Web-development.git
```
Or download the ZIP from GitHub and extract it to `C:\xampp\htdocs\BEEDSBERRY-Web-development`.

### 2. Start XAMPP
Open the **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
Note the port shown next to MySQL (usually `3306`).

### 3. Create the database
1. Go to http://localhost/phpmyadmin
2. Click **New**, name it `beedsberry_db`, choose collation `utf8mb4_unicode_ci`, then click **Create**.
3. Select `beedsberry_db` on the left → **Import** → choose `beedsberry_db.sql` from the project folder → **Import**.

This creates all tables plus the starting data (series, bead types, products, and an admin account).

### 4. Create your config file
1. In the project folder, **copy** `config.sample.php` and paste it to the same project folder, then rename the copy to **`config.local.php`**.
   (Keep `config.sample.php`. It is the template.)
2. Open `config.local.php` and set your local values:
```php
<?php
define('APP_ENV', 'development');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);          // use the MySQL port shown in XAMPP
define('DB_USER', 'root');        // XAMPP default
define('DB_PASS', '');            // XAMPP default is empty
define('DB_NAME', 'beedsberry_db');
```
> ⚠️ `config.local.php` is git-ignored on purpose. **Never commit it.**

### 5. Open the site
- **Website:** http://localhost/BEEDSBERRY-Web-development/
- **Admin panel:** log in on the normal **Login** page with an admin email, and you are taken to the Admin Panel.
  - Default local admin: `admin@gmail.com` / `adminpass`
  - ⚠️ Change this password before deploying anywhere public.

### Troubleshooting
| Problem | Fix |
|---|---|
| *"The application is not configured correctly"* | `config.local.php` is missing or misnamed. Make sure it isn't saved as `config.local.php.txt`. |
| *"Something went wrong connecting to the database"* | MySQL isn't running, or `DB_PORT` / `DB_PASS` in `config.local.php` is wrong. |
| MySQL in XAMPP uses port **3307** | Another MySQL is using 3306. Set `DB_PORT` to `3307`. |
| *Unknown database 'beedsberry_db'* | The database wasn't created, or it was imported into a different MySQL server. Repeat step 3, and check that phpMyAdmin shows the same port as XAMPP. |
| Products or pictures missing | Re-import `beedsberry_db.sql` into an empty `beedsberry_db`. |
| Page shows PHP code or a blank page | Open the site through `http://localhost/...`, not by double-clicking the file. |

### Tech stack
Plain **PHP 8** (PDO), **MySQL/MariaDB**, **HTML**, **CSS** and **JavaScript**. No frameworks.
