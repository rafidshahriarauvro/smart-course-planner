<?php
require 'config.php';
require 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$st = $pdo->prepare('SELECT user_id, name, email, password_hash, role, program FROM users WHERE email = ?');
$st->execute([$email]);
$user = $st->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    set_flash('error', 'Wrong email or password.');
    header('Location: index.php');
    exit;
}

// Do not keep the hash in the session.
unset($user['password_hash']);
$_SESSION['user'] = $user;

if ($user['role'] === 'admin') {
    header('Location: admin_courses.php');
} else {
    header('Location: dashboard.php');
}
exit;
