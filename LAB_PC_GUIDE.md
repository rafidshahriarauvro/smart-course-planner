# Lab PC Guide - Smart Course Planner

CSE370 Database Systems Lab - Section 07 - Group 14
**MD. Araby Hassan (23201200)** and **Rafid Shahriar Auvro**

Keep this file open on the lab PC. It says what to copy, what to run, what to open, and which
file shows each part of the teacher's checklist.

---

## 1. What to copy to the lab PC

Copy these from the project folder:

| Copy this | Why |
|---|---|
| `run.bat` and `run.ps1` | One-click start script |
| `app\` (whole folder) | Main web app |
| `demo\` (whole folder) | Two demo pages for the optional features |
| `database\schema.sql` and `database\seed.sql` | Create and fill the database |
| `database\demo_queries.sql` | Ready SQL queries for viva |
| `docs\viva_prep.md` | Answers to viva questions |
| `demo\HANDOUT.md` | Full demo script |
| `LAB_PC_GUIDE.md` (this file) | Setup and file map |
| `schema.pdf` | Schema sketch (show if teacher asks) |
| `README.md` | Project summary |

**Not needed to run the demo:** `connect.json`, the proposal PDF, `database\import_connect.py`,
and the `.git` folder.

### How to copy the folder

**USB drive:**
1. Right-click the project folder -> **Send to** -> **Compressed (zipped) folder**.
2. Copy the `.zip` file to the USB drive.

**Or Google Drive:**
1. Make the same `.zip` file.
2. Upload it to Google Drive and download it on the lab PC.

**Or GitHub:**
1. Open the repo (private): `https://github.com/rafidshahriarauvro/smart-course-planner`
2. Log in with a team account, then click **Code** -> **Download ZIP**.

### On the lab PC

1. Copy the `.zip` to the **Desktop**.
2. Right-click the `.zip` -> **Extract All** -> Extract.
3. Open the extracted folder.

**Do not run from inside the zip and do not run from the USB drive.** Windows blocks some
writes there.

---

## 2. What the lab PC needs

- **XAMPP** installed at `C:\xampp`, with **Apache**, **MySQL**, **PHP 8** and **phpMyAdmin**.
- **No internet.** No Composer. No extra library.
- If XAMPP is not on the lab PC, install XAMPP first (needs admin). Or ask the lab assistant.

Check: open `C:\xampp` in File Explorer. You must see `apache`, `mysql`, `php` and `htdocs`.

---

## 3. Make the demo run (3 steps)

### Step 1: Double-click `run.bat` in the project folder

A PowerShell window opens. It does 4 things:

1. Starts **MySQL** and **Apache** if they are not running.
2. Drops and rebuilds the database: `schema.sql`, then `seed.sql`.
3. Copies `app\` to `C:\xampp\htdocs\smart_course_planner` and `demo\` to `C:\xampp\htdocs\demo`.
4. Opens the browser: main app and demo search page.

Wait for `[4/4] Done.` Then press **Enter** to close the window. The site stays on.

### Step 2: Open phpMyAdmin in a new tab

- Go to `http://localhost/phpmyadmin`.
- Click database **`smart_course_planner`** on the left.
- You must see 10 tables: `users`, `faculty`, `room`, `time_slot`, `course`, `prerequisite`,
  `section`, `section_slot`, `grade`, `registration`.

### Step 3: Check the 4 pages

Open the links in section 5. If all 4 pages open, the demo is ready.

### If `run.bat` does not work

| Problem | Fix |
|---|---|
| Windows blocked the file | Right-click `run.bat` -> **Properties** -> check **Unblock** -> OK. Run it again. |
| Nothing happens / window closes fast | Open PowerShell in the project folder (Shift + right-click -> **Open PowerShell window here**) and run: `powershell -NoProfile -ExecutionPolicy Bypass -File .\run.ps1` |
| Red: "MySQL did not start" | Open **XAMPP Control Panel** -> click **Start** on **MySQL** and **Apache**. Run `run.bat` again. |
| Red: "Apache did not start on port 80" | Port 80 is busy. Close the other program (another Apache, IIS, Skype), or change Apache port in XAMPP. To run without Apache, see the fallback below. |
| "Database connection failed" | Start MySQL in XAMPP Control Panel. If it still fails, the MySQL root password is not empty. Ask the lab assistant, or set `$DB_PASS` in `app\config.php` and `demo\config.php`. |
| Windows Firewall asks | Click **Allow**. |
| Old page or old style shows | Press **Ctrl + F5**. |

**Fallback if Apache will not use port 80 (no XAMPP Apache):**

Open PowerShell in the project folder. Keep the window open during the demo.

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t app
```

Open `http://127.0.0.1:8000/index.php` for the main app. In a second PowerShell window:

```
C:\xampp\php\php.exe -S 127.0.0.1:8001 -t demo
```

Open `http://127.0.0.1:8001/search.php` and `http://127.0.0.1:8001/enroll.php` for the demo.
MySQL must still be running for this.

---

## 4. Open these pages

| Page | Link |
|---|---|
| Main app (login) | `http://localhost/smart_course_planner/index.php` |
| Demo - Araby: search and filter | `http://localhost/demo/search.php` |
| Demo - Auvro: prerequisite + timetable | `http://localhost/demo/enroll.php` |
| phpMyAdmin | `http://localhost/phpmyadmin` |

### Demo accounts (password for all: `password123`)

| Email | Role | Note |
|---|---|---|
| `admin@bracu.ac.bd` | admin | Manages courses and sections |
| `rafid@bracu.ac.bd` | student | Has passed CSE221 (grade A) |
| `araby@bracu.ac.bd` | student | Has NOT passed CSE221 |

---

## 5. Teacher asks X -> show Y

### Teacher's checklist: where each item is

| Checklist item | Do this | File / page to open |
|---|---|---|
| 1. Create and populate data tables as per schema | phpMyAdmin: Import `database\schema.sql`, then Import `database\seed.sql`. Run `SELECT COUNT(*) FROM course;` (531) and `SELECT COUNT(*) FROM section;` (2060). | `database\schema.sql`, `database\seed.sql`, `schema.pdf` |
| 2. DB connection with your frontend | Point at the connection code, then show that the page data comes from the DB. | `app\config.php` (the `$DB_*` lines and `new PDO`), `app\login.php` (the user query) |
| 3. Feature 0: Login showcase | Main app: wrong password -> error. Login as student -> My Routine. Logout. Login as admin -> Manage Courses. | `app\index.php`, `app\login.php`, `app\functions.php` (`require_login`, `require_admin`), `app\logout.php` |
| 4a. Feature I of each member - Araby | Open `http://localhost/demo/search.php`. Search `CSE370`, search `database`, pick day `Saturday`. | `demo\search.php`; full app: `app\courses.php` |
| 4b. Feature I of each member - Auvro | Open `http://localhost/demo/enroll.php`. Araby + Sec 01 -> BLOCKED (needs CSE221). Rafid + Sec 01 -> ALLOWED. | `demo\enroll.php`; full app: `app\register.php` |

### More questions

| If the teacher asks | Show this on the lab PC | File to open |
|---|---|---|
| Prerequisite check (Auvro) | `http://localhost/demo/enroll.php`: student **Araby**, section **Sec 01**, click **Add Section** -> red `BLOCKED. CSE370 needs CSE221.` Then **Rafid** -> green `ALLOWED`. | `demo\enroll.php`, `app\register.php` |
| Time clash check | Main app: login **Rafid**, add **CSE370 Sec 01**, then add a section at **MON 11:00-12:20** -> red message. | `app\register.php` |
| Same course twice | In `demo/enroll.php`: after Rafid adds CSE370 Sec 01, pick another CSE370 section -> red `Only one section per course is allowed.` | `demo\enroll.php`, `app\register.php` |
| Already in this section | In `demo/enroll.php`: Rafid clicks **Add Section** again -> red `Already registered in this section.` | `demo\enroll.php` |
| Seats + transaction + row lock | Add or drop a section. Then phpMyAdmin: `SELECT section_id, seats_taken, seat_capacity FROM section WHERE section_id = 189760;` | `app\register.php`, `app\drop.php` |
| Add section works | Main app: login **Rafid** -> **Find Courses** -> `CSE370` -> **CSE370** -> section 01 -> **Add**. Then **My Routine**. | `app\course.php`, `app\register.php` |
| Drop a section | **My Routine** -> click **Drop** on CSE370. Row and timetable block go away. | `app\dashboard.php`, `app\drop.php` |
| Weekly timetable (pre-reg style) | **My Routine** after adding CSE370: block on **MON** and **WED** 11:00-12:20. In demo: bottom of `demo/enroll.php`. | `app\dashboard.php`, `app\functions.php` (`render_timetable`), `demo\enroll.php` |
| Admin course management | Login **admin** -> **Courses** -> Add, Edit, Delete a course (for example `CSE999`). | `app\admin_courses.php` |
| Admin section management | Login **admin** -> **Sections** -> Add a section with 1 or 2 meetings, or Delete. | `app\admin_sections.php` |
| Completed credits | **My Routine**: total credits from passed grades (sum, not stored). | `app\functions.php` (`completed_credits`), `app\dashboard.php` |
| Where is the role stored? | phpMyAdmin: `SELECT user_id, email, role FROM users;` | `database\schema.sql`, `app\functions.php` |
| Can a student open admin pages? | Log in as Rafid, open `http://localhost/smart_course_planner/admin_courses.php` -> redirected. | `app\functions.php` (`require_admin`) |
| Schema design / ER / keys / normalization | Show the table list in phpMyAdmin and `schema.pdf`. | `schema.pdf`, `database\schema.sql`, `docs\viva_prep.md` section 3 |
| Write or run an SQL query | phpMyAdmin -> **SQL** tab. Copy a query from the file. | `database\demo_queries.sql` |
| Data cleaning from connect.json | Say the numbers: 2113 records -> 531 courses, 2060 sections, 357 prerequisites. 53 zero-capacity sections dropped. | `README.md` (Data section), `docs\viva_prep.md` section 6, `database\import_connect.py` |
| Any theory or "why" question | Open the answer in the viva file. | `docs\viva_prep.md` section 8 |
| Full demo order and what to say | Open the handout. | `demo\HANDOUT.md` |

**All queries for viva:** `database\demo_queries.sql`
**All answers and limitations:** `docs\viva_prep.md`

---

## 6. Before and after the demo

- **Start clean:** double-click `run.bat` again. It resets the database and copies the files.
  Only `run.bat` is needed. Or in phpMyAdmin: Import `database\seed.sql` again.
- **Keep the current data:** run `powershell -NoProfile -ExecutionPolicy Bypass -File .\run.ps1 -KeepDb`
  from the project folder.
- **Page shows "Database connection failed":** start MySQL in XAMPP Control Panel, then refresh.
- **No time to reset?** You can still demo. Added rows do not break the demo. To reset quickly,
  import `database\seed.sql` in phpMyAdmin (about 5 seconds).

### Numbers to keep ready

- 10 tables, 531 courses, 2060 sections, 357 prerequisite rows, 3895 section-slot meetings.
- 3 demo users: 1 admin, 2 students.
- CSE370: 14 sections, 3 credits, prerequisite CSE221.
- CSE370 Sec 01: `section_id` 189760, MON/WED 11:00-12:20, room 10B-17C.
- Rafid has CSE221 (grade A). Araby does not.
- 25 sections have no meeting time (project, thesis, internship). They never clash.
