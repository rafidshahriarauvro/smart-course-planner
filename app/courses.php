<?php
require 'config.php';
require 'functions.php';
require_login();
$u = current_user();
$page_title = 'Find Courses - Smart Course Planner';

$q = trim($_GET['q'] ?? '');
$day = $_GET['day'] ?? '';
$days = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];

$sql = 'SELECT c.course_id, c.code, c.title, c.credits, c.prereq_text,
               COUNT(s.section_id) AS section_count,
               COALESCE(SUM(s.seat_capacity - s.seats_taken), 0) AS open_seats
        FROM course c
        JOIN section s ON s.course_id = c.course_id';
$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(c.code LIKE ? OR c.title LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($day === 'none') {
    // Sections with no fixed meeting time.
    $where[] = 'EXISTS (SELECT 1 FROM section s2 WHERE s2.course_id = c.course_id
                        AND NOT EXISTS (SELECT 1 FROM section_slot ss WHERE ss.section_id = s2.section_id))';
} elseif (in_array($day, $days, true)) {
    $where[] = 'EXISTS (SELECT 1 FROM section s2
                        JOIN section_slot ss ON ss.section_id = s2.section_id
                        JOIN time_slot t ON t.slot_id = ss.slot_id
                        WHERE s2.course_id = c.course_id AND t.day = ?)';
    $params[] = $day;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY c.course_id, c.code, c.title, c.credits, c.prereq_text ORDER BY c.code';

$st = $pdo->prepare($sql);
$st->execute($params);
$courses = $st->fetchAll();

include 'header.php';
?>
<h1>Find Courses</h1>
<form method="get" class="filters">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search code or title">
  <select name="day">
    <option value="">Any day</option>
    <?php foreach ($days as $d): ?>
      <option value="<?= e($d) ?>" <?= $day === $d ? 'selected' : '' ?>><?= e(ucfirst(strtolower($d))) ?></option>
    <?php endforeach; ?>
    <option value="none" <?= $day === 'none' ? 'selected' : '' ?>>No fixed time</option>
  </select>
  <button type="submit">Search</button>
  <a href="courses.php">Clear</a>
</form>

<p class="muted"><?= count($courses) ?> course(s) found</p>

<table>
  <tr><th>Code</th><th>Title</th><th>Credits</th><th>Prerequisite</th><th>Sections</th><th>Open Seats</th></tr>
  <?php foreach ($courses as $c): ?>
    <tr>
      <td><a href="course.php?code=<?= urlencode($c['code']) ?>"><?= e($c['code']) ?></a></td>
      <td><?= e($c['title']) ?></td>
      <td><?= e($c['credits']) ?></td>
      <td><?= $c['prereq_text'] ? e($c['prereq_text']) : '-' ?></td>
      <td><?= e($c['section_count']) ?></td>
      <td><?= e($c['open_seats']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$courses): ?>
    <tr><td colspan="6" class="muted">No course matches your search.</td></tr>
  <?php endif; ?>
</table>
<?php include 'footer.php'; ?>
