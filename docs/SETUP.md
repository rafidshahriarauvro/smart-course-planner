# Setup Guide - Smart Course Planner (XAMPP on Windows)

Two ways to run: **one-click script** (fast) or **manual steps** (do it yourself, good to know for viva).

Needed: XAMPP installed at `C:\xampp` (Apache + MySQL/MariaDB + PHP 8 + phpMyAdmin).

---

## Option 1 - One-click script (recommended before the demo)

1. Open the project folder.
2. Double-click **`run.bat`**.
3. A PowerShell window opens. It will:
   1. Start **MySQL** if it is not running.
   2. Start **Apache** if it is not running.
   3. Reset the database: run `database/schema.sql` then `database/seed.sql`.
   4. Copy `app/` to `C:\xampp\htdocs\smart_course_planner` and `demo/` to `C:\xampp\htdocs\demo`.
   5. Open two browser tabs: the main app (login) and the demo search page.
4. Press Enter in the PowerShell window to close it. The site stays running in XAMPP.

Links it opens:
- Full app: `http://localhost/smart_course_planner/index.php`
- Optional feature demo: `http://localhost/demo/search.php` and `http://localhost/demo/enroll.php`

Accounts (password for all: `password123`):
- `admin@bracu.ac.bd` - admin
- `rafid@bracu.ac.bd` - student, has passed CSE221 (A)
- `araby@bracu.ac.bd` - student, has not passed CSE221

### Script options (from a terminal in the project folder)

```
powershell -NoProfile -ExecutionPolicy Bypass -File run.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File run.ps1 -KeepDb      # keep current DB data
powershell -NoProfile -ExecutionPolicy Bypass -File run.ps1 -NoBrowser   # do not open browser
powershell -NoProfile -ExecutionPolicy Bypass -File run.ps1 -NoPause     # no final Enter prompt
```

`run.bat` just calls `run.ps1` with the same options.

Note: every normal run resets the database to clean demo data. That is on purpose, so the demo
starts in a known state. Use `-KeepDb` if you want to keep added registrations.

---

## Option 2 - Manual setup

### Step 1: Start XAMPP services

Open **XAMPP Control Panel** -> click **Start** on **MySQL** and **Apache**.
Both must show green.

### Step 2: Create the database (phpMyAdmin method)

1. Open `http://localhost/phpmyadmin`.
2. Click **New** (left side).
3. Database name: `smart_course_planner`
4. Collation: `utf8mb4_unicode_ci`, click **Create**.
5. Click the database, open the **Import** tab, choose `database/schema.sql`, click **Go**.
   (This file also creates the database itself if it is missing, so selecting it after creating is fine.)
6. Click the database again, **Import** tab, choose `database/seed.sql`, click **Go**.

Result: 10 tables, 531 courses, 2060 sections, 3 users.

To reset demo data later: import `database/seed.sql` again (it truncates tables first).

### Step 2 (alternative): Database with command line

Open **CMD** in the project folder:

```
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root smart_course_planner < database\seed.sql
```

Check it worked:

```
C:\xampp\mysql\bin\mysql.exe -u root smart_course_planner -e "SELECT COUNT(*) FROM course; SELECT COUNT(*) FROM section;"
```

### Step 3: Put the app in htdocs

- Copy the **`app`** folder to `C:\xampp\htdocs\smart_course_planner`
- Copy the **`demo`** folder to `C:\xampp\htdocs\demo`

Then open:
- `http://localhost/smart_course_planner/index.php`
- `http://localhost/demo/search.php` and `http://localhost/demo/enroll.php`

### Step 3 (alternative): no copying, PHP built-in server

From the project folder:

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t app
```

Open `http://127.0.0.1:8000/index.php`. For the demo, run with `-t demo` on another port
(e.g. 8001) and open `http://127.0.0.1:8001/index.php`. Keep the terminal window open.

If port 8000 says "access forbidden" or does not work, use another port such as 8090.

---

## Database settings

`app/config.php` and `demo/config.php` use:

```php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'smart_course_planner';
$DB_USER = 'root';
$DB_PASS = '';
```

These are the default XAMPP settings. Change them if your MySQL password is different.

---

## Quick test cases (after setup)

| Test | Steps | Expected |
|---|---|---|
| Login | Sign in as `rafid@bracu.ac.bd` / `password123` | Goes to My Routine |
| Search | Find Courses -> type `CSE370` | DATABASE SYSTEMS with 14 sections |
| Day filter | Choose Saturday | Only courses having a Saturday section |
| Prereq block | Login as Araby, open CSE370, click Add | Red: needs prerequisite CSE221 |
| Add OK | Login as Rafid, add CSE370 section 01 | Green: Added CSE370 section 01 |
| Clash block | Rafid adds a section at MON 11:00-12:20 (e.g. ANT302 01) | Red: Time clash with CSE370 |
| Duplicate course | Rafid adds another CSE370 section | Red: already in another section of CSE370 |
| Drop | My Routine -> Drop on CSE370 | Row removed, seats_taken goes down by 1 |
| Admin CRUD | Login as admin -> Add Course `CSE999` -> Sections -> add section | New course and section show in list |

Demo tests (optional feature pages):
- `demo/search.php`: search `CSE370` -> course row with prerequisite `(CSE221)`.
- `demo/search.php`: choose `Saturday` -> only courses with a Saturday section.
- `demo/enroll.php`: Araby -> red BLOCKED (no CSE221); Rafid -> green ALLOWED; Rafid again -> BLOCKED (already registered).

---

## Troubleshooting

| Problem | Fix |
|---|---|
| Page says "Database connection failed" | Start MySQL in XAMPP. Check DB is imported. Check `config.php`. |
| `http://localhost/` shows XAMPP dashboard, not the app | Use the full URL `http://localhost/smart_course_planner/index.php`. |
| Apache will not start (port 80 busy) | Stop the other program (Skype/IIS/another Apache) or change Apache port in XAMPP config. |
| MySQL will not start (port 3306 busy) | Open Task Manager, end old `mysqld.exe`, or start MySQL in XAMPP Control Panel. |
| MySQL shows "Access denied" | Your root user has a password. Set it in `app/config.php` and `demo/config.php`. |
| Demo data looks changed / seats wrong | Re-import `database/seed.sql` (or run `run.bat` again). |
| Page shows old styles after editing CSS | Press `Ctrl+F5` (hard refresh). |
| run.bat window closes fast | Run `run.bat` and read the red error line; it pauses on error. |
| XAMPP not in C:\xampp | Set environment variable `XAMPP_HOME` to your XAMPP folder before running the script. |

---

## Re-importing or regenerating data

- `database/seed.sql` is generated by `database/import_connect.py` from `connect.json`:
  ```
  python database/import_connect.py
  ```
  (Needs Python. After that, import `database/seed.sql` again.)
- Do not edit `database/seed.sql` by hand.
