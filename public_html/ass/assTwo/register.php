<?php

session_start();
require_once 'dbconfig.inc.php';

$errors   = [];
$formData = [
    'first_name'     => '',
    'last_name'      => '',
    'email'          => '',
    'mobile_number'  => '',
    'date_of_birth'  => '',
    'flat_unit_no'   => '',
    'street_name_no' => '',
    'city'           => '',
    'country'        => '',
    'postal_code'    => '',
    'role'           => 'customer',
];

$successData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $formData['first_name']     = trim($_POST['first_name']     ?? '');
    $formData['last_name']      = trim($_POST['last_name']      ?? '');
    $formData['email']          = trim($_POST['email']          ?? '');
    $formData['mobile_number']  = trim($_POST['mobile_number']  ?? '');
    $formData['date_of_birth']  = trim($_POST['date_of_birth']  ?? '');
    $formData['flat_unit_no']   = trim($_POST['flat_unit_no']   ?? '');
    $formData['street_name_no'] = trim($_POST['street_name_no'] ?? '');
    $formData['city']           = trim($_POST['city']           ?? '');
    $formData['country']        = trim($_POST['country']        ?? '');
    $formData['postal_code']    = trim($_POST['postal_code']    ?? '');
    $formData['role']           = trim($_POST['role']           ?? 'customer');
    $password                   = $_POST['password']         ?? '';
    $confirmPassword            = $_POST['confirm_password'] ?? '';

    if ($formData['first_name']     === '') { $errors[] = 'First name is required.'; }
    if ($formData['last_name']      === '') { $errors[] = 'Last name is required.'; }
    if ($formData['email']          === '') { $errors[] = 'Email address is required.'; }
    if ($formData['mobile_number']  === '') { $errors[] = 'Mobile number is required.'; }
    if ($formData['date_of_birth']  === '') { $errors[] = 'Date of birth is required.'; }
    if ($formData['street_name_no'] === '') { $errors[] = 'Street name and number are required.'; }
    if ($formData['city']           === '') { $errors[] = 'City is required.'; }
    if ($formData['country']        === '') { $errors[] = 'Country is required.'; }
    if ($formData['postal_code']    === '') { $errors[] = 'Postal code is required.'; }
    if ($password                   === '') { $errors[] = 'Password is required.'; }

    if ($formData['email'] !== '' && !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email address format is invalid.';
    }

    if ($formData['email'] !== '' && filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute([':email' => $formData['email']]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'This email address is already registered. Please use a different email or log in.';
        }
    }

    if ($formData['date_of_birth'] !== '') {
        $dob = date_create($formData['date_of_birth']);
        if ($dob === false) {
            $errors[] = 'Date of birth is not a valid date.';
        } else {
            $today = date_create(date('Y-m-d'));
            if ($dob >= $today) {
                $errors[] = 'Date of birth must be in the past.';
            } else {
                $age = date_diff($dob, $today);
                if ($age->y < 18) {
                    $errors[] = 'You must be at least 18 years old to register.';
                }
            }
        }
    }

    if ($formData['postal_code'] !== '') {
        if (!ctype_digit($formData['postal_code']) || strlen($formData['postal_code']) !== 6) {
            $errors[] = 'Postal code must contain exactly 6 numeric digits.';
        }
    }

    if ($password !== '' && $password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if (!in_array($formData['role'], ['customer', 'employee'])) {
        $formData['role'] = 'customer';
    }

    if (empty($errors)) {
        try {
            do {
                $generatedUserId = (string)random_int(1000000000, 9999999999);
                $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE generated_user_id = :gid');
                $chk->execute([':gid' => $generatedUserId]);
            } while ((int)$chk->fetchColumn() > 0);

$passwordHash = md5($password);
            $stmt = $pdo->prepare(
                'INSERT INTO users
                    (generated_user_id, first_name, last_name, email, mobile_number,
                     date_of_birth, flat_unit_no, street_name_no, city, country,
                     postal_code, password_hash, role)
                 VALUES
                    (:generated_user_id, :first_name, :last_name, :email, :mobile_number,
                     :date_of_birth, :flat_unit_no, :street_name_no, :city, :country,
                     :postal_code, :password_hash, :role)'
            );
            $stmt->execute([
                ':generated_user_id' => $generatedUserId,
                ':first_name'        => $formData['first_name'],
                ':last_name'         => $formData['last_name'],
                ':email'             => $formData['email'],
                ':mobile_number'     => $formData['mobile_number'],
                ':date_of_birth'     => $formData['date_of_birth'],
                ':flat_unit_no'      => ($formData['flat_unit_no'] !== '') ? $formData['flat_unit_no'] : null,
                ':street_name_no'    => $formData['street_name_no'],
                ':city'              => $formData['city'],
                ':country'           => $formData['country'],
                ':postal_code'       => $formData['postal_code'],
                ':password_hash'     => $passwordHash,
                ':role'              => $formData['role'],
            ]);

            $successData = [
                'generated_user_id' => $generatedUserId,
                'first_name'        => $formData['first_name'],
                'last_name'         => $formData['last_name'],
            ];
        } catch (PDOException $e) {
            $errors[] = 'Registration failed due to a database error. Please try again.';
        }
    }
}

require_once 'header.inc.php';
?>

<main>
    <h2>Register</h2>

    <?php if ($successData !== null): ?>
        <section>
            <h3>Registration Successful!</h3>
            <p>Welcome, <strong><?php echo htmlspecialchars($successData['first_name'] . ' ' . $successData['last_name']); ?></strong>!</p>
            <p>Your account has been created. Your 10-digit User ID is:</p>
            <p><strong><?php echo htmlspecialchars($successData['generated_user_id']); ?></strong></p>
            <p>Please keep this ID for your records.</p>
            <p><a href="login.php">Click here to log in</a></p>
        </section>

    <?php else: ?>

        <?php if (!empty($errors)): ?>
            <section>
                <h3>Please correct the following errors:</h3>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <section>
            <form method="post" action="register.php">

                <fieldset>
                    <legend>Personal Information</legend>

                    <p>
                        <label for="first_name">First Name: <span>*</span></label><br>
                        <input type="text" id="first_name" name="first_name"
                               value="<?php echo htmlspecialchars($formData['first_name']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="last_name">Last Name: <span>*</span></label><br>
                        <input type="text" id="last_name" name="last_name"
                               value="<?php echo htmlspecialchars($formData['last_name']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="email">Email Address: <span>*</span></label><br>
                        <input type="email" id="email" name="email"
                               value="<?php echo htmlspecialchars($formData['email']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="mobile_number">Mobile Number: <span>*</span></label><br>
                        <input type="text" id="mobile_number" name="mobile_number"
                               value="<?php echo htmlspecialchars($formData['mobile_number']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="date_of_birth">Date of Birth: <span>*</span></label><br>
                        <input type="date" id="date_of_birth" name="date_of_birth"
                               value="<?php echo htmlspecialchars($formData['date_of_birth']); ?>"
                               required>
                    </p>

                    <p>
                        <label>Role: <span>*</span></label><br>
                        <label><input type="radio" name="role" value="customer"
                            <?php echo ($formData['role'] === 'customer') ? ' checked' : ''; ?>> Customer</label>
                        <label><input type="radio" name="role" value="employee"
                            <?php echo ($formData['role'] === 'employee') ? ' checked' : ''; ?>> Employee</label>
                    </p>
                </fieldset>

                <fieldset>
                    <legend>Address</legend>

                    <p>
                        <label for="flat_unit_no">Flat / Unit No (optional):</label><br>
                        <input type="text" id="flat_unit_no" name="flat_unit_no"
                               value="<?php echo htmlspecialchars($formData['flat_unit_no']); ?>">
                    </p>

                    <p>
                        <label for="street_name_no">Street Name &amp; No: <span>*</span></label><br>
                        <input type="text" id="street_name_no" name="street_name_no"
                               value="<?php echo htmlspecialchars($formData['street_name_no']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="city">City: <span>*</span></label><br>
                        <input type="text" id="city" name="city"
                               value="<?php echo htmlspecialchars($formData['city']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="country">Country: <span>*</span></label><br>
                        <input type="text" id="country" name="country"
                               value="<?php echo htmlspecialchars($formData['country']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="postal_code">Postal Code (exactly 6 digits): <span>*</span></label><br>
                        <input type="text" id="postal_code" name="postal_code"
                               value="<?php echo htmlspecialchars($formData['postal_code']); ?>"
                               maxlength="6" required>
                    </p>
                </fieldset>

                <fieldset>
                    <legend>Security</legend>

                    <p>
                        <label for="password">Password: <span>*</span></label><br>
                        <input type="password" id="password" name="password" required>
                    </p>

                    <p>
                        <label for="confirm_password">Confirm Password: <span>*</span></label><br>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </p>
                </fieldset>

                <p><input type="submit" value="Register"></p>

            </form>
        </section>

        <p>Already have an account? <a href="login.php">Log in here</a></p>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
