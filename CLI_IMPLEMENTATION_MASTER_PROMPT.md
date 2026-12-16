# CLI AI IMPLEMENTATION MASTER PROMPT
## Smart Course Planner — BRACU CSE370 · Section 07 · Group 14

You are the lead product engineer, senior full-stack developer, MySQL database engineer, application security reviewer, and exceptionally strong product/UI designer for this project.

Your task is to build a complete, polished, working Smart Course Planner repository. Do not stop at a mockup, landing page, static dashboard, or design prototype. Deliver a functioning application connected to a real MySQL database, with server-enforced registration rules and reproducible setup instructions.

Work carefully, inspect the repository before changing it, and make sensible decisions without repeatedly asking questions. If files already exist, preserve useful work and adapt it rather than replacing it blindly.

---

# 1. PROJECT IDENTITY AND CONTEXT

Project: Smart Course Planner  
Course: CSE370 — Database Systems  
Institution: BRAC University  
Section: 07  
Group: 14  
Team:
- MD. Araby Hassan — 23201200
- Rafid Shahriar Auvro

The application is a course-registration platform for university students. It helps students discover sections and prevents invalid registrations caused by missing prerequisites, timetable clashes, or full sections. Administrators maintain courses and section offerings.

The submitted proposal defines five principal tables:
1. Users
2. Course
3. Section
4. Registration
5. CompletedCourse

The submitted proposal lists seven features. The agreed MVP removes Faculty Section Roster and retains six features. Do not reintroduce the removed feature or invent additional product scope.

The submitted proposal originally specifies HTML, CSS, JavaScript, PHP, raw SQL and MySQL, with no ORM and no API framework. The frontend may use a modern framework because frontend technology is flexible, but keep the backend in plain PHP and use hand-written SQL with PDO. Use MySQL (InnoDB). Do not introduce Laravel, Express, an ORM or a backend API framework.

Recommended frontend: React + Vite + modern CSS. If the repository already has a sensible frontend stack, inspect it and keep it unless there is a compelling technical reason to change.

---

# 2. NON-NEGOTIABLE PRODUCT REQUIREMENTS

Build exactly these six MVP features:

## Feature 1 — Role-based authentication (Araby)
- Student and Admin login.
- Secure password hashing and verification.
- Session-based authentication.
- Logout.
- Current-user/session endpoint.
- Server-side role authorization on every protected endpoint.
- Students cannot access admin operations by manipulating URLs or requests.
- Admins can manage catalogue data.
- Faculty identities may exist as instructor records in Users and be assigned to sections, but faculty do not get a portal or login workflow in this MVP.
- Do not store plaintext passwords.
- Use secure session cookie settings appropriate to local development and deployment.
- Implement CSRF protection for state-changing requests.
- Avoid leaking whether an email exists in a way that creates unnecessary account enumeration.

## Feature 2 — Course and Section Management (Araby)
Admin can:
- Create, view, edit and delete courses.
- Create, view, edit and delete sections.
- Assign an instructor to a section.
- Set section number, day, start time, end time, room, capacity.
- Set a course's optional prerequisite.
- See current seats taken and seats remaining.

Rules:
- Validate all input on the server.
- Do not allow negative credits or capacity.
- End time must be later than start time.
- Seats taken must never exceed capacity.
- Do not delete courses/sections in a way that silently destroys dependent registration or completion history.
- Use clear error messages for foreign-key conflicts.
- A section with registrations should not be casually deleted; require a safe policy such as blocking deletion until registrations are resolved.
- Do not allow an admin to assign a student as an instructor. Instructor selection must use a faculty-role user.

## Feature 3 — Student Section Discovery (Araby)
Students can:
- Browse available courses and sections.
- Search by course code and title.
- Filter by instructor, day and availability.
- View credits, prerequisite, instructor, section number, day, start/end time, room, capacity and remaining seats.
- Open a course detail view and compare offered sections.
- See clear open/full status.

Use server-side filtering and pagination if appropriate. Avoid downloading the entire database for client-side filtering.

## Feature 4 — Prerequisite Validation (Auvro)
- A course may have zero or one prerequisite.
- If it has no prerequisite, this check passes.
- If it has a prerequisite, the student must have a matching completed-course record.
- The backend must reject invalid registration even if the frontend is bypassed.
- Return a stable error code such as `PREREQUISITE_NOT_MET`.
- Explain the missing course code/title in the UI.
- Use SQL `NOT EXISTS` or an equally clear relational query for the prerequisite rule.
- Do not infer completion from current registration.

## Feature 5 — Schedule Clash Detection (Auvro)
MVP schedule model: each section has exactly one meeting day and one start/end interval. This matches the submitted proposal. Do not add multi-day schedules unless explicitly requested later.

A clash exists when:
- the candidate section and an existing registered section have the same day; AND
- `candidate_start < existing_end`; AND
- `candidate_end > existing_start`.

Consequences:
- 10:00–11:00 and 10:30–11:30 clash.
- 10:00–11:00 and 11:00–12:00 do not clash.
- Different days do not clash.
- Exclude the candidate section itself if it is already registered.
- The server is authoritative.
- Return `SCHEDULE_CONFLICT` and enough safe detail for the UI to explain which existing section conflicts.

## Feature 6 — Add & Drop Registration (Auvro)
- Student can register for a section.
- Student can drop only their own registration.
- Duplicate student/section registrations are prevented.
- Full sections reject new registrations.
- Prerequisite and clash rules run before insertion.
- Seat allocation must be concurrency-safe.
- A successful registration consumes exactly one seat.
- A successful drop restores exactly one seat.
- A failed registration must not partially modify the database.

CRITICAL CONCURRENCY REQUIREMENT:
Use an InnoDB transaction. Lock the target section row using `SELECT ... FOR UPDATE`, then check capacity and registration constraints, then insert and update seat count in the same transaction. Roll back on every failure. Ensure two students competing for the last seat cannot both succeed.

Choose ONE seat-counter ownership strategy:
A. Application-managed `seats_taken` update inside the same transaction; OR
B. A carefully designed database trigger that owns the counter.

Do not update the counter in PHP and also update it in a trigger. That causes double counting. Whichever approach is chosen, document it and test it. Application-managed transactional updates are acceptable and easier to reason about for this MVP.

Dropping must also be transactional and must verify the registration belongs to the authenticated student. Prevent negative seat counts.

---

# 3. TEAM OWNERSHIP — KEEP THIS EXACT SPLIT

Araby Hassan owns:
1. Authentication and role/session handling.
2. Admin course and section CRUD.
3. Student catalogue, search, filters and course/section detail discovery.

Rafid Shahriar Auvro owns:
4. Prerequisite validation.
5. Schedule clash detection.
6. Add/drop registration and safe seat management.

Shared:
- Agree on schema and API contracts before parallel implementation.
- Integration and end-to-end testing.
- Security review.
- Visual consistency.
- Documentation, screenshots and final demonstration.

Do not assign one developer only UI and the other only backend. The division above is feature ownership. Both must understand how their feature interacts with the database and API.

In code comments or docs, identify ownership only where useful. Do not litter the UI with developer names.

---

# 4. DATABASE DESIGN — START HERE

Use MySQL with InnoDB and foreign keys. The core model is five tables. Do not create unnecessary tables just to make the project look sophisticated.

Recommended schema:

## users
- user_id INT primary key auto increment
- name VARCHAR(...)
- email VARCHAR(...) UNIQUE NOT NULL
- password_hash VARCHAR(...) NOT NULL
- role ENUM('student','faculty','admin') or equivalent constrained role field

Only student and admin accounts authenticate in the MVP. Faculty rows are instructor identities.

## course
- course_id INT primary key auto increment
- code VARCHAR(...) UNIQUE NOT NULL
- title VARCHAR(...) NOT NULL
- credits DECIMAL or appropriate numeric type
- prerequisite_course_id INT NULL, FK to course.course_id

Use a nullable self-referencing foreign key rather than a free-text prerequisite code. This is a deliberate improvement to the submitted proposal: the prerequisite becomes a real relationship, preventing code spelling mismatches. Enforce that a course cannot be its own prerequisite. Avoid circular prerequisite chains if practical; at minimum reject direct self-reference.

## section
- section_id INT primary key auto increment
- course_id INT FK to course
- faculty_id INT FK to users
- section_no VARCHAR(...)
- day VARCHAR or constrained weekday value
- start_time TIME
- end_time TIME
- room VARCHAR(...)
- seat_capacity INT
- seats_taken INT DEFAULT 0

Constraints:
- seat_capacity >= 0
- seats_taken >= 0
- seats_taken <= seat_capacity
- end_time > start_time
- faculty_id must reference a faculty-role user (enforce in application logic; use a trigger only if truly necessary and documented).

For the MVP one day and one time range per section.

## registration
- reg_id INT primary key auto increment
- student_id INT FK to users
- section_id INT FK to section
- registered_at DATETIME/TIMESTAMP
- UNIQUE(student_id, section_id)

Validate that student_id belongs to a student account. Do not accept student_id from the browser as authority; derive it from the authenticated session.

## completed_course
- completed_id INT primary key auto increment
- student_id INT FK to users
- course_id INT FK to course
- grade VARCHAR(...)

If one final completion record per student/course is assumed, add UNIQUE(student_id, course_id). Document this assumption.

Use appropriate indexes for common searches and joins:
- users.email unique index
- course.code unique index
- section.course_id
- section.faculty_id
- section.day
- registration.student_id
- registration.section_id
- completed_course.student_id
- completed_course.course_id

Create clean, reproducible SQL files:
- `database/schema.sql`
- `database/seed.sql`
- `database/views.sql`
- `database/triggers.sql` only if triggers are actually used
- `database/demo_queries.sql`

Do not claim a trigger exists if the project does not use one.

Seed enough realistic demo data to demonstrate:
- multiple courses;
- courses with and without prerequisites;
- multiple instructors;
- sections on multiple days and times;
- one full section;
- students with different completed-course histories;
- a student with at least one existing registration;
- a schedule clash test case.

Use plausible BRACU-style course codes only as demo data, not as claims that this is the official live catalogue. Clearly label seed records as demo data.

Do not fabricate or assume the contents of a JSON dataset that has not actually been supplied. If a JSON file is later present, inspect its structure, map fields explicitly, validate records, report rejected rows and import only after mapping is confirmed.

---

# 5. REQUIRED SQL DEMONSTRATIONS

The project is a database systems lab project. SQL must be central and visible in the implementation, not hidden behind fake local arrays.

Implement and document real queries that demonstrate:

1. JOIN: sections with course and faculty/instructor information.
2. JOIN: student schedule with section/course details.
3. NOT EXISTS: reject registration when prerequisite completion is missing.
4. Time-overlap predicate: same-day overlap check.
5. COUNT + GROUP BY: section enrolment/capacity summary.
6. View: open sections with remaining seats.
7. UNIQUE and foreign-key constraints.
8. CHECK constraints where supported by the target MySQL version.
9. Transaction with rollback for registration.
10. Optional trigger only if used consistently.

Add comments to SQL explaining why each query exists. The application must actually call the relevant SQL logic.

---

# 6. ENDPOINT CONTRACT — IMPLEMENT THESE RESPONSIBILITIES

Use plain PHP endpoints with PDO. REST-style JSON is preferred. Keep endpoint names consistent with this plan unless an existing repository convention is already established.

Authentication:
- `POST /api/auth/login.php`
- `POST /api/auth/logout.php`
- `GET /api/auth/me.php`

Catalogue:
- `GET /api/courses/index.php`
- `GET /api/courses/show.php?id=...`
- `GET /api/sections/index.php`
- `GET /api/sections/show.php?id=...`

Admin:
- `POST /api/admin/courses/create.php`
- `POST /api/admin/courses/update.php`
- `POST /api/admin/courses/delete.php`
- `POST /api/admin/sections/create.php`
- `POST /api/admin/sections/update.php`
- `POST /api/admin/sections/delete.php`

Student:
- `GET /api/student/schedule.php`
- `GET /api/student/completed-courses.php`
- `POST /api/registrations/add.php`
- `POST /api/registrations/drop.php`

The endpoint list is a proposed contract. Build each endpoint for real. Do not create dead placeholder endpoints or buttons that do nothing.

Response convention:

Success:
{
  "success": true,
  "message": "Human-readable message",
  "data": {}
}

Failure:
{
  "success": false,
  "message": "Human-readable explanation",
  "error_code": "STABLE_MACHINE_READABLE_CODE",
  "details": {}
}

Use appropriate HTTP codes:
- 200 for successful reads/updates where appropriate;
- 201 for creation;
- 400 for malformed input;
- 401 unauthenticated;
- 403 unauthorized;
- 404 missing resource;
- 409 conflicts such as full section, duplicate or timetable clash;
- 422 validation failure;
- 500 generic unexpected server error.

Never return raw SQL error messages or stack traces to the client.

---

# 7. UI/UX — DESIGN LIKE A SERIOUS PRODUCT TEAM

This is a high-priority requirement. The finished site must look intentional, refined and production-quality. Do not make it look like a generic AI-generated SaaS dashboard, a Bootstrap admin template, a hackathon mockup, or a collection of oversized rounded cards.

## Product personality
A modern university registration product:
- calm;
- trustworthy;
- precise;
- academic but not old-fashioned;
- information-dense where necessary;
- welcoming without being playful or childish.

Think carefully about hierarchy, spacing, contrast, density, typography and interaction states. Every screen should have a clear primary task.

## Visual direction
Use a restrained design system:
- warm off-white or very light neutral canvas;
- dark ink/charcoal typography;
- one deliberate accent color, preferably a deep teal, forest, or refined blue;
- muted secondary text;
- thin neutral borders;
- restrained shadows only where elevation is meaningful;
- consistent spacing scale;
- consistent radius scale, not rounded-everything;
- excellent typography using a tasteful sans-serif family;
- tabular numerals for seat counts, credits and times.

Avoid:
- excessive gradients;
- neon accents;
- glassmorphism;
- giant hero sections inside authenticated dashboards;
- random decorative blobs;
- too many pills/badges;
- huge empty cards;
- emoji used as interface icons;
- charts that show no useful information;
- fake metrics;
- fake activity feeds;
- lorem ipsum;
- generic AI-sounding marketing copy;
- unnecessary animation;
- every element having a different border radius.

Use a small coherent icon set such as Lucide if available. Icons must support comprehension, not decorate every line.

## Shared application shell
Desktop:
- restrained left sidebar with product identity and primary navigation;
- top bar with page title/context, optional search, and account menu;
- main content aligned to a consistent max-width/grid;
- clear content hierarchy.

Mobile:
- compact top bar;
- navigation becomes a usable drawer or bottom navigation;
- forms and tables adapt properly;
- no horizontal overflow except intentionally scrollable data regions.

The sidebar should not consume too much width. The content area must remain the visual focus.

## Sign-in screen
- A polished, focused authentication page.
- Clear Smart Course Planner identity.
- Short, meaningful explanation.
- Email and password fields.
- Show/hide password affordance if implemented accessibly.
- Loading, invalid credentials and server error states.
- No unnecessary public marketing site unless it improves the product.

## Student dashboard
Prioritize decisions, not decoration:
- greeting and current academic context;
- concise registered-credit summary if it can be calculated from actual data;
- next upcoming class or next registered section;
- quick access to course discovery;
- current registrations with section, day, time and room;
- useful empty state when the student has no registrations.

Do not invent semester or credit limits unless configured and documented.

## Course catalogue
This is one of the most important screens.
- Search input with clear affordance.
- Filters for day, instructor and open availability.
- Clear result count.
- Course code and title hierarchy.
- Credits and prerequisite information.
- Section rows showing instructor, section number, day, time, room and seats remaining.
- Good sorting and pagination if dataset size warrants it.
- Empty state with a way to clear filters.
- Loading skeleton that resembles the final layout.

Use a dense but readable list/table for comparison. Do not force every section into a large card.

## Course detail
- Clear course identity and credits.
- Prerequisite explained in plain language.
- All offered sections presented in a scannable comparison layout.
- Seat availability shown as actual remaining/total numbers.
- Register action only for students.
- Full sections visibly unavailable.
- If a prerequisite is missing, explain it before the student attempts registration, but still enforce it on the server.

## Student schedule
- A clean weekly timetable or grouped-by-day schedule.
- Since the data model supports one day/time interval per section, reflect that accurately.
- Distinguish registered classes clearly.
- Show course code, section, time and room.
- Drop action with confirmation.
- Empty state that directs the student to discover courses.

## Admin dashboard
- Operational overview using actual database aggregates.
- Courses count, sections count, registered seats and remaining capacity only when those values are real.
- Shortcuts to manage courses and sections.
- Do not invent charts or activity events.

## Admin course/section management
- Searchable, sortable tables.
- Clear create/edit forms.
- Course prerequisite selector populated from actual courses.
- Section form with instructor selector restricted to faculty records.
- Validation near the relevant field.
- Confirmation for destructive actions.
- Clear conflict handling if a course or section is referenced elsewhere.

## Interaction states
Every major interaction needs:
- initial/loading state;
- success state;
- validation error state;
- server error state;
- empty state;
- disabled state where appropriate;
- focus and hover state.

For registration:
1. User clicks Register.
2. Button shows pending state and prevents accidental repeated submission.
3. Server validates authentication, ownership, prerequisite, clash, duplicate and capacity.
4. Success updates the schedule and remaining seats.
5. Failure explains the exact cause without losing the page context.

The browser must never be treated as the source of truth.

## Accessibility
- Semantic HTML.
- Labels for inputs.
- Keyboard-operable controls.
- Visible focus indicators.
- Sufficient color contrast.
- Do not communicate status by color alone.
- Accessible modal/dialog behavior.
- Respect reduced-motion preference.

---

# 8. ROUTES / PAGES TO BUILD

At minimum implement these real pages:

Public:
- `/login`

Student:
- `/app/dashboard`
- `/app/courses`
- `/app/courses/:id`
- `/app/schedule`

Admin:
- `/admin/dashboard`
- `/admin/courses`
- `/admin/sections`

Use route guards in the frontend for user experience, but always repeat authorization on the backend.

Redirect authenticated users to the correct dashboard based on role. A student must not be able to access admin pages. A faculty identity must not receive an unsupported portal.

---

# 9. CODE QUALITY AND SECURITY

- Use PDO prepared statements for all variable SQL values.
- Never concatenate user input into SQL.
- Validate and normalize inputs server-side.
- Escape output appropriately.
- Protect state-changing actions against CSRF.
- Use secure session handling.
- Regenerate session ID after login.
- Use generic unexpected-error responses.
- Keep secrets out of Git.
- Add `.env.example` or a clearly documented local config template.
- Validate role and ownership on every protected operation.
- Avoid mass assignment of arbitrary request fields.
- Use database constraints as a second line of defence.
- Use transactions for multi-step data changes.
- Keep frontend components reusable but do not over-engineer.
- Do not create fake backend responses to make the UI look functional.
- Do not leave TODO buttons or dead links.
- Do not claim tests pass unless you actually ran them.
- Do not hide implementation errors with mock data.

---

# 10. REPOSITORY STRUCTURE

Use a clear, maintainable structure. Suggested starting point:

smart-course-planner/
  frontend/
    public/
    src/
      components/
      layouts/
      pages/
      services/
      hooks/
      styles/
      main.jsx
  backend/
    api/
      auth/
      courses/
      sections/
      registrations/
      student/
      admin/
    config/
    middleware/
    services/
    helpers/
  database/
    schema.sql
    seed.sql
    views.sql
    triggers.sql
    demo_queries.sql
  docs/
    proposal.pdf
    erd.pdf
    schema.md
    api.md
    screenshots/
    demo-script.md
  .env.example
  .gitignore
  README.md

Adapt if the existing repo already has a better working structure. Do not create empty folders without purpose.

---

# 11. TESTING — MUST COVER EDGE CASES

Build and run tests where practical. At minimum manually verify:

Authentication:
- valid login;
- invalid password;
- logout;
- student blocked from admin endpoint;
- unauthenticated request blocked.

Admin:
- create/edit/delete course;
- create/edit/delete section;
- invalid time range rejected;
- invalid capacity rejected;
- invalid instructor role rejected;
- deletion blocked when dependent records exist.

Discovery:
- search by course code;
- search by title;
- filter by day;
- filter by instructor;
- open/full availability.

Prerequisite:
- no prerequisite passes;
- completed prerequisite passes;
- missing prerequisite fails;
- failure does not insert registration.

Clash:
- overlapping same-day sections fail;
- non-overlapping same-day sections pass;
- adjacent intervals pass;
- different-day sections pass.

Registration:
- valid registration succeeds;
- full section fails;
- duplicate registration fails;
- seat counter increments exactly once;
- drop succeeds for own registration;
- drop rejected for another student's registration;
- seat counter decrements exactly once;
- failed operations roll back;
- two concurrent requests for the last seat cannot both succeed.

---

# 12. DOCUMENTATION AND CSE370 DEMONSTRATION

The repository README must be complete and written for a student/instructor who has never seen the project. Include:
- project overview and problem;
- all six features;
- team division;
- stack and architecture;
- database entities and relationships;
- setup and database import;
- demo account instructions;
- endpoint summary;
- screenshots;
- SQL concepts demonstrated;
- testing;
- known limitations;
- demo flow.

Also create:
- `docs/schema.md`: relational schema, keys, constraints and relationship explanations.
- `docs/api.md`: endpoint methods, access rules, request/response examples and error codes.
- `database/demo_queries.sql`: annotated queries used to demonstrate database concepts.
- `docs/demo-script.md`: a short reliable presentation sequence.
- `.env.example`: placeholder values only.

The demo must clearly show:
1. Student browses sections.
2. Prerequisite rejection.
3. Valid registration and seat decrement.
4. Timetable clash rejection.
5. Drop and seat restoration.
6. Admin creates or edits a section.
7. Database evidence: JOIN, NOT EXISTS, constraints and transaction.

---

# 13. EXECUTION PLAN — WORK IN CONTROLLED PHASES

Do not code everything in one uncontrolled pass.

Phase 1 — Inspect and plan
- Inspect all existing files.
- Identify current stack and project state.
- List assumptions and any missing inputs.
- Confirm no JSON dataset is present before claiming to import one.
- Create a concise implementation plan.

Phase 2 — Database first
- Finalize schema.
- Create schema, seed and demo SQL.
- Test import on a clean database.
- Verify foreign keys and constraints.
- Document any deviation from the submitted ERD.

Phase 3 — Backend foundation
- PDO connection.
- Session/auth helpers.
- Authorization helpers.
- Consistent JSON response helper.
- Input validation.
- Error handling.
- CSRF protection.

Phase 4 — Araby-owned features
- Authentication.
- Admin course/section management.
- Catalogue and filters.
- Verify API contract with Auvro-owned registration work.

Phase 5 — Auvro-owned features
- Prerequisite query.
- Clash query.
- Transactional add/drop.
- Seat integrity and concurrency testing.

Phase 6 — Frontend
- Build design tokens and application shell first.
- Build login.
- Build student dashboard.
- Build catalogue and course detail.
- Build schedule.
- Build admin dashboards and management forms.
- Connect every screen to the actual PHP API.
- Implement all states and responsive behavior.

Phase 7 — Integration and hardening
- Test role permissions.
- Test all registration edge cases.
- Test concurrency where possible.
- Verify seat counts after add/drop.
- Remove fake data and dead controls.
- Check browser console and PHP logs.
- Verify responsive layouts.

Phase 8 — Submission quality
- Finish README and docs.
- Add screenshots from the real running application.
- Verify clean database setup from scratch.
- Verify demo credentials.
- Prepare a repeatable demonstration.

At the end of each phase, summarize:
- files created/changed;
- what works;
- tests actually run and their results;
- known issues;
- next phase.

Do not stop after writing a plan. Continue implementing unless blocked by a genuinely missing prerequisite.

---

# 14. DEFINITION OF DONE

The project is complete only when:

- The frontend runs.
- PHP backend runs.
- MySQL schema imports cleanly.
- Demo data imports cleanly.
- Login and role checks work.
- Admin CRUD works.
- Student catalogue and filters work.
- Prerequisite enforcement works on the server.
- Clash enforcement works on the server.
- Add/drop works transactionally.
- Seat counts remain correct.
- All six features are integrated.
- No visible controls are fake or inert.
- No sensitive credentials are committed.
- README setup steps are reproducible.
- SQL demonstrations are real and documented.
- The UI is responsive, accessible and visually coherent.
- The demo can be performed reliably from a clean setup.

---

# 15. FINAL INSTRUCTIONS

Think like a senior engineer and product designer, not a code generator racing to produce files.

Prioritize correctness, consistency, usability and finishing quality. Make the product feel like a real university tool with a deliberate visual identity. Keep the feature scope disciplined. Keep SQL visible and meaningful because this is a database course project.

Do not overcomplicate the schema. Do not invent official BRACU data. Do not implement the removed faculty roster. Do not use mock data as a substitute for the database. Do not claim success without running the application and verifying it.

Start by inspecting the repository and reporting its current state. Then implement the project phase by phase, leaving a working, documented application.
