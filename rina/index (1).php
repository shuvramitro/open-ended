<?php
require_once "config/db.php";
$page_title = "Upcoming Campus Events";

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$query = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND title LIKE ?";
    $params[] = "%" . $search . "%";
}
if ($category !== '') {
    $query .= " AND category = ?";
    $params[] = $category;
}
$query .= " ORDER BY event_date ASC, event_time ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();

$catStmt = $pdo->query("SELECT DISTINCT category FROM events ORDER BY category ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$today = date('Y-m-d');
include "includes/header.php";
?>

<section class="hero">
    <h1>Discover &amp; Join Campus Events</h1>
    <p>Centralized portal for university workshops, seminars, hackathons, and club activities.</p>

    <form method="GET" action="index.php" class="filter-bar">
        <input type="text" name="search" placeholder="Search events by title..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filter Events</button>
        <?php if ($search !== '' || $category !== ''): ?>
            <a href="index.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>
</section>

<?php if (count($events) === 0): ?>
    <div class="empty-state">
        <h3>No matching events found</h3>
        <p>Try clearing your search keyword or selecting a different category.</p>
    </div>
<?php else: ?>
    <div class="event-grid">
        <?php foreach ($events as $ev):
            if ($ev['event_date'] < $today) {
                $statusLabel = "Completed";
                $statusClass = "badge-completed";
            } elseif ((int)$ev['available_seats'] <= 0) {
                $statusLabel = "Full";
                $statusClass = "badge-full";
            } else {
                $statusLabel = "Upcoming";
                $statusClass = "badge-upcoming";
            }
        ?>
        <article class="card">
            <div>
                <div class="card-header">
                    <span class="category-tag"><?php echo htmlspecialchars($ev['category']); ?></span>
                    <span class="badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                </div>
                <h3><?php echo htmlspecialchars($ev['title']); ?></h3>
                <p class="card-desc">
                    <?php echo htmlspecialchars(mb_strimwidth($ev['description'], 0, 120, "...")); ?>
                </p>
                <ul class="meta-list">
                    <li><strong>Date:</strong> <?php echo htmlspecialchars($ev['event_date']); ?> at <?php echo date('h:i A', strtotime($ev['event_time'])); ?></li>
                    <li><strong>Venue:</strong> <?php echo htmlspecialchars($ev['venue']); ?></li>
                    <li><strong>Organizer:</strong> <?php echo htmlspecialchars($ev['organizer']); ?></li>
                    <li><strong>Available Seats:</strong> <?php echo (int)$ev['available_seats']; ?> / <?php echo (int)$ev['total_capacity']; ?></li>
                </ul>
            </div>
            <a href="event-details.php?id=<?php echo (int)$ev['event_id']; ?>" class="btn">View Details &amp; Register</a>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include "includes/footer.php"; ?>
