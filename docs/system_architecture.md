# Django Girls Salone – System Architecture, ERD, Navigation & Workflows

This document provides all technical diagrams required for **Section 5 (System)** of the A3 Professional Project Portfolio.

---

## 1. Three-Tier System Architecture

```mermaid
flowchart TD
    subgraph Presentation["Presentation Layer (Browser)"]
        UI["HTML5 + Bootstrap 5 + Custom CSS Variables"]
        JS["Vanilla JS (main.js) + Chart.js (Admin Reports)"]
    end

    subgraph Application["Application Layer (PHP 8+ Server: -t public)"]
        PublicPages["Public & Member Pages (public/*.php)"]
        AdminPages["Admin Panel (admin/*.php via public/admin/)"]
        Includes["Shared Core (includes/auth, csrf, helpers, db, header, navbar, footer)"]
        AvatarGate["Safe Image Endpoint (public/avatar.php)"]
    end

    subgraph Data["Data & Storage Layer"]
        PG["PostgreSQL 17 (djangogirls_salone_db - 12 Tables via PDO_PGSQL)"]
        Uploads["Private File Storage (uploads/avatars/)"]
    end

    UI --> PublicPages
    UI --> AdminPages
    JS --> UI
    PublicPages --> Includes
    AdminPages --> Includes
    Includes --> PG
    AvatarGate --> Uploads
    PublicPages --> Uploads
```

---

## 2. Final Database ERD (12 Tables)

```mermaid
erDiagram
    users ||--|| member_profiles : "has profile"
    users ||--o{ events : "creates"
    users ||--o{ event_registrations : "registers"
    events ||--o{ event_registrations : "receives"
    users ||--o{ projects : "submits"
    users ||--o{ resources : "publishes"
    users ||--o{ training_courses : "creates"
    users ||--o{ member_training_progress : "tracks"
    training_courses ||--o{ member_training_progress : "measured by"
    users ||--o{ community_posts : "writes"
    community_posts ||--o{ comments : "has replies"
    users ||--o{ comments : "authors"
    users ||--o{ announcements : "posts"
    users ||--o{ mentorships : "mentors (mentor_id)"
    users ||--o{ mentorships : "mentee (mentee_id)"

    users {
        int id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        varchar role
        boolean is_active
    }
    member_profiles {
        int id PK
        int user_id FK,UK
        text bio
        varchar interests
        varchar skills
        varchar experience_level
        varchar profile_picture
        boolean is_available_to_mentor
    }
    events {
        int id PK
        varchar title
        varchar event_type
        varchar category
        timestamp event_date
        varchar location
        int capacity
        varchar status
        int created_by FK
    }
    event_registrations {
        int id PK
        int event_id FK
        int user_id FK
        varchar status
        timestamp registered_at
        timestamp attended_at
    }
    projects {
        int id PK
        varchar title
        varchar category
        varchar status
        int created_by FK
    }
    resources {
        int id PK
        varchar title
        varchar resource_type
        varchar category
        varchar difficulty_level
        varchar url
        int created_by FK
    }
    training_courses {
        int id PK
        varchar title
        varchar category
        int total_modules
        int created_by FK
    }
    member_training_progress {
        int id PK
        int user_id FK
        int course_id FK
        int completed_modules
        int progress_percent
        varchar status
    }
    community_posts {
        int id PK
        int user_id FK
        varchar title
        varchar category
        boolean is_pinned
        boolean is_flagged
        varchar flag_reason
    }
    comments {
        int id PK
        int post_id FK
        int user_id FK
        text content
    }
    announcements {
        int id PK
        varchar title
        boolean is_active
        int created_by FK
    }
    mentorships {
        int id PK
        int mentor_id FK
        int mentee_id FK
        varchar topic
        varchar status
    }
```

---

## 3. Navigation Structure

```mermaid
flowchart TD
    Home["Landing Page (index.php)"]
    Home --> Register["Register (register.php)"]
    Home --> Login["Login (login.php)"]
    Home --> EventsPub["Events Preview (events.php)"]
    Home --> ProjectsPub["Projects Showcase (projects.php)"]

    Login -->|"Member / Mentor"| Dashboard["Member Dashboard (dashboard.php)"]
    Login -->|"Admin"| AdminHome["Admin Overview (admin/index.php)"]

    Dashboard --> Profile["My Profile & Avatar (profile.php)"]
    Dashboard --> Events["Events & My Participation (events.php)"]
    Dashboard --> Resources["Resources & Training Courses (resources.php)"]
    Dashboard --> Projects["Projects (projects.php)"]
    Dashboard --> Community["Forum & Announcements (community.php)"]
    Dashboard --> Mentorship["Mentorship Hub (mentorship.php)"]
    Dashboard --> Logout["Secure POST Logout (logout.php)"]

    AdminHome --> AdminUsers["Manage Users (admin/users.php)"]
    AdminHome --> AdminEvents["Events & Attendance (admin/events.php)"]
    AdminHome --> AdminContent["Manage Content (admin/content.php)"]
    AdminHome --> AdminMod["Moderation (admin/community.php)"]
    AdminHome --> AdminReports["Analytics & CSV/Print Reports (admin/reports.php)"]
```

---

## 4. Main System Workflows

### Workflow A: Login & Role-Based Access
```mermaid
sequenceDiagram
    actor User
    participant Login as login.php
    participant Auth as includes/auth.php
    participant DB as PostgreSQL (users)

    User->>Login: Submit email, password, csrf_token (POST)
    Login->>Login: Verify CSRF token (hash_equals)
    Login->>DB: SELECT user by LOWER(email) (Prepared Statement)
    DB-->>Login: User row (password_hash, role, is_active)
    Login->>Login: password_verify() & check is_active
    alt Valid credentials
        Login->>Auth: loginUser() -> session_regenerate_id(true)
        alt role == admin
            Login-->>User: Redirect to /admin/index.php
        else role == member or mentor
            Login-->>User: Redirect to /dashboard.php
        end
    else Invalid credentials
        Login-->>User: Show generic "Invalid email or password."
    end
```

### Workflow B: Event Registration & Capacity Enforcement
```mermaid
sequenceDiagram
    actor Member
    participant Events as events.php
    participant DB as PostgreSQL (events & event_registrations)

    Member->>Events: Click "Register Now" (POST + csrf_token)
    Events->>Events: requireLogin() & requireValidCsrf()
    Events->>DB: BEGIN TRANSACTION + SELECT event FOR UPDATE
    Events->>DB: Check existing registration & COUNT active seats
    alt Already registered
        Events->>DB: ROLLBACK
        Events-->>Member: Flash "Already registered"
    else Seats taken >= capacity
        Events->>DB: ROLLBACK
        Events-->>Member: Flash "Event is currently full"
    else Seat available
        Events->>DB: INSERT (or re-activate) event_registrations
        Events->>DB: COMMIT
        Events-->>Member: Flash "Successfully registered!" & update My Events
    end
```

### Workflow C: Mentorship Connection Lifecycle
```mermaid
sequenceDiagram
    actor Mentee as New Member (Mentee)
    participant Hub as mentorship.php
    participant DB as PostgreSQL (mentorships)
    actor Mentor as Experienced Developer (Mentor)

    Mentor->>Hub: Enable "Offer to Mentor" (POST + CSRF)
    Hub->>DB: UPDATE member_profiles SET is_available_to_mentor = TRUE
    Mentee->>Hub: Browse Available Mentors & send request (topic + message)
    Hub->>DB: INSERT mentorships (status = 'pending')
    Mentor->>Hub: View "My Mentees" & click Accept (or Decline)
    Hub->>DB: UPDATE mentorships SET status = 'active'
    Hub-->>Mentee: "My Mentors" shows Active connection
```
