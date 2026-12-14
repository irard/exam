<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

require_role('teacher');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('teacher_dashboard.php');
}

$file = $_FILES['file'] ?? [];
if (!is_valid_csv_upload($file)) {
    $_SESSION['teacher_msg'] = '❌ Upload a valid CSV file.';
    $_SESSION['teacher_msg_type'] = 'danger';
} else {
    $exam_id = (int)($_POST['exam_id'] ?? 0);
    try {
        $count = import_mcq_csv($conn, $file['tmp_name'], $exam_id, (int)$_SESSION['user']['id']);
        $_SESSION['teacher_msg'] = $count > 0
            ? "✅ Imported $count questions successfully!"
            : '❌ The CSV contains no valid question rows.';
        $_SESSION['teacher_msg_type'] = $count > 0 ? 'success' : 'danger';
    } catch (InvalidArgumentException $e) {
        $_SESSION['teacher_msg'] = '❌ Choose one of your exams and upload a valid CSV.';
        $_SESSION['teacher_msg_type'] = 'danger';
    }
}

redirect('teacher_dashboard.php?tab=upload-csv');
