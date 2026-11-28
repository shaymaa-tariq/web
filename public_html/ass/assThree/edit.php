<?php
session_start();
require_once 'dbconfig.inc.php';
require_once 'Product.class.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['role'] !== 'employee') {
    $_SESSION['return_url'] = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : 'products.php';
    header('Location: login.php');
    exit;
}

$errors    = [];
$success   = false;
$productId = 0;
$product   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
} else {
    $productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
}

if ($productId <= 0) {
    $errors[] = 'No product ID specified.';
} else {
    $stmt = $pdo->prepare(
        'SELECT product_id, product_name, category, description, price, quantity,
                rating, photo1, photo2, photo3, default_photo
         FROM products
         WHERE product_id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetchObject('Product');

    if (!($product instanceof Product)) {
        $errors[] = 'Product with ID ' . $productId . ' was not found.';
        $product  = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $product !== null) {

    $newPrice       = trim($_POST['price']         ?? '');
    $newQuantity    = trim($_POST['quantity']       ?? '');
    $newDescription = trim($_POST['description']   ?? '');
    $newDefaultSlot = trim($_POST['default_photo'] ?? '1');

    if ($newPrice === '') {
        $errors[] = 'Price is required.';
    } elseif (!is_numeric($newPrice) || (float)$newPrice <= 0) {
        $errors[] = 'Price must be a positive number.';
    }

    if ($newQuantity === '') {
        $errors[] = 'Quantity is required.';
    } elseif (!ctype_digit($newQuantity) || (int)$newQuantity < 0) {
        $errors[] = 'Quantity must be a non-negative integer.';
    }

    if ($newDescription === '') {
        $errors[] = 'Description is required.';
    }

    if (!in_array($newDefaultSlot, ['1', '2', '3'])) {
        $newDefaultSlot = '1';
    }

    $updatedPhotos = [
        'photo1' => $product->getPhoto1(),
        'photo2' => $product->getPhoto2(),
        'photo3' => $product->getPhoto3(),
    ];

    $fileErrors = [];
    foreach ([1, 2, 3] as $slot) {
        $fieldName = 'replace_photo' . $slot;
        if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
                $fileErrors[] = 'Photo ' . $slot . ' upload failed (error code ' . $_FILES[$fieldName]['error'] . ').';
            } elseif ($_FILES[$fieldName]['type'] !== 'image/jpeg') {
                $fileErrors[] = 'Replacement Photo ' . $slot . ' must be a JPEG image (image/jpeg).';
            }
        }
    }
    $errors = array_merge($errors, $fileErrors);

    if (empty($errors)) {
        foreach ([1, 2, 3] as $slot) {
            $fieldName = 'replace_photo' . $slot;
            if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
                $newFilename = $productId . '_' . $slot . '.jpeg';
                $destPath    = 'images/' . $newFilename;
                if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $destPath)) {
                    $updatedPhotos['photo' . $slot] = $newFilename;
                } else {
                    $errors[] = 'Failed to save replacement photo ' . $slot . '. Please try again.';
                }
            }
        }
    }

    if (empty($errors)) {
        $slotToKey        = ['1' => 'photo1', '2' => 'photo2', '3' => 'photo3'];
        $defaultPhotoFile = $updatedPhotos[$slotToKey[$newDefaultSlot]];

        $upd = $pdo->prepare(
            'UPDATE products
             SET price         = :price,
                 quantity      = :quantity,
                 description   = :description,
                 photo1        = :photo1,
                 photo2        = :photo2,
                 photo3        = :photo3,
                 default_photo = :default_photo
             WHERE product_id = :id'
        );
        $upd->execute([
            ':price'         => (float)$newPrice,
            ':quantity'      => (int)$newQuantity,
            ':description'   => $newDescription,
            ':photo1'        => $updatedPhotos['photo1'],
            ':photo2'        => $updatedPhotos['photo2'],
            ':photo3'        => $updatedPhotos['photo3'],
            ':default_photo' => $defaultPhotoFile,
            ':id'            => $productId,
        ]);

        $stmt2 = $pdo->prepare(
            'SELECT product_id, product_name, category, description, price, quantity,
                    rating, photo1, photo2, photo3, default_photo
             FROM products WHERE product_id = :id LIMIT 1'
        );
        $stmt2->execute([':id' => $productId]);
        $fetched = $stmt2->fetchObject('Product');
        if ($fetched instanceof Product) {
            $product = $fetched;
        }

        $success = true;
    }
}

$currentDefaultSlot = '1';
if ($product !== null) {
    if ($product->getDefaultPhoto() === $product->getPhoto2()) {
        $currentDefaultSlot = '2';
    } elseif ($product->getDefaultPhoto() === $product->getPhoto3()) {
        $currentDefaultSlot = '3';
    }
}

require_once 'header.inc.php';
?>

<main>
    <h2>Edit Product</h2>

    <?php if ($success): ?>
        <section class="form-card success-message">
            <p><strong>Product updated successfully.</strong></p>
        </section>
    <?php endif; ?>

    <?php if (!empty($errors) && $product === null): ?>
        <section class="form-card error-summary">
            <p><?php echo htmlspecialchars($errors[0]); ?></p>
            <p><a href="products.php" class="btn btn-neutral">Back to Products</a></p>
        </section>

    <?php elseif ($product !== null): ?>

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

        <section class="form-card">
            <form method="post" action="edit.php" enctype="multipart/form-data" class="simple-form">

                <input type="hidden" name="product_id"
                       value="<?php echo (int)$product->getProductId(); ?>">

                <fieldset>
                    <legend>Product Details</legend>

                    <p>
                        <label for="product_id_disp">Product ID:</label><br>
                        <input type="text" id="product_id_disp"
                               value="<?php echo (int)$product->getProductId(); ?>"
                               disabled>
                    </p>

                    <p>
                        <label for="product_name_disp">Product Name:</label><br>
                        <input type="text" id="product_name_disp"
                               value="<?php echo htmlspecialchars($product->getProductName()); ?>"
                               disabled>
                    </p>

                    <p>
                        <label for="category_disp">Category:</label><br>
                        <select id="category_disp" disabled>
                            <option selected>
                                <?php echo htmlspecialchars($product->getCategory()); ?>
                            </option>
                        </select>
                    </p>

                    <p>
                        <label for="rating_disp">Rating:</label><br>
                        <input type="text" id="rating_disp"
                               value="<?php echo htmlspecialchars($product->getRating()); ?>"
                               disabled>
                    </p>

                    <p>
                        <label for="price">Price ($): <span>*</span></label><br>
                        <input type="number" id="price" name="price"
                               value="<?php echo htmlspecialchars($product->getPrice()); ?>"
                               min="1.00" required>
                    </p>

                    <p>
                        <label for="quantity">Quantity: <span>*</span></label><br>
                        <input type="number" id="quantity" name="quantity"
                               value="<?php echo (int)$product->getQuantity(); ?>"
                               min="0" required>
                    </p>

                    <p>
                        <label for="description">Description: <span>*</span></label><br>
                        <textarea id="description" name="description" rows="5" cols="60"
                                  required><?php echo htmlspecialchars($product->getDescription()); ?></textarea>
                    </p>
                </fieldset>

                <fieldset>
                    <legend>Photos</legend>

                    <p>Current Photos:</p>
                    <div class="edit-photos">
                        <figure>
                            <img src="images/<?php echo htmlspecialchars($product->getPhoto1()); ?>"
                                 alt="Photo 1" width="150">
                            <figcaption>Photo 1: <?php echo htmlspecialchars($product->getPhoto1()); ?></figcaption>
                        </figure>
                        <figure>
                            <img src="images/<?php echo htmlspecialchars($product->getPhoto2()); ?>"
                                 alt="Photo 2" width="150">
                            <figcaption>Photo 2: <?php echo htmlspecialchars($product->getPhoto2()); ?></figcaption>
                        </figure>
                        <figure>
                            <img src="images/<?php echo htmlspecialchars($product->getPhoto3()); ?>"
                                 alt="Photo 3" width="150">
                            <figcaption>Photo 3: <?php echo htmlspecialchars($product->getPhoto3()); ?></figcaption>
                        </figure>
                    </div>

                    <p>
                        <label for="replace_photo1">Replace Photo 1 (optional, JPEG only):</label><br>
                        <input type="file" id="replace_photo1" name="replace_photo1" accept="image/jpeg">
                    </p>
                    <p>
                        <label for="replace_photo2">Replace Photo 2 (optional, JPEG only):</label><br>
                        <input type="file" id="replace_photo2" name="replace_photo2" accept="image/jpeg">
                    </p>
                    <p>
                        <label for="replace_photo3">Replace Photo 3 (optional, JPEG only):</label><br>
                        <input type="file" id="replace_photo3" name="replace_photo3" accept="image/jpeg">
                    </p>

                    <fieldset>
                        <legend>Default Photo</legend>
                        <label>
                            <input type="radio" name="default_photo" value="1"
                                   <?php echo ($currentDefaultSlot === '1') ? 'checked' : ''; ?>>
                            Photo 1
                        </label><br>
                        <label>
                            <input type="radio" name="default_photo" value="2"
                                   <?php echo ($currentDefaultSlot === '2') ? 'checked' : ''; ?>>
                            Photo 2
                        </label><br>
                        <label>
                            <input type="radio" name="default_photo" value="3"
                                   <?php echo ($currentDefaultSlot === '3') ? 'checked' : ''; ?>>
                            Photo 3
                        </label>
                    </fieldset>
                </fieldset>

                <p class="button-bar"><input type="submit" class="btn btn-primary" value="Save Changes"></p>

            </form>
        </section>

    <?php endif; ?>

    <p><a href="products.php" class="btn btn-neutral">Back to Products</a></p>
</main>

<?php require_once 'footer.inc.php'; ?>