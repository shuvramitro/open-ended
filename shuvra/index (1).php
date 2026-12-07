<?php
// index.php - students can see upcoming events, search, register and cancel
require 'db.php';

$message = '';
$success = true;

// Check form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'] ?? '';
    $event_id = (int)($_POST['event_id'] ?? 0);
    $university_id = trim($_POST['university_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Check input
    if ($university_id == '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter valid Student ID and Email.";
        $success = false;
    }
    elseif ($action == 'register' && $full_name == '') {
        $message = "Please enter your name.";
        $success = false;
    }

    // Register student
    elseif ($action == 'register') {

        // Check event seats (only upcoming events can be registered)
        $stmt = $pdo->prepare("
            SELECT capacity - (SELECT COUNT(*) FROM registrations WHERE event_id = e.event_id) AS seats_left
            FROM events e
            WHERE e.event_id = ? AND e.event_date >= NOW()
        ");
        $stmt->execute([$event_id]);
        $seats = $stmt->fetchColumn();

        if ($seats === false) {
            $message = "Event is not available.";
            $success = false;
        }
        elseif ($seats <= 0) {
            $message = "Sorry! No seats available.";
            $success = false;
        }
        else {

            // Check if student already exists
            $stmt = $pdo->prepare("SELECT * FROM students WHERE university_id = ? OR email = ?");
            $stmt->execute([$university_id, $email]);
            $student = $stmt->fetch();

            if ($student) {
                // same student id must come with same email
                if ($student['university_id'] != $university_id || $student['email'] != $email) {
                    $message = "Student ID or Email already exists.";
                    $success = false;
                } else {
                    $student_id = $student['student_id'];
                }
            }
            else {
                // Insert new student
                $stmt = $pdo->prepare("INSERT INTO students (university_id, full_name, email) VALUES (?, ?, ?)");
                $stmt->execute([$university_id, $full_name, $email]);
                $student_id = $pdo->lastInsertId();
            }

            // Register for event
            if ($success) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO registrations (student_id, event_id) VALUES (?, ?)");
                    $stmt->execute([$student_id, $event_id]);
                    $message = "Registration Successful!";
                }
                catch (PDOException $e) {
                    // 23000 = duplicate (UNIQUE student_id + event_id)
                    if ($e->getCode() == '23000') {
                        $message = "You are already registered!";
                    } else {
                        throw $e;
                    }
                    $success = false;
                }
            }
        }
    }

    // Cancel registration
    elseif ($action == 'cancel') {

        $stmt = $pdo->prepare("
            DELETE r FROM registrations r
            JOIN students s ON r.student_id = s.student_id
            WHERE r.event_id = ? AND s.university_id = ? AND s.email = ?
        ");
        $stmt->execute([$event_id, $university_id, $email]);

        if ($stmt->rowCount() > 0) {
            $message = "Registration Cancelled Successfully!";
        } else {
            $message = "Registration Not Found!";
            $success = false;
        }
    }
}

// Search box (GET). empty search = show all upcoming events
$q = trim($_GET['q'] ?? '');

// Display upcoming events
$sql = "
    SELECT e.*, e.capacity - COUNT(r.registration_id) AS seats_left
    FROM events e
    LEFT JOIN registrations r ON e.event_id = r.event_id
    WHERE e.event_date >= NOW()
      AND (e.title LIKE ? OR e.venue LIKE ? OR e.organizer LIKE ?)
    GROUP BY e.event_id
    ORDER BY e.event_date
";
$stmt = $pdo->prepare($sql);
$like = '%' . $q . '%';
$stmt->execute([$like, $like, $like]);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Campus Events</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <h1>Campus Events</h1>
  <p>Every upcoming event, one place to sign up.</p>
</header>

<main>

<?php if ($message != '') { ?>
  <p class="notice <?php echo $success ? 'ok' : 'err'; ?>"><?php echo h($message); ?></p>
<?php } ?>

<!-- search form -->
<form method="get" class="panel">
  <input type="search" name="q" placeholder="Search by title, venue or organizer" value="<?php echo h($q); ?>">
  <button type="submit">Search</button>
  <?php if ($q != '') { ?><a href="index.php" class="btn">Clear</a><?php } ?>
</form>

<?php if (count($events) == 0) { ?>
  <p>No upcoming events found.</p>
<?php } ?>

<?php foreach ($events as $e) {
    $left = max(0, (int)$e['seats_left']);
?>
  <article class="event">
    <time>
      <b><?php echo date('d', strtotime($e['event_date'])); ?></b>
      <?php echo date('M', strtotime($e['event_date'])); ?>
    </time>

    <div class="info">
      <h2><?php echo h($e['title']); ?></h2>
      <p class="meta">
        <?php echo h($e['venue']); ?>, <?php echo date('g:i A', strtotime($e['event_date'])); ?>
        <?php if ($e['organizer'] != '') { ?> | by <?php echo h($e['organizer']); ?><?php } ?>
      </p>
      <p><?php echo h($e['description']); ?></p>

      <p class="seats <?php echo $left == 0 ? 'full' : ''; ?>">
        <?php echo $left == 0 ? 'Fully booked' : $left . ' of ' . (int)$e['capacity'] . ' seats left'; ?>
      </p>

      <form method="post">
        <input type="hidden" name="event_id" value="<?php echo (int)$e['event_id']; ?>">
        <input type="text" name="university_id" placeholder="Student ID" required>
        <input type="text" name="full_name" placeholder="Full Name (needed for register)">
        <input type="email" name="email" placeholder="Email" required>

        <button type="submit" name="action" value="register" <?php echo $left == 0 ? 'disabled' : ''; ?>>Register</button>
        <button type="submit" name="action" value="cancel" class="ghost" onclick="return confirmCancel()">Cancel Registration</button>
      </form>
    </div>
  </article>
<?php } ?>

</main>

<footer style="text-align:center;padding:1rem">
  <a href="admin.php">Admin</a>
</footer>

<script>
function confirmCancel() {
  return confirm("Are you sure you want to cancel?");
}
</script>

</body>
</html>
