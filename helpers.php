<?php
date_default_timezone_set('Asia/Manila');

function ensure_session(){ 
    if(session_status()!==PHP_SESSION_ACTIVE) session_start(); 
}

function redirect($p){ 
    header("Location: $p"); 
    exit; 
}

function h($s){ 
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); 
}

function transmute($raw, $max = 50){
    // Existing 50-point map
    static $map = [
        0=>50,1=>51,2=>52,3=>53,4=>54,5=>55,6=>56,7=>57,8=>58,9=>59,
        10=>60,11=>61,12=>62,13=>63,14=>64,15=>65,16=>66,17=>67,18=>68,19=>69,
        20=>70,21=>71,22=>72,23=>73,24=>74,25=>75,26=>76,27=>77,28=>78,29=>79,
        30=>80,31=>81,32=>82,33=>83,34=>84,35=>85,36=>86,37=>87,38=>88,39=>89,
        40=>90,41=>91,42=>92,43=>93,44=>94,45=>95,46=>96,47=>97,48=>98,49=>99,50=>100
    ];
    
    // If it's a 50 question exam, use your specific map
    if($max == 50 && isset($map[$raw])) {
        return $map[$raw];
    }
    
    // Backup: Standard Transmutation Formula (Base 50 + (Raw/Max * 50))
    // This ensures if you have 20 or 100 questions, it still works.
    if($max > 0) {
        return round(50 + (($raw / $max) * 50));
    }
    
    return 50;
}

function require_login(){ 
    ensure_session(); 
    if(empty($_SESSION['user'])) redirect('login.php'); 
}

function require_role($role){ 
    ensure_session(); 
    if(empty($_SESSION['user']) || $_SESSION['user']['role'] !== $role) redirect('login.php'); 
}

function is_role($role){ 
    ensure_session(); 
    return !empty($_SESSION['user']) && $_SESSION['user']['role'] === $role; 
}

function is_valid_csv_upload($file) {
    return isset($file['error'], $file['name'], $file['tmp_name'])
        && $file['error'] === UPLOAD_ERR_OK
        && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'csv'
        && is_uploaded_file($file['tmp_name']);
}

function import_mcq_csv(mysqli $conn, $filepath, $exam_id, $teacher_id) {
    $stmt_exam = $conn->prepare("SELECT id FROM exams WHERE id = ? AND created_by = ?");
    $stmt_exam->bind_param('ii', $exam_id, $teacher_id);
    $stmt_exam->execute();
    $exam_exists = $stmt_exam->get_result()->num_rows > 0;
    $stmt_exam->close();
    if (!$exam_exists) {
        throw new InvalidArgumentException('Exam not found or not owned by this teacher.');
    }

    $handle = fopen($filepath, 'r');
    if ($handle === false) {
        throw new RuntimeException('Unable to read the uploaded CSV.');
    }
    $header = fgetcsv($handle);
    if (!is_array($header) || count($header) < 6) {
        fclose($handle);
        throw new InvalidArgumentException('CSV must have a six-column header.');
    }

    $stmt = $conn->prepare("INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_answer, created_by) VALUES (?,?,?,?,?,?,?,?)");
    $count = 0;
    $conn->begin_transaction();
    try {
        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($row) < 6) {
                continue;
            }
            $question = trim($row[0]);
            $option_a = trim($row[1]);
            $option_b = trim($row[2]);
            $option_c = trim($row[3]);
            $option_d = trim($row[4]);
            $answer = strtoupper(trim($row[5]));
            if ($question === '' || $option_a === '' || $option_b === '' || $option_c === '' || $option_d === ''
                || !in_array($answer, ['A', 'B', 'C', 'D'], true)) {
                continue;
            }
            $stmt->bind_param('issssssi', $exam_id, $question, $option_a, $option_b, $option_c, $option_d, $answer, $teacher_id);
            $stmt->execute();
            $count++;
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    } finally {
        $stmt->close();
        fclose($handle);
    }

    return $count;
}
?>