# Demo folder (for 17 Dec 2026)

A very small version of the project. Only two features, one per member.

- `index.php` - demo landing page.
- `search.php` - **Araby**: search and filter courses.
- `enroll.php` - **Auvro**: prerequisite check before adding a section.

Both pages use the same database as the full app (`smart_course_planner`).
They do not need login, so the demo is short and safe.

## Run

Easiest: double-click **`run.bat`** in the project folder. It starts XAMPP services, resets the
database, copies `app/` and `demo/` to `htdocs`, and opens the browser.

Manual options:
- **XAMPP:** copy this folder to `C:\xampp\htdocs\demo`, start Apache + MySQL,
  open `http://localhost/demo/index.php`.
- **PHP built-in server:** from the project folder run
  `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t demo`, then open `http://127.0.0.1:8000/index.php`.

## Read this before the demo

**`HANDOUT.md`** - full handbook: what to say, click order, expected results, deep explanation of
each feature, a large viva question bank with answers, full-app tour, and recovery steps if
something breaks.

Full setup guide: **`docs/SETUP.md`** (project root).
