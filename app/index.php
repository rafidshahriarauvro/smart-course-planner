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
<div class="login-page">
  <div class="login-head">
    <h1>Smart Course Planner</h1>
    <p class="muted">BRAC University course registration &middot; CSE370</p>
  </div>

  <div class="card">
    <h2>Sign in</h2>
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
      <p class="muted" style="margin:0"><strong>Demo accounts</strong> &middot; password <code>password123</code></p>
      <table>
        <tr><td>Admin</td><td><code>admin@bracu.ac.bd</code></td></tr>
        <tr><td>Student (has CSE221)</td><td><code>rafid@bracu.ac.bd</code></td></tr>
        <tr><td>Student (no CSE221)</td><td><code>araby@bracu.ac.bd</code></td></tr>
      </table>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
