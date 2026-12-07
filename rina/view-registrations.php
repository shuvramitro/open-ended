<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_admin();

$is_admin_page = true;
$page_title = "Event Roster";

$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
if (!$event_id) {
    header("Location: dashboard.php");
    exit;
}

$evStmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ?");
$evStmt->execute([$event_id]);
$event = $evStmt->fetch();

$regStmt = $pdo->prepare(
    "SELECT r.registration_id, r.registered_at, s.student_id, s.full_name, s.email, s.department
     FROM registrations r
     JOIN students s ON r.student_id = s.student_id
     WHERE r.event_id = ?
     ORDER BY r.registered_at ASC"
);
$regStmt->execute([$event_id]);
$roster = $regStmt->fetchAll();

include "../includes/header.php";
?>

<div class="hero">
    <h1>Registered Students: <?php echo htmlspecialchars($event['title']); ?></h1>
    <p>Total Booked: <?php echo count($roster); ?> / <?php echo (int)$event['total_capacity']; ?> seats</p>
    <a href="dashboard.php" class="btn btn-secondary" style="margin-top:0.8rem;">&larr; Back to Dashboard</a>
</div>

<?php if (count($roster) === 0): ?>
    <div class="empty-state"><h3>No students have registered for this event yet.</h3></div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Department</th>
                    <th>Email</th>
                    <th>Registered At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roster as $i => $row): ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars($row['registered_at']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include "../includes/footer.php"; ?>
