<?php
// Admin: manage sections (list, add with 1-2 meeting slots, delete).
require 'config.php';
require 'functions.php';
require_admin();
$page_title = 'Manage Sections - Smart Course Planner';

$days = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];

// Find or create a time slot and return its id.
function get_slot_id($pdo, $day, $start, $end) {
    $st = $pdo->prepare('SELECT slot_id FROM time_slot WHERE day = ? AND start_time = ? AND end_time = ?');
    $st->execute([$day, $start, $end]);
    $row = $st->fetch();
    if ($row) {
        return $row['slot_id'];
    }
    $st = $pdo->prepare('INSERT INTO time_slot (day, start_time, end_time) VALUES (?, ?, ?)');
    $st->execute([$day, $start, $end]);
    return (int)$pdo->lastInsertId();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $back = 'admin_sections.php?course=' . urlencode($_POST['back_course'] ?? '');
    try {
        if ($action === 'add') {
            $code = strtoupper(trim($_POST['course_code'] ?? ''));
            $section_no = trim($_POST['section_no'] ?? '');
            $capacity = (int)($_POST['seat_capacity'] ?? 0);
            $semester = trim($_POST['semester'] ?? '20263');
            $fac_initial = strtoupper(trim($_POST['faculty_initial'] ?? ''));
            $room_name = strtoupper(trim($_POST['room_name'] ?? ''));

            $st = $pdo->prepare('SELECT course_id FROM course WHERE code = ?');
            $st->execute([$code]);
            $course = $st->fetch();
            if (!$course) {
                throw new RuntimeException("Course $code does not exist.");
            }
            if ($section_no === '' || $capacity <= 0) {
                throw new RuntimeException('Section number and positive capacity are required.');
            }

            $faculty_id = null;
            if ($fac_initial !== '') {
                $st = $pdo->prepare('SELECT faculty_id FROM faculty WHERE initial = ?');
                $st->execute([$fac_initial]);
                $faculty_id = $st->fetch()['faculty_id'] ?? null;
                if (!$faculty_id) {
                    throw new RuntimeException("Faculty initial $fac_initial not found.");
                }
            }

            $room_id = null;
            if ($room_name !== '') {
                $st = $pdo->prepare('SELECT room_id FROM room WHERE CONCAT(building, "-", room_no) = ?');
                $st->execute([$room_name]);
                $room_id = $st->fetch()['room_id'] ?? null;
                if (!$room_id) {
                    throw new RuntimeException("Room $room_name not found.");
                }
            }

            // Collect up to two meetings.
            $meetings = [];
            for ($i = 1; $i <= 2; $i++) {
                $day = $_POST["day$i"] ?? '';
                $start = $_POST["start$i"] ?? '';
                $end = $_POST["end$i"] ?? '';
                if ($day === '' && $start === '' && $end === '') {
                    continue;
                }
                if (!in_array($day, $days, true) || $start === '' || $end === '' || $start >= $end) {
                    throw new RuntimeException("Meeting $i is not valid. Pick a day and make start before end.");
                }
                $meetings[] = [$day, $start, $end];
            }

            $pdo->beginTransaction();
            $st = $pdo->prepare(
                'INSERT INTO section (course_id, faculty_id, room_id, section_no, seat_capacity, seats_taken, semester)
                 VALUES (?, ?, ?, ?, ?, 0, ?)'
            );
            $st->execute([$course['course_id'], $faculty_id, $room_id, $section_no, $capacity, $semester]);
            $sid = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO section_slot (section_id, slot_id) VALUES (?, ?)');
            foreach ($meetings as $m) {
                $slot_id = get_slot_id($pdo, $m[0], $m[1], $m[2]);
                $ins->execute([$sid, $slot_id]);
            }
            $pdo->commit();
            set_flash('ok', "Section $code - $section_no added.");
        } elseif ($action === 'delete') {
            $sid = (int)($_POST['section_id'] ?? 0);
            $st = $pdo->prepare('DELETE FROM section WHERE section_id = ?');
            $st->execute([$sid]);
            set_flash('ok', 'Section deleted (registrations for it are deleted too).');
        }
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Database error: duplicate section number or invalid data.');
    }
    header('Location: ' . $back);
    exit;
}

$course_filter = strtoupper(trim($_GET['course'] ?? ''));
$sql = "SELECT s.section_id, s.section_no, s.seat_capacity, s.seats_taken, s.semester,
               c.code, f.initial AS faculty, rm.building, rm.room_no,
               GROUP_CONCAT(DISTINCT CONCAT(t.day, '|', t.start_time, '|', t.end_time)
                            ORDER BY FIELD(t.day,'SUNDAY','MONDAY','TUESDAY','WEDNESDAY','THURSDAY','FRIDAY','SATURDAY'), t.start_time
                            SEPARATOR ';;') AS meetings
        FROM section s
        JOIN course c ON c.course_id = s.course_id
        LEFT JOIN faculty f ON f.faculty_id = s.faculty_id
        LEFT JOIN room rm ON rm.room_id = s.room_id
        LEFT JOIN section_slot ss ON ss.section_id = s.section_id
        LEFT JOIN time_slot t ON t.slot_id = ss.slot_id";
$params = [];
if ($course_filter !== '') {
    $sql .= ' WHERE c.code = ?';
    $params[] = $course_filter;
}
$sql .= ' GROUP BY s.section_id, s.section_no, s.seat_capacity, s.seats_taken, s.semester, c.code, f.initial, rm.building, rm.room_no
          ORDER BY c.code, s.section_no';
$st = $pdo->prepare($sql);
$st->execute($params);
$sections = $st->fetchAll();

include 'header.php';
?>
<h1>Manage Sections</h1>

<div class="card">
  <h2>Add Section</h2>
  <form method="post" action="admin_sections.php">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="back_course" value="<?= e($course_filter) ?>">
    <div class="grid2">
      <label>Course code <input type="text" name="course_code" value="<?= e($course_filter) ?>" placeholder="CSE370" required></label>
      <label>Section no <input type="text" name="section_no" placeholder="15" required></label>
      <label>Capacity <input type="number" name="seat_capacity" min="1" value="30" required></label>
      <label>Semester <input type="text" name="semester" value="20263" required></label>
      <label>Faculty initial (optional) <input type="text" name="faculty_initial" placeholder="TBA"></label>
      <label>Room (optional) <input type="text" name="room_name" placeholder="09F-26L"></label>
    </div>
    <h3>Meeting 1 (leave empty for a no-meeting section)</h3>
    <div class="grid3">
      <label>Day <select name="day1"><option value="">--</option><?php foreach ($days as $d): ?><option value="<?= e($d) ?>"><?= e(ucfirst(strtolower($d))) ?></option><?php endforeach; ?></select></label>
      <label>Start <input type="time" name="start1"></label>
      <label>End <input type="time" name="end1"></label>
    </div>
    <h3>Meeting 2 (optional)</h3>
    <div class="grid3">
      <label>Day <select name="day2"><option value="">--</option><?php foreach ($days as $d): ?><option value="<?= e($d) ?>"><?= e(ucfirst(strtolower($d))) ?></option><?php endforeach; ?></select></label>
      <label>Start <input type="time" name="start2"></label>
      <label>End <input type="time" name="end2"></label>
    </div>
    <button type="submit">Add Section</button>
  </form>
</div>

<form method="get" class="filters">
  <input type="text" name="course" value="<?= e($course_filter) ?>" placeholder="Filter by course code">
  <button type="submit">Filter</button>
  <a href="admin_sections.php">Show all</a>
  <span class="muted"><?= count($sections) ?> section(s)</span>
</form>

<table>
  <tr><th>Course</th><th>Sec</th><th>Meetings</th><th>Room</th><th>Faculty</th><th>Seats</th><th>Semester</th><th></th></tr>
  <?php foreach ($sections as $s): ?>
    <?php
    $times = [];
    if ($s['meetings']) {
        foreach (explode(';;', $s['meetings']) as $m) {
            [$d, $a, $b] = explode('|', $m);
            $times[] = short_day($d) . ' ' . fmt_time($a) . '-' . fmt_time($b);
        }
    }
    $room = $s['building'] ? $s['building'] . '-' . $s['room_no'] : '-';
    ?>
    <tr>
      <td><a href="course.php?code=<?= urlencode($s['code']) ?>"><?= e($s['code']) ?></a></td>
      <td><?= e($s['section_no']) ?></td>
      <td><?= $times ? e(implode(', ', $times)) : 'No fixed time' ?></td>
      <td><?= e($room) ?></td>
      <td><?= e($s['faculty'] ?? 'TBA') ?></td>
      <td><?= e($s['seats_taken']) ?> / <?= e($s['seat_capacity']) ?></td>
      <td><?= e($s['semester']) ?></td>
      <td>
        <form method="post" action="admin_sections.php" class="inline" onsubmit="return confirm('Delete this section? Student registrations for it will also be deleted.')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="section_id" value="<?= e($s['section_id']) ?>">
          <input type="hidden" name="back_course" value="<?= e($course_filter) ?>">
          <button type="submit" class="danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$sections): ?>
    <tr><td colspan="8" class="muted">No section found.</td></tr>
  <?php endif; ?>
</table>
<?php include 'footer.php'; ?>
