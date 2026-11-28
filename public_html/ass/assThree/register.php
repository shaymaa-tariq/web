<?php

session_start();
require_once 'dbconfig.inc.php';

$errors      = [];   
$fieldErrors = [];   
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

function regClass($field, $fieldErrors) {
    return isset($fieldErrors[$field]) ? ' class="input-error"' : '';
}
function regError($field, $fieldErrors) {
    if (isset($fieldErrors[$field])) {
        return '<span class="field-error">' . htmlspecialchars($fieldErrors[$field]) . '</span>';
    }
    return '';
}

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

    if ($formData['first_name']     === '') { $fieldErrors['first_name']     = 'First name is required.'; }
    if ($formData['last_name']      === '') { $fieldErrors['last_name']      = 'Last name is required.'; }
    if ($formData['email']          === '') { $fieldErrors['email']          = 'Email address is required.'; }
    if ($formData['mobile_number']  === '') { $fieldErrors['mobile_number']  = 'Mobile number is required.'; }
    if ($formData['date_of_birth']  === '') { $fieldErrors['date_of_birth']  = 'Date of birth is required.'; }
    if ($formData['street_name_no'] === '') { $fieldErrors['street_name_no'] = 'Street name and number are required.'; }
    if ($formData['city']           === '') { $fieldErrors['city']           = 'City is required.'; }
    if ($formData['country']        === '') { $fieldErrors['country']        = 'Country is required.'; }
    if ($formData['postal_code']    === '') { $fieldErrors['postal_code']    = 'Postal code is required.'; }
    if ($password                   === '') { $fieldErrors['password']       = 'Password is required.'; }

    if ($formData['email'] !== '' && !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Email address format is invalid.';
    }

    if ($formData['email'] !== '' && filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute([':email' => $formData['email']]);
        if ((int)$stmt->fetchColumn() > 0) {
            $fieldErrors['email'] = 'This email address is already registered. Please use a different email or log in.';
        }
    }

    if ($formData['date_of_birth'] !== '') {
        $dob = date_create($formData['date_of_birth']);
        if ($dob === false) {
            $fieldErrors['date_of_birth'] = 'Date of birth is not a valid date.';
        } else {
            $today = date_create(date('Y-m-d'));
            if ($dob >= $today) {
                $fieldErrors['date_of_birth'] = 'Date of birth must be in the past.';
            } else {
                $age = date_diff($dob, $today);
                if ($age->y < 18) {
                    $fieldErrors['date_of_birth'] = 'You must be at least 18 years old to register.';
                }
            }
        }
    }

    if ($formData['postal_code'] !== '') {
        if (!ctype_digit($formData['postal_code']) || strlen($formData['postal_code']) !== 6) {
            $fieldErrors['postal_code'] = 'Postal code must contain exactly 6 numeric digits.';
        }
    }

    if ($password !== '' && $password !== $confirmPassword) {
        $fieldErrors['confirm_password'] = 'Password and Confirm Password do not match.';
    }

    if (!in_array($formData['role'], ['customer', 'employee'])) {
        $formData['role'] = 'customer';
    }

    if (empty($fieldErrors) && empty($errors)) {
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
        <section class="form-card">
            <h3>Registration Successful!</h3>
            <p>Welcome, <strong><?php echo htmlspecialchars($successData['first_name'] . ' ' . $successData['last_name']); ?></strong>!</p>
            <p>Your account has been created. Your 10-digit User ID is:</p>
            <p><strong><?php echo htmlspecialchars($successData['generated_user_id']); ?></strong></p>
            <p>Please keep this ID for your records.</p>
            <p><a href="login.php" class="btn btn-primary">Click here to log in</a></p>
        </section>

    <?php else: ?>

        <?php if (!empty($errors)): ?>
            <section class="form-card error-summary">
                <h3>Please correct the following errors:</h3>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <form method="post" action="register.php" class="form-card styled-form">

            <fieldset>
                <legend>Personal Information</legend>

                <div class="form-row">
                    <label for="first_name">First Name <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="first_name" name="first_name"<?php echo regClass('first_name', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['first_name']); ?>" required>
                        <?php echo regError('first_name', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="last_name">Last Name <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="last_name" name="last_name"<?php echo regClass('last_name', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['last_name']); ?>" required>
                        <?php echo regError('last_name', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="email">Email Address <span>*</span></label>
                    <div class="form-field">
                        <input type="email" id="email" name="email"<?php echo regClass('email', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['email']); ?>" required>
                        <?php echo regError('email', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="mobile_number">Mobile Number <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="mobile_number" name="mobile_number"<?php echo regClass('mobile_number', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['mobile_number']); ?>" required>
                        <?php echo regError('mobile_number', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="date_of_birth">Date of Birth <span>*</span></label>
                    <div class="form-field">
                        <input type="date" id="date_of_birth" name="date_of_birth"<?php echo regClass('date_of_birth', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['date_of_birth']); ?>" required>
                        <?php echo regError('date_of_birth', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label>Role <span>*</span></label>
                    <div class="form-field radio-field">
                        <label class="radio-inline"><input type="radio" name="role" value="customer"
                            <?php echo ($formData['role'] === 'customer') ? ' checked' : ''; ?>> Customer</label>
                        <label class="radio-inline"><input type="radio" name="role" value="employee"
                            <?php echo ($formData['role'] === 'employee') ? ' checked' : ''; ?>> Employee</label>
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Address</legend>

                <div class="form-row">
                    <label for="flat_unit_no">Flat / Unit No</label>
                    <div class="form-field">
                        <input type="text" id="flat_unit_no" name="flat_unit_no"
                               value="<?php echo htmlspecialchars($formData['flat_unit_no']); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <label for="street_name_no">Street Name &amp; No <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="street_name_no" name="street_name_no"<?php echo regClass('street_name_no', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['street_name_no']); ?>" required>
                        <?php echo regError('street_name_no', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="city">City <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="city" name="city"<?php echo regClass('city', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['city']); ?>" required>
                        <?php echo regError('city', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="country">Country <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="country" name="country"<?php echo regClass('country', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['country']); ?>" required>
                        <?php echo regError('country', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="postal_code">Postal Code (6 digits) <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="postal_code" name="postal_code"<?php echo regClass('postal_code', $fieldErrors); ?>
                               value="<?php echo htmlspecialchars($formData['postal_code']); ?>" maxlength="6" required>
                        <?php echo regError('postal_code', $fieldErrors); ?>
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Security</legend>

                <div class="form-row">
                    <label for="password">Password <span>*</span></label>
                    <div class="form-field">
                        <input type="password" id="password" name="password"<?php echo regClass('password', $fieldErrors); ?> required>
                        <?php echo regError('password', $fieldErrors); ?>
                    </div>
                </div>

                <div class="form-row">
                    <label for="confirm_password">Confirm Password <span>*</span></label>
                    <div class="form-field">
                        <input type="password" id="confirm_password" name="confirm_password"<?php echo regClass('confirm_password', $fieldErrors); ?> required>
                        <?php echo regError('confirm_password', $fieldErrors); ?>
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <input type="submit" class="btn btn-primary" value="Register">
            </div>

            <p class="form-foot">Already have an account? <a href="login.php">Log in here</a></p>
        </form>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
