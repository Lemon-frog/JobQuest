CREATE DATABASE IF NOT EXISTS jobquest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jobquest;

DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('employer', 'applicant') NOT NULL,
    resume_path VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    skills VARCHAR(255) NOT NULL,
    salary VARCHAR(100) NOT NULL,
    date_posted DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jobs_employer
        FOREIGN KEY (employer_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    job_id INT UNSIGNED NOT NULL,
    status ENUM('Pending', 'Under Review', 'Hired') NOT NULL DEFAULT 'Pending',
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_applications_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_applications_job
        FOREIGN KEY (job_id) REFERENCES jobs(id)
        ON DELETE CASCADE,
    CONSTRAINT uq_applications_user_job UNIQUE (user_id, job_id)
) ENGINE=InnoDB;

INSERT INTO users (name, email, password_hash, role, resume_path) VALUES
('Northstar Labs', 'employer@jobquest.test', '$2y$10$vCb3FAK6/dl1kYCPGPynuu8wz9fJ6hqnk0kgdzoQ3rUZQKXzutfaq', 'employer', NULL),
('Avery Applicant', 'applicant@jobquest.test', '$2y$10$vCb3FAK6/dl1kYCPGPynuu8wz9fJ6hqnk0kgdzoQ3rUZQKXzutfaq', 'applicant', NULL),
('Orchid Analytics', 'orchid.analytics@jobquest.test', '$2y$10$vCb3FAK6/dl1kYCPGPynuu8wz9fJ6hqnk0kgdzoQ3rUZQKXzutfaq', 'employer', NULL),
('Harbor Creative Studio', 'harbor.creative@jobquest.test', '$2y$10$vCb3FAK6/dl1kYCPGPynuu8wz9fJ6hqnk0kgdzoQ3rUZQKXzutfaq', 'employer', NULL),
('Vertex Support Solutions', 'vertex.support@jobquest.test', '$2y$10$vCb3FAK6/dl1kYCPGPynuu8wz9fJ6hqnk0kgdzoQ3rUZQKXzutfaq', 'employer', NULL),
('Maple Health Services', 'maple.health@jobquest.test', '$2y$10$vCb3FAK6/dl1kYCPGPynuu8wz9fJ6hqnk0kgdzoQ3rUZQKXzutfaq', 'employer', NULL);

INSERT INTO jobs (employer_id, title, description, skills, salary, date_posted) VALUES
(1, 'Frontend Developer Intern', 'Collaborate with product and engineering to ship responsive UI, maintain reusable components, and improve candidate-facing web flows.', 'HTML, CSS, JavaScript, Responsive Design', '$900/month', NOW()),
(1, 'Junior PHP Developer', 'Support backend delivery across candidate pipelines, job publishing, and internal dashboards using PHP and MySQL.', 'PHP, MySQL, PDO, REST APIs', '$1,400/month', NOW()),
(1, 'UX Content Assistant', 'Help improve job descriptions, candidate communications, and onboarding copy across the platform.', 'Content Writing, Research, Collaboration', '$700/month', NOW()),
(3, 'Data Analyst Associate', 'Build dashboards, clean reporting data, and support weekly business reviews for operations and sales teams.', 'Excel, SQL, Data Visualization, Reporting', '$1,200/month', NOW()),
(3, 'Business Intelligence Intern', 'Assist with KPI tracking, presentation support, and ad hoc data pulls for department leads.', 'Power BI, SQL, Presentation Design, Analysis', '$850/month', NOW()),
(4, 'Graphic Design Assistant', 'Produce social assets, event visuals, and marketing layouts while collaborating with brand and content teams.', 'Adobe Photoshop, Illustrator, Layout Design, Branding', '$950/month', NOW()),
(4, 'Social Media Coordinator', 'Plan posting calendars, monitor engagement, and support campaign execution across multiple channels.', 'Content Planning, Copywriting, Analytics, Community Management', '$1,050/month', NOW()),
(5, 'Customer Support Specialist', 'Resolve client issues, document escalations, and maintain service-quality standards across email and chat channels.', 'Customer Service, Documentation, CRM Tools, Troubleshooting', '$1,000/month', NOW()),
(5, 'Technical Support Trainee', 'Handle first-line technical concerns, reproduce product issues, and coordinate fixes with engineering.', 'Technical Support, QA Testing, Ticketing Systems, Communication', '$1,150/month', NOW()),
(6, 'HR Assistant', 'Support hiring coordination, onboarding documents, and internal records for a growing healthcare operations team.', 'HR Administration, Scheduling, Documentation, MS Office', '$980/month', NOW()),
(6, 'Recruitment Coordinator', 'Screen applications, schedule interviews, and keep hiring workflows accurate and responsive.', 'Recruitment, Interview Scheduling, Applicant Tracking, Communication', '$1,180/month', NOW());

-- Demo credentials
-- employer@jobquest.test / password
-- applicant@jobquest.test / password
