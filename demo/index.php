<?php
// Demo landing page: two features, one per member.
require 'config.php';
$page_title = 'Smart Course Planner - Demo';
$active = 'home';
include 'header.php';
?>
<section class="hero">
  <span class="eyebrow">CSE370 &middot; Section 07 &middot; Group 14</span>
  <h1>Smart Course Planner &mdash; class demo</h1>
  <p class="lead">A small demo of two features from our project. Both pages read the real
     BRACU Connect data in our MySQL database (<code>smart_course_planner</code>).</p>

  <div class="hero-grid">
    <div class="card feature-card">
      <div>
        <span class="eyebrow">Feature 3 &middot; Araby</span>
        <h2>Search &amp; Filter Courses</h2>
        <p>Find a course by code or title, or filter by class day. The server builds a SQL query
           with JOIN, LIKE, EXISTS and GROUP BY.</p>
      </div>
      <div class="go"><a class="btn" href="search.php">Open Search Demo &rarr;</a></div>
    </div>
    <div class="card feature-card violet">
      <div>
        <span class="eyebrow alt">Feature 4 &middot; Auvro</span>
        <h2>Prerequisite Check</h2>
        <p>Try to add CSE370. Rafid has passed CSE221, so he is allowed. Araby has not, so the
           server blocks him using the PREREQUISITE and GRADE tables.</p>
      </div>
      <div class="go"><a class="btn" href="enroll.php">Open Prerequisite Demo &rarr;</a></div>
    </div>
  </div>
</section>

<div class="grid-2">
  <div class="card">
    <h2>How to run this demo</h2>
    <ol class="steps">
      <li>Start <strong>MySQL</strong> and <strong>Apache</strong> in XAMPP.</li>
      <li>Database <code>smart_course_planner</code> must be imported
          (<code>database/schema.sql</code>, then <code>database/seed.sql</code>).</li>
      <li>Open this folder at <code>http://localhost/demo/</code>, or run
          <code>php -S 127.0.0.1:8000 -t demo</code> from the project folder.</li>
      <li>To reset demo data, import <code>database/seed.sql</code> again in phpMyAdmin.</li>
    </ol>
    <p class="muted">One-click option: double-click <code>run.bat</code> in the project folder.</p>
  </div>
  <div class="card">
    <h2>What is in the demo data</h2>
    <table>
      <tr><th>Item</th><th>Value</th></tr>
      <tr><td>Course shown for prerequisite</td><td><span class="code-pill">CSE370</span> DATABASE SYSTEMS</td></tr>
      <tr><td>Prerequisite</td><td><span class="code-pill">CSE221</span> (from PREREQUISITE table)</td></tr>
      <tr><td>Rafid</td><td><span class="tag ok">CSE221 = A</span> allowed</td></tr>
      <tr><td>Araby</td><td><span class="tag bad">No CSE221</span> blocked</td></tr>
      <tr><td>Sections in database</td><td>2060 sections, 531 courses</td></tr>
    </table>
    <p class="muted">Full app (login, routine, clash check, add/drop, admin CRUD):
      <a href="../smart_course_planner/index.php">open the full app</a>.</p>
  </div>
</div>
<?php include 'footer.php'; ?>
