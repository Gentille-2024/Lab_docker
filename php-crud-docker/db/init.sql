-- =========================================================
--  Student Management System - database schema & seed data
--  Runs automatically the first time the MySQL container starts
-- =========================================================
SET NAMES utf8mb4;
SET time_zone = '+02:00';

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    full_name     VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    last_login_at DATETIME NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(10)  NOT NULL UNIQUE,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reg_number     VARCHAR(20)  NOT NULL UNIQUE,
    first_name     VARCHAR(50)  NOT NULL,
    last_name      VARCHAR(50)  NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    phone          VARCHAR(20)  NULL,
    gender         ENUM('Male','Female') NOT NULL,
    date_of_birth  DATE NULL,
    department_id  INT UNSIGNED NOT NULL,
    year_of_study  TINYINT UNSIGNED NOT NULL,
    status         ENUM('Active','Suspended','Graduated') NOT NULL DEFAULT 'Active',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_students_department FOREIGN KEY (department_id)
        REFERENCES departments(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_year CHECK (year_of_study BETWEEN 1 AND 5),
    INDEX idx_students_name (last_name, first_name),
    INDEX idx_students_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Seed data ----------
INSERT INTO departments (code, name, description) VALUES
('CSE', 'Computer and Software Engineering', 'Software development, systems and computer engineering'),
('IS',  'Information Systems',              'Business information systems and data management'),
('IT',  'Information Technology',           'Networks, infrastructure and IT services'),
('EEE', 'Electrical and Electronics Engineering', 'Power systems and electronics'),
('CE',  'Civil Engineering',                'Structures, construction and transport');

INSERT INTO students (reg_number, first_name, last_name, email, phone, gender, date_of_birth, department_id, year_of_study, status) VALUES
('222001001', 'Alice',   'Uwase',     'alice.uwase@example.com',     '0788000001', 'Female', '2003-04-12', 1, 4, 'Active'),
('222001002', 'Jean',    'Mugisha',   'jean.mugisha@example.com',    '0788000002', 'Male',   '2002-09-30', 1, 4, 'Active'),
('223001003', 'Grace',   'Ingabire',  'grace.ingabire@example.com',  '0788000003', 'Female', '2004-01-05', 2, 3, 'Active'),
('223001004', 'Eric',    'Niyonzima', 'eric.niyonzima@example.com',  '0788000004', 'Male',   '2003-07-19', 3, 3, 'Active'),
('224001005', 'Diane',   'Umutoni',   'diane.umutoni@example.com',   '0788000005', 'Female', '2005-02-21', 1, 2, 'Active'),
('224001006', 'Patrick', 'Habimana',  'patrick.habimana@example.com','0788000006', 'Male',   '2004-11-02', 4, 2, 'Suspended'),
('225001007', 'Aline',   'Mukamana',  'aline.mukamana@example.com',  '0788000007', 'Female', '2006-03-14', 5, 1, 'Active'),
('225001008', 'Kevin',   'Ishimwe',   'kevin.ishimwe@example.com',   '0788000008', 'Male',   '2005-12-09', 1, 1, 'Active'),
('221001009', 'Sandrine','Uwimana',   'sandrine.uwimana@example.com','0788000009', 'Female', '2001-06-25', 2, 5, 'Graduated'),
('222001010', 'Olivier', 'Nshimiyimana','olivier.n@example.com',     '0788000010', 'Male',   '2002-08-08', 3, 4, 'Active'),
('223001011', 'Clarisse','Iradukunda','clarisse.i@example.com',      '0788000011', 'Female', '2004-05-17', 1, 3, 'Active'),
('224001012', 'Yves',    'Manzi',     'yves.manzi@example.com',      '0788000012', 'Male',   '2005-10-28', 4, 2, 'Active');
