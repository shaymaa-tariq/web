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
    <p><a href="products.php" class="btn btn-neutral">Back to Products</a></p>

<?php else: ?>

  <section class="detail-card">
    <h2><?php echo htmlspecialchars($product->getProductName()); ?></h2>

    <img class="detail-main-photo" src="images/<?php echo htmlspecialchars($product->getDefaultPhoto()); ?>"
         alt="<?php echo htmlspecialchars($product->getProductName()); ?>" width="300">

    <div class="detail-photos">
        <?php
        $def = $product->getDefaultPhoto();
        foreach ([$product->getPhoto1(), $product->getPhoto2(), $product->getPhoto3()] as $ph):
            $thumbCls = ($ph === $def) ? 'detail-thumb-active' : 'detail-thumb';
        ?>
            <img class="<?php echo $thumbCls; ?>"
                 src="images/<?php echo htmlspecialchars($ph); ?>"
                 alt="Product photo" width="100">
        <?php endforeach; ?>
    </div>

    <form method="post" action="edit.php" class="styled-form detail-form">

        <input type="hidden" name="product_id"
               value="<?php echo $product->getProductId(); ?>">

        <fieldset>
            <legend>Product Details</legend>

            <div class="form-row">
                <label>Product ID</label>
                <div class="form-field">
                    <input type="text" value="<?php echo $product->getProductId(); ?>" disabled>
                </div>
            </div>

            <div class="form-row">
                <label>Product Name</label>
                <div class="form-field">
                    <input type="text" value="<?php echo htmlspecialchars($product->getProductName()); ?>" disabled>
                </div>
            </div>

            <div class="form-row">
                <label>Category</label>
                <div class="form-field">
                    <select disabled>
                        <option><?php echo htmlspecialchars($product->getCategory()); ?></option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <label>Description</label>
                <div class="form-field">
                    <textarea name="description" <?php echo $isEmployee ? '' : 'disabled'; ?>><?php echo htmlspecialchars($product->getDescription()); ?></textarea>
                </div>
            </div>

            <div class="form-row">
                <label>Price ($)</label>
                <div class="form-field">
                    <input type="number" step="0.01" name="price"
                           value="<?php echo $product->getPrice(); ?>"
                           <?php echo $isEmployee ? '' : 'disabled'; ?>>
                </div>
            </div>

            <div class="form-row">
                <label>Quantity</label>
                <div class="form-field">
                    <input type="number" name="quantity"
                           value="<?php echo $product->getQuantity(); ?>"
                           <?php echo $isEmployee ? '' : 'disabled'; ?>>
                </div>
            </div>

            <div class="form-row">
                <label>Rating</label>
                <div class="form-field">
                    <input type="text" value="<?php echo $product->getRating(); ?>" disabled>
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Default Photo</legend>
            <div class="radio-field">
                <label class="radio-inline">
                    <input type="radio" name="default_photo" value="1"
                        <?php echo ($product->getDefaultPhoto() == $product->getPhoto1()) ? 'checked' : ''; ?>
                        <?php echo $isEmployee ? '' : 'disabled'; ?>>
                    Photo 1
                </label>
                <label class="radio-inline">
                    <input type="radio" name="default_photo" value="2"
                        <?php echo ($product->getDefaultPhoto() == $product->getPhoto2()) ? 'checked' : ''; ?>
                        <?php echo $isEmployee ? '' : 'disabled'; ?>>
                    Photo 2
                </label>
                <label class="radio-inline">
                    <input type="radio" name="default_photo" value="3"
                        <?php echo ($product->getDefaultPhoto() == $product->getPhoto3()) ? 'checked' : ''; ?>
                        <?php echo $isEmployee ? '' : 'disabled'; ?>>
                    Photo 3
                </label>
            </div>
        </fieldset>

        <div class="form-actions detail-actions">
            <a href="products.php" class="btn btn-neutral">Back to Products</a>
            <?php if ($isEmployee): ?>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            <?php else: ?>
                <a href="add_to_basket.php?id=<?php echo $product->getProductId(); ?>" class="btn btn-basket">Add to Basket</a>
            <?php endif; ?>
        </div>

    </form>
  </section>

<?php endif; ?>

</main>

<?php require_once 'footer.inc.php'; ?>