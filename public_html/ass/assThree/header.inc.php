<?php

$layoutClass = (isset($bodyClass) && $bodyClass === 'sidebar') ? 'layout' : 'layout-full';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shayma's Heritage Embroidery Boutique</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="brand">
        <img src="images/logo.png" alt="Shayma's Heritage logo" width="90" height="72">
        <h1>Shayma's Heritage Embroidery Boutique</h1>
    </div>
    <p class="tagline"><em>Authentic Palestinian Tatreez Embroidery — Handmade in Nablus</em></p>

    <nav class="main-nav">
        <a href="../index.html">Assignments</a>
        <a href="products.php">Products</a>
        <a href="basket.php">Basket</a>
        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
            <a href="logout.php">Logout</a>
            <span class="user-info">
                <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?>
                <span class="user-role"><?php echo htmlspecialchars(ucfirst($_SESSION['role'])); ?></span>
            </span>
        <?php else: ?>
            <a href="register.php">Register</a>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<div class="<?php echo $layoutClass; ?>">
