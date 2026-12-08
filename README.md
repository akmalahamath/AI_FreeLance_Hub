# AI FreeLance Hub — TalentAI

**TalentAI** is a full-stack web-based **AI Projects and Services Freelancing Platform** built with **PHP 8+**, **MariaDB / MySQL**, **HTML5**, **CSS3**, and **Vanilla JavaScript**. It connects clients seeking AI solutions with specialized freelancers, supported by skill-based freelancer recommendations, proposal/assignment workflows, milestone payment tracking, review moderation, and dispute resolution.

---

## 1. Problem Statement
Finding qualified AI specialists and managing end-to-end freelance engagements across disconnected tools leads to poor skill matching, opaque project tracking, and manual dispute/payment handling. **TalentAI** centralizes the entire lifecycle—from project posting and skill-matched freelancer discovery to proposal acceptance, assignment tracking, payments, reviews, and admin-moderated disputes—in a single role-based web application.

## 2. Objectives
- Provide dedicated, role-secured portals for **Clients**, **Freelancers**, and **Administrators**.
- Implement skill-based freelancer recommendations using relational SQL matching (`sp_find_freelancers_by_project_skills`).
- Enforce data integrity and workflow rules at both the application layer (PDO prepared statements, CSRF tokens, session guards) and the database layer (triggers, views, functions, and stored procedures).
- Deliver a responsive, accessible UI without heavy external framework dependencies.

## 3. Main Features
- **Authentication & Role-Based Access Control:** Registration and login for Clients, Freelancers, and Admins with `password_hash()` / `password_verify()`, strict HTTP-only session cookies, and CSRF token verification.
- **Public Marketplace:** Browse featured AI services, open projects, and top-rated freelancers (`index.php`, `projects.php`, `services.php`, `about.php`, `contact.php`).
- **Client Portal (`TalentAI/client/`):** Post projects with required skills, view skill-matched freelancer recommendations, review/accept proposals, manage active assignments, record payments, and submit reviews.
- **Freelancer Portal (`TalentAI/freelancer/`):** Browse open projects, submit proposals, manage skills with proficiency levels, manage offered AI services, track assignments/payments, and view client reviews.
- **Admin Portal (`TalentAI/admin/`):** Manage clients, freelancers, projects, proposals, services, skills, payments, reviews, and disputes, plus generate date-filtered revenue reports (`reports.php`).
- **Automated Database Workflows:** Database triggers validate state transitions (e.g., proposal acceptance → assignment creation → project status update) and enforce business rules.

## 4. Technology Stack
| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 8+ (Modular procedural PHP with PDO) |
| **Database** | MariaDB / MySQL (`talentai_database`) |
| **Frontend** | HTML5, CSS3 (`style.css`, `auth.css`, `dashboard.css`, `forms.css`, `responsive.css`), Vanilla JavaScript (`main.js`, `dashboard.js`, `validation.js`) |
| **Local Server** | XAMPP (Apache + MariaDB/MySQL) or PHP built-in server |

## 5. System Architecture
```text
AI FreeLance Hub/
├── .gitignore
├── README.md
└── TalentAI/
    ├── index.php, about.php, contact.php, projects.php, services.php
    ├── login.php, register.php, logout.php
    ├── config/          # App configuration (config.php) & PDO connection (database.php)
    ├── includes/        # Auth guards, CSRF/flash helpers, header/navbar/sidebar/footer
    ├── actions/         # 11 POST form handlers (login, register, project, proposal, etc.)
    ├── client/          # 10 Client portal pages
    ├── freelancer/      # 12 Freelancer portal pages
    ├── admin/           # 11 Admin portal & reporting pages
    ├── assets/          # CSS, JS, logo, hero & SVG placeholder images
    ├── database/        # talentai_database.sql (schema, seed data, triggers, views, SPs)
    └── uploads/         # Profile images & project file uploads
```

## 6. Database Overview
The database schema (`TalentAI/database/talentai_database.sql`, 1,213 lines) includes:
- **14 Tables:** `Admin`, `Freelancer`, `Client`, `Skill`, `FreelancerSkill`, `Service`, `FreelancerService`, `Project`, `ProjectSkill`, `Proposal`, `Assignment`, `Payment`, `Review`, `Dispute`.
- **10 Triggers:** Enforce valid assignment, payment, review, and dispute state transitions and synchronize project statuses.
- **3 Functions:** `fn_total_assignment_payments`, `fn_project_proposal_count`, `fn_freelancer_avg_rating`.
- **6 Views:** `vw_freelancer_profile_skills`, `vw_client_project_summary`, `vw_freelancer_proposal_summary`, `vw_assignment_payment_summary`, `vw_review_details`, `vw_dispute_details`.
- **9 Stored Procedures:** Includes `sp_accept_proposal_and_assign`, `sp_find_freelancers_by_project_skills` (skill-based matching), `sp_payment_revenue_report`, `sp_assign_admin_to_dispute`, and `sp_resolve_dispute`.

## 7. Installation & Environment Setup
1. **Clone the repository:**
   ```bash
   git clone https://github.com/akmalahamath/AI_FreeLance_Hub.git
   cd AI_FreeLance_Hub
   ```
2. **Import the database:**
   - Start MySQL/MariaDB (e.g., via XAMPP Control Panel).
   - Open phpMyAdmin (`http://localhost/phpmyadmin`) or MySQL CLI and import `TalentAI/database/talentai_database.sql`. This creates `talentai_database` with all tables, triggers, views, stored procedures, and seed data.
3. **Configure database connection:**
   - Inspect `TalentAI/config/config.php`. By default it connects to:
     - `DB_HOST`: `127.0.0.1`
     - `DB_PORT`: `3307` (with automatic fallback to `3306`)
     - `DB_NAME`: `talentai_database`
     - `DB_USER`: `root`
     - `DB_PASS`: `""` (empty)
   - Update `DB_PORT`, `DB_USER`, or `DB_PASS` if your local MySQL/MariaDB setup differs.

## 8. How to Run the Project
### Option A: XAMPP (Recommended)
1. Copy or symlink `TalentAI/` into `C:\xampp\htdocs\TalentAI` (or configure an Apache VirtualHost pointing to `TalentAI/`).
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/TalentAI/` in your browser.

### Option B: PHP Built-in Development Server
```bash
cd TalentAI
php -S localhost:8000
```
Then open `http://localhost:8000/` in your browser.

## 9. Testing Instructions
1. **PHP Syntax Check:**
   ```bash
   find TalentAI -name "*.php" -exec php -l {} \;
   ```
2. **Manual End-to-End Verification:**
   - **Public & Auth:** Visit `index.php`, `projects.php`, `services.php`; register a new Client or Freelancer account and log in/out.
   - **Client Flow:** Post a project with required skills → view recommended freelancers on `client/project-details.php` → accept a proposal → record a payment → leave a review.
   - **Freelancer Flow:** Update skills/services → browse open projects → submit a proposal → track assignment and payment status.
   - **Admin Flow:** Log in as Admin → moderate disputes (`admin/manage-disputes.php`) → generate revenue reports (`admin/reports.php`).

## 10. Group Members & Contribution Allocation
| Member | GitHub Username | Role & Assigned Modules |
| :--- | :--- | :--- |
| **Akmal** (Owner) | `@akmalahamath` | Repository setup, integration, database schema (`talentai_database.sql`), triggers, views, stored procedures, & skill-matching (`client/project-details.php`, `actions/review_action.php`) |
| **Aanjali** | `@Aanjali-C` | Public pages (`index.php`, `about.php`, `contact.php`, `projects.php`, `services.php`, `login.php`, `register.php`), layout partials (`includes/header.php`, `navbar.php`, `sidebar.php`, `footer.php`), CSS & JS validation |
| **Haritharan** | `@Haritharan1608` | Client portal (`TalentAI/client/*.php`) & project/assignment/payment action handlers (`project_action.php`, `assignment_action.php`, `payment_action.php`) |
| **Aliff** | `@aliffzeenathzahara-create` | Freelancer portal (`TalentAI/freelancer/*.php`) & proposal/profile/service/skill action handlers (`proposal_action.php`, `profile_action.php`, `service_action.php`, `skill_action.php`) |
| **Atheef** | `@ahamedatheef0429` | Core configuration (`config/config.php`, `config/database.php`), authentication & CSRF security (`includes/auth_check.php`, `includes/functions.php`, `includes/flash_messages.php`, `login_action.php`, `register_action.php`) |
| **Arfana** | `@alishasanaari` | Admin portal (`TalentAI/admin/*.php`), dispute resolution (`dispute_action.php`), revenue reporting, & QA/documentation |

## 11. Reconstructed Development Timeline (Reporting Reference)
> **Note:** The TalentAI application was developed locally prior to GitHub repository upload on **December 8, 2026**. The schedule below represents the **reconstructed project reporting timeline** for documentation purposes; actual Git commit timestamps reflect the authentic repository upload and review dates.

- **December 2, 2026:** Repository setup, project structure, and core configuration architecture.
- **December 3, 2026:** Frontend layout, responsive CSS, public pages, and client-side form validation.
- **December 4, 2026:** Client and Freelancer portal pages and backend action handlers.
- **December 5, 2026:** Relational database schema, triggers, views, functions, and stored procedures.
- **December 6, 2026:** Skill-based freelancer matching, payment workflows, and Admin moderation/reporting.
- **December 7, 2026:** Security hardening (CSRF, prepared statements, upload checks) and end-to-end validation.
- **December 8, 2026:** Documentation (`README.md`), GitHub branch/PR workflow setup, and final verification.
