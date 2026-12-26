# Spend Smart — Project Documentation

**Course:** Network and Web Programming (`CNC111`) — Phase 1  
**Project Name:** Spend Smart (Personal Budget Tracker & 50/30/20 Planner)  
**Currency:** Egyptian Pound (`EGP`)

---

## 1. Project Overview

**Spend Smart** is a lightweight, responsive **PHP + MySQL** web application (designed for **XAMPP / phpMyAdmin**) that helps users track their personal income and expenses and manage their monthly budget using the **50/30/20 rule** (Needs, Wants, and Savings). Each user registers an account with a unique username, email, and password, and all personal data is stored securely in a local **MySQL/MariaDB** database (`spend_smart`) using **PDO prepared statements** and **PHP sessions**.

### Pages Summary

| Page | File | Access | Purpose |
| --- | --- | --- | --- |
| Sign In | `login.php` | Public (Guest) | Authenticates users with username and password (`password_verify`) |
| Sign Up | `signup.php` | Public (Guest) | Creates a new account (`password_hash`) with default 50/30/20 percentages |
| Log Out | `logout.php` | Action | Clears and destroys the PHP session and redirects to `login.php` |
| Dashboard | `index.php` | Protected | Displays monthly Income, Expenses, Balance, and the 5 most recent transactions |
| Add Transaction | `add.php` | Protected | Form to add a new income or expense entry with dynamic categories |
| Transactions | `transactions.php` | Protected | Displays all user transactions with live PHP search, type filter, and delete |
| 50/30/20 Budget | `budget.php` | Protected | Calculates monthly spending limits and shows progress bars for Needs, Wants, and Savings |
| Settings | `settings.php` | Protected | Updates custom budget percentages, loads 7 sample transactions, exports XML, or deletes all data |
| Export XML | `export.php` | Protected | Generates formatted UTF-8 XML of the user's transactions (`?download=1` downloads `.xml`) |

### 50/30/20 Category Mapping

| Budget Group | Default Share | Categories |
| --- | --- | --- |
| Income | N/A (base total) | `Salary`, `Freelance` |
| Needs | 50% | `Rent`, `Food`, `Transport`, `Bills` |
| Wants | 30% | `Shopping`, `Fun`, `Subscriptions` |
| Savings | 20% | `Savings` |

### Architecture & Technology Stack

- **Backend:** Native PHP (7.4 / 8.x) using `PDO` prepared statements, `password_hash()` / `password_verify()`, and PHP sessions (`$_SESSION`).
- **Database:** MySQL / MariaDB (`spend_smart` database created via `database.sql` in **phpMyAdmin**) with `users` and `transactions` tables linked by a foreign key (`ON DELETE CASCADE`).
- **XML:** `categories.xml` stores the 50/30/20 group definitions and categories loaded via PHP `simplexml_load_file()`; `export.php` generates downloadable XML transaction exports via PHP `DOMDocument`; `logo.svg` uses XML-based SVG.
- **Frontend:** Shared PHP layout partials (`header.php` and `footer.php`), semantic HTML5, external CSS3 (`style.css`), an SVG brand logo (`logo.svg`), and a small vanilla JavaScript helper (`app.js`) for dynamic category switching, progress bar widths, auto-submit, and delete confirmations.

### Folder Structure

```text
web project/
├── add.php               # Add income/expense form page
├── app.js                # Lightweight UI helper script (no database code)
├── budget.php            # 50/30/20 monthly budget progress page
├── categories.xml        # XML configuration for budget groups and categories
├── database.sql          # MySQL/MariaDB setup script for phpMyAdmin
├── db.php                # PDO MySQL connection, XML loader, session, and helpers
├── export.php            # Exports signed-in user's transactions as XML
├── footer.php            # Shared footer, app.js include, and closing tags
├── header.php            # Shared HTML head, dynamic navbar, and user badge
├── index.php             # Monthly dashboard summary page
├── login.php             # User sign-in page
├── logo.svg              # Spend Smart vector wallet logo
├── logout.php            # Session logout handler
├── settings.php          # Budget percentages and data management page
├── signup.php            # User registration page
├── style.css             # External responsive stylesheet
├── transactions.php      # Full transaction history, search, filter, delete
├── DOCUMENTATION.md      # Project documentation and PlantUML diagrams
├── CHANGES.md            # Summary of existing code, additions, and changes
└── diagrams/
    ├── activity.png      # Rendered UML Activity Diagram
    ├── sequence.png      # Rendered UML Sequence Diagram
    └── use-case.png      # Rendered UML Use Case Diagram
```

---

## 2. Stakeholders

| Stakeholder | Role | Interest / Goal |
| --- | --- | --- |
| Guest Users | Unauthenticated visitors | Understand the app, register a new account, or sign in to an existing one |
| Registered Users | Primary end users | Track income and expenses accurately, monitor 50/30/20 goals, keep data private, and manage their settings across desktop and mobile |
| Student Developer(s) | Project authors | Deliver clean, readable, well-commented code and documentation that is easy to maintain and explain |
| Course Instructor & TAs | Academic evaluators (`CNC111`) | Verify HTML structure, CSS separation and selectors, working PHP + MySQL features, responsiveness, documentation, and UML diagrams |
| Local Server Environment (XAMPP) | Web & database host | Provide Apache (PHP) and MySQL/MariaDB (phpMyAdmin) to run and test the project locally |

---

## 3. Functional Requirements

| ID | Category | Requirement |
| --- | --- | --- |
| FR-01 | Authentication | The system shall allow guests to create a new account using a unique username (at least 3 characters, no spaces), valid email, and password (at least 6 characters). |
| FR-02 | Authentication | The system shall reject duplicate usernames or emails before inserting a new row into the `users` table. |
| FR-03 | Authentication | The system shall allow guests to sign in using their username (case-insensitive) and password verified against `password_hash` via `password_verify()`. |
| FR-04 | Authentication | The system shall automatically redirect already signed-in users away from `login.php` and `signup.php` to `index.php`. |
| FR-05 | Access Control | The system shall protect `index.php`, `add.php`, `transactions.php`, `budget.php`, and `settings.php`, redirecting unauthenticated visitors to `login.php`. |
| FR-06 | Navigation | The system shall display a consistent navigation bar across all 5 authenticated pages showing the active page, the logged-in `@username`, and a **Log out** link. |
| FR-07 | Authentication | The system shall allow signed-in users to log out via `logout.php`, destroying their PHP session and redirecting to `login.php`. |
| FR-08 | Dashboard | The system shall calculate and display total **Income**, total **Expenses**, and **Balance** (`Income − Expenses`) for the selected month. |
| FR-09 | Dashboard | The system shall display the balance in green when zero or positive and in red when negative. |
| FR-10 | Dashboard | The system shall list up to 5 most recent transactions for the selected month sorted newest first, or show an empty-state message when none exist. |
| FR-11 | Transactions | The system shall allow users to add an income or expense transaction with description, positive amount (EGP), type, category, and date (defaulting to today). |
| FR-12 | Transactions | The system shall update the category dropdown dynamically to show only income categories (`Salary`, `Freelance`) for Income and budget categories for Expense, and validate the match server-side in PHP. |
| FR-13 | Transactions | The system shall validate transaction fields server-side before saving and redirect to `transactions.php` upon successful insertion. |
| FR-14 | Transactions | The system shall allow users to view all their transactions sorted newest first, search them by description (`LIKE`), and filter them by type (All, Income only, Expenses only). |
| FR-15 | Transactions | The system shall allow users to delete an individual transaction owned by their account after a confirmation prompt. |
| FR-16 | Budget | The system shall compute monthly budget limits for Needs, Wants, and Savings from the selected month's total income and the user's saved percentages, displaying animated color-coded progress bars. |
| FR-17 | Settings | The system shall allow users to edit and save custom Needs, Wants, and Savings percentages, rejecting blanks, values outside `0–100`, or sums not equal to `100`. |
| FR-18 | Settings | The system shall allow users to load 7 sample transactions for the current month (inside a database transaction) or delete all of their transactions after a confirmation prompt. |
| FR-19 | XML Configuration | The system shall load budget groups, subtitles, and categories from `categories.xml` using PHP `simplexml_load_file()`, keeping a safe fallback if unreadable. |
| FR-20 | XML Export | The system shall allow signed-in users to view or download their transactions and budget rule as formatted UTF-8 XML via `export.php` using PHP `DOMDocument`. |

### XML Integration Summary

- **`categories.xml`** — Defines all 4 groups (`income`, `needs`, `wants`, `savings`), default percentages, subtitles, and 10 categories in structured XML. Loaded in `db.php` via `simplexml_load_file()`, used by `budget.php` for card titles/subtitles, and passed to `app.js` on `add.php`.
- **`export.php`** — Exports only the logged-in user's transactions and custom budget rule as valid UTF-8 XML (`<spendSmartExport>`). Visit `export.php` to view it in the browser or `export.php?download=1` to download `spend-smart-transactions.xml`.
- **`logo.svg`** — Uses XML-based Scalable Vector Graphics (`<svg>`, `<rect>`, `<path>`, `<circle>`).

---

## 4. Non-Functional Requirements

| ID | Category | Requirement |
| --- | --- | --- |
| NFR-01 | Usability | The interface shall use clear labels, consistent dark fintech styling, intuitive navigation, and descriptive error/success messages. |
| NFR-02 | Accessibility | All pages shall use semantic HTML5 landmarks (`header`, `nav`, `main`, `section`, `article`, `footer`), valid heading hierarchy, `alt` text on images, `for`-linked form labels, `aria-current="page"` on active links, `role="alert"` on status messages, and visible keyboard focus outlines. |
| NFR-03 | Responsive Design | Layouts, navigation, cards, forms, and transaction rows shall adapt smoothly across desktop (`1280px+`), tablet (`≤768px`), and mobile (`≤480px`) screens without horizontal overflow. |
| NFR-04 | Performance | Database queries shall filter by indexed `(user_id, date)` columns to keep monthly dashboard and budget calculations fast. |
| NFR-05 | Security | Passwords shall be hashed using PHP `password_hash(PASSWORD_DEFAULT)`; plain-text passwords shall never be stored. |
| NFR-06 | Security & Isolation | All SQL queries shall use PDO prepared statements (preventing SQL injection) and scope every `SELECT`, `UPDATE`, and `DELETE` to the logged-in `user_id`. All output shall be escaped with `htmlspecialchars` via `e()` (preventing XSS). |
| NFR-07 | Security | Sign-in errors shall return a generic `"Invalid username or password."` message, and successful logins/sign-ups shall call `session_regenerate_id(true)`. |
| NFR-08 | Cross-Browser Support | Pages shall render consistently in Chrome, Edge, Firefox, and Safari using standard HTML5/CSS3, vendor prefixes (`-webkit-sticky`, `-webkit-appearance`, `-moz-appearance`), Firefox scrollbar properties, dark `color-scheme`, and a text fallback (`YYYY-MM`) on month inputs. |
| NFR-09 | Separation of Concerns | All presentation rules shall live in `style.css` with no inline `style="..."` attributes in PHP/HTML. |
| NFR-10 | Maintainability | Repeated layout markup shall be shared through `header.php` and `footer.php`, and shared database/helper logic through `db.php`. |
| NFR-11 | Readability | Every non-blank line of PHP, HTML, CSS, JavaScript, and SQL shall include a short, simple-English comment so students can easily study and present the code. |
| NFR-12 | Simplicity | The application shall avoid heavy frameworks or external cloud dependencies, running directly on standard XAMPP (Apache + PHP + MySQL). |

---

## 5. UML Diagrams (PlantUML)

> Note: The pre-existing PNGs in `diagrams/` show the earlier Supabase draft; the PlantUML blocks below reflect the current **PHP + MySQL** architecture.

### 5.1 Use Case Diagram

![Spend Smart Use Case Diagram](diagrams/use-case.png)

```plantuml
@startuml
title Spend Smart - Use Case Diagram
left to right direction

actor Guest
actor "Registered User" as User

rectangle "Spend Smart Web Application" {
  usecase "Sign Up\n(username, email, password)" as UC_SignUp
  usecase "Sign In\n(username, password)" as UC_SignIn
  usecase "View Dashboard\n(Income, Expenses, Balance)" as UC_Dashboard
  usecase "Add Transaction\n(Income / Expense)" as UC_Add
  usecase "View All Transactions" as UC_ViewTx
  usecase "Search Transactions" as UC_Search
  usecase "Filter Transactions\nby Type" as UC_FilterType
  usecase "Delete Transaction" as UC_Delete
  usecase "View 50/30/20 Budget\nProgress" as UC_Budget
  usecase "Filter by Month" as UC_FilterMonth
  usecase "Customize Budget Rule\n(Needs / Wants / Savings %)" as UC_Rule
  usecase "Load Sample Data" as UC_Sample
  usecase "Delete All Data" as UC_Clear
  usecase "Log Out" as UC_Logout
}

Guest --> UC_SignUp
Guest --> UC_SignIn

User --> UC_Dashboard
User --> UC_Add
User --> UC_ViewTx
User --> UC_Budget
User --> UC_Rule
User --> UC_Sample
User --> UC_Clear
User --> UC_Logout

UC_Dashboard ..> UC_FilterMonth : <<include>>
UC_Budget ..> UC_FilterMonth : <<include>>

UC_ViewTx ..> UC_Search : <<extend>>
UC_ViewTx ..> UC_FilterType : <<extend>>
UC_ViewTx ..> UC_Delete : <<extend>>
@enduml
```

### 5.2 Activity Diagram

![Spend Smart Activity Diagram](diagrams/activity.png)

```plantuml
@startuml
title Spend Smart - User Activity Diagram (PHP + MySQL)

start
:Open Spend Smart website;

if (Has an active PHP session?) then (yes)
else (no)
  if (Has an account?) then (no)
    :Open signup.php;
    :Enter username, email, password;
    if (Valid inputs & unique username/email?) then (no)
      :Display error message;
      stop
    else (yes)
      :Hash password & insert user in MySQL;
      :Start PHP session (default 50/30/20 rule);
    endif
  else (yes)
    :Open login.php;
    :Enter username and password;
    if (Credentials match password_verify?) then (no)
      :Display invalid credentials error;
      stop
    else (yes)
      :Regenerate & start PHP session;
    endif
  endif
endif

:Redirect to Dashboard (index.php);
:Load user transactions from MySQL;
:Show monthly Income, Expenses, Balance\nand 5 recent transactions;

repeat
  :Choose a page from navigation bar;

  switch (Selected Page)
  case (Dashboard)
    :Select month to recalculate summary;
  case (Add Transaction)
    :Fill description, amount, type,\ncategory, and date;
    if (All fields valid and amount > 0?) then (yes)
      :Insert transaction into MySQL;
      :Redirect to transactions.php;
    else (no)
      :Show validation error message;
    endif
  case (Transactions)
    :Search by text or filter by type;
    if (Click Delete?) then (yes)
      :Confirm & delete row from MySQL;
      :Reload list;
    endif
  case (50/30/20 Budget)
    :Select month;
    :Calculate Needs, Wants, Savings\nvs income limits and draw bars;
  case (Settings)
    if (Update percentages?) then (yes)
      if (Each 0-100 & sum == 100?) then (yes)
        :Update rule in MySQL users table;
      else (no)
        :Show validation error message;
      endif
    elseif (Load sample data?) then (yes)
      :Insert 7 sample transactions;
      :Redirect to index.php;
    elseif (Delete all data?) then (yes)
      :Confirm & delete all user transactions;
      :Redirect to index.php;
    endif
  endswitch
repeat while (Click Log out?) is (no)
-> yes;

:Destroy PHP session (logout.php);
:Redirect to login.php;
stop
@enduml
```

### 5.3 Sequence Diagram

![Spend Smart Sequence Diagram](diagrams/sequence.png)

```plantuml
@startuml
title Spend Smart - Sequence Diagram (Login, Dashboard & Add Transaction)

actor User
participant "Browser\n(HTML + CSS + app.js)" as Browser
participant "PHP Server\n(Apache / db.php)" as PHP
database "MySQL Database\n(spend_smart)" as DB

== 1. Sign In (login.php) ==
User -> Browser : Enter username & password, submit form
Browser -> PHP : POST login.php (username, password)
PHP -> DB : SELECT id, username, password_hash FROM users WHERE username = ?
DB --> PHP : User row (or empty)

alt Valid username & password_verify()
  PHP -> PHP : session_regenerate_id(true), set $_SESSION['user_id']
  PHP --> Browser : Redirect to index.php
else Invalid credentials
  PHP --> Browser : Render "Invalid username or password."
end

== 2. Load Dashboard (index.php) ==
Browser -> PHP : GET index.php?month=YYYY-MM
PHP -> DB : SELECT user from users WHERE id = $_SESSION['user_id']
DB --> PHP : Current user
PHP -> DB : SELECT * FROM transactions WHERE user_id = ? AND month = ?
DB --> PHP : User's transactions
PHP --> Browser : Render HTML totals & 5 recent items

== 3. Add Transaction (add.php) ==
User -> Browser : Fill description, amount, type, category, date
User -> Browser : Click "Save transaction"
Browser -> PHP : POST add.php
PHP -> DB : INSERT INTO transactions (user_id, ...)
DB --> PHP : Success
PHP --> Browser : Redirect to transactions.php
@enduml
```
