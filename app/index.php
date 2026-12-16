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
<h1>Login</h1>
<div class="card narrow">
  <form method="post" action="login.php">
    <label>Email
      <input type="email" name="email" required autofocus>
    </label>
    <label>Password
      <input type="password" name="password" required>
    </label>
    <button type="submit">Login</button>
  </form>
  <p class="muted">Demo accounts (password: <code>password123</code>)</p>
  <ul class="muted">
    <li>Admin: admin@bracu.ac.bd</li>
    <li>Student (has CSE221 passed): rafid@bracu.ac.bd</li>
    <li>Student (CSE221 not passed): araby@bracu.ac.bd</li>
  </ul>
</div>
<?php include 'footer.php'; ?>
