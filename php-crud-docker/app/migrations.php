<?php
/*
 | Database migrations, applied in order by App\Core\Migrator.
 | Never edit a migration that has already run: add a new one instead.
 */
return [

    '2026_12_09_01_add_student_photo' => [
        "ALTER TABLE students ADD COLUMN photo VARCHAR(100) NULL AFTER status",
    ],

    '2026_12_09_02_create_courses_and_marks' => [
        "CREATE TABLE IF NOT EXISTS courses (
            id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code          VARCHAR(15)  NOT NULL UNIQUE,
            name          VARCHAR(120) NOT NULL,
            credits       TINYINT UNSIGNED NOT NULL,
            department_id INT UNSIGNED NOT NULL,
            year_of_study TINYINT UNSIGNED NOT NULL,
            semester      TINYINT UNSIGNED NOT NULL DEFAULT 1,
            description   VARCHAR(255) NULL,
            created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_courses_department FOREIGN KEY (department_id)
                REFERENCES departments(id) ON UPDATE CASCADE ON DELETE RESTRICT,
            INDEX idx_courses_dept_year (department_id, year_of_study)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS marks (
            id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            student_id    INT UNSIGNED NOT NULL,
            course_id     INT UNSIGNED NOT NULL,
            academic_year CHAR(9) NOT NULL,
            mark          DECIMAL(5,2) NOT NULL,
            created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_mark (student_id, course_id, academic_year),
            CONSTRAINT fk_marks_student FOREIGN KEY (student_id)
                REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_marks_course FOREIGN KEY (course_id)
                REFERENCES courses(id) ON DELETE RESTRICT,
            CONSTRAINT chk_mark CHECK (mark BETWEEN 0 AND 100)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],

    '2026_12_09_03_seed_courses' => [
        "INSERT IGNORE INTO courses (code, name, credits, department_id, year_of_study, semester)
         SELECT c.code, c.name, c.credits, d.id, c.y, c.s FROM (
                   SELECT 'CSE1101' AS code, 'Introduction to Programming' AS name, 15 AS credits, 'CSE' AS dep, 1 AS y, 1 AS s
         UNION ALL SELECT 'CSE2101', 'Data Structures and Algorithms', 15, 'CSE', 2, 1
         UNION ALL SELECT 'CSE3101', 'Database Systems',                15, 'CSE', 3, 1
         UNION ALL SELECT 'CSE3102', 'Operating Systems',               15, 'CSE', 3, 1
         UNION ALL SELECT 'CSE4101', 'Network Applications',            15, 'CSE', 4, 1
         UNION ALL SELECT 'CSE4102', 'Cloud Computing',                 15, 'CSE', 4, 1
         UNION ALL SELECT 'CSE4103', 'Mobile Application Development',  15, 'CSE', 4, 1
         UNION ALL SELECT 'CSE4201', 'Software Project Management',     10, 'CSE', 4, 2
         UNION ALL SELECT 'IS3101',  'Systems Analysis and Design',     15, 'IS',  3, 1
         UNION ALL SELECT 'IT3101',  'Computer Networks',               15, 'IT',  3, 1
         UNION ALL SELECT 'IT4101',  'Network Security',                15, 'IT',  4, 1
         ) c JOIN departments d ON d.code = c.dep",

        // Example marks for the made-up sample students only
        "INSERT IGNORE INTO marks (student_id, course_id, academic_year, mark)
         SELECT s.id, co.id, '2026-2027', m.mark FROM (
                   SELECT '222001001' AS reg, 'CSE4101' AS course, 82 AS mark
         UNION ALL SELECT '222001001', 'CSE4102', 75
         UNION ALL SELECT '222001001', 'CSE4103', 88
         UNION ALL SELECT '222001002', 'CSE4101', 64
         UNION ALL SELECT '222001002', 'CSE4102', 58
         UNION ALL SELECT '222001002', 'CSE4103', 71
         UNION ALL SELECT '223001011', 'CSE3101', 69
         UNION ALL SELECT '223001011', 'CSE3102', 74
         UNION ALL SELECT '224001005', 'CSE2101', 55
         UNION ALL SELECT '225001008', 'CSE1101', 91
         UNION ALL SELECT '223001003', 'IS3101',  77
         UNION ALL SELECT '223001004', 'IT3101',  48
         UNION ALL SELECT '222001010', 'IT4101',  66
         ) m
         JOIN students s ON s.reg_number = m.reg
         JOIN courses co ON co.code = m.course",
    ],
];
