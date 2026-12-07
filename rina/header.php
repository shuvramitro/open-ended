<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = isset($is_admin_page) && $is_admin_page ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' | CampusConnect' : 'CampusConnect'; ?></title>
    <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a href="<?php echo $base; ?>index.php" class="brand">Campus<span>Connect</span></a>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">&#9776;</button>
        <nav class="nav-links" id="navLinks">
            <a href="<?php echo $base; ?>index.php">Events</a>
            <a href="<?php echo $base; ?>my-registrations.php">My Registrations</a>
            <?php if (!empty($_SESSION['admin_id'])): ?>
                <a href="<?php echo $base; ?>admin/dashboard.php">Admin Panel</a>
                <a href="<?php echo $base; ?>admin/logout.php" class="btn-outline">Logout</a>
            <?php else: ?>
                <a href="<?php echo $base; ?>admin/login.php" class="btn-outline">Admin Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
