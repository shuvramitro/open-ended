<?php
require_once "config/db.php";
require_once "includes/csrf.php";

$page_title = "My Registrations";
$student_id = trim($_GET['student_id'] ?? ($_SESSION['last_student_id'] ?? ''));
$registrations = [];

if ($student_id !== '') {
    $stmt = $pdo->prepare(
        "SELECT r.registration_id, r.registered_at, e.event_id, e.title, e.category, e.event_date, e.event_time, e.venue
         FROM registrations r
         JOIN events e ON r.event_id = e.event_id
         WHERE r.student_id = ?
         ORDER BY e.event_date ASC"
    );
    $stmt->execute([$student_id]);
    $registrations = $stmt->fetchAll();
}

$csrf_token = generate_csrf_token();
include "includes/header.php";
?>

<section class="hero">
    <h1>My Registered Events</h1>
    <p>Enter your University Student ID to view or cancel your upcoming event registrations.</p>
    <form method="GET" action="my-registrations.php" class="filter-bar">
        <input type="text" name="student_id" placeholder="Enter Student ID (e.g., 231014001)" value="<?php echo htmlspecialchars($student_id); ?>" required>
        <button type="submit" class="btn">Look Up Registrations</button>
    </form>
</section>

<?php if (isset($_GET['cancelled'])): ?>
    <div class="alert alert-success">Your registration was cancelled and the seat has been released.</div>
<?php endif; ?>

<?php if ($student_id !== ''): ?>
    <?php if (count($registrations) === 0): ?>
        <div class="empty-state">
            <h3>No registrations found for ID: <?php echo htmlspecialchars($student_id); ?></h3>
            <p><a href="index.php">Explore upcoming events</a> to register.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Event Title</th>
                        <th>Category</th>
                        <th>Date &amp; Time</th>
                        <th>Venue</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registrations as $reg): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($reg['title']); ?></td>
                        <td><?php echo htmlspecialchars($reg['category']); ?></td>
                        <td><?php echo htmlspecialchars($reg['event_date']); ?> (<?php echo date('h:i A', strtotime($reg['event_time'])); ?>)</td>
                        <td><?php echo htmlspecialchars($reg['venue']); ?></td>
                        <td>
                            <form action="cancel-registration.php" method="POST" class="confirm-action" data-confirm="Cancel your registration for this event?">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="registration_id" value="<?php echo (int)$reg['registration_id']; ?>">
                                <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($student_id); ?>">
                                <button type="submit" class="btn btn-danger">Cancel</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include "includes/footer.php"; ?>
