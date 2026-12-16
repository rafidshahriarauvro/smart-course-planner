# Demo Handout - CSE370 Group 14 (Section 07)

**Date:** 17 December 2026
**Demo folder:** `demo/`
**What we show:** one feature each.
**What shows work in progress:** the full app in `app/` and the database in `database/`.

| Member | Feature | Demo page |
|---|---|---|
| Araby (MD. Araby Hassan) | Feature 3: Student Section Discovery (search + filter courses) | `demo/search.php` |
| Auvro (Rafid Shahriar Auvro) | Feature 4: Prerequisite Validation | `demo/enroll.php` |

---

## 1. Before the demo (do this 5 minutes early)

1. Open **XAMPP Control Panel**. Start **MySQL** and **Apache**.
2. The database `smart_course_planner` is already imported on this PC.
   If demo data was changed, open phpMyAdmin, select `smart_course_planner`, go to **Import**,
   and import `database/seed.sql` to reset the demo data.
3. Make `demo/` reachable by one of these:
   - Copy the `demo` folder to `C:\xampp\htdocs\demo` and open `http://localhost/demo/search.php`, **or**
   - In the project folder run: `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t demo`
     and open `http://127.0.0.1:8000/search.php`.
4. Keep **phpMyAdmin** open on `smart_course_planner` (tables list) to show real rows.
5. Open the two pages in two tabs: `search.php` and `enroll.php`.

Test data we use:
- CSE370 (DATABASE SYSTEMS) needs prerequisite **CSE221**.
- Rafid has passed CSE221 (grade A). Araby has **not** passed CSE221.
- CSE370 has 14 sections in our data.

---

## 2. Part 1 - Araby: Search & Filter Courses

### 2.1 What to say (about 60-90 seconds)

> "I am Araby. My feature is student section discovery: search and filter courses.
> This is the demo version. It reads real BRACU section data from our database.
> The page `search.php` has a text box and a day dropdown.
>
> When I type a course code or title, the form sends a normal GET request to the server.
> The server builds a SQL query with a prepared statement. It searches course code and title with LIKE.
> If I pick a day, the server adds an EXISTS subquery on `section_slot` and `time_slot`.
> Then it joins `course` and `section`, counts sections, and sums the open seats.
>
> So the result shows each course with sections, prerequisites and open seats.
> The filtering is done in SQL on the server, not in JavaScript, so a normal form works.
> This is the same logic we use in the full app. In the full app it is inside login and links to each course."

### 2.2 Demo clicks (in order)

1. Show `http://localhost/demo/search.php`.
2. Type `CSE370` and click **Search**. Point out: 14 sections, open seats, prerequisite text `(CSE221)`.
3. Clear the box, choose **Saturday**, click **Search**. Point out: only courses that have a Saturday section.
4. (Optional) Type `database` and click **Search**. Point out: search also works on the title.
5. Open phpMyAdmin, show `course`, `section`, `section_slot`, `time_slot` tables and say the page reads these.

### 2.3 How extensively it works (explain, don't read out)

- **File:** `demo/search.php`. Same logic as `app/courses.php`.
- **Inputs:** `q` (text) and `day` (one of the 7 weekdays). Both come from `$_GET`.
- **SQL steps:**
  1. `SELECT ... FROM course c JOIN section s ON s.course_id = c.course_id`
  2. Optional text filter: `(c.code LIKE ? OR c.title LIKE ?)` with `%q%`
  3. Optional day filter: `EXISTS (SELECT 1 FROM section s2 JOIN section_slot ss ... JOIN time_slot t ... WHERE s2.course_id = c.course_id AND t.day = ?)`
  4. `GROUP BY c.course_id` with `COUNT(s.section_id)` (number of sections) and
     `SUM(s.seat_capacity - s.seats_taken)` (open seats)
  5. `ORDER BY c.code`, demo limit 50 rows.
- **Why EXISTS and not a simple JOIN?** If we join sections and slots directly, a course with 2 Saturday
  sections would appear twice and the open-seat SUM would be wrong. EXISTS only tests "exists at least one".
  This is a real SQL concept from the course.
- **Why prepared statements?** The query uses `?` placeholders. Values are passed separately, so user input
  cannot change the SQL. This stops SQL injection.
- **Tables used:** `course`, `section`, `section_slot`, `time_slot`.
- **What is NOT in this demo page:** login check and course detail page. Those exist in the full app
  (`app/courses.php`, `app/course.php`).

### 2.4 Viva questions Araby should be ready for

| Question | Short answer |
|---|---|
| Where do you filter the data? | In SQL on the server. JavaScript is not needed. |
| Why use LIKE with %? | To match part of a title or code, e.g. `database` finds `DATABASE SYSTEMS`. |
| What SQL concepts does this feature show? | JOIN, LIKE, EXISTS subquery, COUNT, SUM, GROUP BY, ORDER BY, prepared statements. |
| What is the primary key of course? | `course_id`. Code is UNIQUE. |
| A course has 14 sections on the same day. Does it appear 14 times? | No. We only search for courses with EXISTS, then COUNT and SUM with GROUP BY. |
| What is the difference between WHERE and HAVING? | WHERE filters rows before grouping. HAVING filters groups after GROUP BY. We do not need HAVING here. |
| Why is `section_slot` separate? | A section can meet on 2 days (e.g. MON and WED). That is a many-to-many link between section and time_slot. |
| What is a foreign key here? | `section.course_id` references `course.course_id`. |
| Can a student get wrong results if two sections overlap? | Not for search. For registration, overlap/clash is checked in the registration feature. |
| What is the limit of this demo? | It shows max 50 courses, no login. The full app has login and all pages. |

---

## 3. Part 2 - Auvro: Prerequisite Check

### 3.1 What to say (about 60-90 seconds)

> "I am Auvro. My feature is prerequisite validation before a student can add a section.
> The rule is in the database. We have a PREREQUISITE table. A course can have more than one prerequisite.
> Each row is one requirement: course_id needs prereq_course_id. If a course has two rows, the student must pass both.
>
> Here CSE370 needs CSE221. The page shows who has passed CSE221.
> Rafid has passed CSE221, so he can add. Araby has not passed CSE221, so the system blocks him.
>
> The check is on the server. It uses one SQL query with NOT EXISTS. It finds every prerequisite of the course
> where the student has no grade row with grade not equal to F. If that list is not empty, we block.
> Then we open a transaction: lock the section row, insert the registration, add one to seats_taken, and commit.
> If anything fails, we roll back, so seats and registration stay correct."

### 3.2 Demo clicks (in order)

1. Show `http://localhost/demo/enroll.php`.
2. Point to the first card: **CSE370 needs CSE221**; Rafid has grade A, Araby has "Not completed".
3. In the form choose **Araby** and **Section 01**, click **Add Section**.
   Result: red box `BLOCKED. CSE370 needs CSE221. This student has not passed it.`
4. Change the student to **Rafid** and click **Add Section**.
   Result: green box `ALLOWED. CSE370 section 01 added. Prerequisite checked.`
5. Click **Add Section** again with Rafid.
   Result: red box `BLOCKED. Already registered in this section.`
6. Open phpMyAdmin:
   - `registration` table has one new row for Rafid.
   - `section` table shows `seats_taken` increased by 1 for that section.
   - `prerequisite` table shows CSE370 -> CSE221.
   - `grade` table shows Rafid has CSE221 = A, Araby has no CSE221 row.

### 3.3 How extensively it works (explain, don't read out)

- **Files:** `demo/enroll.php` (demo). The full app does the same check with clash and add/drop in
  `app/register.php` and `app/drop.php`.
- **Prerequisite table:** `prerequisite (course_id, prereq_course_id)`, composite primary key, both columns
  are foreign keys to `course`. Many rows per course = AND rule. We follow the schema sketch, not the
  single prerequisite column in the old proposal.
- **The check query:**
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
  No row returned = all prerequisites passed. A row returned = missing prerequisite.
- **Why `NOT EXISTS`?** It is easy to read: "there is no passing grade". It also stops at the first match,
  and it is a common SQL pattern.
- **Why `grade <> 'F'`?** An F means failed, so that course is not completed. A passed course has grade A, B+, etc.
- **No prerequisite row for a course?** The query returns empty, so the student is allowed. Example: CSE101.
- **Transaction and locking:** `beginTransaction()`, `SELECT ... FOR UPDATE` locks the section row so two
  students cannot take the last seat at the same time. Then `INSERT INTO registration`, then
  `UPDATE section SET seats_taken = seats_taken + 1`. `commit()`. On any error: `rollBack()`.
- **Constraints as safety net:** `UNIQUE(user_id, section_id)` stops the same registration twice.
  `CHECK (seats_taken <= seat_capacity)` stops over-capacity at the database level.
- **Tables used:** `prerequisite`, `grade`, `course`, `section`, `registration`, `users`.
- **OR rules:** BRACU data has OR rules like `(CSE110) OR (CSE161) OR (EEE103)`. Our table cannot store OR
  groups, so we show that text on the course page for information only. Hard checks use AND rules only.
  This is a documented limitation.
- **Where the data comes from:** `connect.json` (BRACU Connect Fall 2026 sections). 357 prerequisite rows
  loaded. Data cleaning details are in `database/import_connect.py`.

### 3.4 Viva questions Auvro should be ready for

| Question | Short answer |
|---|---|
| Why is the check on the server and not only in the browser? | A user can change or skip JavaScript. The server and the database decide. |
| Why a separate PREREQUISITE table? | One course can have many prerequisites. That is a many-to-many relation between courses. A single column cannot store 2+ values cleanly. |
| What is the primary key of prerequisite? | Composite key `(course_id, prereq_course_id)`. Both are also foreign keys. |
| What does the NOT EXISTS query return? | Missing prerequisites: rows where the course needs a prereq and the student has no passing grade for it. |
| What if a student got F? | F is not a pass, so `grade <> 'F'` fails, and the student is blocked. |
| What is a transaction? | A group of SQL statements that runs as one unit: all commit, or all roll back. We use it for add. |
| What is FOR UPDATE? | It locks the selected row until commit. Other students wait, so the seat count cannot go wrong. |
| What if two students add the last seat at the same time? | They are serialized by the row lock. One succeeds, the next sees seats_taken >= capacity and is blocked. |
| What extra rules does the full app check? | Clash detection (same day, overlapping time), same course twice, and seat capacity on top of prerequisite. |
| Why is Araby blocked in the demo? | He has no CSE221 row in `grade`. Not pass = no row. |
| Can an admin add a prerequisite from the UI? | Not yet. Prerequisites are seeded from connect.json. Admin CRUD covers courses and sections. We can add it next. |
| What did we change from the proposal? | Proposal had 5 tables with one prerequisite column. The sketch uses a PREREQUISITE table for many prerequisites; we follow the sketch. |

---

## 4. If the teacher asks "what else have you built?"

Show the full app briefly:
- `app/index.php` - login with `password_hash` / `password_verify`, roles student and admin.
- `app/dashboard.php` - weekly routine and completed credits (`SUM(credits)` from `grade`).
- `app/course.php` + `app/register.php` + `app/drop.php` - discover sections, prerequisite check, clash
  check, add/drop with transaction.
- `app/admin_courses.php`, `app/admin_sections.php` - admin CRUD for courses and sections.
- Database: 10 tables, InnoDB, foreign keys, CHECK constraints, UNIQUE constraints, seeded from real
  `connect.json` with a cleaning script (`database/import_connect.py`).

## 5. Reset after demo

Re-import `database/seed.sql` in phpMyAdmin (or `C:\xampp\mysql\bin\mysql.exe -u root smart_course_planner < database/seed.sql`).
This clears registrations and resets seat counts.
