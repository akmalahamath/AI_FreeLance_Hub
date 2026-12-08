# Database Architecture — TalentAI

This document summarizes the relational schema, automated triggers, views, functions, and stored procedures defined in [`TalentAI/database/talentai_database.sql`](../TalentAI/database/talentai_database.sql).

## 1. Entity-Relationship Overview (14 Tables)
| Group | Tables | Purpose |
| :--- | :--- | :--- |
| **Users & Roles** | `Admin`, `Freelancer`, `Client` | Role-specific accounts with `password_hash` and profile metadata |
| **Skills & Services** | `Skill`, `FreelancerSkill`, `Service`, `FreelancerService` | Taxonomy of AI skills/services and many-to-many freelancer mappings |
| **Projects & Bidding** | `Project`, `ProjectSkill`, `Proposal` | Client projects, required skills, and freelancer proposals |
| **Execution & Finance** | `Assignment`, `Payment`, `Review`, `Dispute` | Accepted proposals, milestone payments, two-way reviews, and admin-moderated disputes |

## 2. Automated Business Logic (10 Triggers)
- **Assignment Lifecycle:** `trg_assignment_before_insert`, `trg_assignment_after_insert`, `trg_assignment_before_update`, `trg_assignment_after_update_project` — validate proposal state and keep `Project.project_status` synchronized.
- **Payment Integrity:** `trg_payment_before_insert`, `trg_payment_before_update` — enforce valid payment amounts and status transitions.
- **Reviews & Disputes:** `trg_review_before_insert`, `trg_review_before_update`, `trg_dispute_before_insert`, `trg_dispute_before_update` — ensure reviews/disputes reference valid assignments/projects and roles.

## 3. Stored Procedures (9) & Skill-Based Matching
- **`sp_find_freelancers_by_project_skills(IN p_project_id INT)`:** Joins `Freelancer`, `FreelancerSkill`, and `ProjectSkill`, computes `fn_freelancer_avg_rating(f.freelancer_id)`, counts matching required skills, and orders candidates by `matching_skill_count DESC, avg_rating DESC`. Used in `TalentAI/client/project-details.php`.
- **`sp_accept_proposal_and_assign`:** Atomically accepts a proposal, creates an assignment, and updates project status.
- **`sp_payment_revenue_report(IN p_from DATE, IN p_to DATE)`:** Aggregates monthly completed revenue by AI service category for `TalentAI/admin/reports.php`.
- **Additional Procedures:** `sp_get_project_proposals`, `sp_get_freelancer_payments`, `sp_update_assignment_status`, `sp_update_payment_status`, `sp_assign_admin_to_dispute`, `sp_resolve_dispute`.

## 4. Views (6) & Scalar Functions (3)
- **Functions:** `fn_total_assignment_payments`, `fn_project_proposal_count`, `fn_freelancer_avg_rating`.
- **Views:** `vw_freelancer_profile_skills`, `vw_client_project_summary`, `vw_freelancer_proposal_summary`, `vw_assignment_payment_summary`, `vw_review_details`, `vw_dispute_details`.
