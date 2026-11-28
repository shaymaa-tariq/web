<?php

session_start();
require_once 'dbconfig.inc.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    $_SESSION['return_url'] = 'add_to_basket.php?id=' . $productId;
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] === 'employee') {
    header('Location: products.php');
    exit;
}

$errors  = [];
$product = null;

if ($productId <= 0) {
    $errors[] = 'No valid product ID provided.';
} else {
    $stmt = $pdo->prepare(
        'SELECT product_id, product_name, price, quantity, default_photo
         FROM products
         WHERE product_id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        $errors[] = 'The requested product does not exist.';
        $product  = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $product !== null) {
    $requestedQty = trim($_POST['quantity'] ?? '');

    if ($requestedQty === '' || !ctype_digit($requestedQty) || (int)$requestedQty < 1) {
        $errors[] = 'Quantity must be a positive integer.';
    } else {
        $requestedQty = (int)$requestedQty;

        $stockStmt = $pdo->prepare(
            'SELECT quantity FROM products WHERE product_id = :id LIMIT 1'
        );
        $stockStmt->execute([':id' => $productId]);
        $stockRow     = $stockStmt->fetch();
        $availableQty = $stockRow ? (int)$stockRow['quantity'] : 0;

        $alreadyInBasket = 0;
        if (isset($_SESSION['basket'][$productId])) {
            $alreadyInBasket = (int)$_SESSION['basket'][$productId]['quantity'];
        }

        $totalRequested = $alreadyInBasket + $requestedQty;

        if ($totalRequested > $availableQty) {
            $remaining = $availableQty - $alreadyInBasket;
            $errors[]  = 'Requested quantity (' . $requestedQty . ') exceeds available stock.'
                       . ' You have ' . $alreadyInBasket . ' in your basket and '
                       . $remaining . ' remaining in stock.';
        } else {
            if (isset($_SESSION['basket'][$productId])) {
                $_SESSION['basket'][$productId]['quantity'] = $totalRequested;
            } else {
                $_SESSION['basket'][$productId] = [
                    'product_id'    => $productId,
                    'product_name'  => $product['product_name'],
                    'unit_price'    => (float)$product['price'],
                    'quantity'      => $requestedQty,
                    'default_photo' => $product['default_photo'],
                ];
            }

            header('Location: basket.php');
            exit;
        }
    }
}

require_once 'header.inc.php';
?>

<main>
    <h2>Add to Basket</h2>

    <?php if (!empty($errors)): ?>
        <section class="form-card error-summary">
            <h3>Error:</h3>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
            <p><a href="products.php" class="btn btn-neutral">Back to Products</a></p>
        </section>

    <?php elseif ($product !== null): ?>

        <section class="form-card">
            <figure>
                <img src="images/<?php echo htmlspecialchars($product['default_photo']); ?>"
                     alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                     width="150">
            </figure>

            <form method="post" action="add_to_basket.php?id=<?php echo $productId; ?>" class="simple-form">

                <fieldset>
                    <legend>Add Item to Basket</legend>

                    <p>
                        <label for="pid_disp">Product ID:</label><br>
                        <input type="text" id="pid_disp"
                               value="<?php echo (int)$product['product_id']; ?>" disabled>
                    </p>

                    <p>
                        <label for="pname_disp">Product Name:</label><br>
                        <input type="text" id="pname_disp"
                               value="<?php echo htmlspecialchars($product['product_name']); ?>" disabled>
                    </p>

                    <p>
                        <label for="price_disp">Unit Price:</label><br>
                        <input type="text" id="price_disp"
                               value="$<?php echo number_format((float)$product['price'], 2); ?>" disabled>
                    </p>

                    <p>
                        <label for="quantity">Quantity:</label><br>
                        <input type="number" id="quantity" name="quantity"
                               value="1" min="1"
                               max="<?php echo (int)$product['quantity']; ?>"
                               required>
                        <em>(<?php echo (int)$product['quantity']; ?> available in stock)</em>
                    </p>
                </fieldset>

                <p class="button-bar">
                    <input type="submit" class="btn btn-basket" value="Add to Basket">
                    <a href="products.php" class="btn btn-neutral">Cancel</a>
                </p>

            </form>
        </section>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
