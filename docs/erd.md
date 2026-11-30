# Django Girls Salone – Entity Relationship Diagram (ERD)

**Database Name:** `djangogirls_salone_db` (PostgreSQL)  
**Schema File:** [sql/database.sql](file:///c:/Users/dell/Desktop/django-girls-salone/sql/database.sql)

---

## 1. Mermaid ERD

```mermaid
erDiagram
    users ||--|| member_profiles : "has profile (1:1)"
    users ||--o{ events : "creates (1:N)"
    users ||--o{ event_registrations : "registers for (1:N)"
    events ||--o{ event_registrations : "has registrations (1:N)"
    users ||--o{ projects : "submits (1:N)"
    users ||--o{ resources : "publishes (1:N)"
    users ||--o{ training_courses : "creates (1:N)"
    users ||--o{ member_training_progress : "tracks progress (1:N)"
    training_courses ||--o{ member_training_progress : "tracked by (1:N)"
    users ||--o{ community_posts : "authors (1:N)"
    community_posts ||--o{ comments : "has replies (1:N)"
    users ||--o{ comments : "writes (1:N)"
    users ||--o{ announcements : "posts (1:N)"
    users ||--o{ mentorships : "mentors (mentor_id)"
    users ||--o{ mentorships : "is mentored (mentee_id)"

    users {
        int id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        varchar role
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    member_profiles {
        int id PK
        int user_id FK,UK
        text bio
        varchar interests
        varchar skills
        varchar experience_level
        varchar location
        varchar profile_picture
        varchar github_url
        varchar linkedin_url
        boolean is_available_to_mentor
        timestamp updated_at
    }

    events {
        int id PK
        varchar title
        text description
        varchar event_type
        varchar category
        timestamp event_date
        timestamp end_date
        varchar location
        int capacity
        varchar status
        int created_by FK
        timestamp created_at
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
        text description
        varchar category
        varchar repo_url
        varchar demo_url
        varchar status
        int created_by FK
        timestamp created_at
    }

    resources {
        int id PK
        varchar title
        text description
        varchar resource_type
        varchar category
        varchar difficulty_level
        varchar url
        int created_by FK
        timestamp created_at
    }

    training_courses {
        int id PK
        varchar title
        text description
        varchar category
        varchar difficulty_level
        int total_modules
        int created_by FK
        timestamp created_at
    }

    member_training_progress {
        int id PK
        int user_id FK
        int course_id FK
        int completed_modules
        int progress_percent
        varchar status
        timestamp last_updated
    }

    community_posts {
        int id PK
        int user_id FK
        varchar title
        text content
        varchar category
        boolean is_pinned
        boolean is_flagged
        varchar flag_reason
        timestamp created_at
        timestamp updated_at
    }

    comments {
        int id PK
        int post_id FK
        int user_id FK
        text content
        timestamp created_at
    }

    announcements {
        int id PK
        varchar title
        text content
        boolean is_active
        int created_by FK
        timestamp created_at
    }

    mentorships {
        int id PK
        int mentor_id FK
        int mentee_id FK
        varchar topic
        text message
        varchar status
        timestamp created_at
        timestamp updated_at
    }
```

---

## 2. Plain-Language Explanation of Every Relationship

Understanding how the 12 tables connect will help you explain the database clearly during your project defence:

1. **`users` → `member_profiles` (One-to-One `1:1`)**
   - Every registered account in `users` has exactly **one** profile row in `member_profiles` (enforced by `UNIQUE` on `member_profiles.user_id`).
   - Keeping login credentials (`users`) separate from profile data (`member_profiles`) keeps authentication queries fast and clean.
   - If a user is deleted, `ON DELETE CASCADE` automatically removes their profile.

2. **`users` ↔ `events` via `event_registrations` (Many-to-Many `M:N`)**
   - One member can register for **many** events, and one event can have **many** registered members.
   - `event_registrations` is the **junction table** that links `users.id` and `events.id`, and stores each member's participation `status` (`registered`, `attended`, `cancelled`) plus timestamps.
   - `UNIQUE (event_id, user_id)` prevents a member from registering twice for the same event.

3. **`users` → `events` (`created_by`, One-to-Many `1:N`)**
   - Records which admin created each event. Uses `ON DELETE SET NULL` so an event's history is preserved even if the creator's account is later removed.

4. **`users` ↔ `training_courses` via `member_training_progress` (Many-to-Many `M:N`)**
   - One member can take **many** training courses, and one course can be taken by **many** members.
   - `member_training_progress` stores `completed_modules`, `progress_percent` (`0–100`), and `status` (`not_started`, `in_progress`, `completed`).
   - `UNIQUE (user_id, course_id)` ensures one progress tracker per member per course.

5. **`users` → `resources`, `projects`, `training_courses`, `announcements` (`created_by`, One-to-Many `1:N`)**
   - Links each learning resource, project, training course, or announcement back to the user/admin who published it.
   - Uses `ON DELETE SET NULL` so community learning materials remain available even if a creator account is deleted.

6. **`users` → `community_posts` (One-to-Many `1:N`)**
   - A member, mentor, or admin can create many forum discussion topics; each post belongs to one author (`user_id`).

7. **`community_posts` → `comments` and `users` → `comments` (One-to-Many `1:N`)**
   - Each discussion post can have many replies in `comments`, and each comment is written by one user (`user_id`).
   - Deleting a post automatically deletes its comments (`ON DELETE CASCADE`).

8. **`users` ↔ `users` via `mentorships` (Self-Referencing Many-to-Many `M:N`)**
   - Both `mentor_id` and `mentee_id` point to `users.id`.
   - One experienced developer (`mentor_id`) can mentor many newer members, and a member (`mentee_id`) can connect with mentors for different topics.
   - A `CHECK (mentor_id <> mentee_id)` constraint guarantees a user cannot mentor themselves, and `UNIQUE (mentor_id, mentee_id)` prevents duplicate requests between the same pair.
