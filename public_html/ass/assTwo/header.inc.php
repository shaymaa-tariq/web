<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shayma's Heritage Embroidery Boutique</title>
</head>
<body>

<header>
    <h1>Shayma's Heritage Embroidery Boutique</h1>
    <img src="images/logo.png" alt="Shayma's Heritage logo" width="150" height="120">
    <p><em>Authentic Palestinian Tatreez Embroidery — Handmade in Nablus</em></p>

    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
        <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong>
        — Role: <em><?php echo htmlspecialchars(ucfirst($_SESSION['role'])); ?></em></p>
    <?php endif; ?>

    <nav>
        <a href="../index.html">Assignments</a> |
        <a href="products.php">Products</a> |
        <a href="basket.php">Basket</a> |
        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="register.php">Register</a> |
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<hr>
