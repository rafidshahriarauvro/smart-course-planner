<?php
// Admin: manage courses (list, add, edit, delete).
require 'config.php';
require 'functions.php';
require_admin();
$page_title = 'Manage Courses - Smart Course Planner';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $title = trim($_POST['title'] ?? '');
            $credits = (float)($_POST['credits'] ?? 0);
            $prereq_text = trim($_POST['prereq_text'] ?? '');
            if ($code === '' || $title === '') {
                throw new RuntimeException('Code and title are required.');
            }
            if ($credits < 0) {
                throw new RuntimeException('Credits cannot be negative.');
            }
            $st = $pdo->prepare('INSERT INTO course (code, title, credits, prereq_text) VALUES (?, ?, ?, ?)');
            $st->execute([$code, $title, $credits, $prereq_text === '' ? null : $prereq_text]);
            set_flash('ok', "Course $code added.");
        } elseif ($action === 'update') {
            $id = (int)($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $credits = (float)($_POST['credits'] ?? 0);
            $prereq_text = trim($_POST['prereq_text'] ?? '');
            if ($title === '' || $credits < 0) {
                throw new RuntimeException('Title is required and credits cannot be negative.');
            }
            $st = $pdo->prepare('UPDATE course SET title = ?, credits = ?, prereq_text = ? WHERE course_id = ?');
            $st->execute([$title, $credits, $prereq_text === '' ? null : $prereq_text, $id]);
            set_flash('ok', 'Course updated.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['course_id'] ?? 0);
            $st = $pdo->prepare('DELETE FROM course WHERE course_id = ?');
            $st->execute([$id]);
            set_flash('ok', 'Course deleted (its sections and prerequisite rows are deleted too).');
        }
    } catch (RuntimeException $e) {
        set_flash('error', $e->getMessage());
    } catch (PDOException $e) {
        set_flash('error', 'Database error: duplicate code or invalid data.');
    }
    header('Location: admin_courses.php');
    exit;
}

// Edit form data.
$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM course WHERE code = ?');
    $st->execute([$_GET['edit']]);
    $edit = $st->fetch();
}

// Search filter.
$q = trim($_GET['q'] ?? '');
$sql = 'SELECT c.*, COUNT(s.section_id) AS section_count
        FROM course c LEFT JOIN section s ON s.course_id = c.course_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE c.code LIKE ? OR c.title LIKE ?';
    $params = ["%$q%", "%$q%"];
}
$sql .= ' GROUP BY c.course_id ORDER BY c.code LIMIT 100';
$st = $pdo->prepare($sql);
$st->execute($params);
$courses = $st->fetchAll();

include 'header.php';
?>
<h1>Manage Courses</h1>

<div class="card">
  <h2><?= $edit ? 'Edit ' . e($edit['code']) : 'Add Course' ?></h2>
  <form method="post" action="admin_courses.php">
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="course_id" value="<?= e($edit['course_id']) ?>"><?php endif; ?>
    <label>Code
      <input type="text" name="code" value="<?= e($edit['code'] ?? '') ?>" <?= $edit ? 'readonly' : '' ?> required>
    </label>
    <label>Title
      <input type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required>
    </label>
    <label>Credits
      <input type="number" step="0.5" min="0" name="credits" value="<?= e($edit['credits'] ?? '3') ?>" required>
    </label>
    <label>Prerequisite text (for display)
      <input type="text" name="prereq_text" value="<?= e($edit['prereq_text'] ?? '') ?>" placeholder="Example: (CSE221)">
    </label>
    <button type="submit"><?= $edit ? 'Save Changes' : 'Add Course' ?></button>
    <?php if ($edit): ?><a href="admin_courses.php">Cancel</a><?php endif; ?>
  </form>
  <p class="muted">Hard prerequisite rules (the PREREQUISITE table) are seeded from connect.json.</p>
</div>

<form method="get" class="filters">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search code or title">
  <button type="submit">Search</button>
  <a href="admin_courses.php">Clear</a>
</form>

<table>
  <tr><th>Code</th><th>Title</th><th>Credits</th><th>Prerequisite text</th><th>Sections</th><th>Actions</th></tr>
  <?php foreach ($courses as $c): ?>
    <tr>
      <td><a href="course.php?code=<?= urlencode($c['code']) ?>"><?= e($c['code']) ?></a></td>
      <td><?= e($c['title']) ?></td>
      <td><?= e($c['credits']) ?></td>
      <td><?= e($c['prereq_text'] ?? '-') ?></td>
      <td><a href="admin_sections.php?course=<?= urlencode($c['code']) ?>"><?= e($c['section_count']) ?></a></td>
      <td>
        <a href="admin_courses.php?edit=<?= urlencode($c['code']) ?>">Edit</a>
        <form method="post" action="admin_courses.php" class="inline" onsubmit="return confirm('Delete <?= e($c['code']) ?> and all its sections?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="course_id" value="<?= e($c['course_id']) ?>">
          <button type="submit" class="danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php include 'footer.php'; ?>
