# Django Girls Salone – Organisation & Community Management Platform

**Module:** DCOMP207 Web Programming – Final Project (35%, 100 Marks)  
**Institution:** Limkokwing University of Creative Technology, Sierra Leone (Faculty of ICT, Semester 05)  
**Tech Stack:** PHP 8+, PostgreSQL 17 (`PDO_PGSQL`), HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js (CDN)  
**Database Name:** `djangogirls_salone_db`  
**Live System URL:** https://django-girls-salone.onrender.com  
**Contact:** `djangogirlssalone@gmail.com` | `+232 74 029 471` | Freetown, Sierra Leone

---

## Overview
A full-featured, role-based web application (`member`, `mentor`, `admin`) built to manage Django Girls Salone's community, coding workshops, learning resources, training progress, discussions, mentorship connections, and administrative analytics.

### Key Features
- **Authentication & Security:** Registration with server-side validation, bcrypt (`password_hash`/`password_verify`), `session_regenerate_id(true)`, CSRF tokens on all POST forms including logout, 100% PDO prepared statements, XSS escaping, and role-based access control (`requireLogin()` / `requireAdmin()`).
- **Member Profiles:** View/edit bio, interests, skills, experience level, social links, and secure profile picture upload (`JPG`/`PNG`/`WEBP`, max 2 MB, MIME-verified, random filename stored outside `public/` in `uploads/avatars/`).
- **Personalised Member Dashboard:** Live KPI cards, active announcements, interactive training progress bars (`+1`/`-1` modules), upcoming & registered events, latest resources, projects, recent activity timeline, and personalised recommendations matched from member interests & experience level.
- **Events & Workshops:** Browse and filter workshops, training sessions, meetups, and events (Freetown GMT times, venues, online links), register/cancel with capacity protection, and track participation (`registered`, `attended`, `cancelled`).
- **Projects & Learning Resources:** Community projects showcase, searchable/filterable learning resource library, and structured training courses synced to the dashboard.
- **Community & Mentorship:** Discussion forum with categories, comments, edit/delete own posts, moderation flagging, plus a Mentorship Hub connecting experienced developers (mentors) with new members (mentees).
- **Administrative Panel:** Overview KPIs, user management, event & attendance management, content management, post/comment moderation, and engagement analytics with Chart.js graphs, printable view, and CSV export.

---

## Quick Start (Windows)

### 1. Create the PostgreSQL Database
```cmd
"C:\Program Files\PostgreSQL\17\bin\psql.exe" -U postgres -h localhost -p 5432 -c "CREATE DATABASE djangogirls_salone_db;"
```

### 2. Import Schema & Sample Data
```cmd
"C:\Program Files\PostgreSQL\17\bin\psql.exe" -U postgres -h localhost -p 5432 -d djangogirls_salone_db -v ON_ERROR_STOP=1 -f sql\database.sql
"C:\Program Files\PostgreSQL\17\bin\psql.exe" -U postgres -h localhost -p 5432 -d djangogirls_salone_db -v ON_ERROR_STOP=1 -f sql\seed.sql
```

### 3. Configure Private Database Credentials
Create `config/database.php` (excluded from Git via `.gitignore`) with your local PostgreSQL credentials (`localhost`, port `5432`, database `djangogirls_salone_db`, user `postgres`).

### 4. Run the Local Server
```cmd
C:\xampp\php\php.exe -S localhost:8000 -t public
```
Open **`http://localhost:8000/`** in your browser.

---

## Demo Accounts
> Change these demo passwords before any production deployment.

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@gmail.com` | `Admin@2026!` |
| **Mentor (Agnes Kamara)** | `agnes.kamara@gmail.com` | `Mentor@2026!` |
| **Member** | `member@gmail.com` | `Member@2026!` |

---

## Project Structure
- `config/` — Private database connection (`database.php`, gitignored)
- `includes/` — Shared DB loader, auth, CSRF, helpers, header, navbar, footer
- `public/` — Public webroot (`index`, `register`, `login`, `logout`, `dashboard`, `profile`, `avatar`, `events`, `projects`, `resources`, `community`, `mentorship`, `assets/`)
- `admin/` — Protected admin panel (`index`, `users`, `events`, `content`, `community`, `reports`)
- `uploads/avatars/` — Private uploaded profile images (gitignored)
- `sql/` — `database.sql` (12 tables + indexes) and `seed.sql`
- `docs/` — Full documentation:
  - [Requirements Specification](docs/requirements.md)
  - [Database ERD](docs/erd.md)
  - [System Architecture & Workflows](docs/system_architecture.md)
  - [Test Report (20/20 PASS)](docs/test_report.md)
  - [A3 Portfolio Content & Layout Plan](docs/portfolio_content.md)
  - [Defence (Viva) Study Notes](docs/viva_notes.md)
