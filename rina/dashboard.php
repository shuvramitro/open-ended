<?php
require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_admin();

$is_admin_page = true;
$page_title = "Admin Dashboard";

$events = $pdo->query("SELECT * FROM events ORDER BY event_date ASC")->fetchAll();
$csrf_token = generate_csrf_token();

include "../includes/header.php";
?>

<div class="hero" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h1>Admin Event Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>. Manage campus events and monitor capacity.</p>
    </div>
    <a href="add-event.php" class="btn">+ Add New Event</a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Event Title</th>
                <th>Category</th>
                <th>Date &amp; Time</th>
                <th>Capacity (Booked / Total)</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($events as $ev):
                $booked = (int)$ev['total_capacity'] - (int)$ev['available_seats'];
            ?>
            <tr>
                <td><?php echo (int)$ev['event_id']; ?></td>
                <td><?php echo htmlspecialchars($ev['title']); ?></td>
                <td><?php echo htmlspecialchars($ev['category']); ?></td>
                <td><?php echo htmlspecialchars($ev['event_date']); ?> <?php echo date('h:i A', strtotime($ev['event_time'])); ?></td>
                <td><?php echo $booked; ?> / <?php echo (int)$ev['total_capacity']; ?> (<?php echo (int)$ev['available_seats']; ?> left)</td>
                <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                    <a href="view-registrations.php?event_id=<?php echo (int)$ev['event_id']; ?>" class="btn btn-secondary">Roster</a>
                    <a href="edit-event.php?id=<?php echo (int)$ev['event_id']; ?>" class="btn">Edit</a>
                    <form action="delete-event.php" method="POST" class="confirm-action" data-confirm="Delete this event and all its registrations?">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="event_id" value="<?php echo (int)$ev['event_id']; ?>">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include "../includes/footer.php"; ?>
