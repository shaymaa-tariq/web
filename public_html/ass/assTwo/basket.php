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
            <p>Your basket is currently empty.</p>
            <p><a href="products.php">Continue Shopping</a></p>
        </section>

    <?php else: ?>

        <section>
            <table border="1">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Line Total</th>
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
                                     width="80">
                            </td>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td>$<?php echo number_format((float)$item['unit_price'], 2); ?></td>
                            <td><?php echo (int)$item['quantity']; ?></td>
                            <td>$<?php echo number_format($lineTotal, 2); ?></td>
                            <td>
                                <a href="basket.php?remove=<?php echo (int)$item['product_id']; ?>">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4"><strong>Basket Total:</strong></td>
                        <td><strong>$<?php echo number_format($basketTotal, 2); ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <p>
                <a href="products.php">Continue Shopping</a> |
                <a href="checkout.php">Proceed to Checkout</a>
            </p>
        </section>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
