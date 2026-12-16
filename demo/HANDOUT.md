# Class Demo Handbook - CSE370 Group 14 (Section 07)

**Date:** 17 December 2026
**Folder:** `demo/`
**Pages:** `http://localhost/demo/index.php` (landing), `search.php` (Araby), `enroll.php` (Auvro)
**Full app (to show work in progress):** `http://localhost/smart_course_planner/index.php`

This file is the full guide for the demo:
1. What we show and who speaks
2. Setup before class (one-click and manual)
3. Exact speaking script and click order for each member
4. Deep technical explanation of each feature ("how extensively it works")
5. Large viva question bank with short answers
6. Full-app mini tour (to prove this is part of a bigger working project)
7. Recovery steps if something breaks during the demo

---

## 1. What we show and who speaks

| Order | Member | Feature | Page | Time |
|---|---|---|---|---|
| 1 | Auvro | Short intro + what the project is | `demo/index.php` | 1 min |
| 2 | Araby | Feature 3: Search and filter courses | `demo/search.php` | 2-3 min |
| 3 | Auvro | Feature 4: Prerequisite check | `demo/enroll.php` | 3-4 min |
| 4 | Both | Optional: 1-minute look at the full app and database | `/smart_course_planner/` | 1-2 min |

Why only two features in `demo/`: the teacher asked for a small demo with work in progress shown.
The full app in `app/` has all six features. The demo uses the **same database** as the full app.

Data facts to remember:
- Real BRACU Connect data (Fall 2026, semester 20263): 2113 records.
- After cleaning: **531 courses, 2060 sections, 357 prerequisite rows, 112 time slots, 3895 section meetings**.
- CSE370 = DATABASE SYSTEMS (3 credits), prerequisite **CSE221** (Algorithms), **14 sections**.
- Demo accounts: `admin@bracu.ac.bd`, `rafid@bracu.ac.bd`, `araby@bracu.ac.bd` - password `password123`.
- Rafid has passed CSE221 (grade A) and CSE220, CSE230, CSE111, CSE110.
- Araby has passed CSE110, CSE111, CSE230 only (no CSE221).

---

## 2. Setup before the demo (5 minutes early)

### Fast way (recommended)
1. Start **XAMPP MySQL** and **Apache** (or let the script do it).
2. Double-click **`run.bat`** in the project folder.
   The script starts MySQL + Apache, resets the database, copies `app/` and `demo/` to `htdocs`,
   and opens the browser.
3. Check two tabs: `http://localhost/smart_course_planner/index.php` and `http://localhost/demo/index.php`.
4. Keep phpMyAdmin open in a third tab: `http://localhost/phpmyadmin`, database `smart_course_planner`.

### Resetting the demo data
The run script resets the data every time. To reset manually: phpMyAdmin -> select
`smart_course_planner` -> Import -> `database/seed.sql` -> Go. This clears registrations and
restores `seats_taken` values, so the demo starts clean.

### What should be open on screen before you start
1. Tab A: `http://localhost/demo/index.php`
2. Tab B: `http://localhost/demo/search.php`
3. Tab C: `http://localhost/demo/enroll.php`
4. Tab D: phpMyAdmin, opened on database `smart_course_planner` (tables list visible)
5. Tab E (optional): full app login page `http://localhost/smart_course_planner/index.php`

---

## 3. Part 1 - Araby: Search and Filter Courses

### 3.1 Speaking script (memorize the flow, not exact words)

> "Good morning. I am MD. Araby Hassan. Our project is the Smart Course Planner for BRACU students.
> The full project lets a student log in, search sections, check prerequisites, avoid time clashes,
> and add or drop sections safely. Admin users manage courses and sections.
>
> Today we show two features, one from each of us. My part is **section discovery: search and filter courses**.
>
> This is the demo page `search.php`, and it works on our real MySQL database. It contains 531 courses
> and 2060 sections, generated from BRACU Connect data for Fall 2026.
>
> Our form has two inputs: a text box and a day dropdown. When I submit, the form sends a normal GET
> request to the same PHP page. The server reads `q` and `day` from `$_GET`, and builds a SQL query.
> The query joins `course` and `section`, counts sections per course, and sums the open seats.
> It uses **prepared statements** with `?` placeholders, so user input cannot change the SQL.
>
> Let me search CSE370."
> (Type CSE370, click Search.)
>
> "Here is DATABASE SYSTEMS, 3 credits, prerequisite `(CSE221)`, 14 sections, and the number of open seats.
> The search matched the course code. It also works on the title: let me search 'database'."
> (Clear, type database, click Search.)
>
> "Now the day filter. I choose **Saturday** and search."
> (Clear text, choose Saturday, click Search.)
>
> "Now the server adds an `EXISTS` subquery on `section_slot` and `time_slot`. It shows only courses
> that have at least one section meeting on Saturday. We use EXISTS and not a plain join, because a
> plain join would repeat a course for every section and double-count the open seats.
>
> This is the same logic as the full app's Find Courses page; the full app adds login and a course
> detail page with an Add button."

### 3.2 Exact click order and what should appear

| # | Action | What should show | Say this |
|---|---|---|---|
| 1 | Open `demo/index.php` | Landing page with two feature cards and data summary | "This is the demo home. Two features only." |
| 2 | Click **Open Search Demo** | Search page | "This is Araby's feature." |
| 3 | Search `CSE370` | 1 row: CSE370, DATABASE SYSTEMS, 3.0, `(CSE221)`, 14 sections, open seats | "Real data, code search." |
| 4 | Search `database` | Same row (title match) | "Search also matches titles with LIKE." |
| 5 | Clear text, select **Saturday**, Search | Up to 50 rows, only Saturday courses | "Day filter uses EXISTS on section_slot + time_slot." |
| 6 | Click **Clear** | Full list (50 rows max) | "No filter, full first 50 courses." |
| 7 | Optional: phpMyAdmin -> `course`, `section` | Table rows | "These are the tables the query reads." |

### 3.3 How extensively it works (deep explanation)

**File:** `demo/search.php` (~80 lines). Full app version: `app/courses.php` + `app/course.php`.

**Input handling**
- `q = trim($_GET['q'] ?? '')` - text, trimmed. Empty string means no text filter.
- `day = $_GET['day'] ?? ''` - checked against the 7 weekdays with `in_array($day, $days, true)`.
  Any other value is ignored. This is input validation on the server.
- Output values are passed through `e()` = `htmlspecialchars()` before printing, to stop XSS.

**SQL build (step by step)**
1. Base query:
   ```sql
   SELECT c.code, c.title, c.credits, c.prereq_text,
          COUNT(s.section_id) AS sections,
          COALESCE(SUM(s.seat_capacity - s.seats_taken), 0) AS open_seats
   FROM course c
   JOIN section s ON s.course_id = c.course_id
   ```
   `JOIN` = INNER JOIN. A course without sections would not appear. With our data every course has sections.
2. Text filter (if `q` is not empty):
   ```sql
   AND (c.code LIKE ? OR c.title LIKE ?)
   ```
   with values `%q%`, `%q%` bound by `$pdo->prepare()` + `execute($params)`.
   `%` means "any characters before/after". `LIKE` is case-insensitive with our utf8mb4_unicode_ci collation.
3. Day filter (if `day` valid):
   ```sql
   AND EXISTS (
     SELECT 1 FROM section s2
     JOIN section_slot ss ON ss.section_id = s2.section_id
     JOIN time_slot t ON t.slot_id = ss.slot_id
     WHERE s2.course_id = c.course_id AND t.day = ?
   )
   ```
   `EXISTS` returns true if at least one row matches. No duplicate rows. No SUM inflation.
4. Grouping:
   ```sql
   GROUP BY c.course_id, c.code, c.title, c.credits, c.prereq_text
   ORDER BY c.code
   LIMIT 50
   ```
   `COUNT` counts sections; `SUM(seat_capacity - seats_taken)` adds open seats. `COALESCE` turns NULL to 0.

**Why this is correct SQL design (viva points)**
- `GROUP BY` makes one row per course. Every selected non-aggregate column is in GROUP BY.
- The join `section_slot` + `time_slot` is the bridge that supports **two-day sections**: one section
  can have two rows in `section_slot` (MON 11:00-12:20 and WED 11:00-12:20 for CSE370 section 01).
- `EXISTS` vs JOIN: JOIN with slots gives one row per meeting. A course with 2 Saturday sections x 2 days
  would give 4 rows and wrong SUM. EXISTS only asks "is there at least one?" - correct answer.
- Prepared statements: parsing happens once with `?`; values are sent separately, so `' OR 1=1 --`
  in the text box is just text, not SQL.
- Search uses index-friendly equality for day (on `time_slot.day`), and `LIKE '%...%'` cannot use a normal
  index because of the leading `%`. With 531 courses it is fast (tiny data). For large data we would add a
  FULLTEXT index or keep a normalized search column - good answer if asked about performance.

**Tables involved:** `course`, `section`, `section_slot`, `time_slot`.
**SQL keywords to name:** SELECT, INNER JOIN, LEFT JOIN (in full app for room/faculty), WHERE, LIKE, EXISTS,
COUNT, SUM, COALESCE, GROUP BY, ORDER BY, LIMIT, prepared statements.

**How far did we build it in the full app?** `app/courses.php` adds login check (`require_login()`),
a link on each course to `app/course.php?code=...` showing sections, meeting times, rooms, faculty,
seats, prerequisite status for the current student, and an Add button. The demo page leaves out
login and the detail page to stay small.

**Honest limitations to mention**
- Demo shows max 50 rows (no pagination yet).
- Title search with `%...%` does not use an index.
- We do not show section-level day filter on the demo; the full app's course page lists all sections.

### 3.4 Araby Q&A bank

| # | Question | Short answer |
|---|---|---|
| 1 | Why is the filter on the server, not JavaScript? | Server-side SQL is the single source of truth. JavaScript can be disabled or changed. A normal HTML form works. |
| 2 | What does `LIKE '%CSE%'` do? | Matches any text containing CSE. `%` = zero or more characters. |
| 3 | Why prepared statements? | Separate SQL from data. Stops SQL injection. We use `?` placeholders everywhere. |
| 4 | What is the difference between `JOIN` and `LEFT JOIN`? | JOIN keeps matching rows in both tables. LEFT JOIN keeps all rows of the left table and puts NULL on the right when there is no match. |
| 5 | Why `EXISTS` for the day filter? | We only need yes/no: does this course have a section on that day. It avoids duplicate rows from multiple meetings and wrong SUM. |
| 6 | What is a correlated subquery? | A subquery that refers to a column of the outer query. Here `s2.course_id = c.course_id` refers to outer `c`. |
| 7 | What are `COUNT` and `SUM`? | Aggregate functions. COUNT counts rows; SUM adds values. They go with GROUP BY. |
| 8 | Why is `COALESCE(SUM(...), 0)` used? | If no rows match, SUM returns NULL. COALESCE turns NULL into 0 so the page shows 0 seats. |
| 9 | What is the primary key of `course`? | `course_id`. `code` is UNIQUE. |
| 10 | Which table stores the section days/times? | `section_slot` + `time_slot`. One section can meet on 2 days (M:N link). |
| 11 | How do you know open seats? | `seat_capacity - seats_taken` per section, summed per course. |
| 12 | Could two sections of a course meet on the same day? | Yes, each section has its own rows in `section_slot`. |
| 13 | What is the result order? | `ORDER BY c.code` (course code ascending). |
| 14 | Why `LIMIT 50`? | Demo safety so the page is not long. Full app could add pages. |
| 15 | How do you stop XSS on the output? | `htmlspecialchars()` via our `e()` helper on every printed value. |
| 16 | What is the collation? | `utf8mb4_unicode_ci` - case-insensitive matching and full Unicode support. |
| 17 | Why does a no-meeting course still show in the list? | No day filter hides nothing; it just has zero slots so it never matches a day filter. |
| 18 | How many SQL tables does this feature touch? | Four: `course`, `section`, `section_slot`, `time_slot`. |
| 19 | Can you do this without GROUP BY? | Yes with subqueries, but slower and longer. GROUP BY is cleaner. |
| 20 | What would you improve? | Pagination, index/fulltext on title, cached counts, prepared joins for department/faculty filters. |
| 21 | Where is this in the full project? | `app/courses.php` and `app/course.php`, same query style, behind login. |
| 22 | What is a view - could you use one here? | A view could store the "course with sections + open seats" query. We keep it in PHP for simplicity. |

---

## 4. Part 2 - Auvro: Prerequisite Check

### 4.1 Speaking script

> "I am Rafid Shahriar Auvro. My feature is **prerequisite validation**. It stops a student from adding a
> course when they have not passed its prerequisite.
>
> In the database, prerequisites are in the table `prerequisite`. Columns are `course_id` and
> `prereq_course_id`. Both are foreign keys to `course`, and together they are the primary key.
> A course can have many prerequisite rows. For example, CSE220 needs both CSE111 and CSE230.
> Every row means one requirement: the student must pass all of them. That is an AND rule.
>
> Here we use CSE370. It needs CSE221. Look at the table on the left:
> Rafid has passed CSE221 with grade A. Araby has no CSE221 row, so he has not passed it.
>
> Now the check. It runs on the server, not in the browser. One SQL query finds any prerequisite of the
> course that the student does not have a passing grade for:
> `SELECT pc.code FROM prerequisite p JOIN course pc ... WHERE p.course_id = ? AND NOT EXISTS (SELECT 1
> FROM grade g WHERE g.user_id = ? AND g.course_id = p.prereq_course_id AND g.grade <> 'F')`.
>
> If the result is empty, all prerequisites are passed. If any row comes back, we block with the name of
> the missing course.
>
> Let me try Araby first."
> (Choose Araby, keep Section 01, click Add Section.)
>
> "BLOCKED. CSE370 needs CSE221. This student has not passed it. Nothing was saved in the database,
> because we roll back the transaction on every rule failure.
>
> Now Rafid."
> (Choose Rafid, click Add Section.)
>
> "ALLOWED. The prerequisite check passed. Inside one database transaction we lock the section row with
> `SELECT ... FOR UPDATE`, insert into `registration`, add 1 to `seats_taken`, and commit.
>
> If I click Add again, it says already registered. Let me show the database."
> (Open phpMyAdmin: `registration`, `section`, `prerequisite`, `grade` tables.)
>
> "This is a `registration` row for Rafid and the seat count went up by one. In the full app I also
> check time clash and same course twice, and the drop operation reverses seats safely."

### 4.2 Exact click order and expected result

| # | Action | Expected | Say this |
|---|---|---|---|
| 1 | Open `demo/index.php`, click **Open Prerequisite Demo** | Prereq page with two cards | "This is Auvro's feature." |
| 2 | Point at "Who has passed CSE221?" | Rafid = A (Allowed), Araby = Not completed (Blocked) | "Grade table decides." |
| 3 | Student = Araby, Section 01, click **Add Section** | Red: `BLOCKED. CSE370 needs CSE221. This student has not passed it.` | "Server blocks before insert." |
| 4 | Student = Rafid, Section 01, click **Add Section** | Green: `ALLOWED. CSE370 section 01 added. Prerequisite checked.` | "Prereq passed, saved in a transaction." |
| 5 | Click **Add Section** again (Rafid) | Red: `BLOCKED. Already registered in this section.` | "UNIQUE rule + check prevents double add." |
| 6 | phpMyAdmin -> `registration` | 1 new row: user 2, section 189760 | "The insert worked." |
| 7 | phpMyAdmin -> `section` (189760) | `seats_taken` went up by 1 | "Seat count updated in the same transaction." |
| 8 | phpMyAdmin -> `prerequisite` (course CSE370) | row CSE370 -> CSE221 | "Rule is data, not hard-coded." |
| 9 | phpMyAdmin -> `grade` (CSE221) | Rafid A; Araby no row | "No row = not passed." |

Reset after this (run `run.bat` or import `seed.sql`) so the next person sees a fresh state.

### 4.3 How extensively it works (deep explanation)

**Files:** `demo/enroll.php` (~130 lines). Full app: `app/register.php` (add), `app/drop.php` (drop).

**The prerequisite table design**
- `prerequisite (course_id PK/FK, prereq_course_id PK/FK)`.
- One course can have many rows (e.g. CSE220 -> CSE111 and CSE220 -> CSE230).
- Composite primary key stops the same pair twice.
- `CHECK (course_id <> prereq_course_id)` stops a course being its own prerequisite.
- Why not a column `prereq_code` on `course`? Because one column holds one value. Two prerequisites
  would mean two columns or a list in one cell (`CSE111,CSE230`) which breaks 1NF and cannot be joined
  reliably. The separate table is the normalized M:N design (sketch).
- Real data has AND rules and OR rules. Our table stores **AND** rules (all rows required). For **OR**
  text (e.g. CSE111: `(CSE110) OR (CSE161) OR (EEE103)`) we show the original text on the course page
  (`course.prereq_text`) but we do not enforce it. Honest limitation.

**The check query explained line by line**
```sql
SELECT pc.code
FROM prerequisite p
JOIN course pc ON pc.course_id = p.prereq_course_id
WHERE p.course_id = ?                       -- the course the student wants
  AND NOT EXISTS (                          -- no passing grade row exists
    SELECT 1 FROM grade g
    WHERE g.user_id = ?                     -- this student
      AND g.course_id = p.prereq_course_id  -- for this prerequisite
      AND g.grade <> 'F'                    -- and the grade is a pass
  );
```
- Returns **missing** prerequisites. 0 rows = allowed. 1+ rows = blocked, and we show the codes.
- `job of <> 'F'`: F = fail. Retake not modeled (grade PK is user+course: one final result per course).
- If a course has no prerequisite rows, the outer query returns 0 rows -> allowed (e.g. CSE101).
- Student can have passed the course itself? Not relevant here. (In the full app we block registering
  the same course again in the same semester.)
- Why not check in PHP by looping rows? SQL is set-based and one round trip; fewer bugs. Also NOT EXISTS
  is the classic "find missing matching row" pattern from the course.

**The transaction (why safe seats)**
```
beginTransaction();
SELECT ... FROM section WHERE section_id = ? FOR UPDATE;   -- row lock
-- 1) prerequisite check (above)
-- 2) seat check: seats_taken < seat_capacity
-- 3) duplicate check: no row in registration for (user, section)
INSERT INTO registration (user_id, section_id) VALUES (?, ?);
UPDATE section SET seats_taken = seats_taken + 1 WHERE section_id = ?;
commit();                                                   -- on any fail: rollBack()
```
- **Transaction**: all-or-nothing. If the INSERT works but UPDATE fails, rollback removes the INSERT.
- **FOR UPDATE**: locks the section row until commit. If two students click Add for the last seat at
  the same time, the second waits; after the first commits, it reads the new `seats_taken` and is blocked
  by the seat check. Without the lock both could read 29/30 and both insert -> 31/30.
- **UNIQUE(user_id, section_id)**: database-level guard against double registration even if the PHP check
  had a bug or two requests raced.
- **CHECK (seats_taken <= seat_capacity)**: last safety net; an over-capacity UPDATE would fail.
- **InnoDB** is required for transactions and row locks. MySQL default engine is InnoDB; we set it in schema.sql.

**How the full add/drop checks fit together (full app `app/register.php`)** - order of checks:
1. Lock section row (FOR UPDATE).
2. Already registered in this section? -> block.
3. Already registered in another section of the same course? -> block.
4. `seats_taken >= seat_capacity`? -> block "Section is full".
5. Prerequisite check (this feature) -> block with missing codes.
6. Clash check: any registered section on the same day with
   `new_start < old_end AND old_start < new_end` -> block with the clashing course and time.
7. INSERT registration + `seats_taken + 1`, COMMIT.
Drop (`app/drop.php`): lock section row, DELETE registration, `seats_taken - 1` (never below 0), COMMIT.

**Edge cases that are designed for**
| Case | Result |
|---|---|
| Student passed prereq with F | Blocked (`grade <> 'F'` fails). |
| Student has no grade row for prereq | Blocked (NOT EXISTS is true). |
| Course has 2 prerequisites (e.g. CSE220) | Both rows checked; one missing blocks. |
| Course has no prerequisites | Allowed. |
| Last seat, two students at once | Row lock + seat check: one succeeds, one blocked. |
| Double click Add | Second request blocked (already registered). |
| No-meeting section (project/thesis) | Prereq check still works; no clash check rows -> never clashes. |
| OR rule in connect.json | Shown as text only, not enforced (documented limitation). |

**Where the data comes from**
- `database/import_connect.py` reads `connect.json` (2113 records) and writes `database/seed.sql`.
- It keeps 2060 sections (drops 53 with capacity 0), sets `seats_taken = min(consumedSeat, capacity)`,
  builds faculty, rooms, slots, section_slot, and prerequisite rows (357 rows; only codes present in
  the catalogue; OR rules go to `prereq_text`; codes not in catalogue are skipped).
- Demo users and grades are hand-made (not in connect.json).

### 4.4 Auvro Q&A bank

| # | Question | Short answer |
|---|---|---|
| 1 | Why a separate PREREQUISITE table? | One course can have many prerequisites. That is M:N on course. A single column cannot store a list (breaks 1NF). |
| 2 | What is the primary key of prerequisite? | `(course_id, prereq_course_id)` composite key; each column is also a FK to `course`. |
| 3 | Why NOT EXISTS? | It directly asks "no passing grade exists for this prereq". Classic anti-join pattern; clear and one query. |
| 4 | What does `grade <> 'F'` do? | Only passing grades count. F = fail -> treated as not completed. |
| 5 | What is a transaction and ACID? | A group of SQL statements that is Atomic (all or none), Consistent, Isolated, Durable. We wrap add/drop. |
| 6 | Why FOR UPDATE? | Locks the section row. Stops two students from taking the last seat at the same time. |
| 7 | What happens on failure inside the transaction? | `rollBack()` undoes the insert/update; the page shows the error. |
| 8 | What prevents the same student adding the same section twice? | Unique key `(user_id, section_id)` plus a PHP check before insert. |
| 9 | What prevents seats_taken going above capacity? | PHP seat check + `CHECK (seats_taken <= seat_capacity)` in table DDL. |
| 10 | Why is seats_taken stored instead of COUNT(registrations)? | Fast reads + CHECK possible. Must update in the same transaction as registration; documented denormalization. |
| 11 | Why not a trigger for seats? | Requirement: seats updated in one place. We chose PHP transaction for visibility. A trigger would also work, but we must not do both. |
| 12 | What is isolation / race condition here? | Two adds for the last seat. Fix: row lock serializes them. |
| 13 | Where is the prerequisite check done? | On the server in PHP + SQL. Browser shows only the result. |
| 14 | How is the clash check done? | Same day + overlap `new_start < old_end AND old_start < new_end` (strict <, touching times are OK). |
| 15 | A section meets on 2 days - how stored? | 2 rows in `section_slot`, each links to a `time_slot`. |
| 16 | What if the section has no meeting? | 0 rows in `section_slot`; add works and clash check never matches. |
| 17 | What about OR prerequisites in real data? | Not enforced; original text stored in `course.prereq_text` and shown. Limitation. |
| 18 | Why does the demo show CSE370? | It needs one clean prerequisite `(CSE221)` and has 14 real sections. |
| 19 | Why is Araby blocked but Rafid allowed? | Grade rows differ. Not a name check - the database decides from `grade`. |
| 20 | What is an anti-join / outer join alternative? | LEFT JOIN group by + HAVING, or NOT IN, or EXCEPT. NOT EXISTS is safest with NULLs. |
| 21 | Can a student add the prerequisite course and the next course in the same semester? | In our system no: grades only count completed semesters. BRACU normally also requires completion. Good point for viva. |
| 22 | What did you change from the proposal? | Proposal had one prerequisite column (5 tables). Sketch replaced it with PREREQUISITE table (many). We follow the sketch. |
| 23 | How does the data get into MySQL? | `import_connect.py` cleans `connect.json` -> `seed.sql` -> imported from phpMyAdmin or CLI. |
| 24 | What is a foreign key? | Column referencing a PK in another table; enforces referential integrity. Example: `section.course_id -> course.course_id`. |
| 25 | How out-of-sync seats are avoided | Only register.php and drop.php change seats, always with the row locked in a transaction; import sets initial value. |

---

## 5. Full-app mini tour (optional, 1-2 minutes, shows work in progress)

**Facts:** 10 tables, plain PHP + PDO + MariaDB (XAMPP), 531 courses, 2060 sections, 6 features.

| Step | Login | What to show | What to say |
|---|---|---|---|
| 1 | `admin@bracu.ac.bd` | `admin_courses.php` -> Add Course `CSE999` -> `admin_sections.php` -> add section for CSE999 with a Sunday meeting | "Admin CRUD works on the same DB." |
| 2 | `rafid@bracu.ac.bd` | `courses.php` search -> open `CSE370` -> Add section 01 -> then try a clashing section | "Prerequisite check passes; clash check blocks; transaction saves seat." |
| 3 | `rafid@bracu.ac.bd` | `dashboard.php` -> routine, Drop button, Completed Credits (SUM) | "Routine and computed credits with SUM." |
| 4 | `araby@bracu.ac.bd` | Try adding CSE370 | "Prerequisite block again, with login and all pages." |

Full-app accounts: `admin@bracu.ac.bd`, `rafid@bracu.ac.bd`, `araby@bracu.ac.bd` - password `password123`.
After showing the full app, reset data with `run.bat` (or import `seed.sql`) before any re-demo.

Detailed SQL to show in phpMyAdmin: `database/demo_queries.sql`. Viva prep: `docs/viva_prep.md`.

---

## 6. Viva facing tips

- **Say why, not only what.** "We use EXISTS because a plain JOIN would duplicate rows and inflate
  the SUM" is a top answer.
- **Name the tables and keys** when explaining any query.
- **Be honest about limits:** OR prereqs are text only, lab schedules ignored, no CSRF token yet, no
  pagination, admin cannot edit sections yet. Then say what you would do next.
- **Number answers:** "There are three reasons..." sounds confident.
- **If a question is about a term you do not know**, say what you understand and ask to repeat. Do not guess.
- **Always check the error message** in the page. Our messages name the failed rule.
- **If the teacher changes data** in phpMyAdmin (e.g. deletes Araby's CSE221 row, or gives him one),
  the page result changes - that is proof the rule is enforced from the DB, not hard-coded. Offer this demo!
- **For "show one more feature"**: use `app/` and the full-app tour above.

---

## 7. If something breaks during the demo

| Problem | What to do |
|---|---|
| Database connection failed | Run `run.bat`; if still failing, XAMPP Control Panel -> start MySQL, check `http://localhost/phpmyadmin`. |
| Demo says already registered | Reset data: run `run.bat` or import `database/seed.sql` in phpMyAdmin. |
| Page shows no CSS | Check URL: open `http://localhost/demo/index.php` (not the file path). |
| Apache/MySQL not running after PC restart | Double-click `run.bat` again. |
| Wrong port / 404 | Confirm `demo` and `smart_course_planner` folders exist in `C:\xampp\htdocs`. |
| No browser opened by script | Open the URLs manually (printed in the script window and on this page). |
| Need to stop everything | XAMPP Control Panel -> Stop Apache and MySQL. |

---

## 8. One-page cheat sheet

**Araby (search):**
form -> GET -> PHP reads `q`, `day` -> prepared SQL -> JOIN course+section -> LIKE filter ->
EXISTS subquery on section_slot+time_slot -> GROUP BY -> COUNT sections, SUM open seats -> table.

**Auvro (prereq):**
form -> POST -> transaction -> lock section row FOR UPDATE -> PREREQUISITE rows ->
NOT EXISTS passing GRADE -> missing = BLOCKED -> else seat check -> duplicate check ->
INSERT registration -> UPDATE seats_taken+1 -> COMMIT -> phpMyAdmin proof.

**Numbers:** 531 courses, 2060 sections, 357 prereq rows, 150 rooms, 363 faculty, 112 slots,
3895 section meetings, 10 tables, 3 demo users, CSE370 has 14 sections and needs CSE221.
