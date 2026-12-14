<?php
require_once __DIR__ . '/helpers.php';

$attempt_id = (int)($_GET['attempt_id'] ?? 0);
if ($attempt_id <= 0) {
    redirect('student_dashboard.php');
}

redirect('result.php?attempt_id=' . $attempt_id);
