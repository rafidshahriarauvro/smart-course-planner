<?php
// DEMO FEATURE (Auvro): prerequisite check before adding a section.
require 'config.php';

$msg = null;
$type = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $section_id = (int)($_POST['section_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        // Lock the section row (same idea as the full app).
        $st = $pdo->prepare(
            'SELECT s.section_id, s.section_no, s.course_id, s.seats_taken, s.seat_capacity, c.code
             FROM section s JOIN course c ON c.course_id = s.course_id
             WHERE s.section_id = ? FOR UPDATE'
        );
        $st->execute([$section_id]);
        $sec = $st->fetch();
        if (!$sec) {
            throw new RuntimeException('Section not found.');
        }

        // Find prerequisites of this course that the student has NOT passed.
        $st = $pdo->prepare(
            "SELECT pc.code FROM prerequisite p
             JOIN course pc ON pc.course_id = p.prereq_course_id
             WHERE p.course_id = ?
               AND NOT EXISTS (
                   SELECT 1 FROM grade g
                   WHERE g.user_id = ? AND g.course_id = p.prereq_course_id AND g.grade <> 'F'
               )"
        );
        $st->execute([$sec['course_id'], $student_id]);
        $missing = array_column($st->fetchAll(), 'code');

        if ($missing) {
            throw new RuntimeException(
                'BLOCKED. ' . $sec['code'] . ' needs ' . implode(', ', $missing) . '. This student has not passed it.'
            );
        }

        // Seat check.
        if ($sec['seats_taken'] >= $sec['seat_capacity']) {
            throw new RuntimeException('BLOCKED. Section is full.');
        }

        // Already registered?
        $st = $pdo->prepare('SELECT 1 FROM registration WHERE user_id = ? AND section_id = ?');
        $st->execute([$student_id, $section_id]);
        if ($st->fetch()) {
            throw new RuntimeException('BLOCKED. Already registered in this section.');
        }

        // Prerequisite OK: save the registration and update seats.
        $st = $pdo->prepare('INSERT INTO registration (user_id, section_id) VALUES (?, ?)');
        $st->execute([$student_id, $section_id]);
        $st = $pdo->prepare('UPDATE section SET seats_taken = seats_taken + 1 WHERE section_id = ?');
        $st->execute([$section_id]);

        $pdo->commit();
        $msg = 'ALLOWED. ' . $sec['code'] . ' section ' . $sec['section_no'] . ' added. Prerequisite checked.';
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $type = 'error';
        $msg = $e->getMessage();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $type = 'error';
        $msg = 'Database error.';
    }
}

$students = $pdo->query("SELECT user_id, name, email FROM users WHERE role = 'student' ORDER BY user_id")->fetchAll();

// CSE370 sections for the demo dropdown (with times).
$sections = $pdo->query(
    "SELECT s.section_id, s.section_no, s.seat_capacity, s.seats_taken,
            GROUP_CONCAT(CONCAT(t.day, ' ', t.start_time, '-', t.end_time) SEPARATOR ' | ') AS meetings
     FROM section s JOIN course c ON c.course_id = s.course_id
     LEFT JOIN section_slot ss ON ss.section_id = s.section_id
     LEFT JOIN time_slot t ON t.slot_id = ss.slot_id
     WHERE c.code = 'CSE370'
     GROUP BY s.section_id, s.section_no, s.seat_capacity, s.seats_taken
     ORDER BY s.section_no"
)->fetchAll();

// What CSE370 requires.
$prereqs = $pdo->query(
    "SELECT pc.code FROM prerequisite p
     JOIN course cc ON cc.course_id = p.course_id
     JOIN course pc ON pc.course_id = p.prereq_course_id
     WHERE cc.code = 'CSE370'"
)->fetchAll();

// Who has passed CSE221.
$grades = $pdo->query(
    "SELECT u.name, c.code, g.grade
     FROM grade g
     JOIN users u ON u.user_id = g.user_id
     JOIN course c ON c.course_id = g.course_id
     WHERE c.code = 'CSE221'
     ORDER BY u.user_id"
)->fetchAll();

$page_title = 'Prerequisite Check - Smart Course Planner Demo';
$active = 'enroll';
include 'header.php';
?>
<section class="hero">
  <span class="eyebrow alt">Feature 2 &middot; Auvro</span>
  <h1>Prerequisite Check</h1>
  <p class="lead">CSE370 requires <strong><?= e(implode(', ', array_column($prereqs, 'code'))) ?></strong>.
     The server checks the PREREQUISITE table and the student's GRADE table. No passing grade means blocked.</p>
</section>

<?php if ($msg): ?><div class="flash <?= e($type) ?>"><?= e($msg) ?></div><?php endif; ?>

<div class="grid-2">
  <div class="card">
    <h2>Who has passed CSE221?</h2>
    <table>
      <tr><th>Student</th><th>CSE221 Grade</th><th>Can add CSE370?</th></tr>
      <?php foreach ($students as $s): ?>
        <?php $g = null; foreach ($grades as $row) { if ($row['name'] === $s['name']) { $g = $row['grade']; } } ?>
        <tr>
          <td><?= e($s['name']) ?></td>
          <td><?= $g ? '<span class="tag ok">' . e($g) . '</span>' : '<span class="tag bad">Not completed</span>' ?></td>
          <td><?= $g ? '<span class="tag ok">Allowed</span>' : '<span class="tag bad">Blocked</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p class="muted" style="margin-top:10px">The check is on the server. The page only shows the result.</p>
  </div>

  <div class="card">
    <h2>Try to add a CSE370 section</h2>
    <form method="post" action="enroll.php" class="enroll-form">
      <div>
        <label for="student_id">Student</label>
        <select name="student_id" id="student_id">
          <?php foreach ($students as $s): ?>
            <option value="<?= e($s['user_id']) ?>"><?= e($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="section_id">Section</label>
        <select name="section_id" id="section_id">
          <?php foreach ($sections as $s): ?>
            <option value="<?= e($s['section_id']) ?>">
              Sec <?= e($s['section_no']) ?> &middot; <?= e($s['meetings'] ?? 'No fixed time') ?> &middot; seats <?= e($s['seats_taken']) ?>/<?= e($s['seat_capacity']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit">Add Section</button>
    </form>
    <ol class="steps">
      <li>Choose <strong>Araby</strong> and click Add: blocked, no CSE221.</li>
      <li>Choose <strong>Rafid</strong> and click Add: allowed, registration row is saved.</li>
      <li>Click Add again as Rafid: blocked, already registered.</li>
    </ol>
    <p class="muted">Re-import <code>database/seed.sql</code> to reset demo data.</p>
  </div>
</div>

<div class="card">
  <h2>The check inside the code</h2>
  <div class="sql">SELECT pc.code FROM prerequisite p
JOIN course pc ON pc.course_id = p.prereq_course_id
WHERE p.course_id = ?
  AND NOT EXISTS (
    SELECT 1 FROM grade g
    WHERE g.user_id = ? AND g.course_id = p.prereq_course_id AND g.grade &lt;&gt; 'F'
  );</div>
  <p class="muted" style="margin-top:10px">Empty result = all prerequisites passed.
     Then: lock section row (<code>FOR UPDATE</code>), insert registration, add 1 to seats_taken, commit.</p>
</div>
<?php include 'footer.php'; ?>
