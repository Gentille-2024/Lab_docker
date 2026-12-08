-- Year 4 CSE 2026-2027: first 10 students from the class list + Kelia Umutesi (Suspended)
-- Reg. numbers 2230***** = Year 4. Emails are placeholders: update them in the app.
-- Safe to run more than once (existing reg. numbers are updated, not duplicated).
SET NAMES utf8mb4;
SET @cse = (SELECT id FROM departments WHERE code = 'CSE');

INSERT INTO students (reg_number, first_name, last_name, email, gender, department_id, year_of_study, status) VALUES
('223016911', 'Benjamin', 'Tuyisenge', '223016911@student.local', 'Male', @cse, 4, 'Active'),
('223019061', 'Patrick', 'Musaza', '223019061@student.local', 'Male', @cse, 4, 'Active'),
('223019253', 'Patrick Straton', 'Mbabazi', '223019253@student.local', 'Male', @cse, 4, 'Active'),
('223021337', 'Lorraine', 'Mwiza Ndongozi', '223021337@student.local', 'Female', @cse, 4, 'Active'),
('223016263', 'Toussaint', 'Iradukunda', '223016263@student.local', 'Male', @cse, 4, 'Active'),
('223018552', 'Lucide Pascale', 'Isingizwe Mpuhwe', '223018552@student.local', 'Female', @cse, 4, 'Active'),
('223021200', 'Gentille', 'Tumukunde', '223021200@student.local', 'Female', @cse, 4, 'Active'),
('223020192', 'Paradise', 'Shema', '223020192@student.local', 'Male', @cse, 4, 'Active'),
('223014851', 'Ami Paradis', 'Ishimwe', '223014851@student.local', 'Male', @cse, 4, 'Active'),
('223011946', 'Joseph', 'Mugisha', '223011946@student.local', 'Male', @cse, 4, 'Active'),
('223012329', 'Kelia', 'Umutesi', '223012329@student.local', 'Female', @cse, 4, 'Suspended')
ON DUPLICATE KEY UPDATE
    first_name = VALUES(first_name), last_name = VALUES(last_name), gender = VALUES(gender),
    department_id = VALUES(department_id), year_of_study = VALUES(year_of_study), status = VALUES(status);
