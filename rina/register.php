<?php
require_once "config/db.php";
require_once "includes/csrf.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    die("Invalid security token. Please refresh and try again.");
}

$event_id   = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$student_id = trim($_POST['student_id'] ?? '');
$full_name  = trim($_POST['full_name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$department = trim($_POST['department'] ?? '');

$errors = [];
if (!$event_id) $errors[] = "Invalid event selected.";
if ($student_id === '' || strlen($student_id) < 5) $errors[] = "Valid Student ID is required.";
if ($full_name === '') $errors[] = "Full name is required.";
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email address is required.";
if ($department === '') $errors[] = "Department is required.";

$success = false;
$message = "";

if (empty($errors)) {
    try {
        // Atomic transaction prevents overbooking & race conditions
        $pdo->beginTransaction();

        // Lock the target event row during seat check
        $evStmt = $pdo->prepare("SELECT title, event_date, available_seats FROM events WHERE event_id = ? FOR UPDATE");
        $evStmt->execute([$event_id]);
        $event = $evStmt->fetch();

        if (!$event) {
            throw new Exception("Event does not exist.");
        }
        if ($event['event_date'] < date('Y-m-d')) {
            throw new Exception("Cannot register for a past event.");
        }
        if ((int)$event['available_seats'] <= 0) {
            throw new Exception("Sorry, this event is already full.");
        }

        // Prevent duplicate registration for the same student + event
        $dupStmt = $pdo->prepare("SELECT registration_id FROM registrations WHERE student_id = ? AND event_id = ?");
        $dupStmt->execute([$student_id, $event_id]);
        if ($dupStmt->fetch()) {
            throw new Exception("You have already registered for this event.");
        }

        // Upsert student record cleanly
        $stuStmt = $pdo->prepare(
            "INSERT INTO students (student_id, full_name, email, department)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), department = VALUES(department)"
        );
        $stuStmt->execute([$student_id, $full_name, $email, $department]);

        // Insert registration
        $regStmt = $pdo->prepare("INSERT INTO registrations (student_id, event_id) VALUES (?, ?)");
        $regStmt->execute([$student_id, $event_id]);

        // Decrement available seat count
        $updStmt = $pdo->prepare("UPDATE events SET available_seats = available_seats - 1 WHERE event_id = ?");
        $updStmt->execute([$event_id]);

        $pdo->commit();
        $_SESSION['last_student_id'] = $student_id;
        $success = true;
        $message = "Registration confirmed for " . $event['title'] . "!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $e->getMessage();
    }
}

$page_title = "Registration Status";
include "includes/header.php";
?>

<div class="form-card">
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student_id); ?></p>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($full_name); ?></p>
        <p><strong>Department:</strong> <?php echo htmlspecialchars($department); ?></p>
        <div style="margin-top:1.2rem; display:flex; gap:0.8rem;">
            <a href="my-registrations.php?student_id=<?php echo urlencode($student_id); ?>" class="btn">View My Registrations</a>
            <a href="index.php" class="btn btn-secondary">Browse More Events</a>
        </div>
    <?php else: ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?php echo htmlspecialchars($err); ?></p>
            <?php endforeach; ?>
        </div>
        <a href="index.php" class="btn btn-secondary">Return to Events</a>
    <?php endif; ?>
</div>

<?php include "includes/footer.php"; ?>
