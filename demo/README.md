# Demo folder - optional feature pages (17 Dec 2026)

Class showcase checklist from the teacher:
1. Create and populate data tables as per schema -> see `demo/HANDOUT.md` section 1
2. DB connection with frontend -> handout section 2
3. Feature 0: Login showcase -> main app (`app/index.php`), handout section 3
4. Optional: Feature I showcase for each team member:
   - `search.php` - **Araby**: search and filter courses
   - `enroll.php` - **Auvro**: prerequisite check before adding a section, plus the selected
     student's weekly timetable (pre-registration style)

Both pages use the same database as the main app (`smart_course_planner`) and the same code style.
No login is needed on these two pages, so the optional demo is short.

## Run

Double-click **`run.bat`** in the project folder. It starts XAMPP, resets the database, copies
`app/` and `demo/` to `htdocs`, and opens the browser.

Manual: copy this folder to `C:\xampp\htdocs\demo`, then open:
- `http://localhost/demo/search.php`
- `http://localhost/demo/enroll.php`

Or run `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t demo` from the project folder.

Read **`HANDOUT.md`** before the demo. Full setup guide: `docs/SETUP.md`.
