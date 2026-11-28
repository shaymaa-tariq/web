<?php

session_start();
require_once 'dbconfig.inc.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    $_SESSION['return_url'] = 'checkout.php';
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['basket'])) {
    header('Location: basket.php');
    exit;
}

$basket      = $_SESSION['basket'];
$basketTotal = 0.0;
foreach ($basket as $item) {
    $basketTotal += (float)$item['unit_price'] * (int)$item['quantity'];
}

$errors       = [];
$formData     = [
    'cardholder_name' => '',
    'card_number'     => '',
    'expiry_month'    => '',
    'expiry_year'     => '',
    'cvv'             => '',
];
$orderSuccess        = false;
$confirmedOrderId    = null;
$confirmedOrderTotal = null;

$currentYear = (int)date('Y');
$expiryYears = [];
for ($y = $currentYear; $y <= $currentYear + 10; $y++) {
    $expiryYears[] = $y;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $formData['cardholder_name'] = trim($_POST['cardholder_name'] ?? '');
    $formData['card_number']     = trim($_POST['card_number']     ?? '');
    $formData['expiry_month']    = trim($_POST['expiry_month']    ?? '');
    $formData['expiry_year']     = trim($_POST['expiry_year']     ?? '');
    $formData['cvv']             = trim($_POST['cvv']             ?? '');

    if ($formData['cardholder_name'] === '') {
        $errors[] = 'Cardholder name is required.';
    }

    if ($formData['card_number'] === '') {
        $errors[] = 'Card number is required.';
    } elseif (!ctype_digit($formData['card_number']) || strlen($formData['card_number']) !== 16) {
        $errors[] = 'Card number must be exactly 16 digits.';
    }

    if ($formData['expiry_month'] === '') {
        $errors[] = 'Expiry month is required.';
    } elseif (!ctype_digit($formData['expiry_month']) ||
              (int)$formData['expiry_month'] < 1 ||
              (int)$formData['expiry_month'] > 12) {
        $errors[] = 'Expiry month must be between 01 and 12.';
    }

    if ($formData['expiry_year'] === '') {
        $errors[] = 'Expiry year is required.';
    } elseif (!ctype_digit($formData['expiry_year']) ||
              (int)$formData['expiry_year'] < $currentYear ||
              (int)$formData['expiry_year'] > $currentYear + 10) {
        $errors[] = 'Please select a valid expiry year.';
    }

    if ($formData['cvv'] === '') {
        $errors[] = 'CVV is required.';
    } elseif (!ctype_digit($formData['cvv']) || strlen($formData['cvv']) !== 3) {
        $errors[] = 'CVV must be exactly 3 digits.';
    }

    if (empty($errors)) {
        do {
            $generatedOrderId = (string)random_int(1000000000, 9999999999);
            $chk = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE generated_order_id = :gid');
            $chk->execute([':gid' => $generatedOrderId]);
        } while ((int)$chk->fetchColumn() > 0);

        $orderStmt = $pdo->prepare(
            'INSERT INTO orders (generated_order_id, user_id, order_date, total_amount)
             VALUES (:generated_order_id, :user_id, NOW(), :total_amount)'
        );
        $orderStmt->execute([
            ':generated_order_id' => $generatedOrderId,
            ':user_id'            => (int)$_SESSION['user_id'],
            ':total_amount'       => $basketTotal,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price)
             VALUES (:order_id, :product_id, :quantity, :unit_price)'
        );
        $qtyStmt = $pdo->prepare(
            'UPDATE products SET quantity = quantity - :qty WHERE product_id = :pid'
        );
        foreach ($basket as $item) {
            $itemStmt->execute([
                ':order_id'   => $orderId,
                ':product_id' => (int)$item['product_id'],
                ':quantity'   => (int)$item['quantity'],
                ':unit_price' => (float)$item['unit_price'],
            ]);
            $qtyStmt->execute([
                ':qty' => (int)$item['quantity'],
                ':pid' => (int)$item['product_id'],
            ]);
        }

        $confirmedOrderId    = $generatedOrderId;
        $confirmedOrderTotal = $basketTotal;

        $_SESSION['basket'] = [];

        $orderSuccess = true;
    }
}

require_once 'header.inc.php';
?>

<main>
    <h2>Checkout</h2>

    <?php if ($orderSuccess): ?>

        <section class="form-card">
            <h3>Order Placed Successfully!</h3>
            <p>Thank you for your order, <strong><?php echo htmlspecialchars($_SESSION['first_name']); ?></strong>!</p>
            <p>Your 10-digit Order ID is: <strong><?php echo htmlspecialchars($confirmedOrderId); ?></strong></p>
            <p>Order Total: <strong>$<?php echo number_format($confirmedOrderTotal, 2); ?></strong></p>
            <p><a href="products.php" class="btn btn-primary">Continue Shopping</a></p>
        </section>

    <?php else: ?>

        <section class="form-card">
            <h3>Order Summary</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th class="num">Unit Price</th>
                        <th class="num">Quantity</th>
                        <th class="num">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($basket as $item):
                        $lineTotal = (float)$item['unit_price'] * (int)$item['quantity'];
                    ?>
                        <tr>
                            <td>
                                <img src="images/<?php echo htmlspecialchars($item['default_photo']); ?>"
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                     width="60">
                            </td>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td class="num">$<?php echo number_format((float)$item['unit_price'], 2); ?></td>
                            <td class="num"><?php echo (int)$item['quantity']; ?></td>
                            <td class="num">$<?php echo number_format($lineTotal, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="basket-total">Total: <strong>$<?php echo number_format($basketTotal, 2); ?></strong></p>
        </section>

        <?php if (!empty($errors)): ?>
            <section class="form-card error-summary">
                <h3>Please correct the following errors:</h3>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <form method="post" action="checkout.php" class="form-card styled-form">
            <h3>Payment Details</h3>
            <p class="form-note"><em>Note: This is a simulation. Do not enter real credit card information.</em></p>

            <fieldset>
                <legend>Credit Card Information</legend>

                <div class="form-row">
                    <label for="cardholder_name">Cardholder Name <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="cardholder_name" name="cardholder_name"
                               value="<?php echo htmlspecialchars($formData['cardholder_name']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <label for="card_number">Card Number (16 digits) <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="card_number" name="card_number"
                               value="<?php echo htmlspecialchars($formData['card_number']); ?>"
                               maxlength="16" required>
                    </div>
                </div>

                <div class="form-row">
                    <label for="expiry_month">Expiry Month <span>*</span></label>
                    <div class="form-field">
                        <select id="expiry_month" name="expiry_month" required>
                            <option value="">-- Month --</option>
                            <?php for ($m = 1; $m <= 12; $m++):
                                $monthVal = str_pad($m, 2, '0', STR_PAD_LEFT);
                            ?>
                                <option value="<?php echo $monthVal; ?>"
                                    <?php echo ($formData['expiry_month'] === $monthVal) ? ' selected' : ''; ?>>
                                    <?php echo $monthVal; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <label for="expiry_year">Expiry Year <span>*</span></label>
                    <div class="form-field">
                        <select id="expiry_year" name="expiry_year" required>
                            <option value="">-- Year --</option>
                            <?php foreach ($expiryYears as $yr): ?>
                                <option value="<?php echo $yr; ?>"
                                    <?php echo ((int)$formData['expiry_year'] === $yr) ? ' selected' : ''; ?>>
                                    <?php echo $yr; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <label for="cvv">CVV (3 digits) <span>*</span></label>
                    <div class="form-field">
                        <input type="text" id="cvv" name="cvv"
                               value="<?php echo htmlspecialchars($formData['cvv']); ?>"
                               maxlength="3" required>
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <input type="submit" class="btn btn-success" value="Place Order">
            </div>

            <p class="form-foot"><a href="basket.php">Back to Basket</a></p>
        </form>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
