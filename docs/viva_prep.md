# Viva Prep - Smart Course Planner (CSE370, Section 07, Group 14)

**Last updated:** 17 Dec 2026 (lab PC guide, one-page overview PDF)
**Keep this file updated after every change.** Add new questions you get asked in viva.

Team:
- **MD. Araby Hassan (23201200)** - auth, admin CRUD, discovery/search/filters
- **Rafid Shahriar Auvro** - prerequisite check, clash detection, add/drop + transaction-safe seats

---

## 1. One-minute project summary (say this first)

Smart Course Planner is a course registration website for BRACU students. Data comes from real BRACU
Connect section data (`connect.json`, Fall 2026), cleaned and loaded into MySQL. A student logs in, searches
courses, and adds a section. The server blocks the add if:
1. a prerequisite is not passed,
2. the section clashes with a registered section,
3. the section is full, or the student already has the same course,
4. (auth) the user is not a student.

Admins manage courses and sections. Seat counts are updated in one place only: inside the PHP transaction
with `SELECT ... FOR UPDATE`. The database has CHECK constraints as a safety net.

How the project was made: **plain PHP 8 with PDO, MySQL/MariaDB on XAMPP, simple HTML and CSS, hand-written SQL**.
No framework, no ORM, no Composer. Easy to explain in viva.

---

## 2. Current status (what is done / what is not)

Done and tested on XAMPP (MariaDB 10.4, PHP 8.2):
- Database: `database/schema.sql` (10 tables), `database/seed.sql` (real data), `database/import_connect.py`
- Full app in `app/`:
  - login/logout with `password_hash` + `password_verify`, roles `student` and `admin`
  - student dashboard: weekly timetable grid (pre-registration style, from registered sections), drop button, completed credits with `SUM(credits)`
  - course search with text + day filter (`courses.php`), course detail with sections (`course.php`)
  - add section (`register.php`): full checks + transaction + row lock
  - drop section (`drop.php`): transaction + row lock
  - admin courses (`admin_courses.php`): list, add, edit, delete
  - admin sections (`admin_sections.php`): list, add with 1-2 meeting slots, delete
- Demo folder for class demo: `demo/` with `HANDOUT.md` (showcase guide: schema/data, DB connection, login, optional feature per member)
- Demo SQL for viva: `database/demo_queries.sql`

Not done yet / possible next:
- admin edit section (only add/delete)
- student self-registration / password change
- OR prerequisite rules (shown as text only, not enforced)
- lab schedules are not loaded (theory meetings only)
- CSRF token on forms (we use POST forms; no token yet)
- pagination on course list (admin list shows first 100)

---

## 3. Database schema (10 tables)

Source of truth: `schema.pdf` (the schema sketch), plus two changes needed by the features:
a `users` table (login + admin) and a `registration` table (real add/drop). `plan`, `plan_item`, `preference`
from the sketch are not built (not in the 6 features).

| Table | PK | FKs / notes |
|---|---|---|
| `users` | user_id | email UNIQUE, password_hash, role ENUM('student','admin'), program (student only) |
| `faculty` | faculty_id | initial UNIQUE, no login (per README) |
| `room` | room_id | (building, room_no) UNIQUE, capacity NULL (not in connect.json) |
| `time_slot` | slot_id | day ENUM, start_time < end_time, (day,start,end) UNIQUE |
| `course` | course_id | code UNIQUE, credits DECIMAL(4,1), prereq_text (original text, display only) |
| `prerequisite` | (course_id, prereq_course_id) | both FK to course; many rows per course = AND |
| `section` | section_id | course_id FK, faculty_id FK NULL (TBA), room_id FK NULL, section_no, seat_capacity, seats_taken, semester; UNIQUE(course_id, section_no, semester); CHECK seats_taken <= seat_capacity |
| `section_slot` | (section_id, slot_id) | many-to-many: a section meets on 2+ days; zero rows = no fixed time (project/thesis) |
| `grade` | (user_id, course_id) | grade, semester; passed = grade <> 'F' |
| `registration` | reg_id | UNIQUE(user_id, section_id); user_id FK, section_id FK |

Relationships (say this in viva):
- One course has many sections (1:N).
- One section has many students through `registration` (M:N between users and sections).
- One section has many meetings through `section_slot` and `time_slot` (M:N).
- One course has many prerequisites through `prerequisite` (M:N on course itself).
- A student's completed courses are in `grade`.
- Completed credits are **not stored**. They are computed: `SUM(course.credits)` over passed `grade` rows.

Proposal vs sketch (know this, it is a likely question):
- The old proposal said 5 tables, one prerequisite column on course, faculty share `users` with login,
  and a trigger for seats. That was the proposal text.
- The sketch has 12 tables. We follow the sketch: separate `prerequisite` table, `faculty`, `room`,
  `time_slot`, `section_slot`, `grade` instead of `completed_course`.
- We did NOT build `plan`, `plan_item`, `preference` from the sketch, because the 6 required features
  do not use them.
- Seats are updated in PHP inside one transaction (not a trigger), so there is one place for the logic.
- `completed_credits` column from the sketch was removed because it can go stale; we compute it with SUM.

---

## 4. SQL concepts we use (with where)

| Concept | Where in our code |
|---|---|
| JOIN (INNER, LEFT) | course.php, courses.php, dashboard.php |
| GROUP BY + COUNT + SUM | courses.php, dashboard.php, course.php |
| `SUM(credits)` with JOIN | `completed_credits()` in `app/functions.php` |
| LIKE with `%` | courses.php search, admin_courses.php search |
| EXISTS / NOT EXISTS subquery | courses.php day filter, register.php prerequisite check |
| Prepared statements (`?`) | every query with user input |
| Transaction: BEGIN / COMMIT / ROLLBACK | register.php, drop.php |
| `SELECT ... FOR UPDATE` row lock | register.php, drop.php |
| Aggregate + HAVING | not used yet (could show sections with open seats in viva) |
| CHECK constraint | room capacity, time order, section seats |
| UNIQUE constraint | email, course code, (student, section), (course, section_no, semester) |
| ENUM | user role, weekday |
| Foreign key + ON DELETE CASCADE / SET NULL | schema.sql |

`database/demo_queries.sql` has ready queries to paste in phpMyAdmin during viva.

---

## 5. Exact SQL to be ready to write on paper

### 5.1 Prerequisite check (missing prerequisites)
```sql
SELECT pc.code
FROM prerequisite p
JOIN course pc ON pc.course_id = p.prereq_course_id
WHERE p.course_id = ?
  AND NOT EXISTS (
      SELECT 1 FROM grade g
      WHERE g.user_id = ? AND g.course_id = p.prereq_course_id AND g.grade <> 'F'
  );
```
Empty result = OK. One or more rows = blocked.

### 5.2 Clash check (same day, time ranges overlap)
Overlap rule: `new_start < old_end AND old_start < new_end`.
```sql
SELECT c2.code, t2.day, t2.start_time, t2.end_time
FROM section_slot ns
JOIN time_slot nt ON nt.slot_id = ns.slot_id
JOIN section_slot os ON os.section_id <> ns.section_id
JOIN registration r ON r.section_id = os.section_id AND r.user_id = ?
JOIN time_slot t2 ON t2.slot_id = os.slot_id
JOIN section s2 ON s2.section_id = os.section_id
JOIN course c2 ON c2.course_id = s2.course_id
WHERE ns.section_id = ?
  AND t2.day = nt.day
  AND nt.start_time < t2.end_time
  AND t2.start_time < nt.end_time
LIMIT 1;
```
A section with zero slots (project/thesis) gives no rows, so it never clashes.

### 5.3 Safe add (transaction outline)
```
BEGIN;
SELECT ... FROM section WHERE section_id = ? FOR UPDATE;     -- lock row
-- check already registered, same course, seats_taken < seat_capacity
-- check prerequisite (5.1)
-- check clash (5.2)
INSERT INTO registration (user_id, section_id) VALUES (?, ?);
UPDATE section SET seats_taken = seats_taken + 1 WHERE section_id = ?;
COMMIT;                                                       -- or ROLLBACK on any error
```

### 5.4 Completed credits
```sql
SELECT COALESCE(SUM(c.credits), 0)
FROM grade g JOIN course c ON c.course_id = g.course_id
WHERE g.user_id = ? AND g.grade <> 'F';
```

---

## 6. Data from connect.json (numbers to remember)

Source: 2113 section records, 1 semester (`20263`), 537 courses.
Cleaning (`database/import_connect.py`):
- Dropped 53 sections with capacity 0 (cannot be used) -> **2060 sections**.
- `seats_taken = min(consumedSeat, capacity)` -> fixes 120 records with seats above capacity.
- **531 courses**, **357 prerequisite rows**, 351 courses have prerequisite text.
- **363 faculty** (TBA -> NULL; "CMR,DFD" -> first only CMR; name = initial because data has only initials).
- **150 rooms** (only names like `09D-18C`; weird room strings -> NULL; capacity is NULL because data has none).
- **112 time slots**, **3895 section_slot rows**.
- **25 sections have zero meetings** (project, thesis, internship, field work). Kept on purpose: they are real,
  they just never clash.
- Lab schedules in connect.json are ignored (theory meeting only).
- OR prerequisite text (e.g. CSE111) is kept in `course.prereq_text` for display, not enforced.
- Demo users, grades: made by hand (not in connect.json). One admin, two students.

---

## 7. Demo accounts

Password for all: `password123`

| Email | Role | Note |
|---|---|---|
| admin@bracu.ac.bd | admin | manages courses and sections |
| rafid@bracu.ac.bd | student | has passed CSE110, CSE111, CSE220, CSE221, CSE230 |
| araby@bracu.ac.bd | student | has passed CSE110, CSE111, CSE230 (no CSE221) |

Typical live checks:
- Araby adds CSE370 -> blocked: needs CSE221.
- Rafid adds CSE370 section 01 -> allowed.
- Rafid adds another section at MON 11:00-12:20 -> blocked: clash.
- Rafid adds a second CSE370 section -> blocked: already in another section of CSE370.

---

## 8. Top viva questions (DB theory + project)

| Question | Answer to give |
|---|---|
| What is a primary key? | A column or set of columns that uniquely identifies each row. Example: `registration.reg_id`, or composite `(user_id, course_id)` in grade. |
| What is a foreign key? | A column that references a primary key of another table and enforces referential integrity. Example: `section.course_id -> course.course_id`. |
| What is a composite key? | A primary key made of two or more columns. Example: `section_slot(section_id, slot_id)`. |
| Why a separate table for prerequisites? | Because one course can have many prerequisites (1:N from course's point of view, M:N between courses). A single column cannot hold a list without breaking 1NF. |
| What is 1NF / 2NF / 3NF? | 1NF: atomic values, no repeating groups. 2NF: 1NF + no partial dependency on part of a composite key. 3NF: 2NF + no transitive dependency (non-key column depending on another non-key column). Our tables keep course title/credits only in `course`, not in `section`. |
| Why is seats_taken in section if we can COUNT registrations? | It makes reading seats fast and lets a CHECK constraint guard capacity. Risk: it can go out of sync; we avoid that by updating it only inside the same transaction as the registration insert/delete. |
| Why not a trigger for seats? | The requirement says one place only. We chose PHP transaction so the logic is visible in one file. |
| What is a transaction? What is ACID? | Atomicity, Consistency, Isolation, Durability. All statements commit or none. We use it for add and drop. |
| Why FOR UPDATE? | Locks the section row so two students cannot read the same seat count and both take the last seat. |
| How do you stop SQL injection? | Prepared statements with `?` placeholders everywhere. No string concatenation of user values. |
| How are passwords stored? | `password_hash()` (bcrypt) in `users.password_hash`; check with `password_verify()`. Plain password is never stored. |
| How do you stop a student from opening admin pages? | Every admin page calls `require_admin()`, which checks the session role on the server. Hiding links is not enough. |
| How do you check time clash? | Same day and `new_start < old_end AND old_start < new_end`. Using strict `<` means one class ending exactly when another starts is NOT a clash. |
| A section meets on 2 days. How is it stored? | Two rows in `section_slot`, each pointing to a `time_slot`. |
| What about a course with no meeting time? | Zero rows in `section_slot`. It is allowed and never clashes. |
| What does `NOT EXISTS` do? | Returns true when the subquery returns no row. Used for "student has no passing grade". |
| Why do we compute completed credits? | `SUM(credits)` on passed grades. A stored total can become wrong after grade changes; computed value is always correct. |
| What is the difference between WHERE and HAVING? | WHERE filters rows before grouping; HAVING filters groups after GROUP BY. |
| Normalization of our schema? | Main tables are in 3NF. `seats_taken` and `prereq_text` are deliberate denormalized/display fields, documented. |
| What indexing/keys help search? | `course.code` UNIQUE, `course.title` can be added for search, `section(course_id, section_no, semester)` UNIQUE, PKs everywhere. |
| Why PHP + MySQL and not an ORM? | CSE370 is a database course. Hand-written SQL lets us show JOIN, subquery, transaction, constraints directly in viva. |
| What was hardest? | Data cleaning from connect.json (dirty values, over-capacity seats, multi-day schedules, OR prerequisites). |
| Known limitations? | OR prerequisites not enforced, labs ignored, no CSRF token, no pagination, admin cannot edit sections yet, no student self-signup. |

Likely "write a query" tasks:
- list all sections of CSE370 with faculty and room
- list students with completed credits
- list courses with no prerequisite
- find students who have not passed CSE221
- show open seats per section

All are in `database/demo_queries.sql`.

---

## 9. Update log

- **17 Dec 2026:** schema + importer + seed; full app (login, dashboard, discovery, prereq, clash, add/drop,
  admin courses/sections); demo folder + handout; this viva prep file.
- **17 Dec 2026 (later):** simple clean UI for app and demo (plain navy header, cards, tables);
  `run.bat` / `run.ps1` one-click XAMPP setup; `docs/SETUP.md`; `demo/HANDOUT.md` rewritten around the
  teacher's showcase checklist (tables, DB connection, login, optional feature per member); schema PDF
  renamed to `schema.pdf`; old CLI prompt removed from repo; `Arabyhasan` invited as collaborator
  (write access).
- **17 Dec 2026 (final):** demo trimmed to the two optional feature pages only (landing page removed);
  UI restyled to look simple and real; handout updated.
- **17 Dec 2026 (timetable):** weekly timetable grid added to the main app dashboard and to the demo
  prerequisite page (shows the selected student's registered sections, pre-registration style).
- **17 Dec 2026 (rules + grey theme):** one section per course is now blocked in both the main app
  and the demo; UI changed to a darker grey, Apple-like theme (grey page, dark grey top bar,
  rounded cards, pill buttons, blue accent).
- **17 Dec 2026 (lab PC):** added `LAB_PC_GUIDE.md` (what to copy, how to run, which file shows
  each part) and `Smart Course Planner - Project Overview.pdf` (one page, monotone, features and
  owners), source in `docs/project_overview.html`; README updated.

## 10. TODO for next update

- Fill any new questions asked in the class demo.
- Add admin prerequisite management if teacher asks.
- Add screenshots / ERD image link here once made.
