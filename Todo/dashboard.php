<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
}

$user_id = $_SESSION['user_id'];

// Add task
if (isset($_POST['task'])) {
    $stmt = $conn->prepare("INSERT INTO todos(user_id, task) VALUES(?, ?)");
    $stmt->execute([$user_id, $_POST['task']]);
}

// Delete task
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM todos WHERE id=? AND user_id=?");
    $stmt->execute([$_GET['delete'], $user_id]);
}

// Update task
if (isset($_POST['update_id'])) {
    $stmt = $conn->prepare("UPDATE todos SET task=? WHERE id=? AND user_id=?");
    $stmt->execute([$_POST['updated_task'], $_POST['update_id'], $user_id]);
}

// Fetch tasks
$stmt = $conn->prepare("SELECT * FROM todos WHERE user_id=?");
$stmt->execute([$user_id]);
$todos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>ToDo List</h2>

<form method="POST">
<input type="text" name="task" placeholder="New Task" required>
<button>Add</button>
</form>

<ul>
<?php foreach ($todos as $todo): ?>
<li>
<form method="POST" style="display:inline;">
<input type="hidden" name="update_id" value="<?= $todo['id'] ?>">
<input type="text" name="updated_task" value="<?= $todo['task'] ?>">
<button>Update</button>
</form>

<a href="?delete=<?= $todo['id'] ?>">Delete</a>
</li>
<?php endforeach; ?>
</ul>

<a href="logout.php">Logout</a>