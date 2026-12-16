<?php
// Shared top of every page. Set $page_title before including.
$u = current_user();
$flash = get_flash();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Smart Course Planner') ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $u && $u['role'] === 'admin' ? 'admin_courses.php' : 'dashboard.php' ?>">
      <span class="logo" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v14H4z"/><path d="M4 9h16M9 9v10"/></svg>
      </span>
      <span>Smart Course Planner<small>CSE370 &middot; Section 07 &middot; Group 14</small></span>
    </a>
    <?php if ($u): ?>
    <nav>
      <?php if ($u['role'] === 'admin'): ?>
        <a href="admin_courses.php">Courses</a>
        <a href="admin_sections.php">Sections</a>
      <?php else: ?>
        <a href="dashboard.php">My Routine</a>
        <a href="courses.php">Find Courses</a>
      <?php endif; ?>
      <span class="who"><?= e($u['name']) ?> &middot; <?= e($u['role']) ?></span>
      <a class="logout" href="logout.php">Logout</a>
    </nav>
    <?php endif; ?>
  </div>
</header>
<main>
<?php if ($flash): ?>
  <div class="flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
