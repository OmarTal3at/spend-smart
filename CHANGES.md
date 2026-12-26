# Spend Smart — Summary of Changes (`CHANGES.md`)

**Course:** Network and Web Programming (`CNC111`) — Phase 1  
**Project Name:** Spend Smart (Personal Budget Tracker — PHP + MySQL)  
**Project Folder:** `web project/`

---

## 1. Why phpMyAdmin Showed an Error

The original `supabase.sql` file was written for **Supabase (PostgreSQL)**, NOT **MySQL / MariaDB (XAMPP phpMyAdmin)**:
- `uuid` is a PostgreSQL data type that MySQL does not recognize.
- `public.profiles` and `auth.users` are PostgreSQL schemas that do not exist in MySQL (`#1049 - Unknown database 'public'`).

To make Spend Smart run cleanly on PHP + XAMPP + phpMyAdmin, `supabase.sql` was removed and replaced with a native **MySQL/MariaDB** database (`database.sql`) and **PHP PDO backend** (`db.php`, `logout.php`, and updated `.php` pages).

---

## 2. What Already Existed

- **Design & layout:** Dark fintech theme (`style.css` using `:root` variables), 7-page layout (Sign In, Sign Up, Dashboard, Add Transaction, Transactions, 50/30/20 Budget, Settings), and 50/30/20 category mapping.
- **Documentation & assets:** `logo.svg`, `DOCUMENTATION.md`, `CHANGES.md`, and pre-existing UML images in `diagrams/` (`use-case.png`, `activity.png`, `sequence.png`).

---

## 3. What Was Added (New Files & Explanations)

| File Name | Purpose |
| --- | --- |
| `categories.xml` | XML configuration file defining all 4 groups (`income`, `needs`, `wants`, `savings`), default percentages, subtitles, and 10 categories. Loaded dynamically in `db.php` using `simplexml_load_file()`. |
| `export.php` | Protected PHP script using `DOMDocument` to export the signed-in user's budget rule and transactions as formatted UTF-8 XML (`export.php` displays in browser; `export.php?download=1` downloads `spend-smart-transactions.xml`). |
| `database.sql` | Pure MySQL/MariaDB SQL script for phpMyAdmin. Automatically creates the `spend_smart` database and two InnoDB tables: `users` (accounts + 50/30/20 percentages) and `transactions` (linked by foreign key with `ON DELETE CASCADE`). |
| `db.php` | Central PHP backend file loaded by every page. Starts the PHP session, connects to MySQL using PDO (`127.0.0.1`, `spend_smart`, `root`, empty password — XAMPP defaults), defines `$CATS`, and provides reusable helpers (`e()`, `money()`, `currentMonth()`, `todayDate()`, `isValidMonth()`, `isValidDate()`, `getCurrentUser()`, `requireAuth()`, `redirectIfLoggedIn()`). Shows a friendly dark-themed error card if MySQL is stopped or `database.sql` is not imported yet. |
| `logout.php` | Ends the PHP session securely (clears `$_SESSION`, expires session cookie, calls `session_destroy()`) and redirects to `login.php`. |
| `header.php` | Shared PHP layout partial outputting `<!DOCTYPE html>`, `<head>`, `<body>`, the dynamic navigation bar (`$navItems`), and the signed-in `@username` + **Log out** link (`#nav-user`). |
| `footer.php` | Shared PHP layout partial outputting `<footer>` (with dynamic PHP year), `<script src="app.js"></script>`, and closing `</body></html>`. |
| `logo.svg` | Crisp `24x24` SVG wallet logo using `#00C896` and `#0F1729` with `alt="Spend Smart logo"`. |
| `DOCUMENTATION.md` | Full documentation (overview, stakeholders, functional/non-functional requirements, PlantUML diagrams) updated for PHP + MySQL. |
| `CHANGES.md` | This change log explaining the phpMyAdmin fix, every added/updated file, and setup instructions. |

---

## 4. What Was Changed and Why

- **Removed `supabase.sql`:** Eliminated the PostgreSQL script so it cannot be imported into phpMyAdmin by mistake.
- **Converted all 7 pages to real PHP + MySQL (no Supabase JS needed):**
  - `login.php`: Authenticates users against `users` table with `password_verify()` and `session_regenerate_id(true)`.
  - `signup.php`: Validates username/email/password, blocks duplicates, hashes password with `password_hash(PASSWORD_DEFAULT)`, inserts user with default 50/30/20 rule, and starts session.
  - `index.php`: Loads selected month's transactions via PDO prepared statements, computes Income/Expenses/Balance, and renders up to 5 recent items.
  - `add.php`: Validates all fields and category-type match server-side, inserts new transaction into MySQL, and redirects to `transactions.php`.
  - `transactions.php`: Supports live PHP search (`LIKE`), type filter (`all`/`income`/`expense`), and secure `POST` delete scoped to `user_id`.
  - `budget.php`: Computes Needs/Wants/Savings limits from monthly income and user's saved rule, showing color-coded animated progress bars (`data-pct` handled by `app.js`).
  - `settings.php`: Validates and updates Needs/Wants/Savings percentages (`0–100`, sum `100`), loads 7 sample transactions inside a PDO transaction, and deletes all user transactions with confirmation.
- **Updated `app.js`:** Removed all Supabase CDN/database code. Kept only lightweight UI helpers (dynamic category dropdown on `add.php`, progress bar widths on `budget.php`, `.auto-submit` change handlers, and `.confirm-btn` delete prompts).
- **Updated `style.css`:** Preserved the exact dark fintech colors and responsive breakpoints, adding 3 small classes (`.month-form`, `.inline-form`, `.filter-actions`) for the PHP form controls. Every non-blank line is commented in simple English.
- **Added XML support in the same commented style:**
  - `db.php`: Loads `$CATS` and `$GROUP_INFO` dynamically from `categories.xml` using `simplexml_load_file()` with a safe built-in fallback.
  - `budget.php`: Reuses `$GROUP_INFO` from `categories.xml` instead of hardcoded card labels.
  - `add.php` & `app.js`: Passes `data-cats` JSON from PHP's XML-loaded `$CATS` so category changes in `categories.xml` automatically show in the Add Transaction dropdown.
  - `settings.php` & `transactions.php`: Added **Export XML** (`export.php?download=1`) and **View XML** (`export.php`) buttons matching the existing `.btn.grey` style.
- **Every file** (`database.sql`, `categories.xml`, all 12 `.php` files, `app.js`, and `style.css`) has simple-English comments on every non-blank line and zero inline `style="..."` attributes.

---

## 5. How to Run in XAMPP (Step by Step)

1. Open **XAMPP Control Panel** and click **Start** on both **Apache** and **MySQL**.
2. Open **http://localhost/phpmyadmin**, click the **Import** tab, select `database.sql` from `web project/`, and click **Import** (you do **not** need to create a database first — `database.sql` creates `spend_smart` automatically).
3. Copy the `web project` folder into `C:\xampp\htdocs\` (e.g., `C:\xampp\htdocs\spend-smart\`).
4. Open **http://localhost/spend-smart/signup.php** in your browser, create an account, and start tracking!

---

## 6. What Could Not Be Done or Tested

- **Live PHP/MySQL runtime execution & `php -l` linting:** PHP and MySQL are not accessible inside this sandbox, so runtime execution against XAMPP was not run here.
- **Automated PlantUML PNG regeneration:** The existing PNGs in `diagrams/` still show the earlier Supabase draft; the PlantUML source blocks inside `DOCUMENTATION.md` are updated for PHP + MySQL.
- **Automated checks completed:** Node.js static audit passed with **0 errors** across all 11 PHP files, `database.sql`, `app.js`, `style.css`, `logo.svg`, and `DOCUMENTATION.md`.
