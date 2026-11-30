# Django Girls Salone – Software Requirements Specification

**Module:** DCOMP207 Web Programming – Final Project (35%, 100 Marks)  
**Institution:** Limkokwing University of Creative Technology, Sierra Leone (Faculty of ICT, Semester 05)  
**Examiner:** Oluwatosin Babarinde Ayorinde (`ayorinde.oluwatosin@limkokwing.edu.sl`)  
**Platform:** Django Girls Salone – Web-Based Organisation and Community Management Platform  
**Database:** PostgreSQL (`djangogirls_salone_db`) via PHP 8+ `PDO_PGSQL`  
**Temporary UI Tagline:** *"Learn. Build. Grow together."* *(placeholder for UI only — replace with official tagline if available)*

> **Note on Organisation Content:** No facts about Django Girls Salone (history, founders, statistics, mission, contacts, official tagline) have been invented. Placeholders such as `[INSERT MISSION]` and `[INSERT BACKGROUND]` are used until supplied by the team.

---

## 1. User Roles and Access Control

The platform supports **three roles**, stored in `users.role`:

| Role | Who they are | Key Permissions | Restrictions |
| :--- | :--- | :--- | :--- |
| **`member`** | New or general community members | Register, log in/out, edit own profile & upload profile picture, view personalised dashboard, register for events & track attendance/participation, browse resources & projects, track own training progress, post & comment in community forum, request mentorship from mentors. | Blocked from `/admin/` panel; cannot edit/delete other users' content or manage global events/resources. |
| **`mentor`** | Experienced developers helping newer members | All `member` permissions, **plus** appear in the Mentorship directory (`is_available_to_mentor = TRUE`), receive mentorship requests, accept/decline/complete mentorship connections, and guide mentees. | Blocked from `/admin/` panel (unless promoted to `admin`); cannot manage site-wide users or analytics. |
| **`admin`** | Organisation administrators / coordinators | Full access to `/admin/` panel: manage users (view, change roles, activate/deactivate), manage events/workshops & mark attendance, manage resources, training courses, projects, announcements, moderate community posts, and view engagement & participation reports/analytics. | Cannot delete their own admin account accidentally; all admin actions require valid session + CSRF token. |

---

## 2. Functional Requirements by Marking Criterion

### Criterion 1: User Registration (`/10`)
- Public registration page (`public/register.php`) allowing new users to sign up.
- Fields: full name, email (unique), password, confirm password, optional initial interests & experience level, and role choice (`member` or `mentor`; `admin` cannot be self-assigned during registration).
- Server-side validation: required fields, valid email format, unique email check, minimum password length (8+ characters), password confirmation match.
- Passwords hashed with `password_hash($password, PASSWORD_DEFAULT)` before storing in `users`.
- Automatically creates a linked row in `member_profiles` on successful registration.
- Protected by a CSRF token; displays clear inline validation messages while preserving safe input values.

### Criterion 2: Login Functionality (`/10`)
- Public login page (`public/login.php`) authenticating users by email and password.
- Verifies password with `password_verify()` against the stored hash.
- Checks that `users.is_active = TRUE`.
- Calls `session_regenerate_id(true)` immediately after successful login to prevent session fixation.
- Displays a **generic error message** (e.g., *"Invalid email or password."*) on failure so attackers cannot tell whether an email exists.
- Redirects authenticated users to `public/dashboard.php` (or `/admin/index.php` if desired/linked for admins).
- Protected by a CSRF token.

### Criterion 3: Member Profiles (`/10`)
- Dedicated profile page (`public/profile.php`) for viewing and editing the logged-in member's details, plus viewing other community members' public profiles (`public/profile.php?id=<user_id>`).
- Editable fields: full name, bio, interests (comma-separated tags used for dashboard personalisation), skills, experience level (`beginner`, `intermediate`, `advanced`), location, GitHub/LinkedIn links, and mentor availability toggle (for mentors).
- **Profile Picture Upload & Display:**
  - Accepts only safe image types (`JPG`, `JPEG`, `PNG`, `WEBP`) verified server-side via `finfo_file()` / MIME check (not just file extension).
  - Enforces a maximum file size (e.g., 2 MB).
  - Renames uploaded files to a random unique filename (e.g., `bin2hex(random_bytes(16)) . '.' . $ext`) stored in `uploads/avatars/`.
  - Displays the uploaded profile picture on the profile page, navbar, and community posts; falls back to the custom transparent Afro Woman silhouette default avatar SVG when no photo is uploaded.

### Criterion 4: Logout Functionality (`/5`)
- Dedicated logout handler (`public/logout.php`) triggered via a **POST form with a CSRF token** (not an unprotected GET link).
- Clears `$_SESSION`, deletes the session cookie, destroys the session on the server, and redirects cleanly to `public/login.php` with a confirmation flash message.

### Criterion 5: Dashboard Design (`/15`)
- Interactive member dashboard (`public/dashboard.php`) accessible only to logged-in users.
- Displays:
  - Welcome banner with member name, role badge, and avatar.
  - **Upcoming Events** (and quick status of events the member is registered for).
  - **Training Progress** (courses enrolled in, modules completed, progress bars, and quick button to update progress).
  - **Quick Access to Learning Resources** and active organisation **Announcements**.
  - **Personalised Content ("Recommended for You"):** dynamically filters recommended resources, events, and courses by matching the member's saved `interests`, `experience_level`, and recent activities (event registrations / training progress).

### Criterion 6: Events and Workshops (`/10`)
- Events page (`public/events.php`) listing upcoming and past events, workshops, and training sessions with category/type filters.
- Shows date, location, event type, capacity, and current registration count.
- Logged-in members can **register** for an event or **cancel** their registration (CSRF-protected POST).
- **Participation Tracking:** displays each member's registered events and status (`registered`, `attended`, `cancelled`) in a "My Participation" section/tab so members can track their history.

### Criterion 7: Resources and Learning Materials (`/10`)
- Resources library (`public/resources.php`) accessible to all logged-in members (and previewable cleanly) containing tutorials, guides, videos, documents, and external learning links.
- Search and filter by category, resource type, and difficulty level (`beginner`, `intermediate`, `advanced`).
- Companion **Projects Showcase** (`public/projects.php`) allowing members to view and submit community/learning projects.
- Companion **Training Courses** section (accessible from Dashboard / Resources) allowing members to start courses and update module completion progress.

### Criterion 8: Community Interaction (`/10`)
- **Forum / Discussion Board (`public/community.php`):**
  - Members can browse discussions by category, create new discussion posts, and reply with comments on any post.
  - Shows author name, avatar, role badge (`Member`, `Mentor`, `Admin`), and timestamp.
  - Authors (and admins) can delete their own posts/comments.
- **Mentorship Connections (`public/mentorship.php`):**
  - Directory of available experienced developers (`role = 'mentor'` or `is_available_to_mentor = TRUE`) showing skills, experience level, and bio.
  - New members can send a mentorship request with a topic and short message.
  - Mentors can view incoming requests and **accept**, **decline**, or mark a mentorship as **completed**.
  - Both mentors and mentees see their active and past mentorship connections.

### Criterion 9: Administrative Panel (`/10`)
- Protected `/admin/` area (`admin/index.php`, `admin/users.php`, `admin/events.php`, `admin/resources.php`, `admin/community.php`, `admin/reports.php`).
- Strictly enforces `role === 'admin'`; non-admin users are blocked with HTTP 403 / redirect.
- Capabilities:
  - **Manage Users:** view all users, change roles (`member`, `mentor`, `admin`), activate/deactivate accounts.
  - **Manage Events:** create, edit, cancel/delete events, view event attendee lists, and mark member attendance (`attended`).
  - **Manage Content:** create/edit/delete resources, training courses, projects, announcements, and moderate (pin/delete) community posts.
  - **Reports & Analytics (`admin/reports.php`):** real-time SQL aggregate reports on total members by role, new registrations over time, event registration & attendance rates, top resources/courses, training completion rates, forum activity (posts & comments), and active mentorship connections (plus printable summary view).

### Criterion 10: Presentation & A3 Portfolio (`/10`)
- Clean, responsive UI consistent with Django Girls Salone branding (sampled Brand Orange, Dark Orange hover, Charcoal `#1A1A1A`, White, Warm Light `#FFF7ED`, Light Grey `#F3F4F6`, charcoal text on orange buttons for strong contrast, Poppins/Nunito typography).
- Documentation (`docs/requirements.md`, `docs/erd.md`, `docs/PROGRESS.md`) prepared to directly support the 4–5 page A3 Portfolio (Tahoma 12) covering: Organisation, Problem & Research, UI/UX, Interface Design, System Architecture/ERD/Workflows, and Final Product.

---

## 3. Non-Functional & Security Requirements

| Area | Requirement |
| :--- | :--- |
| **Tech Stack** | PHP 8+, PostgreSQL (`djangogirls_salone_db`), `PDO_PGSQL`, HTML5, CSS3, JavaScript, Bootstrap 5. No frameworks or unapproved Composer packages. |
| **SQL Injection** | 100% PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`. Zero raw SQL string concatenation with user input. |
| **XSS Protection** | Escape all dynamic output using `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` via a shared helper `e()`. |
| **CSRF Protection** | Cryptographically random CSRF token (`random_bytes(32)`) stored in `$_SESSION`, verified with `hash_equals()` on every POST form including logout. |
| **Session Security** | `session_set_cookie_params()` with `httponly => true`, `samesite => 'Lax'`, `use_strict_mode => 1`, and `session_regenerate_id(true)` on login. |
| **Password Security** | `password_hash()` (bcrypt) and `password_verify()`. Never store or log plain-text passwords. |
| **File Uploads** | Strict MIME + extension allowlist, size limit, random filename, stored in `uploads/` (excluded from Git via `.gitignore`). |
| **Responsiveness** | Works cleanly on desktop, tablet, and mobile viewports using Bootstrap 5 grid + custom CSS variables. |

---

## 4. Assignment 1 Continuity Status

- **Status:** `_assignment1_reference/` was **not yet present** in `c:\Users\dell\Desktop\django-girls-salone` during Phase 1 inspection.
- Once `_assignment1_reference/` is copied into the workspace, every file will be audited and mapped into **KEEP / IMPROVE / REPLACE** without editing `_assignment1_reference/`.
