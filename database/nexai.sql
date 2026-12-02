-- =====================================================================
-- NexAI - AI Projects and Services Freelancing Platform
-- Database Name: nexai_database
-- Engine: InnoDB (MySQL 8.0+ / MariaDB 10.4+ compatible)
-- Includes: 13 Normalized Tables, Constraints, 3 Triggers,
--           3 User-Defined Functions, 3 Views, 3 Stored Procedures,
--           and Realistic AI Sample Data
-- =====================================================================

CREATE DATABASE IF NOT EXISTS nexai_database
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE nexai_database;

SET FOREIGN_KEY_CHECKS = 0;

DROP TRIGGER IF EXISTS trg_after_assignment_insert;
DROP TRIGGER IF EXISTS trg_after_assignment_update;
DROP TRIGGER IF EXISTS trg_before_payment_insert;
DROP TRIGGER IF EXISTS trg_after_payment_insert;

DROP PROCEDURE IF EXISTS sp_get_project_proposals;
DROP PROCEDURE IF EXISTS sp_get_payment_history;
DROP PROCEDURE IF EXISTS sp_create_assignment_from_proposal;

DROP FUNCTION IF EXISTS fn_total_assignment_payments;
DROP FUNCTION IF EXISTS fn_project_proposal_count;
DROP FUNCTION IF EXISTS fn_freelancer_avg_rating;

DROP VIEW IF EXISTS vw_freelancer_summary;
DROP VIEW IF EXISTS vw_client_project_summary;
DROP VIEW IF EXISTS vw_platform_category_stats;

DROP TABLE IF EXISTS Review;
DROP TABLE IF EXISTS Payment;
DROP TABLE IF EXISTS Assignment;
DROP TABLE IF EXISTS Proposal;
DROP TABLE IF EXISTS ProjectSkill;
DROP TABLE IF EXISTS Project;
DROP TABLE IF EXISTS FreelancerService;
DROP TABLE IF EXISTS Service;
DROP TABLE IF EXISTS FreelancerSkill;
DROP TABLE IF EXISTS Skill;
DROP TABLE IF EXISTS Admin;
DROP TABLE IF EXISTS Client;
DROP TABLE IF EXISTS Freelancer;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. Freelancer Table
-- =====================================================================
CREATE TABLE Freelancer (
    freelancer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    country VARCHAR(80) NOT NULL,
    hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    professional_title VARCHAR(150) DEFAULT 'AI & Machine Learning Specialist',
    bio TEXT,
    phone VARCHAR(30),
    portfolio_url VARCHAR(255),
    profile_image VARCHAR(255),
    availability_status ENUM('AVAILABLE','BUSY','UNAVAILABLE') NOT NULL DEFAULT 'AVAILABLE',
    account_status ENUM('ACTIVE','SUSPENDED','PENDING') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_freelancer_hourly_rate CHECK (hourly_rate >= 0)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. Client Table
-- =====================================================================
CREATE TABLE Client (
    client_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organisation_name VARCHAR(160) NOT NULL,
    contact_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    country VARCHAR(80) NOT NULL,
    phone VARCHAR(30),
    client_type ENUM('INDIVIDUAL','STARTUP','SME','ENTERPRISE','NON_PROFIT') NOT NULL DEFAULT 'STARTUP',
    industry VARCHAR(100),
    website_url VARCHAR(255),
    description TEXT,
    profile_image VARCHAR(255),
    account_status ENUM('ACTIVE','SUSPENDED','PENDING') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- 3. Admin Table
-- =====================================================================
CREATE TABLE Admin (
    admin_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    admin_role ENUM('SUPER_ADMIN','ADMIN','MODERATOR') NOT NULL DEFAULT 'ADMIN',
    account_status ENUM('ACTIVE','DISABLED') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- 4. Skill Table (Admin 1:M Skill)
-- =====================================================================
CREATE TABLE Skill (
    skill_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    skill_name VARCHAR(100) NOT NULL UNIQUE,
    skill_category ENUM(
        'Machine Learning',
        'Deep Learning',
        'Natural Language Processing',
        'Computer Vision',
        'Generative AI',
        'Data Analytics',
        'MLOps & Deployment',
        'Other'
    ) NOT NULL DEFAULT 'Machine Learning',
    description VARCHAR(500),
    admin_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_skill_admin FOREIGN KEY (admin_id)
        REFERENCES Admin(admin_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_skill_category (skill_category)
) ENGINE=InnoDB;

-- =====================================================================
-- 5. FreelancerSkill Bridge Table (Freelancer M:N Skill)
-- =====================================================================
CREATE TABLE FreelancerSkill (
    freelancer_id INT UNSIGNED NOT NULL,
    skill_id INT UNSIGNED NOT NULL,
    proficiency_level ENUM('Beginner','Intermediate','Advanced','Expert') NOT NULL DEFAULT 'Intermediate',
    years_experience DECIMAL(4,1) NOT NULL DEFAULT 1.0,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (freelancer_id, skill_id),
    CONSTRAINT fk_fs_freelancer FOREIGN KEY (freelancer_id)
        REFERENCES Freelancer(freelancer_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fs_skill FOREIGN KEY (skill_id)
        REFERENCES Skill(skill_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_fs_years CHECK (years_experience >= 0)
) ENGINE=InnoDB;

-- =====================================================================
-- 6. Service Table (Admin 1:M Service)
-- =====================================================================
CREATE TABLE Service (
    service_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(120) NOT NULL UNIQUE,
    service_category ENUM(
        'Machine Learning',
        'Deep Learning',
        'Natural Language Processing',
        'Computer Vision',
        'Generative AI',
        'Data Analytics',
        'AI Automation',
        'AI Consulting'
    ) NOT NULL DEFAULT 'Machine Learning',
    description TEXT NOT NULL,
    admin_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_service_admin FOREIGN KEY (admin_id)
        REFERENCES Admin(admin_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_service_category (service_category)
) ENGINE=InnoDB;

-- =====================================================================
-- 7. FreelancerService Bridge Table (Freelancer M:N Service)
-- =====================================================================
CREATE TABLE FreelancerService (
    freelancer_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    custom_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    service_tagline VARCHAR(300),
    PRIMARY KEY (freelancer_id, service_id),
    CONSTRAINT fk_fsvc_freelancer FOREIGN KEY (freelancer_id)
        REFERENCES Freelancer(freelancer_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_fsvc_service FOREIGN KEY (service_id)
        REFERENCES Service(service_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_fsvc_rate CHECK (custom_rate >= 0),
    CONSTRAINT chk_fsvc_days CHECK (delivery_days >= 1)
) ENGINE=InnoDB;

-- =====================================================================
-- 8. Project Table (Client 1:M Project, Service 1:M Project)
-- =====================================================================
CREATE TABLE Project (
    project_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    project_title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    requirements TEXT,
    budget DECIMAL(12,2) NOT NULL,
    deadline DATE NOT NULL,
    attachment_path VARCHAR(255) DEFAULT NULL,
    project_status ENUM('OPEN','IN_PROGRESS','COMPLETED','CANCELLED','ON_HOLD') NOT NULL DEFAULT 'OPEN',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_project_client FOREIGN KEY (client_id)
        REFERENCES Client(client_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_project_service FOREIGN KEY (service_id)
        REFERENCES Service(service_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_project_budget CHECK (budget > 0),
    INDEX idx_project_status (project_status),
    INDEX idx_project_deadline (deadline)
) ENGINE=InnoDB;

-- =====================================================================
-- 9. ProjectSkill Bridge Table (Project M:N Skill)
-- =====================================================================
CREATE TABLE ProjectSkill (
    project_id INT UNSIGNED NOT NULL,
    skill_id INT UNSIGNED NOT NULL,
    required_level ENUM('Beginner','Intermediate','Advanced','Expert') NOT NULL DEFAULT 'Intermediate',
    PRIMARY KEY (project_id, skill_id),
    CONSTRAINT fk_ps_project FOREIGN KEY (project_id)
        REFERENCES Project(project_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ps_skill FOREIGN KEY (skill_id)
        REFERENCES Skill(skill_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 10. Proposal Table (Project 1:M Proposal, Freelancer 1:M Proposal)
-- =====================================================================
CREATE TABLE Proposal (
    proposal_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
    proposed_amount DECIMAL(12,2) NOT NULL,
    estimated_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    proposal_description TEXT NOT NULL,
    proposal_status ENUM('PENDING','ACCEPTED','REJECTED','WITHDRAWN') NOT NULL DEFAULT 'PENDING',
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_proposal_project FOREIGN KEY (project_id)
        REFERENCES Project(project_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_proposal_freelancer FOREIGN KEY (freelancer_id)
        REFERENCES Freelancer(freelancer_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_proposal_amount CHECK (proposed_amount > 0),
    CONSTRAINT chk_proposal_days CHECK (estimated_days > 0),
    CONSTRAINT uq_proposal_project_freelancer UNIQUE (project_id, freelancer_id),
    CONSTRAINT uq_proposal_id_project UNIQUE (proposal_id, project_id),
    INDEX idx_proposal_status (proposal_status)
) ENGINE=InnoDB;

-- =====================================================================
-- 11. Assignment Table (Proposal 1:0..1 Assignment, Project 1:M Assignment)
-- Enforces that assignment refers to a proposal for the SAME project
-- via composite foreign key (proposal_id, project_id).
-- =====================================================================
CREATE TABLE Assignment (
    assignment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    proposal_id INT UNSIGNED NOT NULL UNIQUE,
    assigned_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    milestone_notes VARCHAR(500) DEFAULT NULL,
    assignment_status ENUM('ASSIGNED','IN_PROGRESS','SUBMITTED','COMPLETED','CANCELLED') NOT NULL DEFAULT 'ASSIGNED',
    completed_date DATETIME DEFAULT NULL,
    CONSTRAINT fk_assignment_project FOREIGN KEY (project_id)
        REFERENCES Project(project_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_assignment_proposal_project FOREIGN KEY (proposal_id, project_id)
        REFERENCES Proposal(proposal_id, project_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_assignment_progress CHECK (progress_percent BETWEEN 0 AND 100),
    INDEX idx_assignment_status (assignment_status)
) ENGINE=InnoDB;

-- =====================================================================
-- 12. Payment Table (Assignment 1:M Payment)
-- =====================================================================
CREATE TABLE Payment (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('Card','Bank Transfer','PayPal','Escrow Release') NOT NULL DEFAULT 'Escrow Release',
    payment_status ENUM('PENDING','COMPLETED','FAILED','REFUNDED') NOT NULL DEFAULT 'PENDING',
    transaction_ref VARCHAR(100) UNIQUE,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes VARCHAR(400),
    CONSTRAINT fk_payment_assignment FOREIGN KEY (assignment_id)
        REFERENCES Assignment(assignment_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_payment_amount CHECK (amount > 0),
    INDEX idx_payment_status (payment_status),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB;

-- =====================================================================
-- 13. Review Table (Project 1:M, Client 1:M, Freelancer 1:M)
-- Reviewer & recipient enforced with reviewer_type + nullable target FKs
-- and CHECK constraint.
-- =====================================================================
CREATE TABLE Review (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    client_id INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
    reviewer_type ENUM('CLIENT','FREELANCER') NOT NULL,
    reviewed_client_id INT UNSIGNED NULL,
    reviewed_freelancer_id INT UNSIGNED NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_review_project FOREIGN KEY (project_id)
        REFERENCES Project(project_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_review_client FOREIGN KEY (client_id)
        REFERENCES Client(client_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_review_freelancer FOREIGN KEY (freelancer_id)
        REFERENCES Freelancer(freelancer_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_review_target_client FOREIGN KEY (reviewed_client_id)
        REFERENCES Client(client_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_review_target_freelancer FOREIGN KEY (reviewed_freelancer_id)
        REFERENCES Freelancer(freelancer_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT chk_review_direction CHECK (
        (reviewer_type = 'CLIENT' AND reviewed_freelancer_id IS NOT NULL AND reviewed_client_id IS NULL AND reviewed_freelancer_id = freelancer_id)
        OR
        (reviewer_type = 'FREELANCER' AND reviewed_client_id IS NOT NULL AND reviewed_freelancer_id IS NULL AND reviewed_client_id = client_id)
    ),
    CONSTRAINT uq_review_project_type UNIQUE (project_id, reviewer_type)
) ENGINE=InnoDB;

-- =====================================================================
-- USER-DEFINED FUNCTIONS
-- =====================================================================
DELIMITER $$

CREATE FUNCTION fn_total_assignment_payments(p_assignment_id INT UNSIGNED)
RETURNS DECIMAL(12,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0.00;
    SELECT COALESCE(SUM(amount), 0.00)
      INTO v_total
      FROM Payment
     WHERE assignment_id = p_assignment_id
       AND payment_status = 'COMPLETED';
    RETURN v_total;
END$$

CREATE FUNCTION fn_project_proposal_count(p_project_id INT UNSIGNED)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT DEFAULT 0;
    SELECT COUNT(*)
      INTO v_count
      FROM Proposal
     WHERE project_id = p_project_id
       AND proposal_status <> 'WITHDRAWN';
    RETURN v_count;
END$$

CREATE FUNCTION fn_freelancer_avg_rating(p_freelancer_id INT UNSIGNED)
RETURNS DECIMAL(3,2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_avg DECIMAL(3,2) DEFAULT 0.00;
    SELECT COALESCE(ROUND(AVG(rating), 2), 0.00)
      INTO v_avg
      FROM Review
     WHERE freelancer_id = p_freelancer_id
       AND reviewer_type = 'CLIENT';
    RETURN v_avg;
END$$

-- =====================================================================
-- TRIGGERS
-- =====================================================================

-- Trigger 1: When an assignment is created, mark project IN_PROGRESS,
-- accept the selected proposal, and reject competing pending proposals.
CREATE TRIGGER trg_after_assignment_insert
AFTER INSERT ON Assignment
FOR EACH ROW
BEGIN
    IF NEW.assignment_status <> 'CANCELLED' THEN
        UPDATE Project
           SET project_status = 'IN_PROGRESS'
         WHERE project_id = NEW.project_id
           AND project_status = 'OPEN';

        UPDATE Proposal
           SET proposal_status = 'ACCEPTED'
         WHERE proposal_id = NEW.proposal_id;

        UPDATE Proposal
           SET proposal_status = 'REJECTED'
         WHERE project_id = NEW.project_id
           AND proposal_id <> NEW.proposal_id
           AND proposal_status = 'PENDING';
    END IF;
END$$

-- Trigger 2: When an assignment is updated to COMPLETED (or CANCELLED),
-- automatically synchronize the parent project status.
CREATE TRIGGER trg_after_assignment_update
AFTER UPDATE ON Assignment
FOR EACH ROW
BEGIN
    IF NEW.assignment_status = 'COMPLETED' AND OLD.assignment_status <> 'COMPLETED' THEN
        UPDATE Project
           SET project_status = 'COMPLETED'
         WHERE project_id = NEW.project_id;
    ELSEIF NEW.assignment_status = 'CANCELLED' AND OLD.assignment_status <> 'CANCELLED' THEN
        UPDATE Project
           SET project_status = 'OPEN'
         WHERE project_id = NEW.project_id
           AND project_status = 'IN_PROGRESS';
    END IF;
END$$

-- Trigger 3: Validate payment amount & status before insert
CREATE TRIGGER trg_before_payment_insert
BEFORE INSERT ON Payment
FOR EACH ROW
BEGIN
    DECLARE v_assign_status VARCHAR(20);
    IF NEW.amount <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Payment amount must be greater than zero.';
    END IF;

    SELECT assignment_status INTO v_assign_status
      FROM Assignment
     WHERE assignment_id = NEW.assignment_id;

    IF v_assign_status = 'CANCELLED' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cannot record a payment for a cancelled assignment.';
    END IF;

    IF NEW.transaction_ref IS NULL OR NEW.transaction_ref = '' THEN
        SET NEW.transaction_ref = CONCAT('NX-', UPPER(SUBSTRING(REPLACE(UUID(), '-', ''), 1, 12)));
    END IF;
END$$

-- Trigger 4: When a COMPLETED payment is recorded on an ASSIGNED assignment,
-- automatically move assignment_status to IN_PROGRESS.
CREATE TRIGGER trg_after_payment_insert
AFTER INSERT ON Payment
FOR EACH ROW
BEGIN
    IF NEW.payment_status = 'COMPLETED' THEN
        UPDATE Assignment
           SET assignment_status = 'IN_PROGRESS',
               progress_percent = IF(progress_percent < 10, 10, progress_percent)
         WHERE assignment_id = NEW.assignment_id
           AND assignment_status = 'ASSIGNED';
    END IF;
END$$

-- =====================================================================
-- VIEWS
-- =====================================================================

CREATE VIEW vw_freelancer_summary AS
SELECT
    f.freelancer_id,
    f.full_name,
    f.email,
    f.country,
    f.hourly_rate,
    f.professional_title,
    f.availability_status,
    f.account_status,
    f.profile_image,
    (SELECT COUNT(*) FROM FreelancerSkill fs WHERE fs.freelancer_id = f.freelancer_id) AS skill_count,
    (SELECT COUNT(*) FROM FreelancerService fsv WHERE fsv.freelancer_id = f.freelancer_id) AS service_count,
    (SELECT COUNT(*) FROM Proposal p WHERE p.freelancer_id = f.freelancer_id) AS total_proposals,
    (SELECT COUNT(*)
       FROM Assignment a
       JOIN Proposal p ON a.proposal_id = p.proposal_id
      WHERE p.freelancer_id = f.freelancer_id
        AND a.assignment_status IN ('ASSIGNED','IN_PROGRESS','SUBMITTED')) AS active_assignments,
    (SELECT COUNT(*)
       FROM Assignment a
       JOIN Proposal p ON a.proposal_id = p.proposal_id
      WHERE p.freelancer_id = f.freelancer_id
        AND a.assignment_status = 'COMPLETED') AS completed_assignments,
    (SELECT COALESCE(SUM(pay.amount), 0.00)
       FROM Payment pay
       JOIN Assignment a ON pay.assignment_id = a.assignment_id
       JOIN Proposal p ON a.proposal_id = p.proposal_id
      WHERE p.freelancer_id = f.freelancer_id
        AND pay.payment_status = 'COMPLETED') AS total_earnings,
    fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating
FROM Freelancer f;

CREATE VIEW vw_client_project_summary AS
SELECT
    pr.project_id,
    pr.client_id,
    c.organisation_name,
    c.contact_name,
    pr.project_title,
    pr.service_id,
    s.service_name,
    s.service_category,
    pr.budget,
    pr.deadline,
    pr.project_status,
    pr.created_at,
    fn_project_proposal_count(pr.project_id) AS proposal_count,
    a.assignment_id,
    a.assignment_status,
    a.progress_percent,
    f.freelancer_id AS assigned_freelancer_id,
    f.full_name AS assigned_freelancer_name,
    COALESCE(fn_total_assignment_payments(a.assignment_id), 0.00) AS total_paid
FROM Project pr
JOIN Client c ON pr.client_id = c.client_id
JOIN Service s ON pr.service_id = s.service_id
LEFT JOIN Assignment a ON pr.project_id = a.project_id AND a.assignment_status <> 'CANCELLED'
LEFT JOIN Proposal p ON a.proposal_id = p.proposal_id
LEFT JOIN Freelancer f ON p.freelancer_id = f.freelancer_id;

CREATE VIEW vw_platform_category_stats AS
SELECT
    s.service_category,
    COUNT(DISTINCT s.service_id) AS total_services,
    COUNT(DISTINCT pr.project_id) AS total_projects,
    COALESCE(SUM(pr.budget), 0.00) AS total_budget_volume,
    COUNT(DISTINCT p.proposal_id) AS total_proposals
FROM Service s
LEFT JOIN Project pr ON s.service_id = pr.service_id
LEFT JOIN Proposal p ON pr.project_id = p.project_id
GROUP BY s.service_category;

-- =====================================================================
-- STORED PROCEDURES
-- =====================================================================

-- Procedure 1: Retrieve all proposals for a selected project with freelancer metrics
CREATE PROCEDURE sp_get_project_proposals(IN p_project_id INT UNSIGNED)
BEGIN
    SELECT
        p.proposal_id,
        p.project_id,
        p.freelancer_id,
        p.proposed_amount,
        p.estimated_days,
        p.proposal_description,
        p.proposal_status,
        p.submitted_at,
        f.full_name,
        f.email,
        f.country,
        f.hourly_rate,
        f.professional_title,
        f.profile_image,
        fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
        (SELECT GROUP_CONCAT(sk.skill_name ORDER BY sk.skill_name SEPARATOR ', ')
           FROM FreelancerSkill fs
           JOIN Skill sk ON fs.skill_id = sk.skill_id
          WHERE fs.freelancer_id = f.freelancer_id) AS skills_list
    FROM Proposal p
    JOIN Freelancer f ON p.freelancer_id = f.freelancer_id
    WHERE p.project_id = p_project_id
    ORDER BY
        CASE p.proposal_status
            WHEN 'ACCEPTED' THEN 1
            WHEN 'PENDING' THEN 2
            WHEN 'REJECTED' THEN 3
            ELSE 4
        END,
        p.submitted_at DESC;
END$$

-- Procedure 2: Retrieve payment history for a selected FREELANCER, CLIENT, or ALL
CREATE PROCEDURE sp_get_payment_history(
    IN p_role VARCHAR(20),
    IN p_user_id INT UNSIGNED
)
BEGIN
    SELECT
        pay.payment_id,
        pay.assignment_id,
        pay.amount,
        pay.payment_method,
        pay.payment_status,
        pay.transaction_ref,
        pay.payment_date,
        pay.notes,
        pr.project_id,
        pr.project_title,
        prop.proposed_amount AS agreed_amount,
        fn_total_assignment_payments(a.assignment_id) AS total_assignment_paid,
        c.client_id,
        c.organisation_name,
        f.freelancer_id,
        f.full_name AS freelancer_name
    FROM Payment pay
    JOIN Assignment a ON pay.assignment_id = a.assignment_id
    JOIN Proposal prop ON a.proposal_id = prop.proposal_id
    JOIN Project pr ON a.project_id = pr.project_id
    JOIN Client c ON pr.client_id = c.client_id
    JOIN Freelancer f ON prop.freelancer_id = f.freelancer_id
    WHERE (UPPER(p_role) = 'ADMIN' OR UPPER(p_role) = 'ALL')
       OR (UPPER(p_role) = 'FREELANCER' AND f.freelancer_id = p_user_id)
       OR (UPPER(p_role) = 'CLIENT' AND c.client_id = p_user_id)
    ORDER BY pay.payment_date DESC, pay.payment_id DESC;
END$$

-- Procedure 3: Accept a proposal and create an assignment atomically
CREATE PROCEDURE sp_create_assignment_from_proposal(IN p_proposal_id INT UNSIGNED)
BEGIN
    DECLARE v_project_id INT UNSIGNED;
    DECLARE v_prop_status VARCHAR(20);
    DECLARE v_active_count INT DEFAULT 0;

    SELECT project_id, proposal_status
      INTO v_project_id, v_prop_status
      FROM Proposal
     WHERE proposal_id = p_proposal_id;

    IF v_project_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal not found.';
    END IF;

    IF v_prop_status <> 'PENDING' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only pending proposals can be accepted.';
    END IF;

    SELECT COUNT(*)
      INTO v_active_count
      FROM Assignment
     WHERE project_id = v_project_id
       AND assignment_status <> 'CANCELLED';

    IF v_active_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This project already has an active freelancer assignment.';
    END IF;

    INSERT INTO Assignment (project_id, proposal_id, assigned_date, progress_percent, assignment_status, milestone_notes)
    VALUES (v_project_id, p_proposal_id, NOW(), 5, 'ASSIGNED', 'Assignment initialized upon proposal acceptance.');
END$$

DELIMITER ;

-- =====================================================================
-- SAMPLE DATA (At least 10 realistic AI records per main table)
-- Demo Passwords:
--   Admins:      Admin@2026
--   Freelancers: NexAI@2026
--   Clients:     NexAI@2026
-- =====================================================================

-- 1. Admins (10 records)
INSERT INTO Admin (admin_id, full_name, email, password_hash, admin_role, account_status) VALUES
(1,  'Akmal Ahamath',       'admin@nexai.io',        '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'SUPER_ADMIN', 'ACTIVE'),
(2,  'Ahamed Atheef',       'atheef.admin@nexai.io', '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'ADMIN',       'ACTIVE'),
(3,  'Zeenath Zahara',      'zeenath.admin@nexai.io','$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'ADMIN',       'ACTIVE'),
(4,  'Alisha Sanaari',      'alisha.admin@nexai.io', '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'ADMIN',       'ACTIVE'),
(5,  'Haritharan K.',       'hari.admin@nexai.io',   '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'MODERATOR',   'ACTIVE'),
(6,  'Dr. Kavinda Perera',  'kavinda.mod@nexai.io',  '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'MODERATOR',   'ACTIVE'),
(7,  'Nadia Fernando',      'nadia.ops@nexai.io',    '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'ADMIN',       'ACTIVE'),
(8,  'Rohan Wijesekera',    'rohan.trust@nexai.io',  '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'MODERATOR',   'ACTIVE'),
(9,  'Shalini Ratnayake',   'shalini.qa@nexai.io',   '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'MODERATOR',   'ACTIVE'),
(10, 'Tariq Jayawardena',   'tariq.audit@nexai.io',  '$2y$10$2XecbGV8v6AQ5mdCW3prvuZk1QiIEvXn/HryWbHPFX8fA67fjafOi', 'ADMIN',       'ACTIVE');

-- 2. Freelancers (10 records)
INSERT INTO Freelancer (freelancer_id, full_name, email, password_hash, country, hourly_rate, professional_title, bio, phone, portfolio_url, availability_status, account_status) VALUES
(1,  'Dr. Elena Vance',      'elena.vance@nexai.dev',    '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'United Kingdom', 95.00,  'Lead NLP & LLM Architect', 'PhD in Computational Linguistics with 8+ years designing RAG pipelines, enterprise chatbots, and custom transformer fine-tuning.', '+44 7700 900101', 'https://github.com/elenavance-ai', 'AVAILABLE', 'ACTIVE'),
(2,  'Kasun Rajapaksa',      'kasun.ml@nexai.dev',       '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Sri Lanka',      55.00,  'Senior Machine Learning Engineer', 'Specialized in gradient boosted tabular models, fraud detection pipelines, and scalable FastAPI inference endpoints.', '+94 77 234 5678', 'https://github.com/kasun-ml', 'AVAILABLE', 'ACTIVE'),
(3,  'Aarav Mehta',          'aarav.cv@nexai.dev',       '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'India',          65.00,  'Computer Vision & Edge AI Specialist', 'Built real-time YOLOv8 defect inspection and OCR document intelligence systems deployed on NVIDIA Jetson.', '+91 98200 11223', 'https://github.com/aarav-vision', 'AVAILABLE', 'ACTIVE'),
(4,  'Sophia Chen',          'sophia.genai@nexai.dev',   '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Singapore',      110.00, 'Generative AI & Multi-Agent Systems Engineer', 'Designs autonomous multi-agent workflows, LangGraph orchestrations, and multimodal enterprise assistants.', '+65 9123 4567', 'https://github.com/sophiachen-ai', 'BUSY', 'ACTIVE'),
(5,  'Marcus Thorne',        'marcus.data@nexai.dev',    '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Canada',         80.00,  'Principal Data Scientist & Forecasting Lead', '10 years in retail demand forecasting, customer churn modeling, and causal uplift analytics.', '+1 416 555 0192', 'https://github.com/mthorne-ds', 'AVAILABLE', 'ACTIVE'),
(6,  'Fathima Nuzha',        'fathima.nlp@nexai.dev',    '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Sri Lanka',      48.00,  'Applied AI & Conversational Bot Developer', 'Crafts multilingual NLP classifiers, sentiment engines, and WhatsApp/Web RAG assistants.', '+94 71 889 4411', 'https://github.com/fnuzha-ai', 'AVAILABLE', 'ACTIVE'),
(7,  'Liam O\'Connor',       'liam.dl@nexai.dev',        '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Ireland',        90.00,  'Deep Learning & Audio/Speech AI Engineer', 'Expert in PyTorch acoustic modeling, Whisper fine-tuning, and speaker diarization systems.', '+353 87 654 3210', 'https://github.com/liam-speech', 'AVAILABLE', 'ACTIVE'),
(8,  'Yuki Takahashi',       'yuki.mlops@nexai.dev',     '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Japan',          105.00, 'MLOps & Distributed Training Architect', 'Automates Kubeflow, MLflow, Docker GPU clusters, and low-latency Triton model serving.', '+81 90 1234 5678', 'https://github.com/yukimlops', 'AVAILABLE', 'ACTIVE'),
(9,  'Amara Okafor',         'amara.bi@nexai.dev',       '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Germany',        72.00,  'AI Data Analytics & BI Consultant', 'Transforms raw warehouse telemetry into predictive KPI dashboards and automated anomaly alerts.', '+49 170 1234567', 'https://github.com/amara-analytics', 'AVAILABLE', 'ACTIVE'),
(10, 'Daniel Silva',         'daniel.cv@nexai.dev',      '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Australia',      85.00,  'Medical Imaging & Deep Learning Researcher', 'Develops DICOM segmentation pipelines, U-Net architectures, and explainable Grad-CAM diagnostics.', '+61 412 345 678', 'https://github.com/dsilva-medai', 'AVAILABLE', 'ACTIVE');

-- 3. Clients (10 records)
INSERT INTO Client (client_id, organisation_name, contact_name, email, password_hash, country, phone, client_type, industry, website_url, description, account_status) VALUES
(1,  'Aether Health Systems',    'Dr. Priya Menon',     'priya@aetherhealth.io',    '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'United Kingdom', '+44 20 7946 0110', 'ENTERPRISE', 'Healthcare AI', 'https://aetherhealth.io', 'Digital diagnostics and clinical decision support provider.', 'ACTIVE'),
(2,  'Ceylon FinTech Labs',      'Dinesh Gunasekara',   'dinesh@ceylonfintech.lk',  '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Sri Lanka',      '+94 11 255 8899',  'STARTUP',    'FinTech', 'https://ceylonfintech.lk', 'Next-generation digital banking and credit risk scoring startup.', 'ACTIVE'),
(3,  'Vanguard Logistics Group', 'Hannah Brooks',       'hannah@vanguardlog.com',   '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'United States',  '+1 312 555 0144',  'ENTERPRISE', 'Supply Chain', 'https://vanguardlog.com', 'Global freight routing and smart warehouse automation.', 'ACTIVE'),
(4,  'Nordic Retail Analytics',  'Erik Lindqvist',      'erik@nordicretail.se',     '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Sweden',         '+46 8 501 234 56', 'SME',        'E-Commerce', 'https://nordicretail.se', 'Omnichannel fashion & homeware retail intelligence.', 'ACTIVE'),
(5,  'Lanka AgriTech Collective','Nuwan Bandara',       'nuwan@lankaagritech.org',  '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Sri Lanka',      '+94 77 512 9900',  'NON_PROFIT', 'Agriculture', 'https://lankaagritech.org', 'Precision farming and crop disease detection initiative.', 'ACTIVE'),
(6,  'Veritas LegalTech',        'Claire Dubois',       'claire@veritaslegal.fr',   '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'France',         '+33 1 42 68 55 00','STARTUP',    'LegalTech', 'https://veritaslegal.fr', 'Automated contract review and compliance intelligence.', 'ACTIVE'),
(7,  'Apex Manufacturing Co.',   'Kenji Sato',          'kenji@apexmfg.jp',         '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Japan',          '+81 3 5555 0199',  'ENTERPRISE', 'Manufacturing', 'https://apexmfg.jp', 'Precision automotive components and automated QA inspection.', 'ACTIVE'),
(8,  'Solstice EdTech',          'Maya Patel',          'maya@solsticeed.co',       '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Canada',         '+1 604 555 0175',  'SME',        'EdTech', 'https://solsticeed.co', 'Personalized AI tutoring and adaptive assessment platform.', 'ACTIVE'),
(9,  'Pulse Media Intelligence', 'Oliver Grant',        'oliver@pulsemedia.au',     '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'Australia',      '+61 2 9000 1234',  'SME',        'Media & SaaS', 'https://pulsemedia.au', 'Real-time broadcast transcription and brand sentiment monitoring.', 'ACTIVE'),
(10, 'Quantum Grid Energy',      'Zara Al-Mansoor',     'zara@quantumgrid.ae',      '$2y$10$h0vlaJPSSbxhVQOpYP5i0OBJp54VAWjVMP30Tei8PPdTWjsM9O4ce', 'UAE',            '+971 4 555 0180',  'ENTERPRISE', 'Clean Energy', 'https://quantumgrid.ae', 'Smart microgrid load forecasting and solar output optimization.', 'ACTIVE');

-- 4. AI Skills (14 records, linked to Admins)
INSERT INTO Skill (skill_id, skill_name, skill_category, description, admin_id) VALUES
(1,  'Python for AI',             'Machine Learning',            'Core scientific Python stack (NumPy, Pandas, SciPy) for ML pipelines.', 1),
(2,  'Scikit-Learn',              'Machine Learning',            'Classical supervised/unsupervised modeling, pipelines, and feature engineering.', 1),
(3,  'XGBoost & LightGBM',        'Machine Learning',            'High-performance gradient boosting for structured tabular prediction.', 2),
(4,  'PyTorch',                   'Deep Learning',               'Dynamic neural network architecture design, training, and quantization.', 2),
(5,  'TensorFlow & Keras',        'Deep Learning',               'Production deep learning training and TFLite / TFServing deployment.', 3),
(6,  'Transformers & HuggingFace','Natural Language Processing', 'Pretrained transformer fine-tuning, tokenization, and sequence modeling.', 3),
(7,  'LangChain & RAG Systems',   'Generative AI',               'Retrieval-Augmented Generation with vector stores and tool-calling agents.', 1),
(8,  'OpenAI & LLM Fine-Tuning',  'Generative AI',               'Prompt engineering, LoRA/QLoRA fine-tuning, and structured output evaluation.', 4),
(9,  'YOLOv8 & Object Detection', 'Computer Vision',             'Real-time bounding-box detection, tracking, and visual quality inspection.', 4),
(10, 'OpenCV & Image Processing', 'Computer Vision',             'Image preprocessing, OCR alignment, camera calibration, and feature extraction.', 5),
(11, 'Time-Series Forecasting',   'Data Analytics',              'Prophet, ARIMA, Temporal Fusion Transformers, and demand anomaly detection.', 6),
(12, 'SQL & Vector Databases',    'Data Analytics',              'Analytical SQL warehousing combined with pgvector, Pinecone, or Qdrant.', 7),
(13, 'Docker & MLOps',            'MLOps & Deployment',          'Containerized GPU inference, CI/CD for ML, MLflow tracking, and monitoring.', 8),
(14, 'Whisper & Speech AI',       'Deep Learning',               'Automatic speech recognition, diarization, and real-time voice pipelines.', 9);

-- 5. AI Services (12 records, linked to Admins)
INSERT INTO Service (service_id, service_name, service_category, description, admin_id) VALUES
(1,  'Custom Predictive ML Modeling',       'Machine Learning',            'End-to-end tabular ML model development for churn, credit risk, and pricing.', 1),
(2,  'Enterprise RAG Chatbot Development',  'Generative AI',               'Secure Retrieval-Augmented Generation assistants connected to private knowledge bases.', 1),
(3,  'Automated Visual Quality Inspection', 'Computer Vision',             'Camera-based defect detection and real-time object tracking for industrial lines.', 2),
(4,  'Document OCR & Contract Intelligence','Natural Language Processing', 'Automated extraction, clause classification, and summarization of PDFs and scans.', 3),
(5,  'LLM Fine-Tuning & Agent Workflows',   'Generative AI',               'Domain-specific LoRA fine-tuning and autonomous multi-step AI agent orchestration.', 4),
(6,  'Demand & Financial Forecasting',      'Data Analytics',              'Time-series forecasting engines with interactive scenario planning metrics.', 5),
(7,  'Speech-to-Text & Voice AI Pipeline',  'Deep Learning',               'Multilingual transcription, diarization, and voice-command inference pipelines.', 6),
(8,  'Intelligent Process Automation',      'AI Automation',               'AI-driven workflow triage, email routing, and CRM enrichment automation.', 7),
(9,  'Medical & Satellite Image Analysis',  'Computer Vision',             'Semantic segmentation and anomaly localization across specialized imagery.', 8),
(10, 'Customer Sentiment & Topic Mining',   'Natural Language Processing', 'Real-time NLP classification of reviews, tickets, and social streams.', 9),
(11, 'AI Readiness & Architecture Audit',   'AI Consulting',               'Strategic AI roadmap, data governance review, and build-vs-buy cost modeling.', 10),
(12, 'Recommendation & Personalization Engine','Machine Learning',         'Hybrid collaborative filtering and semantic embeddings for e-commerce and media.', 2);

-- 6. FreelancerSkill (30 records)
INSERT INTO FreelancerSkill (freelancer_id, skill_id, proficiency_level, years_experience) VALUES
(1, 1, 'Expert', 8.0), (1, 6, 'Expert', 6.5), (1, 7, 'Expert', 3.5), (1, 8, 'Advanced', 3.0),
(2, 1, 'Expert', 6.0), (2, 2, 'Expert', 6.0), (2, 3, 'Expert', 5.0), (2, 12, 'Advanced', 5.5),
(3, 1, 'Expert', 5.5), (3, 4, 'Advanced', 4.5), (3, 9, 'Expert', 4.0), (3, 10, 'Expert', 5.5),
(4, 1, 'Expert', 7.0), (4, 7, 'Expert', 4.0), (4, 8, 'Expert', 4.0), (4, 13, 'Advanced', 4.5),
(5, 1, 'Expert', 9.0), (5, 2, 'Expert', 8.0), (5, 3, 'Advanced', 6.0), (5, 11, 'Expert', 7.5),
(6, 1, 'Advanced', 4.0), (6, 6, 'Advanced', 3.5), (6, 7, 'Advanced', 2.5),
(7, 4, 'Expert', 6.5), (7, 14, 'Expert', 5.0),
(8, 1, 'Advanced', 7.0), (8, 4, 'Advanced', 5.0), (8, 13, 'Expert', 6.5),
(9, 11, 'Advanced', 4.5), (9, 12, 'Expert', 6.0),
(10, 4, 'Expert', 6.0), (10, 5, 'Advanced', 5.0), (10, 10, 'Expert', 5.5);

-- 7. FreelancerService (20 records)
INSERT INTO FreelancerService (freelancer_id, service_id, custom_rate, delivery_days, service_tagline) VALUES
(1, 2, 3500.00, 21, 'Production-grade RAG assistant with citation guardrails and hybrid vector search.'),
(1, 4, 2800.00, 14, 'High-accuracy legal & policy document parser powered by fine-tuned transformers.'),
(2, 1, 2200.00, 14, 'Interpretable XGBoost risk & churn scoring with FastAPI microservice.'),
(2, 12, 2600.00, 18, 'Two-tower semantic product recommender with cold-start handling.'),
(3, 3, 3200.00, 20, 'Real-time YOLOv8 inspection pipeline calibrated for factory edge cameras.'),
(3, 9, 3400.00, 21, 'Custom segmentation & detection models for drone and inspection imagery.'),
(4, 2, 4200.00, 18, 'Enterprise multi-agent knowledge copilot with role-based access control.'),
(4, 5, 4800.00, 21, 'Custom LLM fine-tuning and autonomous tool-calling workflow automation.'),
(5, 6, 2900.00, 16, 'Multi-horizon SKU demand forecasting with automated backtesting reports.'),
(5, 1, 3100.00, 14, 'End-to-end predictive analytics pipeline with SHAP explainability.'),
(6, 2, 1800.00, 12, 'Multilingual RAG support assistant for web and customer portals.'),
(6, 10, 1500.00, 10, 'Real-time sentiment & intent classifier for customer feedback streams.'),
(7, 7, 3600.00, 18, 'Custom Whisper ASR & speaker diarization pipeline for media archives.'),
(7, 10, 2400.00, 14, 'Audio-to-text sentiment and topic intelligence workflow.'),
(8, 5, 3900.00, 20, 'Scalable GPU model serving, Triton optimization, and MLOps CI/CD.'),
(8, 11, 2500.00, 7,  'Production AI infrastructure review, latency audit, and cost optimization.'),
(9, 6, 2100.00, 14, 'Executive forecasting & anomaly monitoring datasets with SQL pipelines.'),
(9, 8, 1950.00, 12, 'Automated BI alerting and CRM lead scoring workflows.'),
(10, 9, 3800.00, 25, 'U-Net & Vision Transformer medical/aerial segmentation pipeline.'),
(10, 3, 3100.00, 18, 'High-precision computer vision classifier with Grad-CAM explainability.');

-- 8. Projects (12 records)
INSERT INTO Project (project_id, client_id, service_id, project_title, description, requirements, budget, deadline, project_status) VALUES
(1,  1, 9,  'Chest X-Ray Pneumonia Segmentation & Triage AI',
     'Develop an explainable deep learning model to localize pulmonary anomalies in chest radiographs and output clinician confidence scores.',
     'Must achieve >=0.91 Dice score on validation split, export ONNX weights, and provide Grad-CAM heatmap overlay API.',
     4500.00, '2027-02-15', 'OPEN'),
(2,  2, 1,  'Real-Time Micro-Loan Credit Risk & Fraud Scoring Engine',
     'Build an interpretable gradient-boosted credit scoring model for Sri Lankan SME and retail micro-loan applications.',
     'Include SHAP feature importance explanations per applicant, calibration curve report, and Dockerized FastAPI endpoint.',
     3200.00, '2027-01-30', 'IN_PROGRESS'),
(3,  3, 6,  'Multi-Warehouse Freight Demand & Route Delay Forecasting',
     'Forecast weekly shipping volume and carrier delay probabilities across 18 North American distribution hubs.',
     'Support 12-week rolling horizon, weather/holiday exogenous features, and automated weekly retraining script.',
     3800.00, '2027-01-20', 'COMPLETED'),
(4,  4, 12, 'Personalized Semantic Product Recommendation Engine',
     'Replace rule-based upsells with a hybrid collaborative + text-embedding recommender for 45,000 Nordic homeware SKUs.',
     'Sub-80ms p95 API latency, cold-start support for new catalog items, and offline NDCG@10 evaluation.',
     3500.00, '2027-02-28', 'OPEN'),
(5,  5, 3,  'Mobile-Friendly Rice & Tea Leaf Disease Vision Classifier',
     'Train a lightweight computer vision classifier capable of identifying 8 common crop leaf diseases from smartphone photos.',
     'Model size under 25MB (ONNX/TFLite), >=93% top-1 accuracy under variable outdoor lighting, REST test harness.',
     2600.00, '2027-01-25', 'IN_PROGRESS'),
(6,  6, 4,  'Bilingual Legal Contract Clause Extractor & Risk Flagger',
     'Extract indemnity, termination, and SLA penalty clauses from uploaded PDF contracts in English and French.',
     'Structured JSON output with page/paragraph bounding references and automated risk severity scoring.',
     4200.00, '2026-12-28', 'COMPLETED'),
(7,  7, 3,  'Precision PCB Solder Joint Defect Inspection System',
     'Deploy a YOLOv8 vision model for high-speed assembly line cameras to detect solder bridges and missing SMD components.',
     'Process >=30 FPS on RTX A4000, <1.5% false negative rate on test bench dataset, include annotation evaluation guide.',
     5200.00, '2027-03-10', 'OPEN'),
(8,  8, 2,  'Adaptive STEM Curriculum RAG Tutoring Assistant',
     'Build a retrieval-augmented AI tutor grounded strictly in our verified physics and calculus textbook corpus.',
     'Zero hallucinated formulas, step-by-step Socratic hint mode, citation links to textbook chapters, and eval suite.',
     3900.00, '2027-02-05', 'IN_PROGRESS'),
(9,  9, 7,  'Broadcast Audio Transcription & Speaker Diarization Pipeline',
     'Automate multilingual podcast and news broadcast transcription with accurate speaker labels and timestamped summaries.',
     'Whisper large-v3 optimization, pyannote speaker diarization, SRT/JSON output, and keyword flagging.',
     3400.00, '2026-12-20', 'COMPLETED'),
(10, 10, 6, 'Solar Microgrid Load & Generation Forecasting Model',
     'Predict 48-hour solar PV generation and commercial microgrid demand using historical SCADA telemetry and weather feeds.',
     'Hourly quantile forecasts (P10/P50/P90) with MAE < 4.5% and clean Python batch scoring package.',
     4600.00, '2027-02-18', 'IN_PROGRESS'),
(11, 2, 2,  'Internal Banking Compliance Policy RAG Copilot',
     'Create an internal knowledge assistant allowing compliance analysts to query central bank directives with exact citations.',
     'Role-scoped document indexing, PDF table parsing, and audit log export for every query.',
     3100.00, '2027-03-01', 'OPEN'),
(12, 4, 10, 'Multilingual Customer Review Sentiment & Aspect Miner',
     'Analyze 200,000+ e-commerce reviews across English, Swedish, and German to track product quality complaints by aspect.',
     'Aspect-based sentiment taxonomy (delivery, durability, sizing), weekly trend summary export.',
     2400.00, '2027-02-12', 'COMPLETED');

-- 9. ProjectSkill (28 records)
INSERT INTO ProjectSkill (project_id, skill_id, required_level) VALUES
(1, 4, 'Expert'), (1, 10, 'Advanced'),
(2, 1, 'Expert'), (2, 2, 'Advanced'), (2, 3, 'Expert'),
(3, 1, 'Expert'), (3, 11, 'Expert'), (3, 12, 'Intermediate'),
(4, 1, 'Advanced'), (4, 12, 'Advanced'), (4, 13, 'Intermediate'),
(5, 4, 'Advanced'), (5, 9, 'Advanced'), (5, 10, 'Advanced'),
(6, 6, 'Expert'), (6, 7, 'Advanced'), (6, 10, 'Intermediate'),
(7, 9, 'Expert'), (7, 10, 'Expert'), (7, 13, 'Intermediate'),
(8, 7, 'Expert'), (8, 8, 'Advanced'), (8, 12, 'Advanced'),
(9, 4, 'Advanced'), (9, 14, 'Expert'),
(10, 1, 'Expert'), (10, 11, 'Expert'),
(11, 7, 'Expert'), (11, 12, 'Advanced'),
(12, 6, 'Advanced'), (12, 1, 'Intermediate');

-- 10. Proposals (16 records)
INSERT INTO Proposal (proposal_id, project_id, freelancer_id, proposed_amount, estimated_days, proposal_description, proposal_status) VALUES
-- Project 1 (OPEN - 2 pending proposals)
(1,  1, 10, 4300.00, 24, 'I have deployed 4 thoracic DICOM segmentation pipelines using U-Net++ and Grad-CAM. I will deliver reproducible PyTorch training scripts, ONNX export, and clinician calibration metrics.', 'PENDING'),
(2,  1, 3,  4450.00, 22, 'Experienced in medical & industrial vision models with strict validation benchmarks and FastAPI inference packaging.', 'PENDING'),
-- Project 2 (IN_PROGRESS - proposal 3 accepted)
(3,  2, 2,  3100.00, 18, 'I specialize in Sri Lankan FinTech credit scoring with LightGBM, WoE binning, SHAP explainability, and FastAPI Docker containers.', 'PENDING'),
(4,  2, 5,  3200.00, 20, '10 years building regulated credit risk models with full PSI/CSI drift monitoring.', 'PENDING'),
-- Project 3 (COMPLETED - proposal 5 accepted)
(5,  3, 5,  3750.00, 16, 'Will build a Temporal Fusion Transformer + LightGBM ensemble for 18 hubs with exogenous weather pipelines.', 'PENDING'),
-- Project 4 (OPEN - 2 pending proposals)
(6,  4, 2,  3300.00, 20, 'Will implement hybrid ALS + BGE semantic embeddings backed by pgvector for sub-50ms SKU recommendations.', 'PENDING'),
(7,  4, 4,  3450.00, 18, 'Full two-stage retrieval & re-ranking pipeline with automated NDCG evaluation harness.', 'PENDING'),
-- Project 5 (IN_PROGRESS - proposal 8 accepted)
(8,  5, 3,  2500.00, 16, 'Will train MobileNetV3/YOLOv8-cls models quantized to <18MB TFLite/ONNX with outdoor augmentation.', 'PENDING'),
-- Project 6 (COMPLETED - proposal 9 accepted)
(9,  6, 1,  4100.00, 18, 'Bilingual EN/FR CamemBERT + LLM structured extraction pipeline with exact page bounding citation mapping.', 'PENDING'),
(10, 6, 6,  3900.00, 21, 'Custom multilingual contract parser with clause risk taxonomy and JSON schema validation.', 'PENDING'),
-- Project 7 (OPEN - 1 pending proposal)
(11, 7, 3,  5000.00, 25, 'End-to-end YOLOv8s TensorRT pipeline benchmarked at 45 FPS for SMD solder defect inspection.', 'PENDING'),
-- Project 8 (IN_PROGRESS - proposal 12 accepted)
(12, 8, 1,  3800.00, 20, 'Grounded textbook RAG architecture using hybrid BM25 + dense retrieval and strict Socratic prompt guardrails.', 'PENDING'),
(13, 8, 4,  3900.00, 18, 'Multi-agent STEM tutor with automated RAGAS faithfulness evaluation suite.', 'PENDING'),
-- Project 9 (COMPLETED - proposal 14 accepted)
(14, 9, 7,  3350.00, 15, 'Whisper large-v3 + pyannote.audio 3.1 diarization pipeline packaged with SRT/JSON export.', 'PENDING'),
-- Project 10 (IN_PROGRESS - proposal 15 accepted)
(15, 10, 9, 4400.00, 21, 'Probabilistic gradient boosting quantile forecaster (P10/P50/P90) integrated with SCADA & weather feeds.', 'PENDING'),
-- Project 12 (COMPLETED - proposal 16 accepted)
(16, 12, 6, 2350.00, 12, 'Multilingual XLM-RoBERTa aspect-based sentiment pipeline covering EN/SV/DE with weekly executive CSV reports.', 'PENDING');

-- 11. Assignments (10 records — triggers will auto-update Proposal & Project statuses!)
-- Note: Proposal 3 (Project 2), 5 (Project 3), 8 (Project 5), 9 (Project 6),
-- 12 (Project 8), 14 (Project 9), 15 (Project 10), 16 (Project 12) = 8 active/completed.
-- Let's also create 2 historical CANCELLED assignments or 2 more projects/proposals so we have 10+ Assignments!
-- Let's add 2 more Projects (13, 14) + Proposals (17, 18) so all 10 Assignments map cleanly 1:1 to real projects!
INSERT INTO Project (project_id, client_id, service_id, project_title, description, requirements, budget, deadline, project_status) VALUES
(13, 7, 11, 'Factory Edge GPU Inference & MLOps Infrastructure Audit',
     'Evaluate existing edge server architecture and standardize Docker/Triton deployment across 3 manufacturing plants.',
     'Architecture blueprint, latency benchmark script, and CI/CD container templates.',
     2700.00, '2026-12-18', 'OPEN'),
(14, 1, 8,  'Clinical Referral Document Triage Automation',
     'Automate incoming patient referral classification and priority routing into EHR queues.',
     'HIPAA-ready local inference design, 95% triage accuracy on test set, audit logging.',
     3600.00, '2027-01-28', 'OPEN');

INSERT INTO Proposal (proposal_id, project_id, freelancer_id, proposed_amount, estimated_days, proposal_description, proposal_status) VALUES
(17, 13, 8, 2650.00, 10, 'Comprehensive Triton & Kubernetes GPU serving audit with reproducible Terraform/Docker templates.', 'PENDING'),
(18, 14, 4, 3550.00, 16, 'Zero-external-API local LLM + classifier triage router with full audit trail.', 'PENDING');

INSERT INTO Assignment (assignment_id, project_id, proposal_id, assigned_date, progress_percent, milestone_notes, assignment_status) VALUES
(1,  2,  3,  '2026-11-25 10:15:00', 65,  'LightGBM baseline calibrated; working on FastAPI SHAP endpoint.', 'IN_PROGRESS'),
(2,  3,  5,  '2026-11-10 09:00:00', 100, 'All 18 hub forecasting pipelines delivered and validated.', 'COMPLETED'),
(3,  5,  8,  '2026-11-28 14:20:00', 45,  'Dataset augmented; initial MobileNetV3 model reached 91.8% accuracy.', 'IN_PROGRESS'),
(4,  6,  9,  '2026-11-05 11:30:00', 100, 'EN/FR contract clause extractor deployed with 96% F1.', 'COMPLETED'),
(5,  8,  12, '2026-11-29 16:00:00', 30,  'Textbook chunking & hybrid vector index completed.', 'IN_PROGRESS'),
(6,  9,  14, '2026-11-08 08:45:00', 100, 'Whisper + diarization batch pipeline accepted in production.', 'COMPLETED'),
(7,  10, 15, '2026-11-27 12:10:00', 55,  'SCADA ingestion cleaned; P50 MAE currently at 4.1%.', 'IN_PROGRESS'),
(8,  12, 16, '2026-11-12 13:00:00', 100, 'Multilingual sentiment taxonomy delivered with weekly dashboard export.', 'COMPLETED'),
(9,  13, 17, '2026-11-14 15:30:00', 100, 'Triton benchmark report and Docker templates signed off.', 'COMPLETED'),
(10, 14, 18, '2026-12-01 09:30:00', 20,  'Local inference benchmarked; designing EHR webhook schema.', 'ASSIGNED');

-- Update completed_date on COMPLETED assignments (and ensure trigger fires for Project status)
UPDATE Assignment SET assignment_status = 'COMPLETED', completed_date = '2026-11-26 17:00:00' WHERE assignment_id = 2;
UPDATE Assignment SET assignment_status = 'COMPLETED', completed_date = '2026-11-24 16:30:00' WHERE assignment_id = 4;
UPDATE Assignment SET assignment_status = 'COMPLETED', completed_date = '2026-11-23 15:45:00' WHERE assignment_id = 6;
UPDATE Assignment SET assignment_status = 'COMPLETED', completed_date = '2026-11-27 18:10:00' WHERE assignment_id = 8;
UPDATE Assignment SET assignment_status = 'COMPLETED', completed_date = '2026-11-25 11:20:00' WHERE assignment_id = 9;

-- Ensure Project 3,6,9,12,13 reflect COMPLETED (trigger only fires on status CHANGE, so update explicitly if inserted already as COMPLETED)
UPDATE Project SET project_status = 'COMPLETED' WHERE project_id IN (3, 6, 9, 12, 13);

-- 12. Payments (12 records)
INSERT INTO Payment (payment_id, assignment_id, amount, payment_method, payment_status, transaction_ref, payment_date, notes) VALUES
(1,  1, 1550.00, 'Escrow Release', 'COMPLETED', 'NX-PAY-20261126-01', '2026-11-26 11:00:00', 'Milestone 1: Credit dataset audit & baseline LightGBM model'),
(2,  2, 1875.00, 'Bank Transfer',  'COMPLETED', 'NX-PAY-20261115-02', '2026-11-15 10:30:00', 'Milestone 1: Hub telemetry pipeline'),
(3,  2, 1875.00, 'Bank Transfer',  'COMPLETED', 'NX-PAY-20261126-03', '2026-11-26 17:30:00', 'Final Milestone: Production forecasting package'),
(4,  3, 1250.00, 'Card',           'COMPLETED', 'NX-PAY-20261129-04', '2026-11-29 14:00:00', 'Milestone 1: Augmented leaf disease dataset & baseline'),
(5,  4, 2050.00, 'Escrow Release', 'COMPLETED', 'NX-PAY-20261112-05', '2026-11-12 09:15:00', 'Milestone 1: EN/FR clause segmentation'),
(6,  4, 2050.00, 'Escrow Release', 'COMPLETED', 'NX-PAY-20261124-06', '2026-11-24 17:00:00', 'Final Milestone: Full PDF bounding-box API'),
(7,  5, 1900.00, 'Card',           'PENDING',   'NX-PAY-20261201-07', '2026-12-01 10:00:00', 'Escrow deposit awaiting Socratic tutor milestone'),
(8,  6, 3350.00, 'PayPal',         'COMPLETED', 'NX-PAY-20261123-08', '2026-11-23 16:15:00', 'Full project completion payment for Whisper ASR'),
(9,  7, 2200.00, 'Bank Transfer',  'COMPLETED', 'NX-PAY-20261130-09', '2026-11-30 13:45:00', 'Milestone 1: SCADA quantile forecasting model'),
(10, 8, 2350.00, 'Escrow Release', 'COMPLETED', 'NX-PAY-20261127-10', '2026-11-27 18:30:00', 'Final delivery: Multilingual aspect sentiment engine'),
(11, 9, 2650.00, 'Bank Transfer',  'COMPLETED', 'NX-PAY-20261125-11', '2026-11-25 12:00:00', 'Final delivery: Triton GPU MLOps audit'),
(12, 10, 1775.00,'Card',           'PENDING',   'NX-PAY-20261202-12', '2026-12-02 09:45:00', 'Initial milestone escrow pending EHR triage demo');

-- 13. Reviews (10 records — mutual client & freelancer reviews on completed projects)
INSERT INTO Review (review_id, project_id, client_id, freelancer_id, reviewer_type, reviewed_client_id, reviewed_freelancer_id, rating, comment) VALUES
(1,  3,  3, 5,  'CLIENT',     NULL, 5,  5, 'Marcus delivered exceptional demand forecasts across all 18 hubs ahead of schedule with crystal-clear backtest metrics.'),
(2,  3,  3, 5,  'FREELANCER', 3, NULL,  5, 'Vanguard Logistics provided clean warehouse telemetry and prompt milestone feedback throughout.'),
(3,  6,  6, 1,  'CLIENT',     NULL, 1,  5, 'Dr. Elena built our bilingual EN/FR clause extractor with remarkable precision and thorough edge-case testing.'),
(4,  6,  6, 1,  'FREELANCER', 6, NULL,  5, 'Veritas LegalTech had well-structured legal schemas and fast review cycles.'),
(5,  9,  9, 7,  'CLIENT',     NULL, 7,  5, 'Liam optimized our Whisper diarization pipeline and cut transcription turnaround time by 70%.'),
(6,  9,  9, 7,  'FREELANCER', 9, NULL,  4, 'Great collaboration with Pulse Media; audio test samples were representative of live broadcasts.'),
(7,  12, 4, 6,  'CLIENT',     NULL, 6,  5, 'Fathima delivered accurate multilingual aspect sentiment reporting that our merchandising team uses weekly.'),
(8,  12, 4, 6,  'FREELANCER', 4, NULL,  5, 'Nordic Retail Analytics communicated clearly and approved milestones promptly.'),
(9,  13, 7, 8,  'CLIENT',     NULL, 8,  5, 'Yuki identified major GPU batching bottlenecks and gave us production-ready Triton configs.'),
(10, 13, 7, 8,  'FREELANCER', 7, NULL,  5, 'Apex Manufacturing engineering team was super responsive during benchmarking.');
