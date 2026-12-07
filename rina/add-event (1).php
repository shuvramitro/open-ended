<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_admin();

$is_admin_page = true;
$page_title = "Add New Event";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid security token.";
    } else {
        $title       = trim($_POST['title'] ?? '');
        $category    = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $event_date  = $_POST['event_date'] ?? '';
        $event_time  = $_POST['event_time'] ?? '';
        $venue       = trim($_POST['venue'] ?? '');
        $organizer   = trim($_POST['organizer'] ?? '');
        $capacity    = filter_input(INPUT_POST, 'total_capacity', FILTER_VALIDATE_INT);

        if ($title === '' || $category === '' || $description === '' || $event_date === '' || $event_time === '' || $venue === '' || $organizer === '' || !$capacity || $capacity < 1) {
            $error = "Please fill in all fields with valid values.";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO events (title, category, description, event_date, event_time, venue, organizer, total_capacity, available_seats)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$title, $category, $description, $event_date, $event_time, $venue, $organizer, $capacity, $capacity]);
            header("Location: dashboard.php?msg=" . urlencode("Event created successfully."));
            exit;
        }
    }
}

$csrf_token = generate_csrf_token();
include "../includes/header.php";
?>

<div class="form-card">
    <h2 style="color:var(--primary); margin-bottom:1rem;">Create New Campus Event</h2>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <form method="POST" action="add-event.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <div class="form-group"><label>Event Title</label><input type="text" name="title" required></div>
        <div class="form-group">
            <label>Category</label>
            <select name="category" required>
                <option value="Workshop">Workshop</option>
                <option value="Seminar">Seminar</option>
                <option value="Competition">Competition</option>
                <option value="Cultural">Cultural</option>
                <option value="Sports">Sports</option>
            </select>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="4" required></textarea></div>
        <div class="form-group"><label>Date</label><input type="date" name="event_date" required></div>
        <div class="form-group"><label>Time</label><input type="time" name="event_time" required></div>
        <div class="form-group"><label>Venue</label><input type="text" name="venue" required></div>
        <div class="form-group"><label>Organizer</label><input type="text" name="organizer" required></div>
        <div class="form-group"><label>Total Seat Capacity</label><input type="number" name="total_capacity" min="1" required></div>
        <button type="submit" class="btn">Publish Event</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php include "../includes/footer.php"; ?>
