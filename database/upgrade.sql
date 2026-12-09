-- Apply to ems_portal only. This migration preserves existing rows.
USE ems_portal;

ALTER TABLE users MODIFY role ENUM('admin','hr','employee') NOT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS account_status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active' AFTER role;
ALTER TABLE users ADD COLUMN IF NOT EXISTS gender ENUM('Male','Female','Other','Prefer not to say') NOT NULL DEFAULT 'Prefer not to say' AFTER account_status;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS pf_applicable TINYINT(1) NOT NULL DEFAULT 0 AFTER net_salary;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS pf_wages DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER pf_applicable;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS employee_pf DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER pf_wages;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS employer_pf DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER employee_pf;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS other_deductions DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER allowances;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS monthly_basic DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER basic;
ALTER TABLE salaries ADD COLUMN IF NOT EXISTS monthly_allowances DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER allowances;
UPDATE salaries SET monthly_basic=basic WHERE monthly_basic=0 AND basic>0;
UPDATE salaries SET monthly_allowances=allowances WHERE monthly_allowances=0 AND allowances>0;
UPDATE salaries SET other_deductions=deductions WHERE pf_applicable=0 AND other_deductions=0 AND deductions>0;
ALTER TABLE attendance ADD COLUMN IF NOT EXISTS break_start TIME NULL AFTER check_in;
ALTER TABLE attendance ADD COLUMN IF NOT EXISTS break_end TIME NULL AFTER break_start;

INSERT IGNORE INTO departments (name,description) VALUES
('Software Engineering & Development','IT company department'),('Web Development','IT company department'),('Mobile App Development','IT company department'),('Quality Assurance & Testing','IT company department'),('IT Support','IT company department'),('IT Infrastructure & Networking','IT company department'),('DevOps & Cloud Engineering','IT company department'),('Cybersecurity & Information Security','IT company department'),('Data Engineering & Analytics','IT company department'),('AI & Machine Learning','IT company department'),('Database Administration','IT company department'),('UI/UX & Product Design','IT company department'),('Product Management','IT company department'),('Project & Program Management','IT company department'),('Business Analysis','IT company department'),('Research & Development','IT company department'),('IT Operations','IT company department'),('Enterprise Applications','IT company department'),('Technical Writing & Documentation','IT company department'),('Sales & Business Development','IT company department'),('Marketing','IT company department'),('Finance & Administration','IT company department'),('HR','Human Resources department');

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
 FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS salary_calculations (
 salary_id INT UNSIGNED PRIMARY KEY,
 scheduled_days DECIMAL(5,1) NOT NULL,
 payable_days DECIMAL(5,1) NOT NULL,
 FOREIGN KEY (salary_id) REFERENCES salaries(id) ON DELETE CASCADE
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
ALTER TABLE public_holidays ADD COLUMN IF NOT EXISTS holiday_type ENUM('Government','Optional','Company','Tentative','Mixed') NOT NULL DEFAULT 'Company' AFTER name;
UPDATE public_holidays SET holiday_type='Government' WHERE (MONTH(holiday_date)=1 AND DAY(holiday_date)=26) OR (MONTH(holiday_date)=8 AND DAY(holiday_date)=15) OR (MONTH(holiday_date)=10 AND DAY(holiday_date)=2);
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
 reason VARCHAR(2000) NOT NULL,
 status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
 admin_note VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE CASCADE,
 CHECK (end_date >= start_date)
) ENGINE=InnoDB;
ALTER TABLE leave_requests MODIFY leave_type ENUM('Casual','Sick','Annual','Other','Earned','Maternity','Paternity') NOT NULL;
ALTER TABLE leave_requests ADD COLUMN IF NOT EXISTS leave_days DECIMAL(5,1) NOT NULL DEFAULT 0 AFTER end_date;

CREATE TABLE IF NOT EXISTS leave_policies (
 leave_year SMALLINT UNSIGNED NOT NULL,
 leave_type ENUM('Casual','Sick','Earned','Paternity') NOT NULL,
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
 leave_type ENUM('Casual','Sick','Earned','Paternity') NOT NULL,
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
(2026,'Casual',7,0,1),(2026,'Sick',7,0,1),(2026,'Earned',0,63,1),(2026,'Paternity',5,0,1),
(2027,'Casual',7,0,1),(2027,'Sick',7,0,1),(2027,'Earned',0,63,1),(2027,'Paternity',5,0,1);

ALTER TABLE leave_policies MODIFY leave_type ENUM('Casual','Sick','Earned','Paternity','Maternity') NOT NULL;
ALTER TABLE leave_balances MODIFY leave_type ENUM('Casual','Sick','Earned','Paternity','Maternity') NOT NULL;
INSERT IGNORE INTO leave_policies (leave_year,leave_type,entitlement_days,carry_forward_limit,paid) VALUES
(2025,'Maternity',0,0,1),(2026,'Maternity',0,0,1),(2027,'Maternity',0,0,1);
INSERT IGNORE INTO public_holidays (holiday_date,name,holiday_type) VALUES
('2025-01-26','Republic Day','Government'),('2025-08-15','Independence Day','Government'),('2025-10-02','Gandhi Jayanti','Government'),
('2026-01-26','Republic Day','Government'),('2026-08-15','Independence Day','Government'),('2026-10-02','Gandhi Jayanti','Government'),
('2027-01-26','Republic Day','Government'),('2027-08-15','Independence Day','Government'),('2027-10-02','Gandhi Jayanti','Government');
UPDATE leave_requests l SET leave_days=CASE WHEN l.leave_type='Maternity' THEN DATEDIFF(l.end_date,l.start_date)+1 ELSE GREATEST(0,DATEDIFF(l.end_date,l.start_date)+1-CASE WHEN DATEDIFF(l.end_date,l.start_date)>=MOD(8-DAYOFWEEK(l.start_date),7) THEN FLOOR((DATEDIFF(l.end_date,l.start_date)-MOD(8-DAYOFWEEK(l.start_date),7))/7)+1 ELSE 0 END-(SELECT COUNT(*) FROM public_holidays h WHERE h.holiday_date BETWEEN l.start_date AND l.end_date AND DAYOFWEEK(h.holiday_date)<>1)) END;

INSERT IGNORE INTO users (role,full_name,email,username,password_hash) VALUES
('hr','Aarav Sharma','hr@gmail.com','hr@gmail.com','$2y$10$MBO1BYlXVbYUicvl82gtaO03WdcQGKPlvPc0JfCBx6YvUlcybzeI.'),
('employee','Shivshankar Gupta','shivshankar@gmail.com','shivshankar@gmail.com','$2y$10$EDELYidqPUc1ynMbRWBa2.AkdDP4.yI1RO8jjpL5SmL96e5pyXfpC');
UPDATE users SET employee_code='EP001',department='HR',designation='HR Manager',join_date='2026-10-28' WHERE role='hr' AND username='hr@gmail.com';
