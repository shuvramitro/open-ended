<?php
require_once "config/db.php";
require_once "includes/csrf.php";

$event_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$event_id) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    header("Location: index.php");
    exit;
}

$page_title = $event['title'];
$today = date('Y-m-d');
$isCompleted = ($event['event_date'] < $today);
$isFull = ((int)$event['available_seats'] <= 0);
$csrf_token = generate_csrf_token();

include "includes/header.php";
?>

<div class="hero">
    <span class="category-tag"><?php echo htmlspecialchars($event['category']); ?></span>
    <h1 style="margin-top:0.5rem;"><?php echo htmlspecialchars($event['title']); ?></h1>
    <p style="margin:0.8rem 0;"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
    <ul class="meta-list">
        <li><strong>Date &amp; Time:</strong> <?php echo htmlspecialchars($event['event_date']); ?> &bull; <?php echo date('h:i A', strtotime($event['event_time'])); ?></li>
        <li><strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?></li>
        <li><strong>Organizer:</strong> <?php echo htmlspecialchars($event['organizer']); ?></li>
        <li><strong>Remaining Capacity:</strong> <?php echo (int)$event['available_seats']; ?> of <?php echo (int)$event['total_capacity']; ?> seats</li>
    </ul>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Events</a>
</div>

<?php if ($isCompleted): ?>
    <div class="alert alert-error">This event has already taken place. Registration is closed.</div>
<?php elseif ($isFull): ?>
    <div class="alert alert-error">This event has reached maximum capacity. No seats remaining.</div>
<?php else: ?>
    <div class="form-card">
        <h2 style="margin-bottom:1rem; color:var(--primary);">Register for This Event</h2>
        <form action="register.php" method="POST" id="registrationForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="event_id" value="<?php echo (int)$event['event_id']; ?>">

            <div class="form-group">
                <label for="student_id">University Student ID *</label>
                <input type="text" id="student_id" name="student_id" placeholder="e.g., 231014001" required>
            </div>

            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" required>
            </div>

            <div class="form-group">
                <label for="email">University Email *</label>
                <input type="email" id="email" name="email" placeholder="name@ulab.edu.bd" required>
            </div>

            <div class="form-group">
                <label for="department">Department *</label>
                <select id="department" name="department" required>
                    <option value="">-- Select Department --</option>
                    <option value="CSE">CSE</option>
                    <option value="EEE">EEE</option>
                    <option value="BBA">BBA</option>
                    <option value="MSJ">MSJ</option>
                    <option value="English">English</option>
                </select>
            </div>

            <button type="submit" class="btn" style="width:100%;">Confirm Registration</button>
        </form>
    </div>
<?php endif; ?>

<?php include "includes/footer.php"; ?>
