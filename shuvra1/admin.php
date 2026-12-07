<?php
// admin.php - admin can add, edit and delete events, and see who registered
session_start();
require 'db.php';

// password is saved as a hash, not plain text (this hash is for: admin123)
// to make a new one run:  php -r "echo password_hash('newpass', PASSWORD_DEFAULT);"
$password_hash = '$2b$10$F2TLCiL3ZHO1VvkBIca33uCgKpGom/kJ62ufrbsIq22v4TI11z5Km';
$message = '';
$success = true;

// CSRF token (stops other websites from sending fake forms to admin)
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}
$token = $_SESSION['token'];

// logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$isAdmin = isset($_SESSION['admin']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    // every POST must have the correct token
    if (!hash_equals($token, $_POST['token'] ?? '')) {
        $message = 'Invalid request. Please try again.';
        $success = false;
        $action = '';
    }

    // login
    if ($action == 'login') {
        if (password_verify($_POST['password'] ?? '', $password_hash)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['token'] = bin2hex(random_bytes(16));
            $token = $_SESSION['token'];
            $isAdmin = true;
        } else {
            $message = 'Wrong password.';
            $success = false;
        }
    }
    // add / update / delete (only if logged in)
    elseif ($isAdmin && $action != '') {
        $id = (int)($_POST['event_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $event_date = str_replace('T', ' ', $_POST['event_date'] ?? '');   // datetime-local gives 2026-12-20T15:00
        $capacity = (int)($_POST['capacity'] ?? 0);
        $organizer = trim($_POST['organizer'] ?? '');

        if ($action == 'add' || $action == 'update') {
            // check required fields
            if ($title == '' || $venue == '' || $event_date == '' || $capacity < 1) {
                $message = 'Title, venue, date and capacity (1 or more) are required.';
                $success = false;
            } elseif ($action == 'add') {
                // CREATE
                $sql = 'INSERT INTO events (title, description, venue, event_date, capacity, organizer) VALUES (?,?,?,?,?,?)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$title, $description, $venue, $event_date, $capacity, $organizer]);
                $message = 'Event added.';
            } else {
                // capacity cannot be less than students already registered
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = ?');
                $stmt->execute([$id]);
                $already = (int)$stmt->fetchColumn();

                if ($capacity < $already) {
                    $message = "Capacity cannot be less than $already (already registered).";
                    $success = false;
                } else {
                    // UPDATE
                    $sql = 'UPDATE events SET title=?, description=?, venue=?, event_date=?, capacity=?, organizer=? WHERE event_id=?';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$title, $description, $venue, $event_date, $capacity, $organizer, $id]);
                    $message = 'Event updated.';
                }
            }
        } elseif ($action == 'delete') {
            // DELETE (registrations of this event are deleted too because of ON DELETE CASCADE)
            $stmt = $pdo->prepare('DELETE FROM events WHERE event_id = ?');
            $stmt->execute([$id]);
            $message = 'Event deleted along with its registrations.';
        }
    }
}

// if Edit button was clicked, load that event into the form
$edit = null;
if ($isAdmin && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE event_id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// READ: all events with number of registered students + list of students
$events = [];
$students = [];
if ($isAdmin) {
    $sql = 'SELECT e.*, COUNT(r.registration_id) AS taken
            FROM events e
            LEFT JOIN registrations r ON r.event_id = e.event_id
            GROUP BY e.event_id
            ORDER BY e.event_date';
    $events = $pdo->query($sql)->fetchAll();

    // registered students of every event, grouped by event_id
    $sql = 'SELECT r.event_id, s.university_id, s.full_name, s.email
            FROM registrations r
            JOIN students s ON s.student_id = r.student_id
            ORDER BY r.registered_at';
    foreach ($pdo->query($sql) as $row) {
        $students[$row['event_id']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage events</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <h1>Manage events</h1>
  <p>
    <a href="index.php" class="hl">Back to events</a>
    <?php if ($isAdmin) { ?> | <a href="admin.php?logout=1" class="hl">Log out</a> <?php } ?>
  </p>
</header>

<main>

<?php if ($message != '') { ?>
  <p class="notice <?php echo $success ? 'ok' : 'err'; ?>"><?php echo h($message); ?></p>
<?php } ?>

<?php if (!$isAdmin) { ?>

  <!-- login form -->
  <form method="post" class="panel">
    <input type="hidden" name="token" value="<?php echo h($token); ?>">
    <input type="password" name="password" placeholder="Admin password" required>
    <button name="action" value="login">Log in</button>
  </form>

<?php } else { ?>

  <!-- add / edit form -->
  <form method="post" class="panel">
    <input type="hidden" name="token" value="<?php echo h($token); ?>">
    <?php if ($edit) { ?>
      <h2>Edit event</h2>
      <input type="hidden" name="event_id" value="<?php echo (int)$edit['event_id']; ?>">
      <input name="title" placeholder="Title" value="<?php echo h($edit['title']); ?>" required>
      <input name="venue" placeholder="Venue" value="<?php echo h($edit['venue']); ?>" required>
      <input name="organizer" placeholder="Organizer" value="<?php echo h($edit['organizer']); ?>">
      <input type="datetime-local" name="event_date" value="<?php echo date('Y-m-d\TH:i', strtotime($edit['event_date'])); ?>" required>
      <input type="number" name="capacity" min="1" placeholder="Capacity" value="<?php echo (int)$edit['capacity']; ?>" required>
      <input name="description" placeholder="Description" value="<?php echo h($edit['description']); ?>">
      <button name="action" value="update">Save changes</button>
      <a href="admin.php" class="hl dark">Cancel edit</a>
    <?php } else { ?>
      <h2>Add event</h2>
      <input type="hidden" name="event_id" value="0">
      <input name="title" placeholder="Title" required>
      <input name="venue" placeholder="Venue" required>
      <input name="organizer" placeholder="Organizer">
      <input type="datetime-local" name="event_date" required>
      <input type="number" name="capacity" min="1" placeholder="Capacity" required>
      <input name="description" placeholder="Description">
      <button name="action" value="add">Add event</button>
    <?php } ?>
  </form>

  <!-- list of events -->
  <?php foreach ($events as $e) { ?>
    <article class="event">
      <div class="info">
        <h2><?php echo h($e['title']); ?></h2>
        <p class="meta">
          <?php echo h($e['venue']); ?>, <?php echo h($e['event_date']); ?>.
          <?php echo (int)$e['taken']; ?> of <?php echo (int)$e['capacity']; ?> seats taken
        </p>

        <!-- registered students -->
        <details>
          <summary>Registered students (<?php echo (int)$e['taken']; ?>)</summary>
          <?php if (empty($students[$e['event_id']])) { ?>
            <p class="meta">No one has registered yet.</p>
          <?php } else { ?>
            <ul>
              <?php foreach ($students[$e['event_id']] as $s) { ?>
                <li><?php echo h($s['full_name']); ?> (<?php echo h($s['university_id']); ?>) - <?php echo h($s['email']); ?></li>
              <?php } ?>
            </ul>
          <?php } ?>
        </details>

        <form method="post" onsubmit="return confirm('Delete this event and all its registrations?')">
          <input type="hidden" name="token" value="<?php echo h($token); ?>">
          <a href="admin.php?edit=<?php echo (int)$e['event_id']; ?>" class="btn">Edit</a>
          <input type="hidden" name="event_id" value="<?php echo (int)$e['event_id']; ?>">
          <button name="action" value="delete" class="ghost">Delete</button>
        </form>
      </div>
    </article>
  <?php } ?>

<?php } ?>

</main>
</body>
</html>
