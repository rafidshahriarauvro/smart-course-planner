<?php
// Add a section for the logged-in student.
// All rules are checked on the server inside one transaction.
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

// Find the course code first, so we can go back to the course page on error.
$st = $pdo->prepare('SELECT c.code FROM section s JOIN course c ON c.course_id = s.course_id WHERE s.section_id = ?');
$st->execute([$section_id]);
$code = $st->fetch()['code'] ?? '';
$back = 'course.php?code=' . urlencode($code);

try {
    $pdo->beginTransaction();

    // 1. Lock the section row. Nobody else can change seats while we work.
    $st = $pdo->prepare(
        'SELECT s.section_id, s.section_no, s.course_id, s.seat_capacity, s.seats_taken, c.code
         FROM section s JOIN course c ON c.course_id = s.course_id
         WHERE s.section_id = ? FOR UPDATE'
    );
    $st->execute([$section_id]);
    $sec = $st->fetch();
    if (!$sec) {
        throw new RuntimeException('Section not found.');
    }

    // 2. Already registered in this section?
    $st = $pdo->prepare('SELECT 1 FROM registration WHERE user_id = ? AND section_id = ?');
    $st->execute([$uid, $section_id]);
    if ($st->fetch()) {
        throw new RuntimeException('You are already registered in this section.');
    }

    // 3. Already registered in another section of the same course?
    $st = $pdo->prepare(
        'SELECT 1 FROM registration r JOIN section s ON s.section_id = r.section_id
         WHERE r.user_id = ? AND s.course_id = ?'
    );
    $st->execute([$uid, $sec['course_id']]);
    if ($st->fetch()) {
        throw new RuntimeException('You are already registered in ' . $sec['code'] . '. Only one section per course is allowed. Drop it first.');
    }

    // 4. Seat check.
    if ($sec['seats_taken'] >= $sec['seat_capacity']) {
        throw new RuntimeException('Section is full. No seats left.');
    }

    // 5. Prerequisite check: every row in prerequisite must be passed (grade not F).
    $st = $pdo->prepare(
        "SELECT c.code FROM prerequisite p
         JOIN course c ON c.course_id = p.prereq_course_id
         WHERE p.course_id = ?
           AND NOT EXISTS (
               SELECT 1 FROM grade g
               WHERE g.user_id = ? AND g.course_id = p.prereq_course_id AND g.grade <> 'F'
           )"
    );
    $st->execute([$sec['course_id'], $uid]);
    $missing = array_column($st->fetchAll(), 'code');
    if ($missing) {
        throw new RuntimeException($sec['code'] . ' needs prerequisite: ' . implode(', ', $missing) . '. Not completed.');
    }

    // 6. Clash check: same day and overlapping time with a registered section.
    // Two times overlap when new_start < old_end AND old_start < new_end.
    $st = $pdo->prepare(
        'SELECT c2.code, c2.title, t2.day, t2.start_time, t2.end_time
         FROM section_slot ns
         JOIN time_slot nt ON nt.slot_id = ns.slot_id
         JOIN section_slot os ON os.section_id <> ns.section_id
         JOIN registration r ON r.section_id = os.section_id AND r.user_id = ?
         JOIN time_slot t2 ON t2.slot_id = os.slot_id
         JOIN section s2 ON s2.section_id = os.section_id
         JOIN course c2 ON c2.course_id = s2.course_id
         WHERE ns.section_id = ?
           AND t2.day = nt.day
           AND nt.start_time < t2.end_time
           AND t2.start_time < nt.end_time
         LIMIT 1'
    );
    $st->execute([$uid, $section_id]);
    $clash = $st->fetch();
    if ($clash) {
        throw new RuntimeException(
            'Time clash with ' . $clash['code'] . ' (' . $clash['title'] . ') on ' .
            short_day($clash['day']) . ' ' . fmt_time($clash['start_time']) . '-' . fmt_time($clash['end_time']) . '.'
        );
    }

    // 7. Insert registration and increase seats_taken.
    $st = $pdo->prepare('INSERT INTO registration (user_id, section_id) VALUES (?, ?)');
    $st->execute([$uid, $section_id]);

    $st = $pdo->prepare('UPDATE section SET seats_taken = seats_taken + 1 WHERE section_id = ?');
    $st->execute([$section_id]);

    $pdo->commit();
    set_flash('ok', 'Added ' . $sec['code'] . ' section ' . $sec['section_no'] . '.');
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

header('Location: ' . $back);
exit;
