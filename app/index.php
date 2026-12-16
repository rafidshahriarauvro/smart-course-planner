<?php
require 'config.php';
require 'functions.php';
if (current_user()) {
    header('Location: ' . (current_user()['role'] === 'admin' ? 'admin_courses.php' : 'dashboard.php'));
    exit;
}
$page_title = 'Login - Smart Course Planner';
include 'header.php';
?>
<div class="login-wrap">
  <section class="login-hero">
    <span class="eyebrow">BRACU Course Registration</span>
    <h1>Plan your semester<br>without the mistakes.</h1>
    <p class="lead">Search real BRACU sections, check prerequisites, avoid time clashes, and register only when you are allowed to.</p>
    <ul class="feature-list">
      <li><span class="check">&#10003;</span><span>Real Fall 2026 section data from BRACU Connect</span></li>
      <li><span class="check">&#10003;</span><span>Prerequisite check on the server, not in the browser</span></li>
      <li><span class="check">&#10003;</span><span>Clash detection for two-day sections</span></li>
      <li><span class="check">&#10003;</span><span>Safe seats with transactions and row locks</span></li>
    </ul>
  </section>

  <section class="card login-card">
    <h2>Sign in</h2>
    <p class="muted">Use your student or admin account.</p>
    <form method="post" action="login.php">
      <label>Email
        <input type="email" name="email" required autofocus autocomplete="username">
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button type="submit">Sign in</button>
    </form>
    <div class="demo-box">
      <p class="muted" style="margin:0 0 6px"><strong>Demo accounts</strong> &middot; password <code>password123</code></p>
      <table>
        <tr><td>Admin</td><td><code>admin@bracu.ac.bd</code></td></tr>
        <tr><td>Student (has CSE221)</td><td><code>rafid@bracu.ac.bd</code></td></tr>
        <tr><td>Student (no CSE221)</td><td><code>araby@bracu.ac.bd</code></td></tr>
      </table>
    </div>
  </section>
</div>
<?php include 'footer.php'; ?>
