<?php
// Shared header for the two optional demo pages. Set $page_title and $active before including.
$active = $active ?? '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Smart Course Planner Demo') ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="../smart_course_planner/index.php">
      <span class="logo">SCP</span>
      <span>Smart Course Planner<small>CSE370 Demo &middot; Section 07 &middot; Group 14</small></span>
    </a>
    <nav>
      <a class="<?= $active === 'search' ? 'active' : '' ?>" href="search.php">Feature: Search (Araby)</a>
      <a class="<?= $active === 'enroll' ? 'active' : '' ?>" href="enroll.php">Feature: Prerequisite + Timetable (Auvro)</a>
      <a href="../smart_course_planner/index.php">Main App</a>
    </nav>
  </div>
</header>
<main>
