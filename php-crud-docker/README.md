# Student Management System
### PHP · Apache · MySQL · Docker · Docker Compose

A professional CRUD web application for managing **students**, **departments**, **courses** and **marks**, built in plain PHP 8.2
(MVC structure, no framework) and deployed with Docker and docker-compose.

---

## 1. Features

| Area | What it does |
|---|---|
| **Authentication** | Secure login (bcrypt password hashing), session regeneration, logout, lockout after 5 failed attempts |
| **Dashboard** | Totals (all / active / suspended / graduated), gender split, students per department, students per year, recently registered |
| **Students CRUD** | Register, view profile, edit, delete (with confirmation dialog) |
| **Search & filters** | Search by name, email or reg. number; filter by department, year and status |
| **Sorting & pagination** | Click column headers to sort; 10 records per page |
| **CSV export** | Export the current filtered list (opens in Excel) |
| **Departments CRUD** | Create, edit, delete; deletion blocked while a department still has students |
| **Student photos** | Upload, replace or remove a profile photo (JPG/PNG/WEBP, max 2 MB), live preview, stored in a Docker volume |
| **Courses & marks** | Courses CRUD per department/year/semester; record marks per student or for a whole class on one mark sheet; letter grades, credit-weighted average and GPA; top performers on the dashboard |
| **Marks report** | One table per department/year/academic year: each student's mark in every course as a percentage, colour-coded by grade, overall % (credit-weighted), course averages, pass rate; export to Excel (CSV) or print |
| **Dark mode** | Light/dark switch (remembered per browser, follows the system setting by default) |
| **Auto database upgrades** | New tables/columns are applied automatically on first page load (`app/migrations.php`), without losing data |
| **Validation** | Server-side validation with per-field error messages; unique email and reg. number checks |
| **Security** | PDO prepared statements (SQL injection), output escaping (XSS), CSRF tokens on every form, security headers, only `/public` is web-accessible |
| **UI** | Responsive design (desktop, tablet, phone), flash messages, no external libraries |

---

## 2. Architecture

```
                    ┌──────────────────────── Docker network: sms_net ───────────────────────┐
 Browser :8080 ───► │  web  (php:8.2-apache)  ──PDO──►  db (mysql:8.0)  ◄── volume db_data   │
 Browser :8081 ───► │  phpmyadmin             ─────────►  db                                   │
                    └──────────────────────────────────────────────────────────────────────────┘
```

| Service | Image | Role | Port |
|---|---|---|---|
| `web` | built from `Dockerfile` | Apache web server + PHP interpreter | 8080 |
| `db` | `mysql:8.0` | MySQL database (healthchecked) | internal 3306 |

**Volumes:** `db_data` (MySQL data) and `uploads` (student photos) keep data when containers are recreated.
| `phpmyadmin` | `phpmyadmin:latest` | Database GUI | 8081 |

### Request flow
`Browser → Apache → public/.htaccess → public/index.php (front controller) → Router → Controller → Model (PDO → MySQL) → View → HTML`

---

## 3. Project structure

```
php-crud-docker/
├── Dockerfile                  # Apache + PHP image (pdo_mysql, mod_rewrite)
├── docker-compose.yml          # web, db, phpmyadmin services
├── .env / .env.example         # configuration & credentials
├── docker/
│   ├── apache/000-default.conf # virtual host -> DocumentRoot /public
│   └── php/app.ini             # PHP settings
├── db/
│   ├── init.sql                # base schema (users, departments, students) + sample data
│   └── 02-year4-cse.sql        # Year 4 CSE class list (11 students)
├── app/
│   ├── bootstrap.php           # autoloader, config, session
│   ├── config.php              # reads environment variables
│   ├── helpers.php             # e(), __() translations, csrf, flash, view(), avatars, grades
│   ├── migrations.php          # database upgrades (photo column, courses, marks)
│   ├── Lang/                   # en.php (all interface text)
│   ├── Core/                   # Database (PDO), Router, Validator, Migrator
│   ├── Models/                 # User, Department, Student, Course, Mark
│   ├── Controllers/            # Auth, Dashboard, Student, Course, Mark, Department
│   └── Views/                  # layouts, auth, dashboard, students, courses, marks, departments, errors
└── public/                     # the ONLY folder exposed by Apache
    ├── index.php               # front controller + routes
    ├── .htaccess               # URL rewriting
    └── assets/css, assets/js
```

### Database design

```
departments (id PK, code UNIQUE, name UNIQUE, description, timestamps)
      1
      │
      ∞
students (id PK, reg_number UNIQUE, first_name, last_name, email UNIQUE, phone,
          gender, date_of_birth, department_id FK → departments.id, year_of_study 1-5,
          status Active|Suspended|Graduated, timestamps)

users (id PK, username UNIQUE, full_name, password_hash, last_login_at)

courses (id PK, code UNIQUE, name, credits, department_id FK → departments.id,
         year_of_study, semester, description)

marks (id PK, student_id FK → students.id ON DELETE CASCADE, course_id FK → courses.id,
       academic_year, mark 0-100, UNIQUE(student_id, course_id, academic_year))
```

**Grading:** A ≥ 70 (4.0) · B ≥ 60 (3.0) · C ≥ 50 (2.0) · F < 50 (0). Average and GPA are weighted by course credits.
Change the scale in `app/Models/Mark.php` (`SCALE`).

---

## 4. Run it

```bash
docker compose up -d --build
docker compose ps
```

| URL | What |
|---|---|
| http://localhost:8080 | Application |
| http://localhost:8081 | phpMyAdmin (user `sms_user` / `sms_pass`) |

**Login:** `admin` / `Admin@123`. You can change these in `.env` before the first sign-in.

> **Upgrading?** Run `docker compose up -d --build`. The app adds the new tables and columns itself on the
> first page load, and your existing students are kept. Use `docker compose down -v` only if you want to start over with an empty database.

---

## 5. Routes

| Method | URL | Action |
|---|---|---|
| GET/POST | `/login` | Show login / authenticate |
| POST | `/logout` | Sign out |
| GET | `/` | Dashboard |
| GET | `/students` | List (search, filter, sort, paginate) |
| GET | `/students/export` | CSV export |
| GET | `/students/create` | New student form |
| POST | `/students` | **Create** |
| GET | `/students/{id}` | **Read** profile |
| GET | `/students/{id}/edit` | Edit form |
| POST | `/students/{id}/update` | **Update** |
| POST | `/students/{id}/delete` | **Delete** |
| GET | `/marks?department=1&year=4&ay=2026-2027` | **Marks report**: every student × every course, in % |
| GET | `/marks/export` | Marks report as CSV (Excel) |
| POST | `/students/{id}/marks` | Add/update one mark |
| POST | `/students/{id}/marks/{mark}/delete` | Remove one mark |
| GET | `/courses` | Course list (filter by department/year) |
| GET | `/courses/{id}?ay=2026-2027` | Mark sheet for a course |
| POST | `/courses/{id}/marks` | Save the whole mark sheet |
| GET/POST | `/courses/create`, `/courses/{id}/edit`, `/update`, `/delete` | Course CRUD |
| GET/POST | `/departments...` | Same pattern for departments |

---

## 6. Useful commands

```bash
docker compose logs -f web                                    # Apache / PHP logs
docker compose exec db mysql -usms_user -psms_pass sms_db     # MySQL shell
docker compose exec web bash                                  # shell in web container
docker compose restart web                                    # restart PHP/Apache
docker compose down                                           # stop (data kept)
docker compose down -v                                        # stop and delete database
```

Backup and restore the database:
```bash
docker compose exec db mysqldump -usms_user -psms_pass sms_db > backup.sql
docker compose exec -T db mysql -usms_user -psms_pass sms_db < backup.sql
```

---

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| Port 8080 / 8081 already in use | Change `APP_PORT` / `PMA_PORT` in `.env` |
| "Could not reach the database" | MySQL is still starting; wait a few seconds and refresh |
| Table doesn't exist / old data | `docker compose down -v` then `docker compose up -d --build` |
| Login fails after changing `.env` | The admin user is created only once; reset with `docker compose down -v` |
| CSS changes not visible | Hard refresh the browser (Ctrl + F5) |
| Photo upload fails | Max 2 MB, JPG/PNG/WEBP only; check `docker compose logs web` |
