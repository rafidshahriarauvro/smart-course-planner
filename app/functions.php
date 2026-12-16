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

// Minutes from midnight for a "HH:MM:SS" time.
function tt_minutes($t) {
    $p = explode(':', (string)$t);
    return ((int)($p[0] ?? 0)) * 60 + ((int)($p[1] ?? 0));
}

// "13:00" -> "1 PM"
function tt_hour_label($minutes) {
    $h = intdiv($minutes, 60);
    $h12 = $h % 12;
    if ($h12 === 0) {
        $h12 = 12;
    }
    return $h12 . ' ' . ($h >= 12 ? 'PM' : 'AM');
}

// Weekly timetable grid like BRACU pre-registration.
// $slots: rows with day, start_time, end_time, code, section_no, room (optional).
function render_timetable(array $slots) {
    $short = [
        'SUNDAY' => 'SUN', 'MONDAY' => 'MON', 'TUESDAY' => 'TUE',
        'WEDNESDAY' => 'WED', 'THURSDAY' => 'THU', 'FRIDAY' => 'FRI', 'SATURDAY' => 'SAT',
    ];
    $base_days = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY'];

    $events = [];
    $min = PHP_INT_MAX;
    $max = 0;
    $present = [];
    foreach ($slots as $s) {
        $a = tt_minutes($s['start_time'] ?? '');
        $b = tt_minutes($s['end_time'] ?? '');
        if ($b <= $a || !isset($short[$s['day']])) {
            continue;
        }
        $s['_a'] = $a;
        $s['_b'] = $b;
        $events[] = $s;
        $present[$s['day']] = true;
        $min = min($min, $a);
        $max = max($max, $b);
    }
    if (!$events) {
        return '<p class="muted">No classes yet. Add a section to see your timetable.</p>';
    }

    // Pre-reg style: Sunday to Thursday. Add Friday/Saturday only when needed.
    $days = $base_days;
    foreach (['FRIDAY', 'SATURDAY'] as $d) {
        if (isset($present[$d])) {
            $days[] = $d;
        }
    }

    $start_hour = intdiv($min, 60);
    $end_hour = (int)ceil($max / 60);
    $min = $start_hour * 60;
    $max = $end_hour * 60;
    $ppm = 1.2; // pixels per minute
    $height = (int)round(($max - $min) * $ppm);

    $html = '<div class="tt-wrap"><div class="tt" style="--days:' . count($days) . '">';

    // Header row.
    $html .= '<div class="tt-row tt-head"><div class="tt-gutter">Time</div>';
    foreach ($days as $d) {
        $html .= '<div class="tt-dayname">' . e($short[$d]) . '</div>';
    }
    $html .= '</div>';

    // Body row.
    $html .= '<div class="tt-row tt-body" style="height:' . $height . 'px">';
    $html .= '<div class="tt-times">';
    for ($h = $start_hour; $h <= $end_hour; $h++) {
        $top = (int)round(($h * 60 - $min) * $ppm);
        $html .= '<span style="top:' . $top . 'px">' . e(tt_hour_label($h * 60)) . '</span>';
    }
    $html .= '</div>';

    foreach ($days as $d) {
        $html .= '<div class="tt-day">';
        foreach ($events as $ev) {
            if ($ev['day'] !== $d) {
                continue;
            }
            $top = (int)round(($ev['_a'] - $min) * $ppm) + 1;
            $h = max((int)round(($ev['_b'] - $ev['_a']) * $ppm) - 2, 24);
            $cls = 'c' . (crc32($ev['code']) % 6 + 1);
            $time = date('g:i', strtotime($ev['start_time'])) . '-' . date('g:i', strtotime($ev['end_time']));
            $meta = 'Sec ' . $ev['section_no'];
            if (!empty($ev['room'])) {
                $meta .= ' &middot; ' . e($ev['room']);
            }
            $html .= '<div class="tt-block ' . $cls . '" style="top:' . $top . 'px;height:' . $h . 'px">'
                   . '<strong>' . e($ev['code']) . '</strong>'
                   . '<span>' . $meta . '</span>'
                   . '<small>' . e($time) . '</small>'
                   . '</div>';
        }
        $html .= '</div>';
    }
    $html .= '</div></div></div>';
    return $html;
}
