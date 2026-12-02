# NexAI – AI Projects and Services Freelancing Platform

**NexAI** is a full-stack web application built with native **HTML5, CSS3, Vanilla JavaScript, PHP, and MySQL** that connects organizations and clients with specialized Artificial Intelligence freelancers across Machine Learning, Deep Learning, Natural Language Processing, Computer Vision, Generative AI, and Data Analytics.

---

## 1. Main Objectives
- Provide a dedicated AI freelancing marketplace rather than a generic freelance board.
- Enable **Freelancers** to manage profiles, curate AI skills & service packages, browse/filter open AI projects, submit proposals, track assignments, and view payments/reviews.
- Enable **Clients** to post AI projects with technical requirements & file attachments, review freelancer proposals, assign specialists, track milestone progress, record payments, and submit verified reviews.
- Enable **Administrators** to oversee platform metrics, moderate user accounts, curate the AI Skills and AI Services catalogues, monitor projects/proposals/reviews, and manage payment records.
- Enforce relational integrity and advanced database automation using MySQL InnoDB constraints, triggers, user-defined functions, views, and stored procedures.

---

## 2. Technologies Used
- **Frontend Structure:** HTML5
- **Styling & Responsive Design:** Pure CSS3 (Custom CSS Grid/Flexbox design system with Dark Navy, White, Blue & Purple accents; zero CSS frameworks)
- **Client-Side Interactivity:** Vanilla JavaScript (form validation, password visibility toggle, live filtering, tabs, modals, mobile drawer, HTML5 Canvas bar charts; zero JS frameworks)
- **Backend Logic:** Native PHP 8.x (PDO with prepared statements, `password_hash()` / `password_verify()`, CSRF tokens, secure session RBAC, MIME-validated file uploads)
- **Database:** MySQL / MariaDB (InnoDB) via XAMPP & phpMyAdmin

---

## 3. Main Features
- **Public Marketplace:** Hero section, AI service categories, featured services, recent open projects, How NexAI Works, live platform statistics, featured talent, testimonials, plus dedicated `Explore Projects` and `Find AI Talent` directories.
- **Role-Based Authentication:** Secure registration, login, logout, session regeneration, and protected role workspaces (`FREELANCER`, `CLIENT`, `ADMIN`).
- **Freelancer Workspace:** Dashboard KPIs, profile & photo upload, AI Skills & Services management, project search/filtering, proposal submission & withdrawal, assignment progress updates, payment history, and client reviews.
- **Client Workspace:** Dashboard KPIs, organization profile & logo upload, project creation/editing/deletion with spec attachments, proposal inspection & acceptance (`sp_create_assignment_from_proposal`), assignment completion, milestone payments, and freelancer reviews.
- **Admin Control Center:** Real-time KPIs & HTML5 Canvas visualizations, freelancer/client account activation & suspension, AI Skills CRUD, AI Services CRUD, and multi-tab platform reports with print support.

---

## 4. User Roles
1. **Freelancer:** Registers as an AI specialist, maintains skills/services, bids on open projects, updates assignment milestones, and reviews clients upon completion.
2. **Client:** Registers as an organization, posts AI project briefs, evaluates proposals, assigns freelancers, releases milestone payments, and rates completed deliveries.
3. **Admin:** Governs users, curates AI Skills and Services catalogues, monitors projects/proposals/reviews, and oversees payment statuses.

---

## 5. Database Overview (`nexai_database`)
The MySQL schema (`database/nexai.sql`) implements **13 normalized InnoDB tables**:
- `Freelancer`, `Client`, `Admin`
- `Skill`, `FreelancerSkill`, `Service`, `FreelancerService`
- `Project`, `ProjectSkill`, `Proposal` (with `UNIQUE (project_id, freelancer_id)`)
- `Assignment` (with composite foreign key `(proposal_id, project_id)` referencing `Proposal(proposal_id, project_id)` so assignments always match the proposal's project)
- `Payment`, `Review` (with `reviewer_type` and `CHECK` constraint enforcing directional reviewer/recipient integrity)

### Advanced SQL Objects
- **Triggers:**
  - `trg_after_assignment_insert` — sets `Project` to `IN_PROGRESS`, accepts selected `Proposal`, rejects competing `PENDING` proposals.
  - `trg_after_assignment_update` — automatically marks `Project` as `COMPLETED` when an assignment completes (or reopens `OPEN` if cancelled).
  - `trg_before_payment_insert` — validates positive amount, blocks payments on cancelled assignments, and generates `transaction_ref`.
  - `trg_after_payment_insert` — advances `ASSIGNED` assignments to `IN_PROGRESS` upon `COMPLETED` payment.
- **User-Defined Functions:** `fn_total_assignment_payments()`, `fn_project_proposal_count()`, `fn_freelancer_avg_rating()`
- **Views:** `vw_freelancer_summary`, `vw_client_project_summary`, `vw_platform_category_stats`
- **Stored Procedures:** `sp_get_project_proposals()`, `sp_get_payment_history()`, `sp_create_assignment_from_proposal()`

---

## 6. Folder Structure
```text
NexAI/
├── index.php
├── about.php
├── projects.php
├── talent.php
├── login.php
├── register.php
├── logout.php
├── README.md
├── config/
│   ├── database.php
│   └── app.php
├── includes/
│   ├── db.php
│   ├── auth.php
│   ├── header.php
│   ├── navbar.php
│   ├── sidebar.php
│   ├── alerts.php
│   └── footer.php
├── actions/
│   ├── auth_action.php
│   ├── freelancer_action.php
│   ├── client_action.php
│   ├── project_action.php
│   ├── proposal_action.php
│   ├── assignment_action.php
│   ├── payment_action.php
│   ├── review_action.php
│   └── admin_action.php
├── freelancer/
│   ├── dashboard.php
│   ├── profile.php
│   ├── projects.php
│   ├── proposals.php
│   └── payments.php
├── client/
│   ├── dashboard.php
│   ├── post-project.php
│   ├── projects.php
│   ├── proposals.php
│   ├── payments.php
│   └── profile.php
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── skills.php
│   ├── services.php
│   └── reports.php
├── assets/
│   ├── css/style.css
│   └── js/script.js
├── images/
│   └── hero-ai.svg
├── uploads/
│   ├── profiles/
│   └── projects/
└── database/
    └── nexai.sql
```

---

## 7. Installation & XAMPP Configuration Instructions
1. **Install XAMPP** (PHP 8.0+ and MariaDB/MySQL).
2. **Clone or copy** the repository into your XAMPP web root as `NexAI`:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/akmalahamath/AI_FreeLance_Hub.git NexAI
   ```
3. **Start Apache & MySQL** in the XAMPP Control Panel.
4. **Database Connection Configuration:**
   - By default, `config/database.php` connects to `127.0.0.1` (`root`, empty password) on ports `3307` or `3306` for `nexai_database`.
   - If your MySQL server uses a custom username, password, or port, create a gitignored `config/config.local.php`:
     ```php
     <?php
     define('DB_HOST', '127.0.0.1');
     define('DB_PORT', 3306);
     define('DB_NAME', 'nexai_database');
     define('DB_USER', 'your_user');
     define('DB_PASS', 'your_password');
     ```

---

## 8. Database Import Instructions (phpMyAdmin)
1. Open `http://localhost/phpmyadmin`.
2. Click **Import** in the top navigation bar.
3. Choose `NexAI/database/nexai.sql`.
4. Click **Go** to create `nexai_database`, all 13 tables, triggers, functions, views, stored procedures, and sample AI data.

---

## 9. Default Admin & Demo Accounts
After importing `database/nexai.sql`, open `http://localhost/NexAI/` in your browser.

| Role | Email | Password |
| :--- | :--- | :--- |
| **Super Admin** | `admin@nexai.io` | `Admin@2026` |
| **Freelancer** | `elena.vance@nexai.dev` | `NexAI@2026` |
| **Client** | `priya@aetherhealth.io` | `NexAI@2026` |

> **Security Tip:** Change default passwords or register a new admin hash via `password_hash()` before any public deployment.

---

## 10. GitHub Repository & Team Collaboration
- **Repository:** [https://github.com/akmalahamath/AI_FreeLance_Hub.git](https://github.com/akmalahamath/AI_FreeLance_Hub.git)
- **Group Members & Assigned Branches:**
  - **Member 1 – `akmalahamath` (Team Leader)** · Branch `27109001`: Project coordination, project structure, homepage & shared components, database integration, Admin dashboard, testing, README.
  - **Member 2 – `ahamedatheef0429`** · Branch `27109002`: User registration, login/logout, PHP authentication, session management, freelancer profile.
  - **Member 3 – `aliffzeenathzahara-create`** · Branch `27109103`: AI skills management, AI services management, freelancer skills & services, search & filtering.
  - **Member 4 – `alishasanaari`** · Branch `27109088`: Client dashboard, project creation, project browsing/details, proposal submission & management.
  - **Member 5 – `Haritharan1608`** · Branch `27107669`: Assignment management, project progress tracking, payment records, reviews & ratings, reports.
