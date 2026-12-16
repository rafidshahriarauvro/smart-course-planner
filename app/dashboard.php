<?php
require 'config.php';
require 'functions.php';
require_login();
$u = current_user();
if ($u['role'] === 'admin') {
    header('Location: admin_courses.php');
    exit;
}

$uid = $u['user_id'];
$page_title = 'My Routine - Smart Course Planner';

// Registered sections.
$st = $pdo->prepare(
    'SELECT r.reg_id, s.section_id, s.section_no, c.code, c.title, c.credits,
            f.initial AS faculty
     FROM registration r
     JOIN section s ON s.section_id = r.section_id
     JOIN course c ON c.course_id = s.course_id
     LEFT JOIN faculty f ON f.faculty_id = s.faculty_id
     WHERE r.user_id = ?
     ORDER BY c.code'
);
$st->execute([$uid]);
$regs = $st->fetchAll();

// Meeting slots of registered sections (for the timetable and the list).
$st = $pdo->prepare(
    'SELECT ss.section_id, t.day, t.start_time, t.end_time,
            c.code, s.section_no, rm.building, rm.room_no
     FROM registration r
     JOIN section s ON s.section_id = r.section_id
     JOIN course c ON c.course_id = s.course_id
     JOIN section_slot ss ON ss.section_id = r.section_id
     JOIN time_slot t ON t.slot_id = ss.slot_id
     LEFT JOIN room rm ON rm.room_id = s.room_id
     WHERE r.user_id = ?
     ORDER BY FIELD(t.day, "SUNDAY","MONDAY","TUESDAY","WEDNESDAY","THURSDAY","FRIDAY","SATURDAY"), t.start_time'
);
$st->execute([$uid]);
$my_slots = $st->fetchAll();

$tt_slots = [];
foreach ($my_slots as $s) {
    $tt_slots[] = [
        'day' => $s['day'],
        'start_time' => $s['start_time'],
        'end_time' => $s['end_time'],
        'code' => $s['code'],
        'section_no' => $s['section_no'],
        'room' => $s['building'] ? $s['building'] . '-' . $s['room_no'] : '',
    ];
}

// Sections without a fixed meeting time (project, thesis, etc.).
$slot_ids = array_unique(array_column($my_slots, 'section_id'));
$no_time = [];
foreach ($regs as $r) {
    if (!in_array($r['section_id'], $slot_ids)) {
        $no_time[] = $r['code'] . ' sec ' . $r['section_no'];
    }
}

// Completed courses and credits.
$st = $pdo->prepare(
    'SELECT c.code, c.title, c.credits, g.grade, g.semester
     FROM grade g JOIN course c ON c.course_id = g.course_id
     WHERE g.user_id = ? ORDER BY c.code'
);
$st->execute([$uid]);
$grades = $st->fetchAll();
$credits = completed_credits($pdo, $uid);

include 'header.php';
?>
<h1>My Routine</h1>

<div class="cards">
  <div class="card">
    <p class="stat-label">Completed Credits</p>
    <p class="big"><?= e($credits) ?></p>
    <p class="muted">SUM of credits of passed courses (grade not F)</p>
  </div>
  <div class="card">
    <p class="stat-label">Registered Sections</p>
    <p class="big"><?= count($regs) ?></p>
    <p class="muted">Current semester sections</p>
  </div>
</div>

<h2>Weekly Timetable</h2>
<?= render_timetable($tt_slots) ?>
<?php if ($no_time): ?>
  <p class="muted">No fixed time: <?= e(implode(', ', $no_time)) ?></p>
<?php endif; ?>

<h2>Registered Sections</h2>
<?php if (!$regs): ?>
  <p class="muted">You have not registered any section yet. Go to <a href="courses.php">Find Courses</a>.</p>
<?php else: ?>
  <table>
    <tr><th>Course</th><th>Section</th><th>Day</th><th>Time</th><th>Room</th><th>Faculty</th><th></th></tr>
    <?php foreach ($regs as $r): ?>
      <?php
      $rows = array_filter($my_slots, fn($s) => $s['section_id'] == $r['section_id']);
      $lines = [];
      foreach ($rows as $s) {
          $lines[] = short_day($s['day']) . ' ' . fmt_time($s['start_time']) . '-' . fmt_time($s['end_time']);
      }
      $room = '-';
      foreach ($rows as $s) {
          if ($s['building']) {
              $room = $s['building'] . '-' . $s['room_no'];
              break;
          }
      }
      ?>
      <tr>
        <td><a href="course.php?code=<?= urlencode($r['code']) ?>"><?= e($r['code']) ?></a> <?= e($r['title']) ?></td>
        <td><?= e($r['section_no']) ?></td>
        <td><?= $lines ? e(implode(', ', array_map(fn($l) => explode(' ', $l)[0], $lines))) : 'No fixed time' ?></td>
        <td><?= $lines ? e(implode(', ', array_map(fn($l) => explode(' ', $l, 2)[1], $lines))) : '-' ?></td>
        <td><?= e($room) ?></td>
        <td><?= e($r['faculty'] ?? 'TBA') ?></td>
        <td>
          <form method="post" action="drop.php" class="inline" onsubmit="return confirm('Drop this section?')">
            <input type="hidden" name="section_id" value="<?= e($r['section_id']) ?>">
            <button type="submit" class="danger">Drop</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<h2>Completed Courses</h2>
<?php if (!$grades): ?>
  <p class="muted">No completed courses.</p>
<?php else: ?>
  <table>
    <tr><th>Code</th><th>Title</th><th>Credits</th><th>Grade</th><th>Semester</th></tr>
    <?php foreach ($grades as $g): ?>
      <tr><td><?= e($g['code']) ?></td><td><?= e($g['title']) ?></td><td><?= e($g['credits']) ?></td><td><?= e($g['grade']) ?></td><td><?= e($g['semester']) ?></td></tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
<?php include 'footer.php'; ?>
