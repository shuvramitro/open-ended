<?php
// index.php - shows events, students can register or cancel
require 'db.php';

$message = '';
$success = true;

// when a form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $event_id = (int)$_POST['event_id'];
    $university_id = trim($_POST['university_id']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);

    // check the inputs first
    if ($university_id == '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid student ID, name and email.';
        $success = false;
    } elseif ($action == 'register' && $full_name == '') {
        $message = 'Enter a valid student ID, name and email.';
        $success = false;
    } elseif ($action == 'register') {

        // CREATE: check if the student already exists
        $stmt = $pdo->prepare('SELECT student_id FROM students WHERE university_id = ?');
        $stmt->execute([$university_id]);
        $student_id = $stmt->fetchColumn();

        // if not found, add the student
        if (!$student_id) {
            $stmt = $pdo->prepare('INSERT INTO students (university_id, full_name, email) VALUES (?,?,?)');
            $stmt->execute([$university_id, $full_name, $email]);
            $student_id = $pdo->lastInsertId();
        }

        // check how many seats are left
        $stmt = $pdo->prepare('SELECT capacity - (SELECT COUNT(*) FROM registrations WHERE event_id = e.event_id)
                               FROM events e WHERE event_id = ?');
        $stmt->execute([$event_id]);
        $seats_left = (int)$stmt->fetchColumn();

        if ($seats_left <= 0) {
            $message = 'Sorry, this event is full.';
            $success = false;
        } else {
            // save the registration (the UNIQUE key stops double registration)
            try {
                $stmt = $pdo->prepare('INSERT INTO registrations (student_id, event_id) VALUES (?,?)');
                $stmt->execute([$student_id, $event_id]);
                $message = 'You are registered. See you there!';
            } catch (PDOException $e) {
                $message = 'You are already registered for this event.';
                $success = false;
            }
        }

    } elseif ($action == 'cancel') {

        // DELETE: remove the registration that matches student ID + email
        $sql = 'DELETE r FROM registrations r
                JOIN students s ON s.student_id = r.student_id
                WHERE r.event_id = ? AND s.university_id = ? AND s.email = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$event_id, $university_id, $email]);

        if ($stmt->rowCount() > 0) {
            $message = 'Your registration is cancelled.';
        } else {
            $message = 'No matching registration found.';
            $success = false;
        }
    }
}

// READ: get upcoming events and count the seats left
$sql = 'SELECT e.*, e.capacity - COUNT(r.registration_id) AS seats_left
        FROM events e
        LEFT JOIN registrations r ON r.event_id = e.event_id
        WHERE e.event_date >= NOW()
        GROUP BY e.event_id
        ORDER BY e.event_date';
$events = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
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

<?php if (count($events) == 0) { ?>
  <p>No upcoming events yet. Check back soon.</p>
<?php } ?>

<?php foreach ($events as $e) { ?>
  <article class="event">
    <time datetime="<?php echo h($e['event_date']); ?>">
      <b><?php echo date('d', strtotime($e['event_date'])); ?></b><?php echo date('M', strtotime($e['event_date'])); ?>
    </time>

    <div class="info">
      <h2><?php echo h($e['title']); ?></h2>
      <p class="meta">
        <?php echo h($e['venue']); ?>, <?php echo date('g:i A', strtotime($e['event_date'])); ?>.
        Organized by <?php echo h($e['organizer']); ?>
      </p>
      <p><?php echo h($e['description']); ?></p>
      <p class="seats"><?php echo max(0, (int)$e['seats_left']); ?> of <?php echo (int)$e['capacity']; ?> seats left</p>

      <form method="post">
        <input type="hidden" name="event_id" value="<?php echo (int)$e['event_id']; ?>">
        <input name="university_id" placeholder="Student ID" required>
        <input name="full_name" placeholder="Full name (to register)">
        <input name="email" type="email" placeholder="Email" required>
        <button name="action" value="register">Register</button>
        <button name="action" value="cancel" class="ghost">Cancel registration</button>
      </form>
    </div>
  </article>
<?php } ?>

</main>

<footer style="text-align:center;padding:1rem"><a href="admin.php">Admin</a></footer>

</body>
</html>