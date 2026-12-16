<?php
// Small helper functions used by all pages.

// Escape text before printing HTML.
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// The logged-in user row, or null.
function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (!current_user()) {
        header('Location: index.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (current_user()['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

// One-time message after a redirect.
function set_flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// "9:30 AM" style time for display.
function fmt_time($t) {
    $ts = strtotime($t);
    return $ts ? date('g:i A', $ts) : $t;
}

// "MONDAY" -> "MON"
function short_day($d) {
    return substr($d, 0, 3);
}

// Completed credits for a student: SUM of course credits of passed grades.
function completed_credits($pdo, $user_id) {
    $sql = "SELECT COALESCE(SUM(c.credits), 0) AS total
            FROM grade g
            JOIN course c ON c.course_id = g.course_id
            WHERE g.user_id = ? AND g.grade <> 'F'";
    $st = $pdo->prepare($sql);
    $st->execute([$user_id]);
    return $st->fetch()['total'];
}

// All passed course ids of a student.
function passed_course_ids($pdo, $user_id) {
    $st = $pdo->prepare("SELECT course_id FROM grade WHERE user_id = ? AND grade <> 'F'");
    $st->execute([$user_id]);
    return array_column($st->fetchAll(), 'course_id');
}
