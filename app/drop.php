<?php
// Drop a section for the logged-in student.
require 'config.php';
require 'functions.php';
require_login();
$u = current_user();
if ($u['role'] !== 'student' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$section_id = (int)($_POST['section_id'] ?? 0);
$uid = $u['user_id'];

try {
    $pdo->beginTransaction();

    // Lock the section row before changing seats_taken.
    $st = $pdo->prepare('SELECT section_id FROM section WHERE section_id = ? FOR UPDATE');
    $st->execute([$section_id]);
    if (!$st->fetch()) {
        throw new RuntimeException('Section not found.');
    }

    $st = $pdo->prepare('DELETE FROM registration WHERE user_id = ? AND section_id = ?');
    $st->execute([$uid, $section_id]);
    if ($st->rowCount() === 0) {
        throw new RuntimeException('You were not registered in this section.');
    }

    $st = $pdo->prepare('UPDATE section SET seats_taken = seats_taken - 1 WHERE section_id = ? AND seats_taken > 0');
    $st->execute([$section_id]);

    $pdo->commit();
    set_flash('ok', 'Section dropped.');
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e->getMessage());
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Database error. Try again.');
}

header('Location: dashboard.php');
exit;
