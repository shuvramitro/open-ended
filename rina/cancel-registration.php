<?php
require_once "config/db.php";
require_once "includes/csrf.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("Location: my-registrations.php");
    exit;
}

$registration_id = filter_input(INPUT_POST, 'registration_id', FILTER_VALIDATE_INT);
$student_id      = trim($_POST['student_id'] ?? '');

if ($registration_id && $student_id !== '') {
    try {
        $pdo->beginTransaction();

        // Verify ownership and get event_id
        $stmt = $pdo->prepare("SELECT event_id FROM registrations WHERE registration_id = ? AND student_id = ? FOR UPDATE");
        $stmt->execute([$registration_id, $student_id]);
        $row = $stmt->fetch();

        if ($row) {
            $delStmt = $pdo->prepare("DELETE FROM registrations WHERE registration_id = ?");
            $delStmt->execute([$registration_id]);

            $updStmt = $pdo->prepare("UPDATE events SET available_seats = LEAST(total_capacity, available_seats + 1) WHERE event_id = ?");
            $updStmt->execute([$row['event_id']]);
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

header("Location: my-registrations.php?student_id=" . urlencode($student_id) . "&cancelled=1");
exit;
