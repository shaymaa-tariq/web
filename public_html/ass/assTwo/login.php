<?php

session_start();
require_once 'dbconfig.inc.php';

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    $returnUrl = isset($_SESSION['return_url']) ? $_SESSION['return_url'] : 'products.php';
    unset($_SESSION['return_url']);
    header('Location: ' . $returnUrl);
    exit;
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors[] = 'Email address is required.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'SELECT user_id, generated_user_id, first_name, last_name, email,
                    password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && md5($password) === $user['password_hash']) {
            session_regenerate_id(true);
            $_SESSION['user_id']            = $user['user_id'];
            $_SESSION['generated_user_id']  = $user['generated_user_id'];
            $_SESSION['first_name']         = $user['first_name'];
            $_SESSION['last_name']          = $user['last_name'];
            $_SESSION['role']               = $user['role'];
            $_SESSION['logged_in']          = true;

            $returnUrl = isset($_SESSION['return_url']) ? $_SESSION['return_url'] : 'products.php';
            unset($_SESSION['return_url']);
            header('Location: ' . $returnUrl);
            exit;
        } else {
            $errors[] = 'Invalid email or password. Please try again.';
        }
    }
}

require_once 'header.inc.php';
?>

<main>
    <h2>Login</h2>

    <?php if (!empty($errors)): ?>
        <section>
            <h3>Login failed:</h3>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section>
        <form method="post" action="login.php">

            <fieldset>
                <legend>User Login</legend>

                <p>
                    <label for="email">Email Address:</label><br>
                    <input type="email" id="email" name="email"
                           value="<?php echo htmlspecialchars($email); ?>"
                           required>
                </p>

                <p>
                    <label for="password">Password:</label><br>
                    <input type="password" id="password" name="password" required>
                </p>
            </fieldset>

            <p><input type="submit" value="Login"></p>

        </form>
    </section>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
</main>

<?php require_once 'footer.inc.php'; ?>
