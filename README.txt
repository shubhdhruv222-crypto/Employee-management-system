EMS — New UI with PHP/MySQL Backend

Start here: SETUP.md
Copy the project into C:\xampp\htdocs\ems_portal.
Start Apache + MySQL in XAMPP.
Import database/schema.sql in phpMyAdmin.
Open http://localhost/ems_portal/login.php.

Admin: admin@gmail.com / Admin@123
No demo records. See CLEAN_DATABASE.md before resetting an existing database.
Create additional employee accounts through Admin > Employees.

Completed: PHP authentication and role guards; employee own-feedback CRUD;
admin employee CRUD; admin salary CRUD; admin feedback responses;
employee profile, dashboards and payslips connected to MySQL.
Logout is at the sidebar bottom and returns to the first login page.

Role responsibilities:
- Admin: system oversight, department management, employee account deletion,
  and access to every operational module.
- HR: day-to-day employee operations, including employee records, team attendance,
  leave decisions and balances, holidays, payroll, reports, feedback and notices.
  HR cannot manage departments, delete employee accounts, approve its own leave,
  or edit its own salary record.
- Employee: own profile, attendance, leave, payslips, notices and feedback.
See HR_ADMIN_ROLE_GUIDE.md for the full access comparison and demonstration flow.

Optional old-data import: tools/import-legacy.php (CLI only), explained in SETUP.md.
The old database is preserved. Browser localStorage data is not migrated.
Attendance, leave, departments and reports are database-backed.
This version needs PHP + MySQL and cannot run with Live Server/Python HTTP server.
