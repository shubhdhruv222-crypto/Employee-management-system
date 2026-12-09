-- Import this into phpMyAdmin. Uses a separate database; never drops the old ems database.
CREATE DATABASE IF NOT EXISTS ems_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ems_portal;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 role ENUM('admin','hr','employee') NOT NULL,
 account_status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 gender ENUM('Male','Female','Other','Prefer not to say') NOT NULL DEFAULT 'Prefer not to say',
 employee_code VARCHAR(30) NULL UNIQUE,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(180) NOT NULL UNIQUE,
 phone VARCHAR(30) NOT NULL DEFAULT '',
 department VARCHAR(100) NOT NULL DEFAULT '',
 designation VARCHAR(100) NOT NULL DEFAULT '',
 join_date DATE NULL,
 address TEXT NULL,
 username VARCHAR(80) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 session_version INT UNSIGNED NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
ALTER TABLE users ADD COLUMN IF NOT EXISTS account_status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active' AFTER role;
CREATE TABLE IF NOT EXISTS feedback (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 employee_id INT UNSIGNED NOT NULL,
 category VARCHAR(30) NOT NULL DEFAULT 'General',
 message TEXT NOT NULL,
 status ENUM('Pending','Reviewed','Resolved') NOT NULL DEFAULT 'Pending',
 reply TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NULL DEFAULT NULL,
 CONSTRAINT fk_feedback_employee FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_feedback_status (status)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS salaries (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 employee_id INT UNSIGNED NOT NULL,
 salary_month DATE NOT NULL,
 basic DECIMAL(10,2) NOT NULL,
 allowances DECIMAL(10,2) NOT NULL,
   monthly_basic DECIMAL(10,2) NOT NULL DEFAULT 0,
   monthly_allowances DECIMAL(10,2) NOT NULL DEFAULT 0,
 other_deductions DECIMAL(10,2) NOT NULL DEFAULT 0,
 deductions DECIMAL(10,2) NOT NULL,
 net_salary DECIMAL(10,2) NOT NULL,
 pf_applicable TINYINT(1) NOT NULL DEFAULT 0,
 pf_wages DECIMAL(10,2) NOT NULL DEFAULT 0,
 employee_pf DECIMAL(10,2) NOT NULL DEFAULT 0,
 employer_pf DECIMAL(10,2) NOT NULL DEFAULT 0,
 payment_status ENUM('Pending','Paid') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_employee_month (employee_id,salary_month),
 CONSTRAINT fk_salary_employee FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT ck_salary_amounts CHECK (basic >= 0 AND allowances >= 0 AND deductions >= 0 AND net_salary >= 0 AND net_salary = basic + allowances - deductions)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS salary_structures (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 employee_id INT UNSIGNED NOT NULL,
 effective_from DATE NOT NULL,
 basic DECIMAL(10,2) NOT NULL,
 allowances DECIMAL(10,2) NOT NULL DEFAULT 0,
 deductions DECIMAL(10,2) NOT NULL DEFAULT 0,
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_salary_structure_effective (employee_id,effective_from),
 FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
 CHECK (basic >= 0 AND allowances >= 0 AND deductions >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS salary_calculations (
 salary_id INT UNSIGNED PRIMARY KEY,
 scheduled_days DECIMAL(5,1) NOT NULL,
 payable_days DECIMAL(5,1) NOT NULL,
 FOREIGN KEY (salary_id) REFERENCES salaries(id) ON DELETE CASCADE,
 CHECK (scheduled_days >= 0 AND payable_days >= 0 AND payable_days <= scheduled_days)
) ENGINE=InnoDB;

-- Safe additive upgrade: existing users, salaries and feedback are preserved.
USE ems_portal;
CREATE TABLE IF NOT EXISTS departments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(1000) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
INSERT IGNORE INTO departments (name) SELECT DISTINCT department FROM users WHERE department <> '';
INSERT IGNORE INTO departments (name,description) VALUES
('Software Engineering & Development','IT company department'),('Web Development','IT company department'),('Mobile App Development','IT company department'),('Quality Assurance & Testing','IT company department'),('IT Support','IT company department'),('IT Infrastructure & Networking','IT company department'),('DevOps & Cloud Engineering','IT company department'),('Cybersecurity & Information Security','IT company department'),('Data Engineering & Analytics','IT company department'),('AI & Machine Learning','IT company department'),('Database Administration','IT company department'),('UI/UX & Product Design','IT company department'),('Product Management','IT company department'),('Project & Program Management','IT company department'),('Business Analysis','IT company department'),('Research & Development','IT company department'),('IT Operations','IT company department'),('Enterprise Applications','IT company department'),('Technical Writing & Documentation','IT company department'),('Sales & Business Development','IT company department'),('Marketing','IT company department'),('Finance & Administration','IT company department'),('HR','Human Resources department');
CREATE TABLE IF NOT EXISTS attendance (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 employee_id INT UNSIGNED NOT NULL,
 attendance_date DATE NOT NULL,
 status ENUM('Present','Absent','Late','Half Day','Week Off','Leave') NOT NULL,
 check_in TIME NULL,
 break_start TIME NULL,
 break_end TIME NULL,
 check_out TIME NULL,
 UNIQUE KEY uq_attendance_day (employee_id,attendance_date),
 FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS public_holidays (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 holiday_date DATE NOT NULL UNIQUE,
 name VARCHAR(120) NOT NULL,
 holiday_type ENUM('Government','Optional','Company','Tentative','Mixed') NOT NULL DEFAULT 'Company',
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS notices (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NULL DEFAULT NULL,
 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS leave_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 employee_id INT UNSIGNED NOT NULL,
 leave_type ENUM('Casual','Sick','Annual','Other','Earned','Maternity','Paternity') NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 leave_days DECIMAL(5,1) NOT NULL DEFAULT 0,
 reason VARCHAR(2000) NOT NULL,
 status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
 admin_note VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
 CHECK (end_date >= start_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leave_policies (
 leave_year SMALLINT UNSIGNED NOT NULL,
  leave_type ENUM('Casual','Sick','Earned','Paternity','Maternity') NOT NULL,
 entitlement_days DECIMAL(5,1) NOT NULL DEFAULT 0,
 carry_forward_limit DECIMAL(5,1) NOT NULL DEFAULT 0,
 paid TINYINT(1) NOT NULL DEFAULT 1,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (leave_year,leave_type),
 CHECK (entitlement_days >= 0 AND carry_forward_limit >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leave_balances (
 employee_id INT UNSIGNED NOT NULL,
 leave_year SMALLINT UNSIGNED NOT NULL,
  leave_type ENUM('Casual','Sick','Earned','Paternity','Maternity') NOT NULL,
 opening_days DECIMAL(5,1) NOT NULL DEFAULT 0,
 accrued_days DECIMAL(5,1) NOT NULL DEFAULT 0,
 prior_workdays DECIMAL(6,1) NOT NULL DEFAULT 0,
 updated_by INT UNSIGNED NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (employee_id,leave_year,leave_type),
 FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
 CHECK (opening_days >= 0 AND accrued_days >= 0 AND prior_workdays >= 0)
) ENGINE=InnoDB;

INSERT IGNORE INTO leave_policies (leave_year,leave_type,entitlement_days,carry_forward_limit,paid) VALUES
(2026,'Casual',7,0,1),(2026,'Sick',7,0,1),(2026,'Earned',0,63,1),(2026,'Paternity',5,0,1),(2026,'Maternity',0,0,1),
(2027,'Casual',7,0,1),(2027,'Sick',7,0,1),(2027,'Earned',0,63,1),(2027,'Paternity',5,0,1),(2027,'Maternity',0,0,1);

INSERT IGNORE INTO public_holidays (holiday_date,name,holiday_type) VALUES
('2025-01-26','Republic Day','Government'),('2025-08-15','Independence Day','Government'),('2025-10-02','Gandhi Jayanti','Government'),
('2026-01-26','Republic Day','Government'),('2026-08-15','Independence Day','Government'),('2026-10-02','Gandhi Jayanti','Government'),
('2027-01-26','Republic Day','Government'),('2027-08-15','Independence Day','Government'),('2027-10-02','Gandhi Jayanti','Government');



-- Fresh installations contain only this administrator; existing records are preserved.
INSERT INTO users (role,full_name,email,username,password_hash) SELECT 'admin','Administrator','admin@gmail.com','admin@gmail.com','$2y$10$0Ik3qOWdbCr/uKMXu7NLWOLr2bw32Vs/Ctc4mAWai4qy0yj2G2ecK' WHERE NOT EXISTS (SELECT 1 FROM users);
INSERT IGNORE INTO users (role,full_name,email,username,password_hash) VALUES
('hr','Aarav Sharma','hr@gmail.com','hr@gmail.com','$2y$10$MBO1BYlXVbYUicvl82gtaO03WdcQGKPlvPc0JfCBx6YvUlcybzeI.'),
('employee','Shivshankar Gupta','shivshankar@gmail.com','shivshankar@gmail.com','$2y$10$EDELYidqPUc1ynMbRWBa2.AkdDP4.yI1RO8jjpL5SmL96e5pyXfpC');
UPDATE users SET employee_code='EP001',department='HR',designation='HR Manager',join_date='2026-10-28' WHERE role='hr' AND username='hr@gmail.com';
UPDATE users SET employee_code='EP002',department='Finance & Administration',designation='Manager',join_date='2026-11-02' WHERE role='employee' AND username='shivshankar@gmail.com';
