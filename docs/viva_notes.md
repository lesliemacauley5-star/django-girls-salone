# Django Girls Salone – Project Defence (Viva) Study Notes

Use these notes to confidently explain and defend every part of your code during your DCOMP207 Final Project presentation.

---

## 1. Plain-Language Feature Walkthrough

| Feature | Key Files | How It Works (Simple Explanation) |
| :--- | :--- | :--- |
| **Database Connection** | `config/database.php`, `includes/db.php` | Connects PHP 8+ to PostgreSQL (`djangogirls_salone_db`) using `PDO_PGSQL`. `includes/db.php` loads it once per request via `require_once` and provides `get_db()`. Errors show only `"Database connection failed."` so credentials never leak. |
| **Registration** | `public/register.php` | Validates name, unique email, 8+ char password, and confirmation on the server. Hashes the password with `password_hash()` (bcrypt), then uses a PDO transaction to insert into `users` and automatically create a matching row in `member_profiles`. |
| **Login & Sessions** | `public/login.php`, `includes/auth.php` | Finds the user by email with a prepared statement, verifies the password with `password_verify()`, calls `session_regenerate_id(true)` to stop session fixation, and redirects members/mentors to `/dashboard.php` and admins to `/admin/index.php`. |
| **Logout** | `public/logout.php` | Accepts **POST + CSRF token only**, clears `$_SESSION`, expires the session cookie, destroys the session on the server, and redirects to `/login.php` with a confirmation message. |
| **Member Profiles & Avatar Upload** | `public/profile.php`, `public/avatar.php` | Lets members edit bio, interests, skills, experience level, and upload a photo (JPG/PNG/WEBP, max 2 MB). Real file bytes are checked with `finfo_file()` + `getimagesize()`, renamed to a random 32-char hex string, saved outside `public/` in `uploads/avatars/`, and served safely by `avatar.php`. |
| **Personalised Dashboard** | `public/dashboard.php` | Shows 4 KPI cards, announcements, interactive training progress bars (`+1`/`-1` modules), upcoming & registered events, latest resources, projects, recent activity, and **Personalised Recommendations** matched dynamically from `member_profiles.interests` and `experience_level`. |
| **Events & Workshops** | `public/events.php` | Lists upcoming sessions with type filter, search, and live seats left. Registration runs inside a PDO transaction with `SELECT ... FOR UPDATE` to prevent overbooking and duplicates. "My Events" tracks `registered`, `attended`, and `cancelled` history. |
| **Projects & Resources** | `public/projects.php`, `public/resources.php` | `projects.php` showcases member projects with status filters and project submission. `resources.php` (login required) provides a searchable/filterable resource library plus Training Courses whose progress syncs directly with the Dashboard. |
| **Community & Mentorship** | `public/community.php`, `public/mentorship.php` | `community.php` provides announcements, forum posts, comments, edit/delete for own posts, and flagging for moderation. `mentorship.php` lets experienced members offer to mentor, new members send requests, and mentors accept/decline/complete connections. |
| **Admin Panel & Analytics** | `admin/*.php` | Every page calls `requireAdmin()` (blocks non-admins with HTTP 403). Manages users, events & attendance, content, flagged posts/comments, and generates Chart.js graphs + printable and CSV-exportable engagement reports (`admin/reports.php`). |

---

## 2. Likely Examiner Questions & Confident Answers

**Q1: Why did you use PDO prepared statements instead of putting `$_POST` variables directly into SQL?**  
> Because concatenating user input into SQL causes **SQL Injection** (e.g., typing `' OR '1'='1` to bypass login). With PDO prepared statements (`$pdo->prepare(...)` + `execute([...])` and `PDO::ATTR_EMULATE_PREPARES => false`), PostgreSQL treats user input strictly as data, never as SQL code.

**Q2: How are passwords protected in your database?**  
> We never store plain-text passwords. On registration we call `password_hash($password, PASSWORD_DEFAULT)` (bcrypt with a unique random salt per user), and on login we check with `password_verify()`.

**Q3: Why does your login page say `"Invalid email or password."` instead of `"Email not found"`?**  
> That is a **generic login error**. It prevents attackers from guessing which email addresses are registered on the platform (account enumeration).

**Q4: What is CSRF and how did you prevent it?**  
> Cross-Site Request Forgery tricks a logged-in user's browser into submitting a hidden form to our site (for example, forcing a logout or deleting a post). We store a 256-bit random token (`random_bytes(32)`) in `$_SESSION`, embed it in every POST form via `csrf_field()`, and verify it on the server with timing-safe `hash_equals()`.

**Q5: How do you prevent XSS (Cross-Site Scripting) in the forum and profiles?**  
> Every piece of user-generated text is escaped before printing to HTML using our helper `e()`, which calls `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`. If someone posts `<script>alert(1)</script>`, the browser displays it harmlessly as plain text.

**Q6: Why do you call `session_regenerate_id(true)` on login?**  
> To prevent **Session Fixation** attacks. Generating a brand-new session ID when privileges change ensures an attacker cannot reuse a session ID they knew before the user logged in.

**Q7: How did you make profile picture uploads safe?**  
> Five layers of protection: (1) max 2 MB size check, (2) server-side MIME verification using `finfo_file()` and `getimagesize()` (so renaming `evil.php` to `evil.jpg` fails), (3) random filename via `bin2hex(random_bytes(16))`, (4) storing files outside `public/` in `uploads/avatars/` so scripts can never be executed by URL, and (5) serving them through `public/avatar.php` with strict regex validation and `X-Content-Type-Options: nosniff`.

**Q8: How does your Dashboard personalise content for each member?**  
> It reads `member_profiles.interests` (comma-separated topics) and `experience_level`, splits the interests with `parseInterests()`, and runs a parameterised PostgreSQL `ILIKE` query to recommend matching resources and upcoming events, prioritising the member's difficulty level.

**Q9: How do you prevent a workshop from being overbooked when two people click Register at once?**  
> In `public/events.php`, registration runs inside a PostgreSQL transaction using `SELECT ... FOR UPDATE` on the event row. That locks the row until the seat count is checked and the registration is committed.

**Q10: Explain the relationship between `users` and `mentorships`.**  
> It is a **self-referencing many-to-many relationship**. Both `mentor_id` and `mentee_id` are foreign keys pointing to `users(id)`. A `CHECK (mentor_id <> mentee_id)` constraint stops a user from mentoring themselves, and `UNIQUE (mentor_id, mentee_id)` prevents duplicate requests.

**Q11: What happens if a regular member manually types `/admin/users.php` or `/admin/reports.php?export=csv`?**  
> Every admin file calls `requireAdmin()` at the top. It checks `$_SESSION['user_role'] === 'admin'` on the server and immediately returns **HTTP 403 Access Denied** for non-admins.

**Q12: Why did you use Charcoal (`#1A1A1A`) text on Orange (`#F7941D`) buttons?**  
> White text on bright orange (`#F7941D`) has weak colour contrast and fails WCAG accessibility readability. Charcoal text on Brand Orange gives high contrast and looks clean and modern.

**Q13: Why is `config/database.php` inside `.gitignore`?**  
> Because it contains private database credentials. Putting it in `.gitignore` ensures passwords are never accidentally pushed to GitHub.
