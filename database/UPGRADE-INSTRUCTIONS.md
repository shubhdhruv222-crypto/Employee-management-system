# Upgrade the existing EMS database

The application is configured for `ems_portal`. To add HR, gender, family leave types, leave balances and policies, statutory holiday dates, attendance break fields, notices, salary support tables, PF calculation fields, and the requested HR and employee login rows to an existing installation:

1. In phpMyAdmin, select the `ems_portal` database.
2. Open **Import**, choose `upgrade.sql` from this folder, and run the import.
3. Reload the app and sign in at `login.php`. The existing administrator account is retained.

This upgrade is additive: it does not empty tables or alter the separate `ems` database. Existing salary deductions are preserved and copied into the new “other deductions” field before PF is enabled on future salary records. Payroll for completed months uses Monday–Saturday workdays, excludes holidays and Sundays, counts Present/Late and approved leave as paid days, Half Day as half, and Absent as zero. Monthly salary rates are retained separately from prorated payslip amounts. HR accounts also receive personal attendance, leave, feedback, profile, and payslip pages. Maternity entitlement starts at zero per employee and can be set for the selected person in Leave Balances; assign it based on eligibility and company policy rather than a one-size-fits-all default. It sets a default company paternity allowance of five paid working days per calendar year. Holiday dates for 2025 and 2026 are loaded from Gujarat public and optional holiday notifications when a calendar year is opened. 2027 Gujarat dates are marked tentative until the state notification is released. A four-day company Diwali break is seeded starting on Diwali day in 2025, 2026, and 2027. Back up `ems_portal` before applying schema changes.
