<?php
// admin.php - admin can add, edit and delete events
session_start();
require 'db.php';

$password = 'admin123';   // demo password, change it if you want
$message = '';
$success = true;

// logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// login
if (isset($_POST['action']) && $_POST['action'] == 'login') {
    if ($_POST['password'] == $password) {
        $_SESSION['admin'] = true;
    } else {
        $message = 'Wrong password.';
        $success = false;
    }
}

$isAdmin = isset($_SESSION['admin']);

// handle add / update / delete (only if logged in)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] != 'login') {
    $action = $_POST['action'];
    $id = (int)$_POST['event_id'];

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $venue = trim($_POST['venue']);
    $event_date = str_replace('T', ' ', $_POST['event_date']);   // datetime-local gives 2026-12-20T15:00
    $capacity = (int)$_POST['capacity'];
    $organizer = trim($_POST['organizer']);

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
            // UPDATE
            $sql = 'UPDATE events SET title=?, description=?, venue=?, event_date=?, capacity=?, organizer=? WHERE event_id=?';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $venue, $event_date, $capacity, $organizer, $id]);
            $message = 'Event updated.';
        }
    } elseif ($action == 'delete') {
        // DELETE (registrations of this event are deleted too because of ON DELETE CASCADE)
        $stmt = $pdo->prepare('DELETE FROM events WHERE event_id = ?');
        $stmt->execute([$id]);
        $message = 'Event deleted along with its registrations.';
    }
}

// if Edit button was clicked, load that event into the form
$edit = null;
if ($isAdmin && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE event_id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// READ: all events with number of registered students
$events = [];
if ($isAdmin) {
    $sql = 'SELECT e.*, COUNT(r.registration_id) AS taken
            FROM events e
            LEFT JOIN registrations r ON r.event_id = e.event_id
            GROUP BY e.event_id
            ORDER BY e.event_date';
    $events = $pdo->query($sql)->fetchAll();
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
    <input type="password" name="password" placeholder="Admin password" required>
    <button name="action" value="login">Log in</button>
  </form>

<?php } else { ?>

  <!-- add / edit form -->
  <form method="post" class="panel">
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
      <a href="admin.php" class="hl">Cancel edit</a>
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
        <form method="post" onsubmit="return confirm('Delete this event and all its registrations?')">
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