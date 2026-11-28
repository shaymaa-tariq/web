<?php
session_start();
require_once 'dbconfig.inc.php';
require_once 'Product.class.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
$error = '';

if ($productId <= 0) {
    $error = 'No product ID provided.';
} else {

    $stmt = $pdo->prepare(
        'SELECT product_id, product_name, category, description, price, quantity,
                rating, photo1, photo2, photo3, default_photo
         FROM products
         WHERE product_id = :id
         LIMIT 1'
    );

    $stmt->execute([':id' => $productId]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $product = new Product();
        $product->setProductId($row['product_id']);
        $product->setProductName($row['product_name']);
        $product->setCategory($row['category']);
        $product->setDescription($row['description']);
        $product->setPrice($row['price']);
        $product->setQuantity($row['quantity']);
        $product->setRating($row['rating']);
        $product->setPhoto1($row['photo1']);
        $product->setPhoto2($row['photo2']);
        $product->setPhoto3($row['photo3']);
        $product->setDefaultPhoto($row['default_photo']);
    } else {
        $error = 'Product not found.';
    }
}

$isEmployee =
    isset($_SESSION['logged_in']) &&
    $_SESSION['logged_in'] === true &&
    isset($_SESSION['role']) &&
    $_SESSION['role'] === 'employee';

require_once 'header.inc.php';
?>

<main>

<?php if ($error): ?>

    <h2>Product Not Found</h2>
    <p><?php echo htmlspecialchars($error); ?></p>
    <p><a href="products.php">Back to Products</a></p>

<?php else: ?>

    <h2><?php echo htmlspecialchars($product->getProductName()); ?></h2>

    <img src="images/<?php echo htmlspecialchars($product->getDefaultPhoto()); ?>"
         width="300">

    <form method="post" action="edit.php">

        <input type="hidden" name="product_id"
               value="<?php echo $product->getProductId(); ?>">

        <fieldset>
            <legend>Product Details</legend>

            <p>
                Product ID:<br>
                <input type="text" value="<?php echo $product->getProductId(); ?>" disabled>
            </p>

            <p>
                Product Name:<br>
                <input type="text" value="<?php echo htmlspecialchars($product->getProductName()); ?>" disabled>
            </p>

            <p>
                Category:<br>
                <select disabled>
                    <option><?php echo htmlspecialchars($product->getCategory()); ?></option>
                </select>
            </p>

            <p>
                Description:<br>
                <textarea name="description" <?php echo $isEmployee ? '' : 'disabled'; ?>>
                    <?php echo htmlspecialchars($product->getDescription()); ?>
                </textarea>
            </p>

            <p>
                Price:<br>
                <input type="number" step="0.01"
                       name="price"
                       value="<?php echo $product->getPrice(); ?>"
                       <?php echo $isEmployee ? '' : 'disabled'; ?>>
            </p>

            <p>
                Quantity:<br>
                <input type="number"
                       name="quantity"
                       value="<?php echo $product->getQuantity(); ?>"
                       <?php echo $isEmployee ? '' : 'disabled'; ?>>
            </p>

            <p>
                Rating:<br>
                <input type="text" value="<?php echo $product->getRating(); ?>" disabled>
            </p>
        </fieldset>

        <fieldset>
            <legend>Photos</legend>

            <label>
                <input type="radio" name="default_photo" value="1"
                    <?php echo ($product->getDefaultPhoto() == $product->getPhoto1()) ? 'checked' : ''; ?>
                    <?php echo $isEmployee ? '' : 'disabled'; ?>>
                Photo 1
            </label>

            <label>
                <input type="radio" name="default_photo" value="2"
                    <?php echo ($product->getDefaultPhoto() == $product->getPhoto2()) ? 'checked' : ''; ?>
                    <?php echo $isEmployee ? '' : 'disabled'; ?>>
                Photo 2
            </label>

            <label>
                <input type="radio" name="default_photo" value="3"
                    <?php echo ($product->getDefaultPhoto() == $product->getPhoto3()) ? 'checked' : ''; ?>
                    <?php echo $isEmployee ? '' : 'disabled'; ?>>
                Photo 3
            </label>
        </fieldset>

        <?php if ($isEmployee): ?>
            <button type="submit">Save Changes</button>
        <?php endif; ?>

    </form>

    <?php if (!$isEmployee): ?>
        <p>
            <a href="add_to_basket.php?id=<?php echo $product->getProductId(); ?>">
                Add to Basket
            </a>
        </p>
    <?php endif; ?>

    <p><a href="products.php">Back to Products</a></p>

<?php endif; ?>

</main>

<?php require_once 'footer.inc.php'; ?>