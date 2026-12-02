# Student Study Group Portal

A full-stack web application built with **PHP**, **MySQL**, **HTML5**, **CSS3**, and **JavaScript** that enables university students to create, discover, and manage course-based study groups, alongside a dedicated Admin Dashboard for system administration and analytics.

- **Live Demo:** [studygroupportal.infy.click](https://studygroupportal.infy.click/)
- **Video Walkthrough:** [Watch Demo](https://drive.google.com/file/d/1M1NSwv4Hs17uEEy2X1ISAoP1hg4UxLqh/view?usp=sharing)

---

## Key Features

### Student Portal
- **Authentication & Profile:** Session-based login/logout with role-based redirection (`student` vs. `admin`), password visibility toggle, and a user profile showing memberships and created groups.
- **Group Discovery & Joining:** Browse available study groups, filter by subject, search by name, view live member counts, and submit join requests with capacity and duplicate checks.
- **Group Creator Tools:**
  - Create, edit, and delete study groups (`create_group.php`, `edit_group.php`, `manage_group.php`).
  - Approve, reject, or remove members while enforcing `max_members` capacity (`1 + approved`).
  - Publish, edit, and delete member-only group announcements (`create_announcement.php`, `edit_announcement.php`).

### Admin Dashboard (`admin/`)
- **Live Analytics:** Real-time statistics and Google Charts bar visualization.
- **Full CRUD Management:** Manage subjects, study groups, membership approvals, announcements, and user roles.
- **Theme Support:** Cookie-persisted Dark Mode toggle (`light` / `dark`).

---

## Security & Database Architecture
- **Relational Schema (`study_portal`):** 5 normalized tables (`users`, `subjects`, `study_groups`, `memberships`, `announcements`) with foreign keys (`ON DELETE CASCADE`) and a composite `UNIQUE(group_id, username)` constraint.
- **Security Practices:**
  - Parameterized queries using `mysqli_prepare()` and `mysqli_stmt_bind_param()` to prevent SQL Injection.
  - Output escaping via `htmlspecialchars()` to mitigate XSS.
  - Server-side ownership and session authorization checks before all create, update, and delete operations.

---

## Local Setup Instructions
1. Clone the repository into your local server directory (`htdocs` for MAMP/XAMPP).
2. Open **phpMyAdmin**, create a database named `study_portal`, and import `database.sql`.
3. Update database credentials in `includes/db.php` if needed (`$servername`, `$username`, `$password`, `$dbname`).
4. Start Apache and MySQL, then open `http://localhost/study-group-portal/` in your browser.

---

## Contributors
- **Doaa AL-hejaili** – Group Creator Tools Module (Group & Announcement CRUD, Member Capacity & Authorization Logic)
- **Lina Alanazi** – Admin Dashboard, Analytics, Styling & Deployment
- **Lujain Alqarni** – Group Discovery, Browsing & Join Request Handling
- **Layali Alawartani** – Authentication & User Profile Module