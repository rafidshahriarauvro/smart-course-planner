# Smart Course Planner

CSE370 Database Systems Lab - Section 07 - Group 14
**MD. Araby Hassan (23201200)** and **Rafid Shahriar Auvro**

A simple course registration website for BRAC University students, built with **plain PHP 8 + PDO,
MySQL/MariaDB (XAMPP), HTML and CSS**. No framework, no ORM, no Composer. The goal is a working
database project that we can explain completely in viva.

**Repo:** https://github.com/rafidshahriarauvro/smart-course-planner (private)

**Last updated:** 17 Dec 2026 (lab PC guide + one-page project overview PDF added)

---

## Current status

| Area | Status |
|---|---|
| Database schema (10 tables, InnoDB) | Done |
| Data import from `connect.json` (cleaning script + seed SQL) | Done |
| Login / logout with roles (student, admin) | Done |
| Student dashboard (weekly timetable grid like pre-registration, drop, completed credits) | Done |
| Course search with text + day filter | Done |
| Course detail page with sections and prerequisite status | Done |
| Add section: prereq check, clash check, seat check, same-course check, transaction + row lock | Done |
| Drop section: transaction + row lock | Done |
| Admin course CRUD (list, add, edit, delete) | Done |
| Admin section management (list, add with 1-2 meetings, delete) | Done |
| Demo folder for class demo (one optional feature per member) | Done: `demo/` + `demo/HANDOUT.md` |
| Viva prep notes | Living file: `docs/viva_prep.md` |
| Viva demo SQL | `database/demo_queries.sql` |
| Simple clean UI (app + demo) | Done: plain CSS, navy header, tables, cards |
| One-click run script (XAMPP) | Done: `run.bat` (calls `run.ps1`) |
| Setup guide | Done: `docs/SETUP.md` |
| Lab PC guide (what to copy, run, and which file shows each part) | Done: `LAB_PC_GUIDE.md` |
| One-page project overview PDF (monotone, features + owners) | Done: `Smart Course Planner - Project Overview.pdf` (source: `docs/project_overview.html`) |
| Admin edit section, student signup, CSRF tokens | Not done yet |
| Screenshots / ERD image in repo | Not done yet |

The demo folder for tomorrow (17 Dec 2026) is `demo/`. Read `demo/HANDOUT.md` before the class.

---

## Features and team split

| # | Feature | Owner | Where |
|---|---|---|---|
| 1 | Role-based login (student/admin, `password_hash`) | Araby | `app/index.php`, `app/login.php`, `app/logout.php` |
| 2 | Admin course and section management | Araby | `app/admin_courses.php`, `app/admin_sections.php` |
| 3 | Student section discovery (search + filters) | Araby | `app/courses.php`, `app/course.php` |
| 4 | Prerequisite validation (all `prerequisite` rows must be passed) | Auvro | `app/register.php` |
| 5 | Time clash detection (same day + overlapping time) | Auvro | `app/register.php` |
| 6 | Add and drop registration with safe seat count | Auvro | `app/register.php`, `app/drop.php` |

Also built:
- Student dashboard with a weekly timetable grid (pre-registration style, built from registered
  sections), drop button, and completed credits (`SUM(credits)` from `grade`).
- `database/demo_queries.sql` for viva.

---

## Project folder

```
smart course planner/
|-- app/                         Full web app (XAMPP friendly)
|   |-- config.php               PDO connection (XAMPP: root, no password)
|   |-- functions.php            helpers (e, login checks, flash, SUM credits)
|   |-- header.php, footer.php, style.css
|   |-- index.php, login.php, logout.php
|   |-- dashboard.php            student routine: weekly timetable grid, drop, completed courses
|   |-- courses.php              search + day filter
|   |-- course.php               course detail, sections, prereq status, Add button
|   |-- register.php             add section: all checks + transaction
|   |-- drop.php                 drop section: transaction
|   |-- admin_courses.php        admin: course CRUD
|   |-- admin_sections.php       admin: add/delete sections, 1-2 meeting slots
|-- demo/                        Optional feature demo pages (2 features)
|   |-- search.php               Araby: search & filter
|   |-- enroll.php               Auvro: prerequisite check
|   |-- header.php, footer.php, config.php, style.css
|   |-- README.md
|   |-- HANDOUT.md               Showcase guide: tables, DB connection, login, features
|-- database/
|   |-- schema.sql               CREATE DATABASE + 10 tables
|   |-- seed.sql                 Generated real data + demo users/grades
|   |-- import_connect.py        connect.json -> seed.sql (cleaning rules inside)
|   |-- demo_queries.sql         Queries to show in viva
|-- docs/
|   |-- viva_prep.md             Viva prep (keep updating)
|   |-- SETUP.md                 Detailed setup, run script, troubleshooting
|   |-- project_overview.html    Source of the one-page overview PDF (regenerate with Chrome)
|-- connect.json                 Real BRACU Connect data (Fall 2026)
|-- schema.pdf                   Schema sketch (source of truth)
|-- Smart Course Planner - Final Project Proposal.pdf
|-- Smart Course Planner - Project Overview.pdf   One-page summary: features, owners, demo
|-- LAB_PC_GUIDE.md              What to copy to the lab PC, how to run, file map for questions
|-- run.bat / run.ps1            One-click setup and run for XAMPP
|-- README.md                    This file
```

---

## Setup on XAMPP (Windows)

**Fast way:** double-click **`run.bat`**. It starts MySQL and Apache (if needed), loads
`database/schema.sql` + `database/seed.sql`, copies `app/` and `demo/` to `htdocs`, and opens the
browser. Optional switches: `-KeepDb`, `-NoBrowser`, `-NoPause`.

**Detailed guide + troubleshooting:** `docs/SETUP.md`.

**Manual way:**
1. Open XAMPP Control Panel. Start **MySQL** and **Apache**.
2. Load the database. Pick one method:

   **phpMyAdmin (UI):**
   - Open `http://localhost/phpmyadmin`.
   - Create database `smart_course_planner` (utf8mb4_unicode_ci), select it.
   - **Import** `database/schema.sql`, run.
   - **Import** `database/seed.sql`, run.
   - (To reset demo data, import `database/seed.sql` again.)

   **Command line (CMD/PowerShell):**
   ```
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root smart_course_planner < database\seed.sql
   ```

3. Run the app. Pick one method:

   **Option A - copy to htdocs:**
   Copy the `app` folder to `C:\xampp\htdocs\smart_course_planner` and open
   `http://localhost/smart_course_planner/index.php`.

   **Option B - PHP built-in server (no copy):**
   From the project folder:
   ```
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t app
   ```
   Open `http://127.0.0.1:8000/index.php`.

4. For the optional feature demo pages, run `demo/search.php` and `demo/enroll.php` the same way
   (copy `demo` to `htdocs/demo` or `php -S 127.0.0.1:8000 -t demo`). See `demo/README.md`.

### Demo accounts (password for all: `password123`)

| Email | Role | Completed courses (grades) |
|---|---|---|
| admin@bracu.ac.bd | admin | - |
| rafid@bracu.ac.bd | student | CSE110, CSE111, CSE220, CSE221 (A), CSE230 |
| araby@bracu.ac.bd | student | CSE110, CSE111, CSE230 (no CSE221) |

Quick test cases:
- Araby tries CSE370 -> **blocked**, needs CSE221 (prerequisite).
- Rafid adds CSE370 section 01 (MON/WED 11:00-12:20) -> **allowed**.
- Rafid adds a section overlapping MON 11:00-12:20 -> **blocked** (clash).
- Rafid adds a second CSE370 section -> **blocked** (already in another section of the course).

---

## Database design (10 tables)

Based on `schema.pdf`, plus two additions needed by the 6 features.

| Table | Key fields |
|---|---|
| `users` | user_id PK, name, email UNIQUE, password_hash, role ENUM('student','admin'), program |
| `faculty` | faculty_id PK, name, initial UNIQUE, department (no login) |
| `room` | room_id PK, building, room_no, capacity NULL; UNIQUE(building, room_no) |
| `time_slot` | slot_id PK, day ENUM, start_time, end_time; UNIQUE(day,start,end); CHECK start < end |
| `course` | course_id PK, code UNIQUE, title, credits DECIMAL(4,1), prereq_text (display only) |
| `prerequisite` | PK(course_id, prereq_course_id), both FK to course, CHECK not self; many rows per course = AND |
| `section` | section_id PK, course_id FK, faculty_id FK NULL, room_id FK NULL, section_no, seat_capacity, seats_taken, semester; UNIQUE(course_id, section_no, semester); CHECK seats_taken <= seat_capacity |
| `section_slot` | PK(section_id, slot_id); many slots per section (2-day sections); zero slots = no fixed time |
| `grade` | PK(user_id, course_id), grade, semester; passed = grade <> 'F' |
| `registration` | reg_id PK, user_id FK, section_id FK, registered_at; UNIQUE(user_id, section_id) |

Key design decisions:
- **Seats** are changed in one place only: PHP transaction in `register.php` / `drop.php` with
  `SELECT ... FOR UPDATE`. No trigger. CHECK constraint is the safety net.
- **Prerequisites** follow the sketch: separate `prerequisite` table, many rows per course (AND rule).
  OR rules found in real data are stored as text in `course.prereq_text` and shown, not enforced.
- **Completed credits** are not stored. They are computed with `SUM(course.credits)` over passed grades.
- **Students and admins** share `users` with a `role` column. Faculty have no login (per README).
- **No `plan`, `plan_item`, `preference`** tables in the MVP (they are in the sketch, but not in the 6 features).
- **No-meeting sections** (project, thesis, internship) are kept. They have zero `section_slot` rows and never clash.

### Difference from the old proposal and README draft
- The proposal and the first README described 5 tables, one prerequisite column on `course`, and faculty
  login. The new schema sketch replaced that design.
- Changes made: many prerequisites via `prerequisite` table; multi-day sections via `section_slot` +
  `time_slot`; rooms and faculty as real tables; grades in `grade`; `completed_credits` computed;
  faculty have no login; registration table added for real add/drop.
- The old proposal (`Smart Course Planner - Final Project Proposal.pdf`) is kept for history.

### SQL concepts we demonstrate
- JOIN (inner, left), LEFT JOIN for optional faculty/room
- GROUP BY + COUNT + SUM (sections per course, open seats, completed credits)
- LIKE search with prepared statements
- EXISTS / NOT EXISTS subqueries (day filter, prerequisite check)
- Transactions with COMMIT / ROLLBACK and `SELECT ... FOR UPDATE`
- UNIQUE, CHECK, FOREIGN KEY, ON DELETE CASCADE / SET NULL, ENUM, composite primary keys
- `password_hash` / `password_verify` (bcrypt), server-side role checks

---

## Data: `connect.json` -> `seed.sql`

`connect.json` has 2113 BRACU Connect section records for semester `20263`. The importer
`database/import_connect.py` cleans it and writes `database/seed.sql`:

| Item | Number |
|---|---|
| Sections in connect.json | 2113 |
| Dropped (capacity 0) | 53 |
| Sections loaded | 2060 |
| Courses loaded | 531 |
| Prerequisite rows | 357 (351 courses have prerequisite text) |
| Faculty | 363 |
| Rooms | 150 |
| Time slots | 112 |
| Section-slot meetings | 3895 |
| No-meeting sections kept | 25 |

Cleaning rules: `seats_taken = min(consumedSeat, capacity)`; TBA faculty -> NULL; multiple faculty text
-> first only; room only when it looks like `09D-18C` (else NULL); room capacity NULL (not in data);
prerequisite codes not in the catalogue are skipped; lab schedules are ignored (theory meetings only);
OR prerequisite rules are text only. Users, grades and demo registrations are hand-made demo data.

Regenerate: `python database/import_connect.py` (reads `connect.json`, writes `database/seed.sql`).

---

## Demo for class (17 Dec 2026)

The teacher's showcase checklist and where each item is shown:

| Checklist item | Where |
|---|---|
| Create and populate data tables as per schema | `database/schema.sql` + `database/seed.sql` in phpMyAdmin |
| DB connection with frontend | `app/config.php`, `app/login.php` |
| Feature 0: Login showcase | `http://localhost/smart_course_planner/index.php` |
| Optional: Feature I per member | `demo/search.php` (Araby), `demo/enroll.php` (Auvro, prerequisite check + one section per course + weekly timetable) |

`demo/HANDOUT.md` is the short showcase guide: steps, what to say, expected results, and likely
questions. The full app login and admin pages are used for the login showcase.

**For the lab PC:** read `LAB_PC_GUIDE.md`. It lists what to copy, how to start the demo, the
links to open, and which file answers each question. The one-page summary is
`Smart Course Planner - Project Overview.pdf`.

## Viva preparation

`docs/viva_prep.md` is our living viva file: schema, SQL to write on paper, data numbers, demo accounts,
top questions and answers, known limitations, and an update log. Update it after every new change or
new question from class. `database/demo_queries.sql` has ready queries to run in phpMyAdmin.

---

## Known limitations (be honest in viva)

- OR prerequisite rules are display-only (our `prerequisite` table models AND rules).
- Lab schedules from connect.json are not loaded; only theory meetings.
- No CSRF token on forms yet; all output is escaped with `htmlspecialchars`.
- No login rate limit, no student self-registration.
- Admin can add/delete sections but cannot edit an existing section yet.
- No pagination; admin course list shows first 100 after search.
- Room capacity is NULL because connect.json does not provide it.
- Seats above capacity in the raw data were capped to capacity during import.
