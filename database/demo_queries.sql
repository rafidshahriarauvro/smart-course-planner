-- Smart Course Planner - demo queries for viva
-- Run in phpMyAdmin (SQL tab) or: mysql -u root smart_course_planner < database/demo_queries.sql
USE smart_course_planner;

-- 1. All 10 tables
SHOW TABLES;

-- 2. Counts
SELECT
  (SELECT COUNT(*) FROM course) AS courses,
  (SELECT COUNT(*) FROM section) AS sections,
  (SELECT COUNT(*) FROM section_slot) AS section_slots,
  (SELECT COUNT(*) FROM prerequisite) AS prereq_rows,
  (SELECT COUNT(*) FROM faculty) AS faculty,
  (SELECT COUNT(*) FROM room) AS rooms,
  (SELECT COUNT(*) FROM time_slot) AS time_slots,
  (SELECT COUNT(*) FROM users) AS users;

-- 3. Sections of CSE370 with faculty, room, meetings, open seats
SELECT c.code, s.section_no, f.initial AS faculty,
       CONCAT(rm.building, '-', rm.room_no) AS room,
       GROUP_CONCAT(CONCAT(t.day, ' ', t.start_time, '-', t.end_time) SEPARATOR ' | ') AS meetings,
       s.seat_capacity, s.seats_taken, (s.seat_capacity - s.seats_taken) AS open_seats
FROM section s
JOIN course c ON c.course_id = s.course_id
LEFT JOIN faculty f ON f.faculty_id = s.faculty_id
LEFT JOIN room rm ON rm.room_id = s.room_id
LEFT JOIN section_slot ss ON ss.section_id = s.section_id
LEFT JOIN time_slot t ON t.slot_id = ss.slot_id
WHERE c.code = 'CSE370'
GROUP BY s.section_id, c.code, s.section_no, f.initial, rm.building, rm.room_no, s.seat_capacity, s.seats_taken
ORDER BY s.section_no;

-- 4. Prerequisites of CSE370 (many rows possible)
SELECT cc.code AS course, pc.code AS prerequisite
FROM prerequisite p
JOIN course cc ON cc.course_id = p.course_id
JOIN course pc ON pc.course_id = p.prereq_course_id
WHERE cc.code = 'CSE370';

-- 5. Students who did NOT pass CSE221 (blocked from CSE370)
SELECT u.user_id, u.name
FROM users u
WHERE u.role = 'student'
  AND NOT EXISTS (
    SELECT 1 FROM grade g JOIN course c ON c.course_id = g.course_id
    WHERE g.user_id = u.user_id AND c.code = 'CSE221' AND g.grade <> 'F'
  );

-- 6. Completed credits per student (computed with SUM)
SELECT u.user_id, u.name, COALESCE(SUM(c.credits), 0) AS completed_credits
FROM users u
LEFT JOIN grade g ON g.user_id = u.user_id AND g.grade <> 'F'
LEFT JOIN course c ON c.course_id = g.course_id
WHERE u.role = 'student'
GROUP BY u.user_id, u.name;

-- 7. Clash test: sections that overlap CSE370 section 01 (section_id 189760)
SELECT ss.section_id, c2.code, c2.title, t2.day, t2.start_time, t2.end_time
FROM section_slot ns
JOIN time_slot nt ON nt.slot_id = ns.slot_id
JOIN section_slot os ON os.section_id <> ns.section_id
JOIN time_slot t2 ON t2.slot_id = os.slot_id
JOIN section s2 ON s2.section_id = os.section_id
JOIN course c2 ON c2.course_id = s2.course_id
WHERE ns.section_id = 189760
  AND os.section_id IN (SELECT section_id FROM section WHERE course_id = (SELECT course_id FROM course WHERE code = 'ANT302'))
  AND t2.day = nt.day
  AND nt.start_time < t2.end_time
  AND t2.start_time < nt.end_time
LIMIT 5;

-- 8. Courses with no fixed meeting sections (project / thesis / internship)
SELECT DISTINCT c.code, c.title
FROM course c
JOIN section s ON s.course_id = c.course_id
WHERE NOT EXISTS (SELECT 1 FROM section_slot ss WHERE ss.section_id = s.section_id)
ORDER BY c.code;

-- 9. Sections with zero meetings (kept on purpose)
SELECT COUNT(*) AS no_meeting_sections
FROM section s
WHERE NOT EXISTS (SELECT 1 FROM section_slot ss WHERE ss.section_id = s.section_id);

-- 10. Courses with no prerequisite (hard rules)
SELECT c.code, c.title
FROM course c
WHERE NOT EXISTS (SELECT 1 FROM prerequisite p WHERE p.course_id = c.course_id)
ORDER BY c.code
LIMIT 20;

-- 11. Current registrations (after demo add)
SELECT u.name, c.code, s.section_no
FROM registration r
JOIN users u ON u.user_id = r.user_id
JOIN section s ON s.section_id = r.section_id
JOIN course c ON c.course_id = s.course_id
ORDER BY r.reg_id;

-- 12. Constraints on section
SHOW CREATE TABLE section;
