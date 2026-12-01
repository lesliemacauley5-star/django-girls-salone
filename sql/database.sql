-- ============================================================================
-- Django Girls Salone – PostgreSQL Database Schema
-- Database: djangogirls_salone_db
-- Engine:   PostgreSQL 17 (compatible with PostgreSQL 14+)
-- ============================================================================

-- Drop tables in reverse dependency order (safe re-run during development)
DROP TABLE IF EXISTS admin_notifications CASCADE;
DROP TABLE IF EXISTS activity_logs CASCADE;
DROP TABLE IF EXISTS mentorships CASCADE;
DROP TABLE IF EXISTS announcements CASCADE;
DROP TABLE IF EXISTS comments CASCADE;
DROP TABLE IF EXISTS community_posts CASCADE;
DROP TABLE IF EXISTS member_training_progress CASCADE;
DROP TABLE IF EXISTS training_courses CASCADE;
DROP TABLE IF EXISTS resources CASCADE;
DROP TABLE IF EXISTS projects CASCADE;
DROP TABLE IF EXISTS event_registrations CASCADE;
DROP TABLE IF EXISTS events CASCADE;
DROP TABLE IF EXISTS member_profiles CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- ----------------------------------------------------------------------------
-- 1. users
-- Core authentication and role table for members, mentors, and administrators.
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'member'
                  CHECK (role IN ('member', 'mentor', 'admin')),
    is_active     BOOLEAN      NOT NULL DEFAULT TRUE,
    last_login    TIMESTAMP    DEFAULT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 2. member_profiles (1:1 with users)
-- Extended profile details, interests for dashboard personalisation, and avatar.
-- ----------------------------------------------------------------------------
CREATE TABLE member_profiles (
    id                     SERIAL PRIMARY KEY,
    user_id                INTEGER      NOT NULL UNIQUE
                           REFERENCES users(id) ON DELETE CASCADE,
    bio                    TEXT         DEFAULT '',
    interests              VARCHAR(255) DEFAULT '', -- Comma-separated tags e.g. 'Python,Web Design,Django'
    skills                 VARCHAR(255) DEFAULT '',
    experience_level       VARCHAR(20)  NOT NULL DEFAULT 'beginner'
                           CHECK (experience_level IN ('beginner', 'intermediate', 'advanced')),
    location               VARCHAR(100) DEFAULT '',
    profile_picture        VARCHAR(255) DEFAULT NULL, -- Relative path inside uploads/avatars/
    github_url             VARCHAR(255) DEFAULT '',
    linkedin_url           VARCHAR(255) DEFAULT '',
    is_available_to_mentor BOOLEAN      NOT NULL DEFAULT FALSE,
    updated_at             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 3. events
-- Workshops, training sessions, meetups, and community events.
-- ----------------------------------------------------------------------------
CREATE TABLE events (
    id          SERIAL PRIMARY KEY,
    title       VARCHAR(180) NOT NULL,
    description TEXT         NOT NULL,
    event_type  VARCHAR(30)  NOT NULL DEFAULT 'workshop'
                CHECK (event_type IN ('workshop', 'event', 'training', 'meetup')),
    category    VARCHAR(60)  NOT NULL DEFAULT 'General',
    event_date  TIMESTAMP    NOT NULL,
    end_date    TIMESTAMP    DEFAULT NULL,
    location    VARCHAR(180) NOT NULL,
    online_link VARCHAR(255) DEFAULT '',
    capacity    INTEGER      NOT NULL DEFAULT 50 CHECK (capacity > 0),
    status      VARCHAR(20)  NOT NULL DEFAULT 'upcoming'
                CHECK (status IN ('upcoming', 'ongoing', 'completed', 'cancelled')),
    created_by  INTEGER      DEFAULT NULL
                REFERENCES users(id) ON DELETE SET NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 4. event_registrations (M:N junction between users and events)
-- Tracks member registrations and attendance status per event.
-- ----------------------------------------------------------------------------
CREATE TABLE event_registrations (
    id            SERIAL PRIMARY KEY,
    event_id      INTEGER     NOT NULL
                  REFERENCES events(id) ON DELETE CASCADE,
    user_id       INTEGER     NOT NULL
                  REFERENCES users(id) ON DELETE CASCADE,
    status        VARCHAR(20) NOT NULL DEFAULT 'registered'
                  CHECK (status IN ('registered', 'attended', 'cancelled')),
    registered_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attended_at   TIMESTAMP   DEFAULT NULL,
    CONSTRAINT uq_event_user UNIQUE (event_id, user_id)
);

-- ----------------------------------------------------------------------------
-- 5. projects
-- Community and member learning projects showcase.
-- ----------------------------------------------------------------------------
CREATE TABLE projects (
    id          SERIAL PRIMARY KEY,
    title       VARCHAR(180) NOT NULL,
    description TEXT         NOT NULL,
    category    VARCHAR(60)  NOT NULL DEFAULT 'Web Development',
    repo_url    VARCHAR(255) DEFAULT '',
    demo_url    VARCHAR(255) DEFAULT '',
    status      VARCHAR(20)  NOT NULL DEFAULT 'active'
                CHECK (status IN ('active', 'completed', 'archived')),
    created_by  INTEGER      DEFAULT NULL
                REFERENCES users(id) ON DELETE SET NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 6. resources
-- Library of tutorials, guides, videos, documents, and learning links.
-- ----------------------------------------------------------------------------
CREATE TABLE resources (
    id               SERIAL PRIMARY KEY,
    title            VARCHAR(180) NOT NULL,
    description      TEXT         NOT NULL,
    resource_type    VARCHAR(30)  NOT NULL DEFAULT 'tutorial'
                     CHECK (resource_type IN ('tutorial', 'guide', 'video', 'document', 'link')),
    category         VARCHAR(60)  NOT NULL DEFAULT 'General',
    difficulty_level VARCHAR(20)  NOT NULL DEFAULT 'beginner'
                     CHECK (difficulty_level IN ('beginner', 'intermediate', 'advanced')),
    url              VARCHAR(255) NOT NULL,
    created_by       INTEGER      DEFAULT NULL
                     REFERENCES users(id) ON DELETE SET NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 7. training_courses
-- Structured training tracks/courses shown on the Dashboard & Resources area.
-- ----------------------------------------------------------------------------
CREATE TABLE training_courses (
    id               SERIAL PRIMARY KEY,
    title            VARCHAR(180) NOT NULL,
    description      TEXT         NOT NULL,
    category         VARCHAR(60)  NOT NULL DEFAULT 'Web Development',
    difficulty_level VARCHAR(20)  NOT NULL DEFAULT 'beginner'
                     CHECK (difficulty_level IN ('beginner', 'intermediate', 'advanced')),
    total_modules    INTEGER      NOT NULL DEFAULT 5 CHECK (total_modules > 0),
    created_by       INTEGER      DEFAULT NULL
                     REFERENCES users(id) ON DELETE SET NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 8. member_training_progress (M:N junction between users and training_courses)
-- Tracks each member's completed modules and percentage progress per course.
-- ----------------------------------------------------------------------------
CREATE TABLE member_training_progress (
    id                SERIAL PRIMARY KEY,
    user_id           INTEGER     NOT NULL
                      REFERENCES users(id) ON DELETE CASCADE,
    course_id         INTEGER     NOT NULL
                      REFERENCES training_courses(id) ON DELETE CASCADE,
    completed_modules INTEGER     NOT NULL DEFAULT 0 CHECK (completed_modules >= 0),
    progress_percent  INTEGER     NOT NULL DEFAULT 0
                      CHECK (progress_percent BETWEEN 0 AND 100),
    status            VARCHAR(20) NOT NULL DEFAULT 'not_started'
                      CHECK (status IN ('not_started', 'in_progress', 'completed')),
    last_updated      TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_user_course UNIQUE (user_id, course_id)
);

-- ----------------------------------------------------------------------------
-- 9. community_posts
-- Forum / discussion board topics created by members, mentors, or admins.
-- ----------------------------------------------------------------------------
CREATE TABLE community_posts (
    id          SERIAL PRIMARY KEY,
    user_id     INTEGER      NOT NULL
                REFERENCES users(id) ON DELETE CASCADE,
    title       VARCHAR(200) NOT NULL,
    content     TEXT         NOT NULL,
    category    VARCHAR(60)  NOT NULL DEFAULT 'General Discussion',
    is_pinned   BOOLEAN      NOT NULL DEFAULT FALSE,
    is_flagged  BOOLEAN      NOT NULL DEFAULT FALSE,
    flag_reason VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 10. comments
-- Replies to community_posts.
-- ----------------------------------------------------------------------------
CREATE TABLE comments (
    id         SERIAL PRIMARY KEY,
    post_id    INTEGER   NOT NULL
               REFERENCES community_posts(id) ON DELETE CASCADE,
    user_id    INTEGER   NOT NULL
               REFERENCES users(id) ON DELETE CASCADE,
    content    TEXT      NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 11. announcements
-- Official organisation announcements posted by admins and shown on Dashboard.
-- ----------------------------------------------------------------------------
CREATE TABLE announcements (
    id         SERIAL PRIMARY KEY,
    title      VARCHAR(180) NOT NULL,
    content    TEXT         NOT NULL,
    is_active  BOOLEAN      NOT NULL DEFAULT TRUE,
    created_by INTEGER      DEFAULT NULL
               REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 12. mentorships (Self-referencing M:N on users: mentor <-> mentee)
-- Connects experienced developers (mentors) with newer members (mentees).
-- ----------------------------------------------------------------------------
CREATE TABLE mentorships (
    id         SERIAL PRIMARY KEY,
    mentor_id  INTEGER      NOT NULL
               REFERENCES users(id) ON DELETE CASCADE,
    mentee_id  INTEGER      NOT NULL
               REFERENCES users(id) ON DELETE CASCADE,
    topic      VARCHAR(150) NOT NULL DEFAULT 'General Guidance',
    message    TEXT         DEFAULT '',
    status     VARCHAR(20)  NOT NULL DEFAULT 'pending'
               CHECK (status IN ('pending', 'active', 'completed', 'declined')),
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_not_self_mentor CHECK (mentor_id <> mentee_id),
    CONSTRAINT uq_mentor_mentee    UNIQUE (mentor_id, mentee_id)
);

-- ----------------------------------------------------------------------------
-- 13. activity_logs
-- Audit trail of user and admin actions (login, logout, events, posts, etc.).
-- ----------------------------------------------------------------------------
CREATE TABLE activity_logs (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER     DEFAULT NULL
               REFERENCES users(id) ON DELETE SET NULL,
    user_role  VARCHAR(20) DEFAULT '',
    action     VARCHAR(80) NOT NULL,
    details    TEXT        DEFAULT '',
    ip_address VARCHAR(45) DEFAULT '',
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------------------
-- 14. admin_notifications
-- Real-time notifications shown to admins when members register, sign up for
-- events, submit projects, post/flag discussions, or request mentorship.
-- ----------------------------------------------------------------------------
CREATE TABLE admin_notifications (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER      DEFAULT NULL
               REFERENCES users(id) ON DELETE SET NULL,
    event_type VARCHAR(50)  NOT NULL,
    title      VARCHAR(180) NOT NULL,
    message    TEXT         NOT NULL,
    link       VARCHAR(255) DEFAULT '/admin/index.php',
    is_read    BOOLEAN      NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- INDEXES (for faster lookups, joins, filtering, and analytics queries)
-- ============================================================================
CREATE INDEX idx_admin_notif_unread          ON admin_notifications(is_read, created_at DESC);
CREATE INDEX idx_activity_logs_user          ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_created       ON activity_logs(created_at DESC);
CREATE INDEX idx_users_role                  ON users(role);
CREATE INDEX idx_profiles_experience         ON member_profiles(experience_level);
CREATE INDEX idx_profiles_mentor_avail       ON member_profiles(is_available_to_mentor);
CREATE INDEX idx_events_date_status          ON events(event_date, status);
CREATE INDEX idx_events_category             ON events(category);
CREATE INDEX idx_event_reg_user              ON event_registrations(user_id);
CREATE INDEX idx_event_reg_event_status      ON event_registrations(event_id, status);
CREATE INDEX idx_projects_category           ON projects(category);
CREATE INDEX idx_resources_cat_diff          ON resources(category, difficulty_level);
CREATE INDEX idx_training_cat_diff           ON training_courses(category, difficulty_level);
CREATE INDEX idx_progress_user               ON member_training_progress(user_id);
CREATE INDEX idx_posts_user                  ON community_posts(user_id);
CREATE INDEX idx_posts_category_created      ON community_posts(category, created_at DESC);
CREATE INDEX idx_comments_post               ON comments(post_id);
CREATE INDEX idx_announcements_active        ON announcements(is_active, created_at DESC);
CREATE INDEX idx_mentorships_mentor          ON mentorships(mentor_id, status);
CREATE INDEX idx_mentorships_mentee          ON mentorships(mentee_id, status);
