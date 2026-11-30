-- ============================================================================
-- Django Girls Salone – Generic Sample Seed Data
-- Database: djangogirls_salone_db
--
-- DEMO CREDENTIALS (CHANGE THESE IMMEDIATELY BEFORE PRODUCTION / DEPLOYMENT):
--   Admin 1: joseph.sheriff@gmail.com  / Joseph@2026!
--   Admin 2: donald.smith@gmail.com    / Donald@2026!
--   Admin 3: leslie.macauley@gmail.com / Leslie@2026!
--   Mentor : agnes.kamara@gmail.com    / Mentor@2026!
--   Member : member@gmail.com          / Member@2026!
--
-- Note: All sample entries below are generic placeholders. Replace with
-- verified Django Girls Salone details where marked [INSERT ...].
-- ============================================================================

-- 1. Team Admin & Demo Users (real PHP password_hash() bcrypt hashes)
INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES
    ('Joseph Sheriff',  'joseph.sheriff@gmail.com',  '$2y$10$BAjgEXfQxsgr77LruDpcmenFhwBx4YXEtJ8Kp1Dzn85obsX/Hf45a', 'admin',  TRUE),
    ('Agnes Kamara',    'agnes.kamara@gmail.com',    '$2y$10$gq7JTgOfgmLtQ1wBG1FAYu6c8nEK3Leq5liYlpkbuUparoXMmQEFy', 'mentor', TRUE),
    ('Demo Member',     'member@gmail.com',          '$2y$10$pLoDZ.aTipdVWiTEqrms6uQ/w9W6tGz2v09VSxpMXB8fJs9OMjr2G', 'member', TRUE),
    ('Donald Smith',    'donald.smith@gmail.com',    '$2y$10$pu/QYSDmIrJVXlq6kuiPIO77iF41F2ZcHDc8tZ/oVOUEpBUzQwXRW', 'admin',  TRUE),
    ('Leslie Macauley', 'leslie.macauley@gmail.com', '$2y$10$7fnU4CFmH53RV1KoS1j7uum5GNX1vL2EBxcWBDr82.RtcH6UeFcnm', 'admin',  TRUE);

-- 2. Member Profiles
INSERT INTO member_profiles (user_id, bio, interests, skills, experience_level, location, github_url, linkedin_url, is_available_to_mentor) VALUES
    (1, 'Platform Administrator for Django Girls Salone.', 'Community,Python,Web Development', 'Project Management,PHP,PostgreSQL', 'advanced', 'Freetown, Sierra Leone', '', '', FALSE),
    (2, 'Experienced software developer based in Freetown, Sierra Leone. Passionate about mentoring beginners in Python, Django, HTML/CSS, and building real web projects.', 'Python,Django,Mentorship,Web Development', 'Python,Django,HTML,CSS,Git', 'advanced', 'Freetown, Sierra Leone', 'https://github.com/agneskamara', 'https://linkedin.com/in/agneskamara', TRUE),
    (3, 'Sample beginner member excited to learn web programming and build projects.', 'Python,HTML/CSS,Web Development', 'HTML,CSS', 'beginner', 'Freetown, Sierra Leone', '', '', FALSE),
    (4, 'Platform Administrator for Django Girls Salone.', 'Community,Python,Web Development', 'PHP,PostgreSQL,Administration', 'advanced', 'Freetown, Sierra Leone', '', '', FALSE),
    (5, 'Platform Administrator for Django Girls Salone.', 'Community,Python,Web Development', 'PHP,PostgreSQL,Administration', 'advanced', 'Freetown, Sierra Leone', '', '', FALSE);

-- 3. Sample Events & Workshops (Sierra Leone / Freetown GMT)
INSERT INTO events (title, description, event_type, category, event_date, end_date, location, online_link, capacity, status, created_by) VALUES
    ('Intro to Python & Web Basics Workshop', 'A beginner-friendly hands-on workshop introducing Python fundamentals, how the web works, and building your first project step by step.', 'workshop', 'Python', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '7 days') + INTERVAL '10 hours', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '7 days') + INTERVAL '14 hours', 'Freetown, Sierra Leone (ICT Innovation Lab / Hybrid)', 'https://meet.jit.si/DjangoGirlsSalone-PythonWorkshop', 40, 'upcoming', 1),
    ('HTML5, CSS3 & Responsive Layouts Training', 'Practical coding training session on structuring modern responsive web pages using HTML5, CSS3, and Bootstrap 5.', 'training', 'HTML/CSS', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '14 days') + INTERVAL '14 hours', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '14 days') + INTERVAL '17 hours', 'Freetown, Sierra Leone (Tech Hub Hall / Hybrid)', 'https://meet.jit.si/DjangoGirlsSalone-HtmlCssTraining', 35, 'upcoming', 1),
    ('Community Q&A and Project Showcase Meetup', 'An open community meetup for members and mentors in Sierra Leone to share coding progress, demo projects, and ask questions.', 'meetup', 'Community', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '21 days') + INTERVAL '15 hours', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '21 days') + INTERVAL '17 hours', 'Freetown, Sierra Leone (Community Space / Online)', 'https://meet.jit.si/DjangoGirlsSalone-CommunityMeetup', 60, 'upcoming', 1),
    ('Getting Started with Git & GitHub Workshop', 'Introductory version control session covering repositories, commits, pull requests, and team collaboration.', 'workshop', 'Web Development', date_trunc('day', CURRENT_TIMESTAMP - INTERVAL '10 days') + INTERVAL '10 hours', date_trunc('day', CURRENT_TIMESTAMP - INTERVAL '10 days') + INTERVAL '13 hours', 'Freetown, Sierra Leone (ICT Innovation Lab)', '', 30, 'completed', 1),
    ('Women in Tech Salone Networking & Career Event', 'An inspiring community event bringing together beginners, university students, and experienced developers to share tech career pathways in Sierra Leone.', 'event', 'Community', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '28 days') + INTERVAL '11 hours', date_trunc('day', CURRENT_TIMESTAMP + INTERVAL '28 days') + INTERVAL '14 hours', 'Freetown, Sierra Leone (Main Auditorium / Hybrid)', 'https://meet.jit.si/DjangoGirlsSalone-CareerEvent', 80, 'upcoming', 1);

-- 4. Sample Event Registrations
INSERT INTO event_registrations (event_id, user_id, status, attended_at) VALUES
    (1, 3, 'registered', NULL),
    (2, 3, 'registered', NULL),
    (4, 3, 'attended', CURRENT_TIMESTAMP - INTERVAL '10 days'),
    (1, 2, 'registered', NULL);

-- 5. Sample Projects
INSERT INTO projects (title, description, category, repo_url, demo_url, status, created_by) VALUES
    ('Personal Portfolio Starter', 'A clean, responsive starter template for members to publish their first web portfolio.', 'HTML/CSS', 'https://github.com/example/portfolio-starter', '', 'active', 2),
    ('Beginner Blog App Guide', 'Step-by-step sample project demonstrating forms, templates, and database storage.', 'Python', 'https://github.com/example/beginner-blog', '', 'completed', 2);

-- 6. Sample Learning Resources
INSERT INTO resources (title, description, resource_type, category, difficulty_level, url, created_by) VALUES
    ('Python Basics Starter Guide', 'Beginner guide covering variables, loops, functions, and simple scripts.', 'tutorial', 'Python', 'beginner', 'https://docs.python.org/3/tutorial/', 1),
    ('HTML5 & CSS3 Fundamentals', 'Core reference and interactive examples for building structured, styled web pages.', 'guide', 'HTML/CSS', 'beginner', 'https://developer.mozilla.org/en-US/docs/Learn', 1),
    ('PostgreSQL SQL Essentials', 'Introduction to tables, primary keys, foreign keys, and basic SELECT/INSERT queries.', 'document', 'Web Development', 'intermediate', 'https://www.postgresql.org/docs/current/tutorial.html', 1),
    ('Git & GitHub for Beginners', 'Learn how to track code changes, push to GitHub, and collaborate in a team.', 'video', 'Web Development', 'beginner', 'https://docs.github.com/en/get-started', 2);

-- 7. Sample Training Courses
INSERT INTO training_courses (title, description, category, difficulty_level, total_modules, created_by) VALUES
    ('Web Programming Foundations', 'Covers HTML5, CSS3, responsive design, and basic JavaScript.', 'HTML/CSS', 'beginner', 6, 1),
    ('Python for Beginners', 'Step-by-step introduction to Python syntax, logic, and problem solving.', 'Python', 'beginner', 8, 1),
    ('Database & Backend Basics', 'Understanding relational databases, SQL queries, and server-side web apps.', 'Web Development', 'intermediate', 5, 1);

-- 8. Sample Member Training Progress
INSERT INTO member_training_progress (user_id, course_id, completed_modules, progress_percent, status) VALUES
    (3, 1, 3, 50, 'in_progress'),
    (3, 2, 2, 25, 'in_progress'),
    (2, 3, 5, 100, 'completed');

-- 9. Sample Community Posts
INSERT INTO community_posts (user_id, title, content, category, is_pinned) VALUES
    (1, 'Welcome to the Django Girls Salone Community Forum!', 'Introduce yourself, share what you are learning, and ask questions anytime. [INSERT COMMUNITY GUIDELINES]', 'Announcements', TRUE),
    (3, 'Tips for setting up a local development environment?', 'Hello everyone! I am new to web programming. What are your favourite tips for practicing HTML, CSS, and Python every week?', 'Beginner Questions', FALSE);

-- 10. Sample Comments
INSERT INTO comments (post_id, user_id, content) VALUES
    (2, 2, 'Welcome! Start with 30 minutes a day building small pages, and feel free to send a mentorship request if you want help setting up your tools.');

-- 11. Sample Announcements
INSERT INTO announcements (title, content, is_active, created_by) VALUES
    ('Welcome to the New Platform', '[INSERT ORGANISATION ANNOUNCEMENT] Explore upcoming workshops, learning resources, and mentorship opportunities from your dashboard.', TRUE, 1);

-- 12. Sample Mentorship Connection
INSERT INTO mentorships (mentor_id, mentee_id, topic, message, status) VALUES
    (2, 3, 'Getting started with Python & Web Projects', 'Hi! I would love guidance on building my first web project and preparing for workshops.', 'active');
