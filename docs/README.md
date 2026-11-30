# Django Girls Salone – Organisation & Community Management Platform

**Module:** DCOMP207 Web Programming – Final Project (35%, 100 Marks)  
**Institution:** Limkokwing University of Creative Technology, Sierra Leone  
**Tech Stack:** PHP 8+, PostgreSQL 17 (`PDO_PGSQL`), HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js (CDN)  
**Database Name:** `djangogirls_salone_db`  
**Temporary UI Tagline:** *"Learn. Build. Grow together."* *(replace with official tagline if available)*

---

## 1. Prerequisites (Windows)
- **XAMPP** with PHP 8.2+ (`C:\xampp\php\php.exe`) with `pdo_pgsql`, `pgsql`, and `fileinfo` extensions enabled.
- **PostgreSQL 17** (`C:\Program Files\PostgreSQL\17\bin\psql.exe`) running on `localhost:5432`.
- Modern web browser (Chrome, Edge, or Firefox).

---

## 2. Step-by-Step Installation & Run Guide

### Step 1: Create the PostgreSQL Database
Open **Command Prompt** and create the database if it does not already exist:
```cmd
"C:\Program Files\PostgreSQL\17\bin\psql.exe" -U postgres -h localhost -p 5432 -c "CREATE DATABASE djangogirls_salone_db;"
```

### Step 2: Create Tables & Insert Sample Seed Data
From the project root (`c:\Users\dell\Desktop\django-girls-salone`), run:
```cmd
"C:\Program Files\PostgreSQL\17\bin\psql.exe" -U postgres -h localhost -p 5432 -d djangogirls_salone_db -v ON_ERROR_STOP=1 -f sql\database.sql
"C:\Program Files\PostgreSQL\17\bin\psql.exe" -U postgres -h localhost -p 5432 -d djangogirls_salone_db -v ON_ERROR_STOP=1 -f sql\seed.sql
```

### Step 3: Configure Your Private Database Credentials
Open `config/database.php` (ignored by Git via `.gitignore`) and ensure your local PostgreSQL credentials are set:
- `$host = 'localhost';`
- `$port = '5432';`
- `$dbname = 'djangogirls_salone_db';`
- `$user = 'postgres';`
- `$password = '<your-postgres-password>';`

### Step 4: Start the Local PHP Development Server
In **Command Prompt** inside `c:\Users\dell\Desktop\django-girls-salone`, run:
```cmd
C:\xampp\php\php.exe -S localhost:8000 -t public
```
Open your browser and visit: **`http://localhost:8000/`**  
Press **`Ctrl + C`** in Command Prompt to stop the server.

---

## 3. Demo Accounts (from `sql/seed.sql`)

> **Important:** Change these demo passwords before any live deployment!

| Role | Email | Password | Lands On |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@gmail.com` | `Admin@2026!` | `/admin/index.php` |
| **Mentor** | `agnes.kamara@gmail.com` | `Mentor@2026!` | `/dashboard.php` |
| **Member** | `member@gmail.com` | `Member@2026!` | `/dashboard.php` |

---

## 4. Project Folder Structure

| Folder / File | Purpose |
| :--- | :--- |
| `config/database.php` | Private PostgreSQL PDO connection settings (excluded from Git via `.gitignore`). |
| `includes/` | Reusable backend & layout partials: `db.php` (PDO loader), `auth.php` (sessions, login/logout, `requireLogin()`, `requireAdmin()`), `csrf.php` (CSRF token generation & verification), `helpers.php` (`e()`, flash alerts, avatar URLs), `header.php`, `navbar.php`, `footer.php`. |
| `public/` | Public webroot served by `-t public`: `index.php` (landing), `register.php`, `login.php`, `logout.php`, `dashboard.php` (personalised member dashboard), `profile.php` (view/edit + avatar upload), `avatar.php` (safe image streamer), `events.php` (workshops & My Events tracker), `projects.php`, `resources.php` (library & training courses), `community.php` (forum & announcements), `mentorship.php`, and `public/admin/` route bridges. |
| `public/assets/` | Frontend design system: `css/style.css` (brand CSS variables + responsive + print styles), `js/main.js`, and `img/` (`afro-woman-silhouette.svg`, `default-avatar.svg`, `logo-lockup.svg`, `favicon.svg`, `django-girls-logo.jpg`). |
| `admin/` | Admin-only control centre (`requireAdmin()` on every file): `_nav.php`, `index.php` (stats), `users.php`, `events.php` (events & attendance), `content.php` (announcements, resources, courses, projects), `community.php` (moderation), `reports.php` (Chart.js + printable/CSV report). |
| `uploads/avatars/` | Stores uploaded member profile pictures with random 32-char hex filenames (outside `public/` and excluded from Git). |
| `sql/` | `database.sql` (12-table PostgreSQL schema + indexes) and `seed.sql` (generic sample data). |
| `docs/` | Project documentation: `README.md`, `requirements.md`, `erd.md`, `system_architecture.md`, `test_report.md`, `portfolio_content.md`, `viva_notes.md`, `PROGRESS.md`. |
