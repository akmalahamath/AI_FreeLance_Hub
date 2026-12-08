CREATE DATABASE IF NOT EXISTS talentai_database
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE talentai_database;

SET FOREIGN_KEY_CHECKS = 0;


--TABLE
-- 1. Admin
CREATE TABLE Admin (
    admin_id INT NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    admin_role ENUM('Super Admin', 'Platform Admin', 'Catalog Moderator', 'Finance Admin')
     NOT NULL DEFAULT 'Platform Admin',
    PRIMARY KEY (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Freelancer
CREATE TABLE Freelancer (
    freelancer_id INT NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    country VARCHAR(80) NOT NULL,
    hourly_rate DECIMAL(10, 2) NULL DEFAULT NULL,
    PRIMARY KEY (freelancer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Client
CREATE TABLE Client (
    client_id INT NOT NULL AUTO_INCREMENT,
    organisation_name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    country VARCHAR(80) NOT NULL,
    PRIMARY KEY (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Skill
CREATE TABLE Skill (
    skill_id INT NOT NULL AUTO_INCREMENT,
    skill_name VARCHAR(100) NOT NULL,
    skill_category VARCHAR(80) NOT NULL,
    admin_id INT NOT NULL,
    PRIMARY KEY (skill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. FreelancerSkill 
CREATE TABLE FreelancerSkill (
    freelancer_id INT NOT NULL,
    skill_id INT NOT NULL,
    proficiency_level ENUM('Beginner', 'Intermediate', 'Advanced', 'Expert') 
    NOT NULL DEFAULT 'Intermediate',
    PRIMARY KEY (freelancer_id, skill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Service 
CREATE TABLE Service (
    service_id INT NOT NULL AUTO_INCREMENT,
    service_name VARCHAR(120) NOT NULL,
    service_category VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    admin_id INT NOT NULL,
    PRIMARY KEY (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. FreelancerService
CREATE TABLE FreelancerService (
    freelancer_id INT NOT NULL,
    service_id INT NOT NULL,
    PRIMARY KEY (freelancer_id, service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Project
CREATE TABLE Project (
    project_id INT NOT NULL AUTO_INCREMENT,
    client_id INT NOT NULL,
    service_id INT NOT NULL,
    project_title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    budget DECIMAL(12, 2) NOT NULL,
    deadline DATE NOT NULL,
    project_status ENUM('Open', 'In Progress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Open',
    PRIMARY KEY (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ProjectSkill 
CREATE TABLE ProjectSkill (
    project_id INT NOT NULL,
    skill_id INT NOT NULL,
    PRIMARY KEY (project_id, skill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Proposal
CREATE TABLE Proposal (
    proposal_id INT NOT NULL AUTO_INCREMENT,
    project_id INT NOT NULL,
    freelancer_id INT NOT NULL,
    proposed_amount DECIMAL(12, 2) NOT NULL,
    proposal_description TEXT NOT NULL,
    proposal_status ENUM('Pending', 'Accepted', 'Rejected', 'Withdrawn') NOT NULL DEFAULT 'Pending',
    PRIMARY KEY (proposal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Assignment 
CREATE TABLE Assignment (
    assignment_id INT NOT NULL AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    assigned_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assignment_status ENUM('Active', 'In Review', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Active',
    PRIMARY KEY (assignment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Payment
CREATE TABLE Payment (
    payment_id INT NOT NULL AUTO_INCREMENT,
    assignment_id INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    payment_status ENUM('Pending', 'Completed', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
    PRIMARY KEY (payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Review 
CREATE TABLE Review (
    review_id INT NOT NULL AUTO_INCREMENT,
    assignment_id INT NOT NULL,
    reviewer_type ENUM('Client', 'Freelancer') NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT NOT NULL,
    review_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Dispute
CREATE TABLE Dispute (
    dispute_id INT NOT NULL AUTO_INCREMENT,
    project_id INT NOT NULL,
    client_id INT NOT NULL,
    freelancer_id INT NOT NULL,
    raised_by ENUM('Client', 'Freelancer') NOT NULL,
    subject VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    dispute_status ENUM('Open', 'Under Review', 'Resolved', 'Dismissed') NOT NULL DEFAULT 'Open',
    admin_id INT NULL DEFAULT NULL,
    resolution_note TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (dispute_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2. FOREIGN KEY CONSTRAINTS


ALTER TABLE Skill
    ADD CONSTRAINT fk_skill_admin FOREIGN KEY (admin_id) REFERENCES Admin(admin_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE FreelancerSkill
    ADD CONSTRAINT fk_fs_freelancer FOREIGN KEY (freelancer_id) REFERENCES Freelancer(freelancer_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT fk_fs_skill FOREIGN KEY (skill_id) REFERENCES Skill(skill_id)
        ON UPDATE CASCADE ON DELETE CASCADE;

ALTER TABLE Service
    ADD CONSTRAINT fk_service_admin FOREIGN KEY (admin_id) REFERENCES Admin(admin_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE FreelancerService
    ADD CONSTRAINT fk_fserv_freelancer FOREIGN KEY (freelancer_id) REFERENCES Freelancer(freelancer_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT fk_fserv_service FOREIGN KEY (service_id) REFERENCES Service(service_id)
        ON UPDATE CASCADE ON DELETE CASCADE;

ALTER TABLE Project
    ADD CONSTRAINT fk_project_client FOREIGN KEY (client_id) REFERENCES Client(client_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT fk_project_service FOREIGN KEY (service_id) REFERENCES Service(service_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE ProjectSkill
    ADD CONSTRAINT fk_ps_project FOREIGN KEY (project_id) REFERENCES Project(project_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT fk_ps_skill FOREIGN KEY (skill_id) REFERENCES Skill(skill_id)
        ON UPDATE CASCADE ON DELETE CASCADE;

ALTER TABLE Proposal
    ADD CONSTRAINT fk_proposal_project FOREIGN KEY (project_id) REFERENCES Project(project_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT fk_proposal_freelancer FOREIGN KEY (freelancer_id) REFERENCES Freelancer(freelancer_id)
        ON UPDATE CASCADE ON DELETE CASCADE;

-- RESTRICT prevents accidental deletion of Proposals, Assignments, Payments, or Reviews
ALTER TABLE Assignment
    ADD CONSTRAINT fk_assignment_proposal FOREIGN KEY (proposal_id) REFERENCES Proposal(proposal_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE Payment
    ADD CONSTRAINT fk_payment_assignment FOREIGN KEY (assignment_id) REFERENCES Assignment(assignment_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE Review
    ADD CONSTRAINT fk_review_assignment FOREIGN KEY (assignment_id) REFERENCES Assignment(assignment_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

-- RESTRICT preserves dispute audit history; SET NULL unassigns deleted Admins safely
ALTER TABLE Dispute
    ADD CONSTRAINT fk_dispute_project FOREIGN KEY (project_id) REFERENCES Project(project_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_dispute_client FOREIGN KEY (client_id) REFERENCES Client(client_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_dispute_freelancer FOREIGN KEY (freelancer_id) REFERENCES Freelancer(freelancer_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_dispute_admin FOREIGN KEY (admin_id) REFERENCES Admin(admin_id)
        ON UPDATE CASCADE ON DELETE SET NULL;

-- 3. UNIQUE & CHECK CONSTRAINTS
ALTER TABLE Admin
    ADD CONSTRAINT uq_admin_email UNIQUE (email);

ALTER TABLE Freelancer
    ADD CONSTRAINT uq_freelancer_email UNIQUE (email),
    ADD CONSTRAINT chk_freelancer_rate CHECK (hourly_rate IS NULL OR hourly_rate >= 0);

ALTER TABLE Client
    ADD CONSTRAINT uq_client_email UNIQUE (email);

ALTER TABLE Skill
    ADD CONSTRAINT uq_skill_name UNIQUE (skill_name);

ALTER TABLE Service
    ADD CONSTRAINT uq_service_name UNIQUE (service_name);

ALTER TABLE Project
    ADD CONSTRAINT chk_project_budget CHECK (budget > 0);

ALTER TABLE Proposal
    ADD CONSTRAINT uq_proposal_project_freelancer UNIQUE (project_id, freelancer_id),
    ADD CONSTRAINT chk_proposal_amount CHECK (proposed_amount > 0);

ALTER TABLE Assignment
    ADD CONSTRAINT uq_assignment_proposal UNIQUE (proposal_id);

ALTER TABLE Payment
    ADD CONSTRAINT chk_payment_amount CHECK (amount > 0);

ALTER TABLE Review
    ADD CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
    ADD CONSTRAINT chk_review_comment CHECK (CHAR_LENGTH(TRIM(comment)) >= 3),
    ADD CONSTRAINT uq_review_assignment_reviewer UNIQUE (assignment_id, reviewer_type);

ALTER TABLE Dispute
    ADD CONSTRAINT chk_dispute_subject CHECK (CHAR_LENGTH(TRIM(subject)) >= 3),
    ADD CONSTRAINT chk_dispute_description CHECK (CHAR_LENGTH(TRIM(description)) >= 5);


-- 4. INDEXES FOR QUERY PERFORMANCE
CREATE INDEX idx_skill_category ON Skill (skill_category);
CREATE INDEX idx_service_category ON Service (service_category);
CREATE INDEX idx_project_status_deadline ON Project (project_status, deadline);
CREATE INDEX idx_project_client_status ON Project (client_id, project_status);
CREATE INDEX idx_proposal_project_status ON Proposal (project_id, proposal_status);
CREATE INDEX idx_proposal_freelancer_status ON Proposal (freelancer_id, proposal_status);
CREATE INDEX idx_assignment_status_date ON Assignment (assignment_status, assigned_date);
CREATE INDEX idx_payment_assignment_status ON Payment (assignment_id, payment_status);
CREATE INDEX idx_payment_date_status ON Payment (payment_date, payment_status);
CREATE INDEX idx_review_reviewer_rating ON Review (reviewer_type, rating);
CREATE INDEX idx_dispute_status_created ON Dispute (dispute_status, created_at);
CREATE INDEX idx_dispute_project ON Dispute (project_id);
CREATE INDEX idx_dispute_admin ON Dispute (admin_id);

SET FOREIGN_KEY_CHECKS = 1;

-- 5. SAMPLE DATA
INSERT INTO Admin (admin_id, full_name, email, password_hash, admin_role) VALUES
(1, 'Elena Vance', 'admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Super Admin'),
(2, 'Marcus Sterling', 'marcus.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Platform Admin'),
(3, 'Priya Nair', 'priya.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Catalog Moderator'),
(4, 'Liam OConnor', 'liam.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Finance Admin'),
(5, 'Sofia Chen', 'sofia.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Platform Admin'),
(6, 'David Alverez', 'david.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Catalog Moderator'),
(7, 'Nadia Haddad', 'nadia.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Platform Admin'),
(8, 'Kenji Sato', 'kenji.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Finance Admin'),
(9, 'Hannah Weber', 'hannah.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Catalog Moderator'),
(10, 'Tariq Mansour', 'tariq.admin@talentai.io', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Platform Admin');

INSERT INTO Freelancer (freelancer_id, full_name, email, password_hash, country, hourly_rate) VALUES
(1, 'Dr. Aarav Mehta', 'aarav.mehta@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'India', 95.00),
(2, 'Claire Moreau', 'claire.moreau@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'France', 110.00),
(3, 'Lucas Takahashi', 'lucas.takahashi@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Japan', 120.00),
(4, 'Amara Okafor', 'amara.okafor@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'United Kingdom', 88.00),
(5, 'Mateo Silva', 'mateo.silva@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Brazil', 75.00),
(6, 'Elena Rostova', 'elena.rostova@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Germany', 115.00),
(7, 'Noah Lindqvist', 'noah.lindqvist@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Sweden', 105.00),
(8, 'Zainab Al-Khatib', 'zainab.khatib@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'United Arab Emirates', 98.00),
(9, 'Daniel Kim', 'daniel.kim@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'South Korea', 125.00),
(10, 'Maya Patel', 'maya.patel@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Canada', 92.00),
(11, 'Oliver Bennett', 'oliver.bennett@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Australia', 100.00),
(12, 'Fatima Zahra', 'fatima.zahra@freelance.ai', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Singapore', 108.00);

INSERT INTO Client (client_id, organisation_name, contact_name, email, password_hash, country) VALUES
(1, 'Aether Health Systems', 'Rachel Green', 'rachel@aetherhealth.com', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'United States'),
(2, 'Nordic FinTech Labs', 'Henrik Holm', 'henrik@nordicfintech.se', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Sweden'),
(3, 'Veloce Robotics GmbH', 'Stefan Bauer', 'stefan@velocerobotics.de', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Germany'),
(4, 'Helios Retail Group', 'Sophia Turner', 'sophia@heliosretail.co.uk', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'United Kingdom'),
(5, 'Sakura Logistics AI', 'Haruto Tanaka', 'haruto@sakuralogistics.jp', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Japan'),
(6, 'Meridian Energy Analytics', 'Clara Novak', 'clara@meridianenergy.ca', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Canada'),
(7, 'Crescent Media Studio', 'Omar Farooq', 'omar@crescentmedia.ae', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'United Arab Emirates'),
(8, 'TerraAgri Insights', 'Isabel Morales', 'isabel@terraagri.es', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Spain'),
(9, 'QuantEdge Capital', 'Victor Hughes', 'victor@quantedge.sg', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Singapore'),
(10, 'PulseBio Diagnostics', 'Mei Lin', 'mei@pulsebio.au', '$2y$10$ljPI4woQYRsoL7wkS1z/v.phCA8cjmyx5wGfQI797S4DOxfIyDoPa', 'Australia');

INSERT INTO Skill (skill_id, skill_name, skill_category, admin_id) VALUES
(1, 'Scikit-Learn & XGBoost', 'Machine Learning', 1),
(2, 'Feature Engineering & MLOps', 'Machine Learning', 1),
(3, 'PyTorch Neural Architectures', 'Deep Learning', 3),
(4, 'TensorFlow & Keras', 'Deep Learning', 3),
(5, 'Transformer Fine-Tuning (HuggingFace)', 'Natural Language Processing', 2),
(6, 'Named Entity Recognition & Text Mining', 'Natural Language Processing', 2),
(7, 'YOLOv8 Object Detection', 'Computer Vision', 6),
(8, 'OpenCV & Image Segmentation', 'Computer Vision', 6),
(9, 'RAG & LangChain Agents', 'Generative AI', 1),
(10, 'Prompt Engineering & LLM Evaluation', 'Generative AI', 5),
(11, 'SQL & Time-Series Forecasting', 'Data Analytics', 9),
(12, 'Interactive BI & Anomaly Dashboards', 'Data Analytics', 9);

INSERT INTO Service (service_id, service_name, service_category, description, admin_id) VALUES
(1, 'Predictive ML Model Development', 'Machine Learning', 'End-to-end supervised and unsupervised machine learning pipelines for churn prediction, credit scoring, and demand forecasting.', 1),
(2, 'MLOps & Model Deployment Pipeline', 'Machine Learning', 'Containerized model serving, automated drift monitoring, CI/CD retraining workflows, and low-latency REST inference endpoints.', 2),
(3, 'Custom Deep Learning Vision Networks', 'Deep Learning', 'Design and training of custom convolutional and vision-transformer models for medical imaging, quality inspection, and sensor fusion.', 3),
(4, 'Enterprise RAG & LLM Assistants', 'Generative AI', 'Private retrieval-augmented generation chatbots grounded in enterprise documents with citation tracking and hallucination guardrails.', 1),
(5, 'LLM Fine-Tuning & Domain Adaptation', 'Generative AI', 'Parameter-efficient LoRA/QLoRA fine-tuning of open-weights language models on proprietary domain corpora.', 5),
(6, 'Automated Document NLP Extraction', 'Natural Language Processing', 'High-accuracy extraction, classification, and summarization for contracts, invoices, clinical notes, and support tickets.', 2),
(7, 'Multilingual Sentiment & Topic Engine', 'Natural Language Processing', 'Real-time customer feedback intelligence across reviews, social streams, and call transcripts.', 6),
(8, 'Real-Time Video & Defect Detection', 'Computer Vision', 'Edge-optimized object detection, pose estimation, and visual defect inspection pipelines for manufacturing and retail.', 6),
(9, 'Forecasting & Revenue Analytics Suite', 'Data Analytics', 'Statistical and ML-driven time-series forecasting paired with executive anomaly alerts and KPI telemetry.', 9),
(10, 'Customer Segmentation & Telemetry Audit', 'Data Analytics', 'Exploratory warehouse modeling, cohort clustering, and actionable growth intelligence for B2B and SaaS teams.', 9);

INSERT INTO FreelancerSkill (freelancer_id, skill_id, proficiency_level) VALUES
(1, 1, 'Expert'), (1, 2, 'Advanced'), (1, 11, 'Expert'),
(2, 5, 'Expert'), (2, 9, 'Expert'), (2, 10, 'Advanced'),
(3, 3, 'Expert'), (3, 7, 'Expert'), (3, 8, 'Advanced'),
(4, 6, 'Advanced'), (4, 9, 'Intermediate'),
(5, 11, 'Expert'), (5, 12, 'Expert'),
(6, 3, 'Expert'), (6, 4, 'Advanced'),
(7, 1, 'Advanced'), (8, 9, 'Expert'), (9, 7, 'Expert'),
(10, 12, 'Advanced'), (11, 2, 'Expert'), (12, 5, 'Advanced');

INSERT INTO FreelancerService (freelancer_id, service_id) VALUES
(1, 1), (1, 9), (2, 4), (2, 5), (2, 6), (3, 3), (3, 8),
(4, 6), (4, 7), (5, 9), (5, 10), (6, 3), (7, 1), (8, 4),
(9, 8), (11, 2), (12, 5);

INSERT INTO Project (project_id, client_id, service_id, project_title, description, budget, deadline, project_status) VALUES
(1, 1, 4, 'Clinical Policy RAG Assistant', 'Build a HIPAA-ready retrieval-augmented generation assistant over 12,000 internal clinical SOP PDFs with strict source citations.', 8500.00, '2026-12-28', 'Completed'),
(2, 2, 1, 'Real-Time Credit Default Scoring Model', 'Develop an explainable gradient-boosted credit risk model with SHAP feature attribution and calibration report.', 6200.00, '2027-01-15', 'In Progress'),
(3, 3, 8, 'PCB Solder Defect Vision Detector', 'Train and quantize a YOLOv8 inspection model capable of 60 FPS defect detection on factory conveyor cameras.', 9400.00, '2027-01-25', 'Completed'),
(4, 4, 9, 'Omnichannel SKU Demand Forecasting', 'Multi-horizon weekly demand forecasting across 4,500 retail SKUs incorporating seasonality and promotional lift.', 5400.00, '2027-02-10', 'In Progress'),
(5, 5, 2, 'Fleet Route ETA MLOps Pipeline', 'Containerize existing PyTorch ETA estimator with automated feature validation and latency monitoring dashboards.', 7100.00, '2027-02-20', 'Open'),
(6, 6, 10, 'Smart Grid Telemetry Anomaly Audit', 'Analyze 18 months of substation sensor telemetry to cluster failure signatures and deliver interactive anomaly views.', 4800.00, '2027-03-01', 'Completed'),
(7, 7, 5, 'Arabic-English Media Summarization LLM', 'Fine-tune an open-weights 8B parameter model for concise bilingual news brief generation with tone controls.', 7800.00, '2027-02-18', 'In Progress'),
(8, 8, 3, 'Drone Crop Disease Segmentation', 'Multispectral aerial image segmentation network identifying early fungal blight across olive and citrus groves.', 6900.00, '2027-03-10', 'Open'),
(9, 9, 6, 'Automated SEC Filing Clause Extractor', 'Extract covenants, risk factors, and financial ratios from quarterly filings into normalized JSON records.', 5900.00, '2027-01-30', 'Completed'),
(10, 10, 7, 'Patient Feedback Sentiment Intelligence', 'Multilingual patient portal sentiment classifier and topic tracker highlighting urgent care bottlenecks.', 4200.00, '2027-02-28', 'Open'),
(11, 1, 1, 'Hospital Readmission Risk Predictor', '30-day readmission stratification model using EHR discharge summaries and structured vitals.', 7500.00, '2027-03-18', 'Open'),
(12, 4, 4, 'Internal Merchandising Copilot', 'Conversational RAG tool allowing category managers to query supplier terms and margin benchmarks.', 6600.00, '2027-03-25', 'Open'),
(13, 2, 4, 'Compliance Policy Q&A Bot', 'Internal compliance RAG assistant indexing European PSD2 and AML policy circulars.', 5800.00, '2027-04-05', 'Completed'),
(14, 3, 3, 'Robotic Arm Torque Anomaly Net', '1D-CNN and LSTM predictive maintenance model detecting joint wear from high-frequency torque logs.', 8100.00, '2027-04-12', 'In Progress'),
(15, 5, 9, 'Port Congestion Delay Forecaster', 'Weather and vessel-AIS driven arrival delay predictor for regional shipping lanes.', 6400.00, '2027-04-20', 'Completed');

INSERT INTO ProjectSkill (project_id, skill_id) VALUES
(1, 9), (1, 10), (2, 1), (2, 2), (3, 7), (3, 8), (4, 11), (4, 12),
(5, 2), (5, 3), (6, 11), (6, 12), (7, 5), (7, 10), (8, 3), (8, 8),
(9, 5), (9, 6), (10, 6), (11, 1), (12, 9), (13, 9), (13, 10),
(14, 3), (14, 4), (15, 11), (15, 12);

INSERT INTO Proposal (proposal_id, project_id, freelancer_id, proposed_amount, proposal_description, proposal_status) VALUES
(1, 1, 2, 8200.00, 'I will design a hybrid dense+BM25 RAG pipeline with strict citation verification and automated faithfulness evaluation.', 'Accepted'),
(2, 1, 8, 8450.00, 'Experienced in healthcare knowledge assistants using LangChain and local vector stores with role-based access.', 'Rejected'),
(3, 2, 1, 6000.00, 'Full XGBoost + LightGBM benchmark suite with isotonic calibration and SHAP explainability exports.', 'Accepted'),
(4, 2, 7, 6150.00, 'Scikit-Learn pipeline with cross-validated PSI drift metrics and clean scoring API.', 'Rejected'),
(5, 3, 3, 9100.00, 'Custom YOLOv8-m TensorRT quantized pipeline tested for sub-15ms inference on industrial Jetson edge units.', 'Accepted'),
(6, 4, 5, 5200.00, 'Hierarchical Prophet + LightGBM ensemble for SKU-store forecasting with automated outlier dampening.', 'Accepted'),
(7, 6, 10, 4600.00, 'Isolation Forest and seasonal STL decomposition across substation feeds with executive anomaly reports.', 'Accepted'),
(8, 7, 12, 7600.00, 'QLoRA fine-tuning on curated bilingual parallel summaries with automated ROUGE and human rubric scoring.', 'Accepted'),
(9, 9, 4, 5750.00, 'Transformer NER + structured schema validation extracting financial covenants at >96% F1.', 'Accepted'),
(10, 5, 11, 6950.00, 'Dockerized FastAPI + Triton serving stack with Prometheus drift telemetry and GitHub Actions retraining.', 'Pending'),
(11, 8, 6, 6800.00, 'U-Net++ multispectral segmentation architecture trained with focal dice loss for small blight lesions.', 'Pending'),
(12, 10, 4, 4000.00, 'RoBERTa multilingual sentiment pipeline with topic clustering and weekly executive digest.', 'Pending'),
(13, 11, 1, 7300.00, 'Multimodal EHR tabular + clinical embedding risk model with strict fairness auditing.', 'Pending'),
(14, 12, 8, 6400.00, 'Enterprise LangChain RAG workspace with metadata filtering by supplier tier and season.', 'Pending'),
(15, 13, 8, 5600.00, 'RAG pipeline tailored for European regulatory documents with clause-level citations and audit logs.', 'Accepted'),
(16, 14, 6, 7900.00, 'PyTorch temporal convolutional network trained on multivariate motor torque streams.', 'Accepted'),
(17, 15, 5, 6250.00, 'Gradient boosted + quantile regression delay forecaster with port congestion indices.', 'Accepted');

INSERT INTO Assignment (assignment_id, proposal_id, assigned_date, assignment_status) VALUES
(1, 1, '2026-10-05 09:30:00', 'Completed'),
(2, 3, '2026-10-14 14:15:00', 'Active'),
(3, 5, '2026-10-18 11:00:00', 'Completed'),
(4, 6, '2026-10-25 16:40:00', 'In Review'),
(5, 7, '2026-11-01 10:20:00', 'Completed'),
(6, 8, '2026-11-08 13:05:00', 'Active'),
(7, 9, '2026-11-12 08:50:00', 'Completed'),
(8, 15, '2026-11-15 15:10:00', 'Completed'),
(9, 16, '2026-11-20 12:00:00', 'In Review'),
(10, 17, '2026-11-22 17:30:00', 'Completed');

INSERT INTO Payment (payment_id, assignment_id, amount, payment_date, payment_status) VALUES
(1, 1, 4100.00, '2026-10-10 10:00:00', 'Completed'),
(2, 1, 4100.00, '2026-11-02 15:20:00', 'Completed'),
(3, 2, 3000.00, '2026-10-20 11:45:00', 'Completed'),
(4, 2, 3000.00, '2026-11-28 09:15:00', 'Pending'),
(5, 3, 9100.00, '2026-11-05 14:00:00', 'Completed'),
(6, 4, 2600.00, '2026-11-03 16:30:00', 'Completed'),
(7, 5, 4600.00, '2026-11-18 12:10:00', 'Completed'),
(8, 6, 3800.00, '2026-11-14 09:40:00', 'Completed'),
(9, 7, 5750.00, '2026-11-25 18:00:00', 'Completed'),
(10, 8, 5600.00, '2026-11-27 11:20:00', 'Completed'),
(11, 9, 3950.00, '2026-11-29 14:50:00', 'Pending'),
(12, 10, 6250.00, '2026-12-01 10:05:00', 'Completed');

INSERT INTO Review (review_id, assignment_id, reviewer_type, rating, comment, review_date) VALUES
(1, 1, 'Client', 5, 'Claire delivered an exceptional RAG architecture with accurate citations and clear evaluation benchmarks.', '2026-11-03 10:15:00'),
(2, 1, 'Freelancer', 5, 'Aether Health provided crisp clinical documentation and fast feedback cycles throughout the sprint.', '2026-11-03 14:20:00'),
(3, 3, 'Client', 5, 'Lucas hit our 60 FPS edge inference target ahead of schedule with minimal false positives.', '2026-11-06 09:45:00'),
(4, 3, 'Freelancer', 5, 'Veloce Robotics supplied well-labeled PCB test imagery and responsive hardware access.', '2026-11-06 16:10:00'),
(5, 5, 'Client', 5, 'Maya uncovered recurring substation voltage anomalies we had missed for months.', '2026-11-19 11:30:00'),
(6, 5, 'Freelancer', 4, 'Great collaboration with Meridian Energy engineering; clean Parquet telemetry exports.', '2026-11-19 15:05:00'),
(7, 7, 'Client', 5, 'Amara built a rock-solid SEC clause extractor with clean JSON schema validation.', '2026-11-26 12:40:00'),
(8, 8, 'Client', 5, 'Zainab delivered a thorough compliance assistant with reliable clause references.', '2026-11-28 09:50:00'),
(9, 10, 'Client', 5, 'Mateo built an accurate port delay model that immediately improved our dispatch planning.', '2026-12-02 10:30:00'),
(10, 10, 'Freelancer', 5, 'Sakura Logistics team was super organized and communicative at every milestone.', '2026-12-02 17:15:00');

INSERT INTO Dispute (dispute_id, project_id, client_id, freelancer_id, raised_by, subject, description, dispute_status, admin_id, resolution_note, created_at, resolved_at) VALUES
(1, 1, 1, 2, 'Client', 'Citation format mismatch in PDF parser', 'Initial RAG output omitted page numbers for 15% of clinical SOP citations.', 'Resolved', 1, 'Freelancer patched chunk metadata extractor and verified 100% citation coverage.', '2026-10-20 10:15:00', '2026-10-23 16:40:00'),
(2, 1, 1, 8, 'Freelancer', 'Proposal rejection feedback request', 'Requesting clarification on why local vector store architecture proposal was declined.', 'Dismissed', 2, 'Client selected another bidder before assignment; no policy violation found.', '2026-10-06 09:00:00', '2026-10-07 14:20:00'),
(3, 2, 2, 1, 'Client', 'Delay in SHAP calibration report', 'Milestone 2 SHAP attribution exports are three days behind agreed sprint schedule.', 'Under Review', 4, 'Requested updated delivery timeline from freelancer and scheduled check-in.', '2026-11-26 11:30:00', NULL),
(4, 2, 2, 7, 'Freelancer', 'Scope change clarification on rejected bid', 'Submitted bid before client added PSI drift requirement.', 'Dismissed', 5, 'Bid was not accepted; dispute closed with no financial impact.', '2026-10-15 08:45:00', '2026-10-16 12:10:00'),
(5, 3, 3, 3, 'Freelancer', 'Missing high-resolution PCB test frames', 'Factory camera sample dataset contained corrupted frames delaying quantization benchmarks.', 'Resolved', 3, 'Client uploaded clean uncompressed dataset; deadline adjusted by four days.', '2026-10-24 15:10:00', '2026-10-26 18:05:00'),
(6, 4, 4, 5, 'Client', 'Forecasting accuracy below baseline on promotional SKUs', 'Weekly SKU error exceeds 12% MAPE during holiday promotion windows.', 'Open', NULL, NULL, '2026-11-29 13:25:00', NULL),
(7, 6, 6, 10, 'Client', 'Parquet export schema discrepancy', 'Substation anomaly dashboard expected UTC timestamps instead of local timezone.', 'Resolved', 8, 'Timezone normalization applied and verified against client warehouse.', '2026-11-14 09:50:00', '2026-11-16 17:15:00'),
(8, 7, 7, 12, 'Freelancer', 'Additional Arabic dialect requirements', 'Client requested Egyptian and Gulf dialect coverage beyond original MSA scope.', 'Under Review', 7, 'Reviewing original project brief and proposal scope with both parties.', '2026-11-22 14:00:00', NULL),
(9, 14, 3, 6, 'Freelancer', 'Pending milestone approval delay', 'Completed torque anomaly validation model submitted five days ago without sign-off.', 'Open', NULL, NULL, '2026-12-01 10:10:00', NULL),
(10, 15, 5, 5, 'Client', 'AIS vessel feed rate limit issue', 'Initial port congestion script exceeded third-party AIS API quota during backfill.', 'Resolved', 10, 'Added exponential backoff and local caching; milestone accepted.', '2026-11-25 16:00:00', '2026-11-28 11:45:00');


-- 6. TRIGGERS
DELIMITER //

-- Validate Proposal is Accepted and Project has no existing non-cancelled Assignment
CREATE TRIGGER trg_assignment_before_insert
BEFORE INSERT ON Assignment
FOR EACH ROW
BEGIN
    DECLARE v_prop_project_id INT;
    DECLARE v_prop_status VARCHAR(20);
    DECLARE v_active_assign INT DEFAULT 0;

    SELECT project_id, proposal_status
      INTO v_prop_project_id, v_prop_status
      FROM Proposal
     WHERE proposal_id = NEW.proposal_id;

    IF v_prop_project_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Referenced proposal does not exist.';
    END IF;

    IF v_prop_status <> 'Accepted' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal must be Accepted before creating an assignment.';
    END IF;

    SELECT COUNT(*) INTO v_active_assign
      FROM Assignment a
      INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
     WHERE pr.project_id = v_prop_project_id
       AND a.assignment_status <> 'Cancelled';

    IF v_active_assign > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'An active assignment already exists for this project.';
    END IF;
END //

-- Move an Open project to In Progress when an assignment starts
CREATE TRIGGER trg_assignment_after_insert
AFTER INSERT ON Assignment
FOR EACH ROW
BEGIN
    DECLARE v_project_id INT;

    SELECT project_id INTO v_project_id
      FROM Proposal
     WHERE proposal_id = NEW.proposal_id;

    IF NEW.assignment_status IN ('Active', 'In Review') AND v_project_id IS NOT NULL THEN
        UPDATE Project
           SET project_status = 'In Progress'
         WHERE project_id = v_project_id
           AND project_status = 'Open';
    END IF;
END //

-- Prevent invalid assignment status transitions and proposal reassignment
CREATE TRIGGER trg_assignment_before_update
BEFORE UPDATE ON Assignment
FOR EACH ROW
BEGIN
    IF NEW.proposal_id <> OLD.proposal_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot reassign an assignment to a different proposal.';
    END IF;

    IF OLD.assignment_status = 'Completed' AND NEW.assignment_status <> 'Completed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Completed assignments cannot be reverted or cancelled.';
    END IF;

    IF OLD.assignment_status = 'Cancelled' AND NEW.assignment_status <> 'Cancelled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cancelled assignments cannot be reactivated.';
    END IF;
END //

-- Mark project Completed when all non-cancelled assignments finish
CREATE TRIGGER trg_assignment_after_update_project
AFTER UPDATE ON Assignment
FOR EACH ROW
BEGIN
    DECLARE v_project_id INT;
    DECLARE v_incomplete_count INT DEFAULT 0;
    DECLARE v_completed_count INT DEFAULT 0;

    IF NEW.assignment_status = 'Completed' AND OLD.assignment_status <> 'Completed' THEN
        SELECT project_id INTO v_project_id
          FROM Proposal
         WHERE proposal_id = NEW.proposal_id;

        SELECT COUNT(*) INTO v_incomplete_count
          FROM Assignment a
          INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
         WHERE pr.project_id = v_project_id
           AND a.assignment_status IN ('Active', 'In Review');

        SELECT COUNT(*) INTO v_completed_count
          FROM Assignment a
          INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
         WHERE pr.project_id = v_project_id
           AND a.assignment_status = 'Completed';

        IF v_incomplete_count = 0 AND v_completed_count > 0 THEN
            UPDATE Project
               SET project_status = 'Completed'
             WHERE project_id = v_project_id
               AND project_status <> 'Cancelled';
        END IF;
    END IF;
END //

-- Validate payment amount, status, assignment state, and budget cap on INSERT
CREATE TRIGGER trg_payment_before_insert
BEFORE INSERT ON Payment
FOR EACH ROW
BEGIN
    DECLARE v_assign_status VARCHAR(20);
    DECLARE v_agreed_amount DECIMAL(12, 2);
    DECLARE v_existing_sum DECIMAL(12, 2) DEFAULT 0.00;

    IF NEW.amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment amount must be greater than zero.';
    END IF;

    IF NEW.payment_status NOT IN ('Pending', 'Completed', 'Failed', 'Refunded') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid payment status value.';
    END IF;

    SELECT a.assignment_status, pr.proposed_amount
      INTO v_assign_status, v_agreed_amount
      FROM Assignment a
      INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
     WHERE a.assignment_id = NEW.assignment_id;

    IF v_assign_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Referenced assignment does not exist.';
    END IF;

    IF v_assign_status = 'Cancelled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot record a payment for a cancelled assignment.';
    END IF;

    IF NEW.payment_status = 'Refunded' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A new payment cannot be inserted directly as Refunded.';
    END IF;

    SELECT COALESCE(SUM(amount), 0.00)
      INTO v_existing_sum
      FROM Payment
     WHERE assignment_id = NEW.assignment_id
       AND payment_status IN ('Pending', 'Completed');

    IF NEW.payment_status IN ('Pending', 'Completed') AND (v_existing_sum + NEW.amount) > v_agreed_amount THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Total payments cannot exceed the agreed proposal amount.';
    END IF;
END //

-- Validate payment amount, status transitions, and budget cap on UPDATE
CREATE TRIGGER trg_payment_before_update
BEFORE UPDATE ON Payment
FOR EACH ROW
BEGIN
    DECLARE v_agreed_amount DECIMAL(12, 2);
    DECLARE v_other_sum DECIMAL(12, 2) DEFAULT 0.00;

    IF NEW.assignment_id <> OLD.assignment_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot move a payment to a different assignment.';
    END IF;

    IF NEW.amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment amount must be greater than zero.';
    END IF;

    IF NEW.payment_status NOT IN ('Pending', 'Completed', 'Failed', 'Refunded') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid payment status value.';
    END IF;

    IF OLD.payment_status = 'Refunded' AND NEW.payment_status <> 'Refunded' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refunded payments cannot be changed to another status.';
    END IF;

    IF OLD.payment_status = 'Failed' AND NEW.payment_status IN ('Completed', 'Refunded') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Failed payments cannot transition directly to Completed or Refunded.';
    END IF;

    IF OLD.payment_status = 'Pending' AND NEW.payment_status = 'Refunded' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only Completed payments can be refunded.';
    END IF;

    SELECT pr.proposed_amount
      INTO v_agreed_amount
      FROM Assignment a
      INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
     WHERE a.assignment_id = NEW.assignment_id;

    SELECT COALESCE(SUM(amount), 0.00)
      INTO v_other_sum
      FROM Payment
     WHERE assignment_id = NEW.assignment_id
       AND payment_id <> OLD.payment_id
       AND payment_status IN ('Pending', 'Completed');

    IF NEW.payment_status IN ('Pending', 'Completed') AND (v_other_sum + NEW.amount) > v_agreed_amount THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Updated payment total cannot exceed the agreed proposal amount.';
    END IF;
END //

-- Validate Review rating, comment, and non-cancelled Assignment on INSERT
CREATE TRIGGER trg_review_before_insert
BEFORE INSERT ON Review
FOR EACH ROW
BEGIN
    DECLARE v_assign_status VARCHAR(20);

    IF NEW.rating < 1 OR NEW.rating > 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review rating must be between 1 and 5.';
    END IF;

    IF CHAR_LENGTH(TRIM(COALESCE(NEW.comment, ''))) < 3 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review comment must be at least 3 characters.';
    END IF;

    SELECT assignment_status INTO v_assign_status
      FROM Assignment
     WHERE assignment_id = NEW.assignment_id;

    IF v_assign_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Referenced assignment does not exist.';
    END IF;

    IF v_assign_status = 'Cancelled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot submit a review for a cancelled assignment.';
    END IF;
END //

-- Validate Review updates
CREATE TRIGGER trg_review_before_update
BEFORE UPDATE ON Review
FOR EACH ROW
BEGIN
    IF NEW.assignment_id <> OLD.assignment_id OR NEW.reviewer_type <> OLD.reviewer_type THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot change review assignment or reviewer type.';
    END IF;

    IF NEW.rating < 1 OR NEW.rating > 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review rating must be between 1 and 5.';
    END IF;

    IF CHAR_LENGTH(TRIM(COALESCE(NEW.comment, ''))) < 3 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Review comment must be at least 3 characters.';
    END IF;
END //

-- Validate Dispute participants on INSERT
CREATE TRIGGER trg_dispute_before_insert
BEFORE INSERT ON Dispute
FOR EACH ROW
BEGIN
    DECLARE v_project_client_id INT;
    DECLARE v_participant_match INT DEFAULT 0;

    SELECT client_id INTO v_project_client_id
      FROM Project
     WHERE project_id = NEW.project_id;

    IF v_project_client_id IS NULL OR v_project_client_id <> NEW.client_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dispute client_id must match the project owner.';
    END IF;

    SELECT COUNT(*) INTO v_participant_match
      FROM Proposal pr
     WHERE pr.project_id = NEW.project_id
       AND pr.freelancer_id = NEW.freelancer_id;

    IF v_participant_match = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dispute freelancer_id must be a participant on this project.';
    END IF;

    IF NEW.dispute_status IN ('Resolved', 'Dismissed') THEN
        IF CHAR_LENGTH(TRIM(COALESCE(NEW.resolution_note, ''))) < 3 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A resolution note is required when closing a dispute.';
        END IF;
        IF NEW.resolved_at IS NULL THEN
            SET NEW.resolved_at = NOW();
        END IF;
    ELSE
        SET NEW.resolved_at = NULL;
    END IF;
END //

-- Prevent invalid Dispute status changes and keep resolved_at consistent
CREATE TRIGGER trg_dispute_before_update
BEFORE UPDATE ON Dispute
FOR EACH ROW
BEGIN
    IF NEW.project_id <> OLD.project_id
       OR NEW.client_id <> OLD.client_id
       OR NEW.freelancer_id <> OLD.freelancer_id
       OR NEW.raised_by <> OLD.raised_by THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot alter dispute project or participant references.';
    END IF;

    IF OLD.dispute_status IN ('Resolved', 'Dismissed')
       AND NEW.dispute_status IN ('Open', 'Under Review') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Closed disputes (Resolved or Dismissed) cannot be reopened.';
    END IF;

    IF NEW.dispute_status IN ('Resolved', 'Dismissed') THEN
        IF CHAR_LENGTH(TRIM(COALESCE(NEW.resolution_note, ''))) < 3 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A resolution note of at least 3 characters is required to resolve or dismiss a dispute.';
        END IF;
        IF NEW.resolved_at IS NULL THEN
            SET NEW.resolved_at = NOW();
        END IF;
    ELSE
        SET NEW.resolved_at = NULL;
    END IF;
END //

DELIMITER ;

-- 7. USER-DEFINED FUNCTIONS

DELIMITER //

-- Calculate total Completed payments for an assignment
CREATE FUNCTION fn_total_assignment_payments(p_assignment_id INT)
RETURNS DECIMAL(12, 2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12, 2);
    SELECT COALESCE(SUM(amount), 0.00) INTO v_total
      FROM Payment
     WHERE assignment_id = p_assignment_id
       AND payment_status = 'Completed';
    RETURN v_total;
END //

-- Count proposals received by a project
CREATE FUNCTION fn_project_proposal_count(p_project_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT;
    SELECT COUNT(*) INTO v_count
      FROM Proposal
     WHERE project_id = p_project_id;
    RETURN COALESCE(v_count, 0);
END //

-- Calculate average rating received by a freelancer (derived via Assignment -> Proposal)
CREATE FUNCTION fn_freelancer_avg_rating(p_freelancer_id INT)
RETURNS DECIMAL(3, 2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_avg DECIMAL(3, 2);
    SELECT COALESCE(ROUND(AVG(r.rating), 2), 0.00) INTO v_avg
      FROM Review r
      INNER JOIN Assignment a ON r.assignment_id = a.assignment_id
      INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
     WHERE pr.freelancer_id = p_freelancer_id
       AND r.reviewer_type = 'Client';
    RETURN v_avg;
END //

DELIMITER ;


-- 8. VIEWS

-- 1. Freelancer profile and skills summary
CREATE VIEW vw_freelancer_profile_skills AS
SELECT
    f.freelancer_id,
    f.full_name,
    f.email,
    f.country,
    f.hourly_rate,
    fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
    COUNT(DISTINCT fs.skill_id) AS skill_count,
    GROUP_CONCAT(
        DISTINCT CONCAT(sk.skill_name, ' (', fs.proficiency_level, ')')
        ORDER BY sk.skill_name ASC
        SEPARATOR ', '
    ) AS skills_summary
FROM Freelancer f
LEFT JOIN FreelancerSkill fs ON f.freelancer_id = fs.freelancer_id
LEFT JOIN Skill sk ON fs.skill_id = sk.skill_id
GROUP BY f.freelancer_id, f.full_name, f.email, f.country, f.hourly_rate;

-- 2. Project details with Client, Service, proposal count, and Assignment info
CREATE VIEW vw_client_project_summary AS
SELECT
    p.project_id,
    p.project_title,
    p.budget,
    p.deadline,
    p.project_status,
    c.client_id,
    c.organisation_name,
    c.contact_name,
    c.country AS client_country,
    s.service_id,
    s.service_name,
    s.service_category,
    fn_project_proposal_count(p.project_id) AS proposal_count,
    a.assignment_id,
    a.assigned_date,
    a.assignment_status,
    f.freelancer_id AS assigned_freelancer_id,
    f.full_name AS assigned_freelancer_name
FROM Project p
INNER JOIN Client c ON p.client_id = c.client_id
INNER JOIN Service s ON p.service_id = s.service_id
LEFT JOIN Proposal pr ON p.project_id = pr.project_id AND pr.proposal_status = 'Accepted'
LEFT JOIN Assignment a ON pr.proposal_id = a.proposal_id
LEFT JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id;

-- 3. Proposal details with Freelancer and Project information
CREATE VIEW vw_freelancer_proposal_summary AS
SELECT
    pr.proposal_id,
    pr.proposal_status,
    pr.proposed_amount,
    pr.proposal_description,
    f.freelancer_id,
    f.full_name AS freelancer_name,
    f.email AS freelancer_email,
    f.country AS freelancer_country,
    f.hourly_rate,
    p.project_id,
    p.project_title,
    p.budget AS project_budget,
    p.deadline AS project_deadline,
    p.project_status,
    c.client_id,
    c.organisation_name,
    s.service_name,
    s.service_category
FROM Proposal pr
INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
INNER JOIN Project p ON pr.project_id = p.project_id
INNER JOIN Client c ON p.client_id = c.client_id
INNER JOIN Service s ON p.service_id = s.service_id;

-- 4. Assignment and payment information (normalized via Proposal -> Project)
CREATE VIEW vw_assignment_payment_summary AS
SELECT
    a.assignment_id,
    a.assigned_date,
    a.assignment_status,
    p.project_id,
    p.project_title,
    c.client_id,
    c.organisation_name,
    f.freelancer_id,
    f.full_name AS freelancer_name,
    pr.proposed_amount AS agreed_amount,
    fn_total_assignment_payments(a.assignment_id) AS total_completed_paid,
    (pr.proposed_amount - fn_total_assignment_payments(a.assignment_id)) AS remaining_balance
FROM Assignment a
INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
INNER JOIN Project p ON pr.project_id = p.project_id
INNER JOIN Client c ON p.client_id = c.client_id
INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id;

-- 5. Review details with resolved project, client, and freelancer participants
CREATE VIEW vw_review_details AS
SELECT
    r.review_id,
    r.assignment_id,
    r.reviewer_type,
    r.rating,
    r.comment,
    r.review_date,
    a.assignment_status,
    p.project_id,
    p.project_title,
    c.client_id,
    c.organisation_name,
    c.contact_name,
    f.freelancer_id,
    f.full_name AS freelancer_name
FROM Review r
INNER JOIN Assignment a ON r.assignment_id = a.assignment_id
INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
INNER JOIN Project p ON pr.project_id = p.project_id
INNER JOIN Client c ON p.client_id = c.client_id
INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id;

-- 6. Dispute details with Project, Client, Freelancer, and assigned Admin information
CREATE VIEW vw_dispute_details AS
SELECT
    d.dispute_id,
    d.project_id,
    p.project_title,
    p.project_status,
    d.client_id,
    c.organisation_name,
    c.contact_name,
    d.freelancer_id,
    f.full_name AS freelancer_name,
    d.raised_by,
    d.subject,
    d.description,
    d.dispute_status,
    d.admin_id,
    adm.full_name AS admin_name,
    adm.admin_role,
    d.resolution_note,
    d.created_at,
    d.resolved_at
FROM Dispute d
INNER JOIN Project p ON d.project_id = p.project_id
INNER JOIN Client c ON d.client_id = c.client_id
INNER JOIN Freelancer f ON d.freelancer_id = f.freelancer_id
LEFT JOIN Admin adm ON d.admin_id = adm.admin_id;

-- ============================================================================
-- 9. STORED PROCEDURES
-- ============================================================================
DELIMITER //

CREATE PROCEDURE sp_get_project_proposals(IN p_project_id INT)
BEGIN
    SELECT
        pr.proposal_id,
        pr.project_id,
        pr.freelancer_id,
        f.full_name AS freelancer_name,
        f.email AS freelancer_email,
        f.country AS freelancer_country,
        f.hourly_rate,
        fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
        pr.proposed_amount,
        pr.proposal_description,
        pr.proposal_status
    FROM Proposal pr
    INNER JOIN Freelancer f ON pr.freelancer_id = f.freelancer_id
    WHERE pr.project_id = p_project_id
    ORDER BY FIELD(pr.proposal_status, 'Accepted', 'Pending', 'Rejected', 'Withdrawn'), pr.proposal_id DESC;
END //

CREATE PROCEDURE sp_get_freelancer_payments(IN p_freelancer_id INT)
BEGIN
    SELECT
        pay.payment_id,
        pay.assignment_id,
        pay.amount,
        pay.payment_date,
        pay.payment_status,
        a.assignment_status,
        p.project_id,
        p.project_title,
        c.organisation_name AS client_organisation
    FROM Payment pay
    INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Client c ON p.client_id = c.client_id
    WHERE pr.freelancer_id = p_freelancer_id
    ORDER BY pay.payment_date DESC, pay.payment_id DESC;
END //

-- Transactional proposal acceptance: locks Project row first, prevents concurrent acceptances
CREATE PROCEDURE sp_accept_proposal_and_assign(
    IN p_proposal_id INT,
    IN p_client_id INT,
    OUT p_assignment_id INT
)
BEGIN
    DECLARE v_project_id INT;
    DECLARE v_owner_id INT;
    DECLARE v_prop_status VARCHAR(20);
    DECLARE v_proj_status VARCHAR(20);
    DECLARE v_existing_assign INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT project_id INTO v_project_id
      FROM Proposal
     WHERE proposal_id = p_proposal_id;

    IF v_project_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal not found.';
    END IF;

    -- Lock the relevant Project row BEFORE checking for an existing Assignment
    SELECT client_id, project_status
      INTO v_owner_id, v_proj_status
      FROM Project
     WHERE project_id = v_project_id
     FOR UPDATE;

    IF v_owner_id <> p_client_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unauthorized: you do not own this project.';
    END IF;

    IF v_proj_status IN ('Completed', 'Cancelled') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot assign a proposal on a Completed or Cancelled project.';
    END IF;

    SELECT proposal_status
      INTO v_prop_status
      FROM Proposal
     WHERE proposal_id = p_proposal_id
     FOR UPDATE;

    IF v_prop_status <> 'Pending' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only Pending proposals can be accepted.';
    END IF;

    -- Verify no active/non-cancelled assignment exists for this project
    SELECT COUNT(*) INTO v_existing_assign
      FROM Assignment a
      INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
     WHERE pr.project_id = v_project_id
       AND a.assignment_status <> 'Cancelled';

    IF v_existing_assign > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'An active assignment already exists for this project.';
    END IF;

    UPDATE Proposal SET proposal_status = 'Accepted' WHERE proposal_id = p_proposal_id;
    UPDATE Proposal SET proposal_status = 'Rejected'
     WHERE project_id = v_project_id AND proposal_id <> p_proposal_id AND proposal_status = 'Pending';

    INSERT INTO Assignment (proposal_id, assigned_date, assignment_status)
    VALUES (p_proposal_id, NOW(), 'Active');

    SET p_assignment_id = LAST_INSERT_ID();
    COMMIT;
END //

CREATE PROCEDURE sp_update_assignment_status(
    IN p_assignment_id INT,
    IN p_new_status VARCHAR(20)
)
BEGIN
    DECLARE v_exists INT DEFAULT 0;

    SELECT COUNT(*) INTO v_exists FROM Assignment WHERE assignment_id = p_assignment_id;
    IF v_exists = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assignment not found.';
    END IF;

    UPDATE Assignment
       SET assignment_status = p_new_status
     WHERE assignment_id = p_assignment_id;
END //

CREATE PROCEDURE sp_update_payment_status(
    IN p_payment_id INT,
    IN p_new_status VARCHAR(20)
)
BEGIN
    DECLARE v_exists INT DEFAULT 0;

    SELECT COUNT(*) INTO v_exists FROM Payment WHERE payment_id = p_payment_id;
    IF v_exists = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment record not found.';
    END IF;

    UPDATE Payment
       SET payment_status = p_new_status,
           payment_date = CASE WHEN p_new_status = 'Completed' THEN NOW() ELSE payment_date END
     WHERE payment_id = p_payment_id;
END //

CREATE PROCEDURE sp_assign_admin_to_dispute(
    IN p_dispute_id INT,
    IN p_admin_id INT
)
BEGIN
    DECLARE v_dispute_status VARCHAR(20);
    DECLARE v_admin_exists INT DEFAULT 0;

    SELECT dispute_status INTO v_dispute_status FROM Dispute WHERE dispute_id = p_dispute_id;
    IF v_dispute_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dispute not found.';
    END IF;

    SELECT COUNT(*) INTO v_admin_exists FROM Admin WHERE admin_id = p_admin_id;
    IF v_admin_exists = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assigned Admin not found.';
    END IF;

    UPDATE Dispute
       SET admin_id = p_admin_id,
           dispute_status = CASE WHEN dispute_status = 'Open' THEN 'Under Review' ELSE dispute_status END
     WHERE dispute_id = p_dispute_id;
END //

CREATE PROCEDURE sp_resolve_dispute(
    IN p_dispute_id INT,
    IN p_admin_id INT,
    IN p_final_status VARCHAR(20),
    IN p_resolution_note TEXT
)
BEGIN
    DECLARE v_exists INT DEFAULT 0;

    IF p_final_status NOT IN ('Resolved', 'Dismissed') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Final dispute status must be Resolved or Dismissed.';
    END IF;

    SELECT COUNT(*) INTO v_exists FROM Dispute WHERE dispute_id = p_dispute_id;
    IF v_exists = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dispute not found.';
    END IF;

    UPDATE Dispute
       SET admin_id = COALESCE(p_admin_id, admin_id),
           dispute_status = p_final_status,
           resolution_note = p_resolution_note,
           resolved_at = NOW()
     WHERE dispute_id = p_dispute_id;
END //

CREATE PROCEDURE sp_find_freelancers_by_project_skills(IN p_project_id INT)
BEGIN
    SELECT
        f.freelancer_id,
        f.full_name,
        f.country,
        f.hourly_rate,
        fn_freelancer_avg_rating(f.freelancer_id) AS avg_rating,
        COUNT(DISTINCT ps.skill_id) AS matching_skill_count
    FROM Freelancer f
    INNER JOIN FreelancerSkill fs ON f.freelancer_id = fs.freelancer_id
    INNER JOIN ProjectSkill ps ON fs.skill_id = ps.skill_id
    WHERE ps.project_id = p_project_id
    GROUP BY f.freelancer_id, f.full_name, f.country, f.hourly_rate
    HAVING matching_skill_count >= 1
    ORDER BY matching_skill_count DESC, avg_rating DESC, f.freelancer_id ASC;
END //

CREATE PROCEDURE sp_payment_revenue_report(IN p_from DATE, IN p_to DATE)
BEGIN
    SELECT
        DATE_FORMAT(pay.payment_date, '%Y-%m') AS payment_month,
        s.service_category,
        COUNT(pay.payment_id) AS payment_count,
        COALESCE(SUM(CASE WHEN pay.payment_status = 'Completed' THEN pay.amount ELSE 0 END), 0.00) AS completed_revenue
    FROM Payment pay
    INNER JOIN Assignment a ON pay.assignment_id = a.assignment_id
    INNER JOIN Proposal pr ON a.proposal_id = pr.proposal_id
    INNER JOIN Project p ON pr.project_id = p.project_id
    INNER JOIN Service s ON p.service_id = s.service_id
    WHERE DATE(pay.payment_date) BETWEEN p_from AND p_to
    GROUP BY DATE_FORMAT(pay.payment_date, '%Y-%m'), s.service_category
    ORDER BY payment_month DESC, completed_revenue DESC, s.service_category ASC;
END //

DELIMITER ;
