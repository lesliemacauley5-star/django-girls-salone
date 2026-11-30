# Django Girls Salone – A3 Professional Project Portfolio Content

**Formatting Rules (from `docs/project_brief.pdf`):**
- **Paper Size:** A3 (landscape or portrait — landscape gives cleaner side-by-side columns for screenshots and diagrams)
- **Length:** **4 to 5 pages**
- **Font:** **Tahoma, size 12** (body text)
- **Group Members:** `[INSERT GROUP MEMBER NAMES & STUDENT IDs]`
- **Module:** DCOMP207 Web Programming – Final Project (Semester 05)

> **Important Reminder:** Replace every `[INSERT ...]` placeholder below with your team's verified organisation facts, survey findings, real links, and QR codes before printing.

---

## Recommended 5-Page A3 Layout Plan (Tahoma 12)

| A3 Page | Sections Covered | Suggested Visuals |
| :--- | :--- | :--- |
| **Page 1** | **Title Header + Section 1 (Organisation) + Section 2 (Problem & Research)** | Official Django Girls logo, Afro Woman silhouette accent, Problem → Solution comparison box |
| **Page 2** | **Section 3 (UI/UX Design)** | Mood board images, sampled Colour Palette swatches (`#F7941D`, `#C67617`, `#1A1A1A`, `#FFFFFF`, `#FFF7ED`, `#F3F4F6`), Poppins/Nunito typography specimens, button/card design system, low-fidelity wireframes |
| **Page 3** | **Section 4 (Interface Design)** | High-resolution screenshots of Homepage, Registration, Login, Member Dashboard, Member Profile, Events, Resources, Community/Mentorship, and Admin Panel (arranged in a clean 3×3 annotated grid) |
| **Page 4** | **Section 5 (System)** | Three-Tier System Architecture diagram, 12-Table ERD diagram, Navigation Structure diagram, and Main Workflows (from [docs/system_architecture.md](file:///c:/Users/dell/Desktop/django-girls-salone/docs/system_architecture.md)) |
| **Page 5** | **Section 6 (Final Product)** | Hero showcase screenshots (Desktop + Mobile responsive + Admin Chart.js report), Live System URL, GitHub Repository URL, QR Code to Live System, QR Code to GitHub, and Project Summary |

---

## Section 1 – Organisation
- **Organisation Name:** Django Girls Salone
- **Logo:** Insert undistorted `public/assets/img/django-girls-logo.jpg` and horizontal lockup `public/assets/img/logo-lockup.svg`.
- **Temporary UI Tagline:** *"Learn. Build. Grow together."* *(replace with official tagline if available)*
- **Background:** `[INSERT VERIFIED ORGANISATION BACKGROUND & HISTORY]`
- **Mission:** `[INSERT MISSION]`
- **Vision:** `[INSERT VISION]`
- **Core Services Supported by the Platform:**
  1. Hands-on coding workshops, training sessions, and community meetups with online registration and participation tracking.
  2. Curated library of learning resources, tutorials, projects, and structured training courses with personal progress tracking.
  3. Interactive community discussion forum, organisation announcements, and peer mentorship connections linking experienced developers with new members.
  4. Administrative tools for user management, event attendance tracking, content moderation, and engagement analytics.
- **Target Users:** `[INSERT TARGET USERS – e.g., beginner learners, community members, volunteer mentors, and organisation administrators]`

---

## Section 2 – Problem & Research
- **Existing Problem:** `[INSERT EXISTING PROBLEM STATEMENT BASED ON YOUR GROUP'S RESEARCH – e.g., how workshops, member registrations, learning resources, and mentorship were previously coordinated]`
- **User Needs (from Research / Interviews / Survey):**
  - `[INSERT SURVEY RESULTS OR INTERVIEW FINDINGS]`
  - Key functional needs addressed by the platform: self-service member registration and profiles, one central dashboard for upcoming events and training progress, easy access to beginner-friendly resources, a safe discussion space, structured mentor-mentee matching, and real-time admin reporting.
- **Proposed Solution:** A web-based Organisation and Community Management Platform built with PHP 8+, PostgreSQL (`PDO_PGSQL`), HTML5, CSS3, JavaScript, and Bootstrap 5, continuing and expanding Assignment 1 into a full role-based platform (`member`, `mentor`, `admin`).
- **Target Audience:** `[INSERT TARGET AUDIENCE DETAILS]`

---

## Section 3 – UI/UX
- **Mood Board:** `[INSERT MOOD BOARD COLLAGE – warm orange community energy, clean rounded cards, welcoming Afro Woman silhouette illustration, modern readable typography]`
- **Colour Palette (Sampled Directly from Supplied Logo):**
  - **Brand Orange (Primary):** `#F7941D` (`RGB 247, 148, 29`) — primary CTA buttons, progress bars, active highlights
  - **Dark Orange (Hover / Links):** `#C67617` (`RGB 198, 118, 23`) — ~20% darker for accessible links and hover states
  - **Charcoal (Primary Text):** `#1A1A1A` — headings, body text, and high-contrast text on orange buttons
  - **White (Surface):** `#FFFFFF` — cards and content panels
  - **Warm Light (Soft Background):** `#FFF7ED` — hero background, warm section tints, interest chips
  - **Light Grey (Neutral Surface):** `#F3F4F6` — admin backgrounds and subtle dividers
  - *Accessibility Note:* Charcoal (`#1A1A1A`) text is used on Brand Orange (`#F7941D`) buttons instead of white text to ensure strong WCAG colour contrast.
- **Typography:**
  - **Headings:** Poppins (Bold/SemiBold, Google Fonts, fallback `Segoe UI, sans-serif`)
  - **Body Text:** Nunito (Regular/SemiBold, Google Fonts, fallback `Segoe UI, sans-serif`)
- **Design System:** Rounded cards (`border-radius: 1rem`), generous padding, pill interest chips, Brand Orange progress bars, responsive Bootstrap 5 grid, and transparent Afro Woman silhouette SVG across hero, auth side panels, empty states, and default member avatars.
- **Wireframes:** `[INSERT WIREFRAME SKETCHES / FIGMA FRAMES FOR HOMEPAGE, DASHBOARD, EVENTS, AND ADMIN PANEL]`

---

## Section 4 – Interface Design (Exact Screenshots You Must Take)
Start the server (`C:\xampp\php\php.exe -S localhost:8000 -t public`) and capture clean, full-width browser screenshots (`1366×768` or `1440×900`) of each screen below:

1. **Homepage (`http://localhost:8000/`):** Hero with Afro Woman silhouette, About section, and 4 Services cards.
2. **Registration (`http://localhost:8000/register.php`):** Split card with silhouette side panel and registration form.
3. **Login (`http://localhost:8000/login.php`):** Split card with silhouette side panel and login form.
4. **Dashboard (`http://localhost:8000/dashboard.php`):** Logged in as `member@gmail.com` showing welcome banner, 4 KPI cards, Training Progress bars, and Personalised Recommendations.
5. **Profile (`http://localhost:8000/profile.php`):** Showing uploaded profile photo (or default avatar), bio, interests, and edit form.
6. **Events (`http://localhost:8000/events.php`):** Showing filter bar, upcoming event cards with seats left, and My Events participation tracker table.
7. **Resources (`http://localhost:8000/resources.php`):** Showing search/category filters, resource cards, and Training Courses progress section.
8. **Community & Mentorship (`http://localhost:8000/community.php` and `/mentorship.php`):** Showing announcements, forum posts/comments, and mentor cards / My Mentors.
9. **Admin Panel (`http://localhost:8000/admin/index.php` and `/admin/reports.php`):** Logged in as `admin@gmail.com` showing 6 KPI cards and the Chart.js analytics graphs + Export CSV button.

---

## Section 5 – System
Paste the rendered PNG/SVG exports of the 4 Mermaid diagrams from [docs/system_architecture.md](file:///c:/Users/dell/Desktop/django-girls-salone/docs/system_architecture.md):
1. **System Architecture** (3-tier diagram)
2. **Database / ERD** (12-table PostgreSQL ERD)
3. **Navigation Structure** (Guest, Member/Mentor, Admin routes)
4. **Main Workflows** (Login, Event Registration, Mentorship Request)

---

## Section 6 – Final Product
- **Final Product Screenshots:** Include 1 desktop hero + 1 mobile responsive view (`375px` DevTools screenshot) + 1 Admin Analytics screenshot.
- **Live System Link:** `[INSERT LIVE RENDER URL]`
- **GitHub Repository:** `https://github.com/lesliemacauley5-star/django-girls-salone`
- **QR Code to Live System:** `[INSERT QR CODE IMAGE FOR LIVE SYSTEM – also auto-displayed on your live homepage]`
- **QR Code to GitHub Repository:** `docs/qr-github.png`
