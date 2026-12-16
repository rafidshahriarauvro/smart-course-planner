"""
Read connect.json and write database/seed.sql (data only, no CREATE TABLE).
Run from project root:  python database/import_connect.py
Cleaning rules:
  * drop sections with capacity 0 (cannot be used)
  * seats_taken = min(consumedSeat, capacity)
  * room only when roomName looks like "09D-18C" (else NULL)
  * faculty "TBA" -> NULL; "CMR,DFD" -> CMR (first only)
  * prerequisite text with OR is kept as text only (no hard rows)
  * prerequisite text without OR: every code becomes a row (AND)
  * codes not in the course catalogue are skipped
  * keep no-meeting sections (project, thesis, internship) with 0 slots
  * lab schedules are ignored (theory meeting only)
"""
import json, re, os
from collections import Counter

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SEMESTER = '20263'

def esc(s):
    if s is None:
        return 'NULL'
    return "'" + str(s).replace('\\', '\\\\').replace("'", "''") + "'"

def main():
    with open(os.path.join(ROOT, 'connect.json'), encoding='utf-8') as f:
        recs = json.load(f)

    dropped_zero = [x for x in recs if not x.get('capacity') or int(x['capacity']) <= 0]
    recs = [x for x in recs if x.get('capacity') and int(x['capacity']) > 0]

    # --- courses (keep connect courseId) ---
    courses = {}
    for x in recs:
        code = (x.get('courseCode') or '').strip()
        if not code or code in courses:
            continue
        courses[code] = {
            'id': int(x['courseId']),
            'code': code,
            'title': (x.get('courseName') or code).strip(),
            'credits': float(x.get('courseCredit') or 0),
            'prereq_text': (x.get('prerequisiteCourses') or '').strip() or None,
        }
    # if two codes share a courseId, shift to max+1
    used_ids = set()
    next_id = max(c['id'] for c in courses.values()) + 1
    for c in sorted(courses.values(), key=lambda c: c['id']):
        if c['id'] in used_ids:
            c['id'] = next_id
            next_id += 1
        used_ids.add(c['id'])
    code_to_id = {c['code']: c['id'] for c in courses.values()}

    # --- prerequisites ---
    prereqs = set()   # (course_id, prereq_course_id)
    for c in courses.values():
        text = c['prereq_text']
        if not text:
            continue
        if ' OR ' in text.upper():
            continue  # OR rule: text only
        found = re.findall(r'[A-Z]{2,4}\d{3}[A-Z]?', text.upper())
        for code in found:
            if code in code_to_id and code != c['code']:
                prereqs.add((c['id'], code_to_id[code]))

    # --- faculty ---
    faculties = set()
    for x in recs:
        f = (x.get('faculties') or '').strip()
        if not f or f.upper() == 'TBA':
            continue
        first = f.split(',')[0].strip()
        if first and first.upper() != 'TBA':
            faculties.add(first)
    faculty_list = sorted(faculties)
    faculty_id = {f: i + 1 for i, f in enumerate(faculty_list)}

    # --- rooms ---
    room_pat = re.compile(r'^[0-9A-Z]{2,4}-[0-9A-Z]{2,4}[A-Z]?$')
    rooms = set()
    for x in recs:
        rn = (x.get('roomName') or '').strip()
        if room_pat.match(rn):
            rooms.add(rn)
    room_list = sorted(rooms)
    room_id = {r: i + 1 for i, r in enumerate(room_list)}

    # --- sections + time slots ---
    days = {'SATURDAY', 'SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY'}
    sections = []
    seen_sec = set()
    dup_sec = 0
    slots = set()     # (day, start, end)
    sec_slots = []    # (sectionId, day, start, end)
    for x in recs:
        code = (x.get('courseCode') or '').strip()
        if code not in code_to_id:
            continue
        cid = code_to_id[code]
        sno = (x.get('sectionName') or '').strip() or '00'
        key = (cid, sno)
        if key in seen_sec:
            dup_sec += 1
            continue
        seen_sec.add(key)
        cap = int(x['capacity'])
        taken = min(int(x.get('consumedSeat') or 0), cap)
        fac = (x.get('faculties') or '').strip()
        fac_id = None
        if fac and fac.upper() != 'TBA':
            first = fac.split(',')[0].strip()
            fac_id = faculty_id.get(first)
        rn = (x.get('roomName') or '').strip()
        rid = room_id.get(rn)
        sid = int(x['sectionId'])
        sections.append({
            'id': sid, 'course_id': cid, 'faculty_id': fac_id, 'room_id': rid,
            'section_no': sno, 'capacity': cap, 'taken': taken,
        })
        for s in ((x.get('sectionSchedule') or {}).get('classSchedules') or []):
            day = (s.get('day') or '').upper()
            st = s.get('startTime') or ''
            en = s.get('endTime') or ''
            if day in days and st and en and st < en:
                slots.add((day, st, en))
                sec_slots.append((sid, day, st, en))

    slot_list = sorted(slots, key=lambda t: (t[0], t[1], t[2]))
    slot_id = {s: i + 1 for i, s in enumerate(slot_list)}

    out = []
    out.append('-- Smart Course Planner - seed data generated from connect.json')
    out.append('-- Do not edit by hand. Regenerate: python database/import_connect.py')
    out.append('-- Password for all demo accounts below: password123')
    out.append('')
    out.append('SET NAMES utf8mb4;')
    out.append('SET FOREIGN_KEY_CHECKS = 0;')
    for t in ['registration', 'grade', 'section_slot', 'section', 'prerequisite',
              'time_slot', 'course', 'room', 'faculty', 'users']:
        out.append(f'TRUNCATE TABLE {t};')
    out.append('SET FOREIGN_KEY_CHECKS = 1;')
    out.append('')

    # password_hash('password123') generated with PHP password_hash()
    pwd_hash = '$2y$10$lBwfmr9BKfCjDnEEFgjkMudYUl82vTJhl5zdSOK84GX1lHn.8CeUu'

    out.append('-- USERS (one admin, two students)')
    out.append("INSERT INTO users (user_id, name, email, password_hash, role, program) VALUES")
    out.append(f"  (1, 'Admin Office', 'admin@bracu.ac.bd', {esc(pwd_hash)}, 'admin', NULL),")
    out.append(f"  (2, 'Rafid Shahriar Auvro', 'rafid@bracu.ac.bd', {esc(pwd_hash)}, 'student', 'BSCSE'),")
    out.append(f"  (3, 'MD. Araby Hassan', 'araby@bracu.ac.bd', {esc(pwd_hash)}, 'student', 'BSCSE');")
    out.append('')

    out.append('-- FACULTY')
    for f in faculty_list:
        out.append(f"INSERT INTO faculty (faculty_id, name, initial, department) VALUES ({faculty_id[f]}, {esc(f)}, {esc(f)}, NULL);")
    out.append('')

    out.append('-- ROOM (capacity is not in connect.json, so it is NULL)')
    for r in room_list:
        building, room_no = r.split('-', 1)
        out.append(f"INSERT INTO room (room_id, building, room_no, capacity) VALUES ({room_id[r]}, {esc(building)}, {esc(room_no)}, NULL);")
    out.append('')

    out.append('-- TIME_SLOT')
    for s in slot_list:
        out.append(f"INSERT INTO time_slot (slot_id, day, start_time, end_time) VALUES ({slot_id[s]}, {esc(s[0])}, {esc(s[1])}, {esc(s[2])});")
    out.append('')

    out.append('-- COURSE')
    for c in sorted(courses.values(), key=lambda c: c['id']):
        out.append(f"INSERT INTO course (course_id, code, title, credits, prereq_text) VALUES ({c['id']}, {esc(c['code'])}, {esc(c['title'])}, {c['credits']}, {esc(c['prereq_text'])});")
    out.append('')

    out.append('-- PREREQUISITE (AND rules only; OR rules are text only)')
    for cid, pid in sorted(prereqs):
        out.append(f"INSERT INTO prerequisite (course_id, prereq_course_id) VALUES ({cid}, {pid});")
    out.append('')

    out.append('-- SECTION')
    for s in sections:
        out.append(
            'INSERT INTO section (section_id, course_id, faculty_id, room_id, section_no, seat_capacity, seats_taken, semester) VALUES '
            f"({s['id']}, {s['course_id']}, {s['faculty_id'] if s['faculty_id'] else 'NULL'}, "
            f"{s['room_id'] if s['room_id'] else 'NULL'}, {esc(s['section_no'])}, {s['capacity']}, {s['taken']}, {esc(SEMESTER)});"
        )
    out.append('')

    out.append('-- SECTION_SLOT')
    for sid, day, st, en in sec_slots:
        out.append(f"INSERT INTO section_slot (section_id, slot_id) VALUES ({sid}, {slot_id[(day, st, en)]});")
    out.append('')

    out.append('-- GRADE (completed courses for demo students)')
    def grade_rows(uid, pairs):
        return [f"  ({uid}, {code_to_id[code]}, {esc(g)}, '20252')" for code, g in pairs if code in code_to_id]
    row_sets = [
        grade_rows(2, [('CSE110', 'A-'), ('CSE111', 'B+'), ('CSE220', 'A-'), ('CSE221', 'A'), ('CSE230', 'A-')]),
        grade_rows(3, [('CSE110', 'B'), ('CSE111', 'A-'), ('CSE230', 'B+')]),
    ]
    flat = [r for rs in row_sets for r in rs]
    out.append('INSERT INTO grade (user_id, course_id, grade, semester) VALUES')
    out.append(',\n'.join(flat) + ';')
    out.append('')

    out.append('-- REGISTRATION: one demo row so clash test has something to clash with')
    out.append('-- (will be inserted by the app in the demo; none seeded)')
    out.append('')

    with open(os.path.join(ROOT, 'database', 'seed.sql'), 'w', encoding='utf-8') as f:
        f.write('\n'.join(out))

    print('sections:', len(sections), 'dropped(cap 0):', len(dropped_zero), 'dup sections:', dup_sec)
    print('courses:', len(courses), 'prereq rows:', len(prereqs),
          'courses with prereq text:', sum(1 for c in courses.values() if c['prereq_text']))
    print('faculty:', len(faculty_list), 'rooms:', len(room_list), 'slots:', len(slot_list), 'section_slots:', len(sec_slots))
    print('sections with 0 slots:', sum(1 for s in sections if not any(ss[0] == s['id'] for ss in sec_slots)))

if __name__ == '__main__':
    main()
