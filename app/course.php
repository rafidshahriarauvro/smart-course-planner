<?php
require 'config.php';
require 'functions.php';
require_login();
$u = current_user();

$code = $_GET['code'] ?? '';
$st = $pdo->prepare('SELECT * FROM course WHERE code = ?');
$st->execute([$code]);
$course = $st->fetch();
if (!$course) {
    set_flash('error', 'Course not found.');
    header('Location: courses.php');
    exit;
}
$page_title = $course['code'] . ' - Smart Course Planner';

// Prerequisite rows (hard AND rules).
$st = $pdo->prepare(
    'SELECT p.prereq_course_id, c.code, c.title
     FROM prerequisite p JOIN course c ON c.course_id = p.prereq_course_id
     WHERE p.course_id = ? ORDER BY c.code'
);
$st->execute([$course['course_id']]);
$prereqs = $st->fetchAll();
$passed = passed_course_ids($pdo, $u['user_id']);
$has_or_text = $course['prereq_text'] && stripos($course['prereq_text'], ' OR ') !== false;

// Sections of this course with their meeting slots.
$st = $pdo->prepare(
    "SELECT s.section_id, s.section_no, s.seat_capacity, s.seats_taken, s.semester,
            f.initial AS faculty, rm.building, rm.room_no,
            GROUP_CONCAT(DISTINCT CONCAT(t.day, '|', t.start_time, '|', t.end_time)
                         ORDER BY FIELD(t.day,'SUNDAY','MONDAY','TUESDAY','WEDNESDAY','THURSDAY','FRIDAY','SATURDAY'), t.start_time
                         SEPARATOR ';;') AS meetings
     FROM section s
     LEFT JOIN faculty f ON f.faculty_id = s.faculty_id
     LEFT JOIN room rm ON rm.room_id = s.room_id
     LEFT JOIN section_slot ss ON ss.section_id = s.section_id
     LEFT JOIN time_slot t ON t.slot_id = ss.slot_id
     WHERE s.course_id = ?
     GROUP BY s.section_id, s.section_no, s.seat_capacity, s.seats_taken, s.semester, f.initial, rm.building, rm.room_no
     ORDER BY s.section_no"
);
$st->execute([$course['course_id']]);
$sections = $st->fetchAll();

// Sections this student already has.
$st = $pdo->prepare(
    'SELECT r.section_id FROM registration r
     JOIN section s ON s.section_id = r.section_id
     WHERE r.user_id = ? AND s.course_id = ?'
);
$st->execute([$u['user_id'], $course['course_id']]);
$my_regs = array_column($st->fetchAll(), 'section_id');

include 'header.php';
?>
<h1><?= e($course['code']) ?> &middot; <?= e($course['title']) ?></h1>
<p class="muted"><?= e($course['credits']) ?> credits &middot; Semester <?= e($sections[0]['semester'] ?? '-') ?></p>

<div class="card">
  <h2>Prerequisites</h2>
  <?php if ($prereqs): ?>
    <ul>
      <?php foreach ($prereqs as $p): ?>
        <?php $ok = in_array($p['prereq_course_id'], $passed); ?>
        <li><?= e($p['code']) ?> <?= e($p['title']) ?>
          <span class="tag <?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'Passed' : 'Not passed' ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if ($has_or_text): ?>
    <p class="muted">Rule from BRACU Connect: <strong><?= e($course['prereq_text']) ?></strong>
      <?php if (!$prereqs): ?>(OR rule: shown for information only, not enforced by this system)<?php endif; ?>
    </p>
  <?php endif; ?>
  <?php if (!$prereqs && !$course['prereq_text']): ?>
    <p>No prerequisite.</p>
  <?php endif; ?>
</div>

<h2>Sections</h2>
<table>
  <tr><th>Section</th><th>Meetings</th><th>Room</th><th>Faculty</th><th>Seats</th><th></th></tr>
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
    $open = $s['seat_capacity'] - $s['seats_taken'];
    ?>
    <tr>
      <td><?= e($s['section_no']) ?></td>
      <td><?= $times ? e(implode(', ', $times)) : 'No fixed time' ?></td>
      <td><?= e($room) ?></td>
      <td><?= e($s['faculty'] ?? 'TBA') ?></td>
      <td><?= e($s['seats_taken']) ?> / <?= e($s['seat_capacity']) ?> (<?= e($open) ?> open)</td>
      <td>
        <?php if ($u['role'] === 'student'): ?>
          <?php if (in_array($s['section_id'], $my_regs)): ?>
            <span class="tag ok">Registered</span>
          <?php elseif ($open <= 0): ?>
            <span class="tag bad">Full</span>
          <?php else: ?>
            <form method="post" action="register.php" class="inline">
              <input type="hidden" name="section_id" value="<?= e($s['section_id']) ?>">
              <button type="submit">Add</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <a href="admin_sections.php?course=<?= urlencode($course['code']) ?>">Manage</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$sections): ?>
    <tr><td colspan="6" class="muted">No sections for this course.</td></tr>
  <?php endif; ?>
</table>
<?php include 'footer.php'; ?>
