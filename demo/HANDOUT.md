# Class Showcase Guide - CSE370 Group 14 (Section 07)

**Date:** 17 December 2026
**Teacher's checklist for tomorrow:**
1. Create and populate data tables as per your schema
2. DB connection with your frontend
3. Feature 0: Login showcase
4. Optional: Feature I showcase for each team member

**Group:** MD. Araby Hassan (23201200) and Rafid Shahriar Auvro
**Main app:** `http://localhost/smart_course_planner/index.php`
**Optional demo pages:** `http://localhost/demo/search.php` (Araby), `http://localhost/demo/enroll.php` (Auvro)
**Database:** `smart_course_planner` in phpMyAdmin: `http://localhost/phpmyadmin`

---

## Order of the showcase (about 10 minutes)

| Step | Who | Item | Time |
|---|---|---|---|
| 1 | Both | Create and populate tables (schema + data) | 2-3 min |
| 2 | Both | DB connection with frontend | 1-2 min |
| 3 | Araby | Feature 0: Login showcase | 2 min |
| 4 | Araby | Feature I (optional): Search and filter courses | 2 min |
| 5 | Auvro | Feature I (optional): Prerequisite check | 3 min |

Before class (5 minutes):
1. Double-click **`run.bat`** in the project folder. It starts MySQL + Apache, creates and fills the
   database, copies `app/` and `demo/` to `htdocs`, and opens the browser.
2. Open phpMyAdmin on database `smart_course_planner` in a second tab.
3. Check the app login page shows and both demo pages open.

Accounts (password for all: `password123`):
- `admin@bracu.ac.bd` - admin
- `rafid@bracu.ac.bd` - student, has passed CSE221 (grade A)
- `araby@bracu.ac.bd` - student, does not have CSE221

---

## 1. Create and populate data tables as per our schema

**Goal:** show the schema file, the tables, and that they hold real data.

### Steps with phpMyAdmin

1. Open `http://localhost/phpmyadmin`.
2. Click **Import** (top bar), choose **`database/schema.sql`**, click **Go**.
   - This creates the database `smart_course_planner` and the 10 tables.
   - It drops old tables first, so it is safe to run again.
3. Select database `smart_course_planner` on the left. Point at the table list:
   `users, faculty, room, time_slot, course, prerequisite, section, section_slot, grade, registration`.
4. Click **Import**, choose **`database/seed.sql`**, click **Go**.
   - It fills all 10 tables with BRACU Connect data and demo users.
5. Open **SQL** tab and run:
   ```sql
   SELECT COUNT(*) AS courses FROM course;
   SELECT COUNT(*) AS sections FROM section;
   SELECT COUNT(*) AS prereq_rows FROM prerequisite;
   SELECT code, title, credits FROM course WHERE code = 'CSE370';
   SELECT * FROM prerequisite WHERE course_id = (SELECT course_id FROM course WHERE code = 'CSE370');
   ```

### Expected result

| Table | Rows |
|---|---|
| course | 531 |
| section | 2060 |
| prerequisite | 357 |
| section_slot | 3895 |
| time_slot | 112 |
| faculty | 363 |
| room | 150 |
| users | 3 (1 admin, 2 students) |
| grade | 8 (hand-made demo data) |
| registration | 0 at start |

### What to say

> "Our schema has 10 tables. `course` holds courses, `section` holds sections of a course, and
> `section_slot` connects a section to `time_slot` because a section can meet on two days.
> `prerequisite` has a composite primary key `(course_id, prereq_course_id)` because one course can
> need more than one prerequisite. `grade` stores passed courses, and `registration` stores the
> sections a student adds. Data comes from real BRACU Connect data for Fall 2026: 2113 records were
> cleaned into 531 courses and 2060 sections by our import script."

**CLI alternative (say if asked):**
```
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root smart_course_planner < database\seed.sql
```

---

## 2. DB connection with our frontend

**Goal:** show where PHP connects to MySQL and that page data comes from the database.

### Steps

1. Open `app/config.php` in the editor (or Notepad).
2. Point at these lines:
   ```php
   $DB_HOST = '127.0.0.1';
   $DB_NAME = 'smart_course_planner';
   $DB_USER = 'root';
   $DB_PASS = '';

   $pdo = new PDO(
       "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
       $DB_USER, $DB_PASS,
       [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, ...]
   );
   ```
3. Open `app/login.php` and point at the user query:
   ```php
   $st = $pdo->prepare('SELECT user_id, name, email, password_hash, role, program FROM users WHERE email = ?');
   $st->execute([$email]);
   ```
4. Show that every page starts with `require 'config.php';` and `require 'functions.php';`.

### What to say

> "We use PHP PDO with MySQL. `config.php` is the only place where we connect to the database.
> Every page includes it. We use prepared statements with `?` placeholders, so user input never
> becomes part of the SQL string. If MySQL is stopped, the page shows a clear error instead of a
> blank page."

### Small proof (optional)

In phpMyAdmin -> SQL, run `SELECT COUNT(*) FROM course;` (531). Login page and course list show
the same data. If the teacher changes a row in phpMyAdmin and refreshes a page, the page changes
too. That proves the frontend reads live data from MySQL, not from a file.

---

## 3. Feature 0: Login showcase

**Goal:** show login, wrong password error, role redirect, session, logout.

### Steps (Araby drives)

1. Open `http://localhost/smart_course_planner/index.php`.
2. First show a **wrong password**: type `rafid@bracu.ac.bd` and `wrong123`, click **Sign in**.
   - Red message: `Wrong email or password.`
3. Now login as **student**: `rafid@bracu.ac.bd` / `password123`.
   - Goes to **My Routine** page. Top right shows `Rafid Shahriar Auvro - student`.
   - Page shows completed credits (15), completed courses, and weekly routine.
4. Click **Find Courses**, search `CSE370` to prove session works across pages.
5. Click **Logout**. You return to the login page.
6. Login as **admin**: `admin@bracu.ac.bd` / `password123`.
   - Goes to **Manage Courses** page. Top right shows `... - admin`.
   - Admin menu has **Courses** and **Sections**, not the student menu.
7. Logout.

### What to say

> "Passwords are stored as bcrypt hashes using `password_hash()`, never as plain text. On login we
> look up the user by email and check the password with `password_verify()`. If the password is
> wrong, we show the same error for wrong email and wrong password, so we do not reveal which
> accounts exist.
>
> On success we store only the safe fields in `$_SESSION['user']`. We redirect by role: admin goes
> to Manage Courses, student goes to My Routine. Admin pages call `require_admin()` on the server,
> so a student cannot open them just by typing the URL. Logout destroys the session."

### Table used

```sql
SELECT user_id, name, email, password_hash, role, program
FROM users WHERE email = ?;
```

**If asked:** "Where is the role stored?" In `users.role` (`ENUM('student','admin')`).
"Can a student open admin pages?" No. `app/admin_courses.php` and `admin_sections.php` call
`require_admin()` at the top. Show `app/functions.php` if needed.

---

## 4. Optional Feature I - Araby: Search and filter courses

**Page:** `http://localhost/demo/search.php` (same logic as `app/courses.php` in the main app).

### Steps

1. Open `demo/search.php`.
2. Type `CSE370`, click **Search**.
   - One row: **CSE370**, DATABASE SYSTEMS, 3.0, `(CSE221)`, 14 sections, open seats.
3. Clear the text and search `database`.
   - Same course appears (title search).
4. Clear the text, choose **Saturday**, click **Search**.
   - Only courses that have at least one Saturday section.
5. Click **Clear** to show the full list (max 50 rows).

### What to say

> "This page takes two inputs: text and day. PHP reads them from `$_GET` and builds one SQL query
> with prepared statements. Text search uses `LIKE` on code and title. The day filter uses an
> `EXISTS` subquery on `section_slot` and `time_slot` - we use EXISTS and not a plain JOIN because
> a JOIN would repeat a course for every meeting and give wrong seat sums. Then `GROUP BY` gives
> one row per course, `COUNT` counts sections, and `SUM(seat_capacity - seats_taken)` gives open
> seats."

### Main query

```sql
SELECT c.code, c.title, c.credits, c.prereq_text,
       COUNT(s.section_id) AS sections,
       COALESCE(SUM(s.seat_capacity - s.seats_taken), 0) AS open_seats
FROM course c
JOIN section s ON s.course_id = c.course_id
WHERE (c.code LIKE ? OR c.title LIKE ?)
  AND EXISTS (
      SELECT 1 FROM section s2
      JOIN section_slot ss ON ss.section_id = s2.section_id
      JOIN time_slot t ON t.slot_id = ss.slot_id
      WHERE s2.course_id = c.course_id AND t.day = ?
  )
GROUP BY c.course_id, c.code, c.title, c.credits, c.prereq_text
ORDER BY c.code LIMIT 50;
```

**Likely questions:**
- Why prepared statements? Stops SQL injection. Values go as `?` parameters.
- Why `EXISTS`? One row per course, no duplicate rows, correct SUM.
- Which tables? `course`, `section`, `section_slot`, `time_slot`.
- Why `COALESCE`? Turns NULL sum into 0.
- What is added in the full app? Login check, a course detail page with sections and Add button.

---

## 5. Optional Feature I - Auvro: Prerequisite check

**Page:** `http://localhost/demo/enroll.php` (same logic as `app/register.php` in the main app).

### Steps

1. Open `demo/enroll.php`.
2. Student = **Araby**, Section = Sec 01, click **Add Section**.
   - Red: `BLOCKED. CSE370 needs CSE221. This student has not passed it.`
3. Student = **Rafid**, click **Add Section**.
   - Green: `ALLOWED. CSE370 section 01 added. Prerequisite checked.`
4. Click **Add Section** again as Rafid.
   - Red: `BLOCKED. Already registered in this section.`
   - Pick another CSE370 section and click Add: red `BLOCKED. Already registered in CSE370
     section 01. Only one section per course is allowed.`
5. Look at the **Weekly timetable** below the form (for the selected student).
   - After Rafid adds CSE370, a CSE370 block appears on **MON** and **WED** at 11:00-12:20.
   - Choose **Araby** and click Add (blocked): his timetable stays empty.
6. Show phpMyAdmin (optional): `registration` has a new row for Rafid, section 189760, and
   `section.seats_taken` for 189760 went up by 1.
7. Reset after the demo: run `run.bat` again, or import `database/seed.sql` in phpMyAdmin.

### What to say

> "Prerequisites are in the `prerequisite` table with primary key `(course_id, prereq_course_id)`.
> Many rows for one course means the student must pass all of them. CSE370 has one row: CSE221.
>
> The check is one query. It asks: is there a prerequisite of this course that the student has no
> passing grade for? Passing means a row in `grade` with grade not equal to F. If the result has any
> row, we block and show the missing course. For Araby the result is CSE221, so he is blocked. For
> Rafid the grade row has A, so the result is empty and he is allowed.
>
> Adding happens inside a transaction. We lock the section row with `FOR UPDATE`, then check
> prerequisite, seats and duplicate. Then we insert into `registration`, add 1 to `seats_taken`, and
> commit. If any check fails, we roll back, so nothing is saved. The lock stops two students from
> taking the last seat at the same time.
>
> Below the form is the weekly timetable, like the BRACU pre-registration page. It is built from the
> registration rows of the selected student. When Rafid adds CSE370, the block appears on Monday and
> Wednesday at 11:00-12:20. In the main app, My Routine shows the same timetable, and dropping a
> section removes its block."

### Prerequisite query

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

### Add in one transaction (plain outline)

```
BEGIN;
SELECT ... FROM section WHERE section_id = ? FOR UPDATE;
-- check prerequisite (query above)
-- check seats: seats_taken < seat_capacity
-- check not already registered
INSERT INTO registration (user_id, section_id) VALUES (?, ?);
UPDATE section SET seats_taken = seats_taken + 1 WHERE section_id = ?;
COMMIT;   -- any failure: ROLLBACK
```

**Likely questions:**
- Why a separate `prerequisite` table? A course can need many courses. One column can hold one
  value only; a list in one cell breaks 1NF.
- Why `NOT EXISTS`? It directly finds "no passing grade". Empty result = allowed.
- Why `grade <> 'F'`? F is fail, so it is not completed.
- Why `FOR UPDATE`? Row lock for seat safety.
- What about two prerequisites? The query returns every missing prerequisite, so all rows must be
  passed (AND rule). CSE220 is an example with two.
- What is not enforced? OR rules from connect.json (for example CSE111) are shown as text in
  `course.prereq_text` only. We say this openly.

---

## 6. Main app connection (if the teacher asks "show it in the project")

The `demo/` pages are reduced versions of real project features. In the main app after login:

| Feature | Page | Path |
|---|---|---|
| Login | Sign in page | `app/index.php`, `app/login.php` |
| Search + filter | Find Courses | `app/courses.php`, `app/course.php` |
| Prerequisite check | Add button on course page | `app/register.php` |
| Clash + seats + drop | Find Courses + My Routine | `app/register.php`, `app/drop.php` |
| Weekly timetable (pre-reg style) | My Routine (student dashboard) | `app/dashboard.php` |
| One section per course | Add check in course page and demo | `app/register.php`, `demo/enroll.php` |
| Admin CRUD | Manage Courses / Sections | `app/admin_courses.php`, `app/admin_sections.php` |

Try in main app: login as Araby -> CSE370 -> Add any section -> blocked (needs CSE221).
Login as Rafid -> CSE370 -> Add section 01 -> allowed. Add any other CSE370 section -> blocked
(one section per course). Then open **My Routine**: the weekly timetable shows CSE370 on MON and
WED at 11:00-12:20. Drop it and the block disappears.

---

## 7. Before and after the demo

- **Reset data:** double-click `run.bat` (it resets DB and copies files), or import
  `database/seed.sql` in phpMyAdmin.
- **If the page says database connection failed:** start MySQL in XAMPP Control Panel, then refresh.
- **If Apache/MySQL is stopped:** run `run.bat`.
- **Lab PC (what to copy, how to start):** `LAB_PC_GUIDE.md`.
- **One-page summary (features + owners):** `Smart Course Planner - Project Overview.pdf`.
- **Full setup + troubleshooting:** `docs/SETUP.md`.
- **Detailed viva questions:** `docs/viva_prep.md`. SQL samples: `database/demo_queries.sql`.

**Facts to keep ready:** 10 tables, 531 courses, 2060 sections, 357 prerequisite rows, 3895
section meetings, CSE370 has 14 sections and needs CSE221, Rafid has CSE221 (A), Araby does not.
