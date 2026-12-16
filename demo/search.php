<?php
// DEMO FEATURE (Araby): search and filter courses.
require 'config.php';

$q = trim($_GET['q'] ?? '');
$day = $_GET['day'] ?? '';
$days = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];

$sql = 'SELECT c.code, c.title, c.credits, c.prereq_text,
               COUNT(s.section_id) AS sections,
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
if (in_array($day, $days, true)) {
    $where[] = 'EXISTS (SELECT 1 FROM section s2
                        JOIN section_slot ss ON ss.section_id = s2.section_id
                        JOIN time_slot t ON t.slot_id = ss.slot_id
                        WHERE s2.course_id = c.course_id AND t.day = ?)';
    $params[] = $day;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY c.course_id, c.code, c.title, c.credits, c.prereq_text ORDER BY c.code LIMIT 50';

$st = $pdo->prepare($sql);
$st->execute($params);
$courses = $st->fetchAll();

$page_title = 'Search Courses - Smart Course Planner Demo';
$active = 'search';
include 'header.php';
?>
<section class="hero">
  <span class="eyebrow">Feature 1 &middot; Araby</span>
  <h1>Search &amp; Filter Courses</h1>
  <p class="lead">Type a course code or title, or pick a day. The server builds a SQL query with
     prepared statements, JOIN, LIKE, EXISTS and GROUP BY.</p>
</section>

<div class="card">
  <form method="get" action="search.php" class="filters">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Example: CSE370 or database">
    <select name="day">
      <option value="">Any day</option>
      <?php foreach ($days as $d): ?>
        <option value="<?= e($d) ?>" <?= $day === $d ? 'selected' : '' ?>><?= e(ucfirst(strtolower($d))) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
    <a href="search.php">Clear</a>
  </form>
  <p class="muted" style="margin:0"><?= count($courses) ?> course(s) shown (limit 50)</p>
</div>

<table>
  <thead>
    <tr><th>Code</th><th>Title</th><th>Credits</th><th>Prerequisite</th><th>Sections</th><th>Open Seats</th></tr>
  </thead>
  <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td><span class="code-pill"><?= e($c['code']) ?></span></td>
        <td><?= e($c['title']) ?></td>
        <td><?= e($c['credits']) ?></td>
        <td><?= e($c['prereq_text'] ?? '-') ?></td>
        <td><?= e($c['sections']) ?></td>
        <td>
          <?php if ($c['open_seats'] > 0): ?>
            <span class="tag ok"><?= e($c['open_seats']) ?> open</span>
          <?php else: ?>
            <span class="tag bad">Full</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?>
      <tr><td colspan="6" class="muted">No course found. Try CSE370 or clear the filter.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
<?php include 'footer.php'; ?>
