# Demo folder (for 17 Dec 2026)

A very small version of the project. Only two features, one per member.

- `search.php` - **Araby**: search and filter courses.
- `enroll.php` - **Auvro**: prerequisite check before adding a section.

Both pages use the same database as the full app (`smart_course_planner`).
They do not need login, so the demo is short and safe.

## Run

Option A (XAMPP): copy this folder to `C:\xampp\htdocs\demo`, start Apache + MySQL,
open `http://localhost/demo/search.php`.

Option B (no Apache needed): from the project folder run

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t demo
```

then open `http://127.0.0.1:8000/search.php`.

## Database

The database must exist. Import in phpMyAdmin or by command line:

```
C:\xampp\mysql\bin\mysql.exe -u root < database/schema.sql
C:\xampp\mysql\bin\mysql.exe -u root smart_course_planner < database/seed.sql
```

## Read this before the demo

**`HANDOUT.md`** - what to say, the click order, how the feature works, and viva questions with answers.
