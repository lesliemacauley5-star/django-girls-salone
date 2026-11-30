# Django Girls Salone – Full System Test Report

**Platform:** Django Girls Salone – Web-Based Organisation and Community Management Platform  
**Environment:** PHP 8.2.12 (`C:\xampp\php\php.exe`), PostgreSQL 17 (`djangogirls_salone_db`), `PDO_PGSQL`, Bootstrap 5  
**Static Lint:** 33 / 33 PHP files linted with `php -l` — **0 syntax errors**  
**Forbidden String Check:** 0 occurrences of forbidden names across all `.php`, `.css`, `.js`, `.sql`, `.md` files  
**Overall Automated Result:** **20 / 20 PASS (100%)**

---

## 1. Functional & Security Test Matrix

| ID | Test Case | Steps Performed | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **T01** | Database Connection | Load `includes/db.php`, query `current_database()` and `information_schema.tables` | Connected to `djangogirls_salone_db` with 12 tables | `db=djangogirls_salone_db, tables=12` | **PASS** |
| **T02** | Landing Page & Brand Assets | GET `/`, `/assets/css/style.css`, `/assets/img/afro-woman-silhouette.svg` | HTTP 200 on all; `#F7941D` brand palette present | `home=200, css=200, svg=200` | **PASS** |
| **T03** | User Registration & Auto Profile | POST valid signup to `/register.php` with CSRF token | Redirect `/login.php`, bcrypt hash stored, `member_profiles` row created | `redirect=/login.php, hashed=yes`, profile linked | **PASS** |
| **T04** | Registration Validation | POST duplicate email + 5-char password to `/register.php` | Rejected with inline validation errors | Blocked (`at least 8 characters` shown) | **PASS** |
| **T05** | Login Wrong Password | POST valid email + wrong password to `/login.php` | Generic error `"Invalid email or password."` | Generic error displayed | **PASS** |
| **T06** | SQL Injection Attempt | POST `' OR '1'='1' --` into login email & password | Safely rejected via PDO prepared statements | Blocked with generic error | **PASS** |
| **T07** | Valid Member Login | POST valid member credentials to `/login.php` | Session ID regenerated; redirect to `/dashboard.php` | `redirect=/dashboard.php, regenerated=yes` | **PASS** |
| **T08** | Profile View & Edit | GET `/profile.php`, POST updated bio, interests, skills, experience level | Changes persisted to PostgreSQL and displayed | `saved=yes` | **PASS** |
| **T09** | Profile Photo Upload & Display | Upload 1x1 PNG to `/profile.php`; fetch `/avatar.php?file=...`; remove photo | Random 32-hex `.png` saved in `uploads/avatars/`, served as `image/png`, restored to default SVG | `avatar_http=200` (`image/png`), clean removal | **PASS** |
| **T10** | Dashboard Data & Training Sync | GET `/dashboard.php`, POST `+1` module on Course #1 | Renders personalised recommendations, events, resources, projects, announcements, activity; progress updates | `loaded=yes`, `1/6 modules` saved | **PASS** |
| **T11** | Events Register & Cancel | GET `/events.php`, POST register then cancel on Event #3 | Seat count updates, duplicate blocked, My Events tracker shows status | `ok=yes` | **PASS** |
| **T12** | Projects Showcase & Filter | GET `/projects.php?status=active` | HTTP 200 showing active projects with description & status | `http=200` | **PASS** |
| **T13** | Resources Library & Filter | GET `/resources.php?category=Python` (logged in) | HTTP 200 showing Python resources & training courses | `http=200` | **PASS** |
| **T14** | Community Forum & Announcements | GET `/community.php`, POST new discussion & view announcements | Announcements visible; post published | `http=200` | **PASS** |
| **T15** | XSS Injection Attempt | Submit `<script>alert("p10")</script>` in post title & content | Rendered safely escaped as `&lt;script&gt;...` | `escaped=yes`, zero raw `<script>` | **PASS** |
| **T16** | Mentorship Workflow | GET `/mentorship.php`, send request to Demo Mentor | Request saved as `pending` and listed in My Mentors | `ok=yes` | **PASS** |
| **T17** | CSRF Token Rejection | POST to `/logout.php` with `csrf_token=invalid_token_123` | Server rejects request with HTTP 403 | `http=403` | **PASS** |
| **T18** | Role Restrictions (Member → Admin) | Logged-in member requests all 7 `/admin/*.php` endpoints (incl. CSV export) | Blocked with HTTP 403 Access Denied on every endpoint | `all_403=yes` | **PASS** |
| **T19** | Admin Access, Charts & CSV Export | Log in as `admin@gmail.com`, GET all 6 admin pages + `?export=csv` | HTTP 200 on all pages, Chart.js loaded, `text/csv` report returned | `csv_http=200` (`text/csv`) | **PASS** |
| **T20** | CSRF POST Logout | POST valid CSRF token to `/logout.php`, then GET `/dashboard.php` | Session & cookie destroyed; `/dashboard.php` redirects to `/login.php` | `ok=yes` | **PASS** |

---

## 2. Design Consistency, Error States & Responsive Checklist

| Check | Verification Result |
| :--- | :--- |
| **Brand Colour Palette** | Exact sampled `#F7941D` (Brand Orange), `#C67617` (Dark Orange), `#1A1A1A` (Charcoal), `#FFFFFF`, `#FFF7ED` (Warm Light), `#F3F4F6` (Light Grey) in CSS variables (`public/assets/css/style.css`). |
| **Button Contrast** | Primary orange buttons (`.btn-brand`) use charcoal `#1A1A1A` text for strong readability. |
| **Brand Illustrations** | Transparent Afro Woman Silhouette SVG used in landing hero, login/register side panels, empty states, and default member avatar; supplied Django Girls logo kept undistorted. |
| **Responsive Layouts** | `<meta name="viewport" content="width=device-width, initial-scale=1.0">` in `includes/header.php`, Bootstrap 5 responsive grid (`col-md-*`, `col-lg-*`), collapsible mobile navbar, `table-responsive` wrappers on all tables, and `@media` breakpoints for tablet (`991.98px`), mobile (`575.98px`), and print (`@media print`). |
| **Empty & Error States** | Friendly empty states with silhouette illustration on Events, Projects, Resources, Community, and Mentorship; clear Bootstrap alert messages for form validation and flash notices; generic login error; raw DB errors hidden (`Database connection failed.`). |
| **Git Hygiene (`.gitignore`)** | `config/database.php`, `uploads/`, and `*.log` excluded from Git commits. |
