<?php
// Shared demo header. Set $page_title and $active before including.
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
    <a class="brand" href="index.php">
      <span class="logo" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v14H4z"/><path d="M4 9h16M9 9v10"/></svg>
      </span>
      <span>Smart Course Planner<small>CSE370 Demo &middot; Section 07 &middot; Group 14</small></span>
    </a>
    <nav>
      <a class="<?= $active === 'home' ? 'active' : '' ?>" href="index.php">Home</a>
      <a class="<?= $active === 'search' ? 'active' : '' ?>" href="search.php">1. Search Courses <span class="owner">Araby</span></a>
      <a class="<?= $active === 'enroll' ? 'active' : '' ?>" href="enroll.php">2. Prerequisite Check <span class="owner">Auvro</span></a>
    </nav>
  </div>
</header>
<main>
