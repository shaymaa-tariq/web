<?php

session_start();
require_once 'dbconfig.inc.php';

if (isset($_GET['remove'])) {
    $removeId = (int)$_GET['remove'];
    if (isset($_SESSION['basket'][$removeId])) {
        unset($_SESSION['basket'][$removeId]);
    }
    header('Location: basket.php');
    exit;
}

if (!isset($_SESSION['basket']) || !is_array($_SESSION['basket'])) {
    $_SESSION['basket'] = [];
}

$basket      = $_SESSION['basket'];
$basketTotal = 0.0;

require_once 'header.inc.php';
?>

<main>
    <h2>Shopping Basket</h2>

    <?php if (empty($basket)): ?>
        <section>
            <p class="empty-message">Your basket is currently empty.</p>
            <p><a href="products.php" class="btn btn-neutral">Continue Shopping</a></p>
        </section>

    <?php else: ?>

        <section>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th class="num">Unit Price</th>
                        <th class="num">Quantity</th>
                        <th class="num">Line Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($basket as $item):
                        $lineTotal    = (float)$item['unit_price'] * (int)$item['quantity'];
                        $basketTotal += $lineTotal;
                    ?>
                        <tr>
                            <td>
                                <img src="images/<?php echo htmlspecialchars($item['default_photo']); ?>"
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                     width="70">
                            </td>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td class="num">$<?php echo number_format((float)$item['unit_price'], 2); ?></td>
                            <td class="num"><?php echo (int)$item['quantity']; ?></td>
                            <td class="num">$<?php echo number_format($lineTotal, 2); ?></td>
                            <td>
                                <a href="basket.php?remove=<?php echo (int)$item['product_id']; ?>" class="btn btn-danger">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p class="basket-total">Basket Total: <strong>$<?php echo number_format($basketTotal, 2); ?></strong></p>

            <p class="button-bar">
                <a href="products.php" class="btn btn-neutral">Continue Shopping</a>
                <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
            </p>
        </section>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
