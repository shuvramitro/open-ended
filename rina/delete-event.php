<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
    if ($event_id) {
        $stmt = $pdo->prepare("DELETE FROM events WHERE event_id = ?");
        $stmt->execute([$event_id]);
    }
}

header("Location: dashboard.php?msg=" . urlencode("Event deleted."));
exit;
