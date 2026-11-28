<?php
session_start();
require_once 'dbconfig.inc.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || $_SESSION['role'] !== 'employee') {
    $_SESSION['return_url'] = 'add.php';
    header('Location: login.php');
    exit;
}

$errors   = [];
$formData = [
    'product_name'  => '',
    'category'      => '',
    'price'         => '',
    'quantity'      => '',
    'rating'        => '',
    'description'   => '',
    'default_photo' => '1',
];
$success = false;
$newProductId = null;

$predefinedCategories = [
    'Embroidery',
    'Cushions',
    'Wall Art',
    'Clothing',
    'Accessories',
    'Home Decor',
    'Bags',
    'Tableware',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $formData['product_name']  = trim($_POST['product_name']  ?? '');
    $formData['category']      = trim($_POST['category']      ?? '');
    $formData['price']         = trim($_POST['price']         ?? '');
    $formData['quantity']      = trim($_POST['quantity']      ?? '');
    $formData['rating']        = trim($_POST['rating']        ?? '');
    $formData['description']   = trim($_POST['description']   ?? '');
    $formData['default_photo'] = trim($_POST['default_photo'] ?? '1');

    if ($formData['product_name'] === '') {
        $errors[] = 'Product name is required.';
    }

    if ($formData['category'] === '' || !in_array($formData['category'], $predefinedCategories)) {
        $errors[] = 'A valid category is required.';
    }

    if ($formData['price'] === '') {
        $errors[] = 'Price is required.';
    } elseif (!is_numeric($formData['price']) || (float)$formData['price'] <= 0) {
        $errors[] = 'Price must be a positive number.';
    }

    if ($formData['quantity'] === '') {
        $errors[] = 'Quantity is required.';
    } elseif (!ctype_digit($formData['quantity']) || (int)$formData['quantity'] < 0) {
        $errors[] = 'Quantity must be a non-negative integer.';
    }

    if ($formData['rating'] === '') {
        $errors[] = 'Rating is required.';
    } elseif (!is_numeric($formData['rating']) || (float)$formData['rating'] < 1 || (float)$formData['rating'] > 5) {
        $errors[] = 'Rating must be a number between 1 and 5.';
    }

    if ($formData['description'] === '') {
        $errors[] = 'Description is required.';
    }

    if (!in_array($formData['default_photo'], ['1', '2', '3'])) {
        $formData['default_photo'] = '1';
    }

    $photoFields  = ['photo1' => 1, 'photo2' => 2, 'photo3' => 3];
    $uploadErrors = [];

    foreach ($photoFields as $fieldName => $num) {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            $uploadErrors[] = 'Photo ' . $num . ' is required.';
        } elseif ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors[] = 'Photo ' . $num . ' upload failed (error code ' . $_FILES[$fieldName]['error'] . ').';
        } elseif ($_FILES[$fieldName]['type'] !== 'image/jpeg') {
            $uploadErrors[] = 'Photo ' . $num . ' must be a JPEG image (image/jpeg).';
        }
    }

    $errors = array_merge($errors, $uploadErrors);

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO products
                (product_name, category, description, price, quantity, rating,
                 photo1, photo2, photo3, default_photo)
             VALUES
                (:product_name, :category, :description, :price, :quantity, :rating,
                 :photo1, :photo2, :photo3, :default_photo)'
        );

        $stmt->execute([
            ':product_name'  => $formData['product_name'],
            ':category'      => $formData['category'],
            ':description'   => $formData['description'],
            ':price'         => (float)$formData['price'],
            ':quantity'      => (int)$formData['quantity'],
            ':rating'        => (float)$formData['rating'],
            ':photo1'        => 'placeholder1.jpeg',
            ':photo2'        => 'placeholder2.jpeg',
            ':photo3'        => 'placeholder3.jpeg',
            ':default_photo' => 'placeholder1.jpeg',
        ]);

        $newProductId = (int)$pdo->lastInsertId();

        $finalPhoto1 = $newProductId . '_1.jpeg';
        $finalPhoto2 = $newProductId . '_2.jpeg';
        $finalPhoto3 = $newProductId . '_3.jpeg';

        $photoFilenames = [
            'photo1' => $finalPhoto1,
            'photo2' => $finalPhoto2,
            'photo3' => $finalPhoto3,
        ];

        $moveErrors = [];
        foreach ($photoFields as $fieldName => $num) {
            $destPath = 'images/' . $photoFilenames[$fieldName];
            if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $destPath)) {
                $moveErrors[] = 'Failed to save Photo ' . $num . '. Please try again.';
            }
        }

        if (!empty($moveErrors)) {
            $del = $pdo->prepare('DELETE FROM products WHERE product_id = :id');
            $del->execute([':id' => $newProductId]);
            $errors = array_merge($errors, $moveErrors);
        } else {
            $defaultPhotoFile = $photoFilenames['photo' . $formData['default_photo']];

            $upd = $pdo->prepare(
                'UPDATE products
                 SET photo1 = :photo1, photo2 = :photo2, photo3 = :photo3,
                     default_photo = :default_photo
                 WHERE product_id = :id'
            );
            $upd->execute([
                ':photo1'        => $finalPhoto1,
                ':photo2'        => $finalPhoto2,
                ':photo3'        => $finalPhoto3,
                ':default_photo' => $defaultPhotoFile,
                ':id'            => $newProductId,
            ]);

            $success = true;
        }
    }
}

require_once 'header.inc.php';
?>

<main>
    <h2>Add New Product</h2>

    <?php if ($success): ?>
        <section class="form-card">
            <h3>Product Added Successfully!</h3>
            <p>The new product has been added with ID: <strong><?php echo $newProductId; ?></strong></p>
            <p class="button-bar">
                <a href="view.php?id=<?php echo $newProductId; ?>" class="btn btn-neutral">View Product</a>
                <a href="products.php" class="btn btn-neutral">Back to Products</a>
                <a href="add.php" class="btn btn-primary">Add Another Product</a>
            </p>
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

        <section class="form-card">
            <form method="post" action="add.php" enctype="multipart/form-data" class="simple-form">

                <fieldset>
                    <legend>Product Information</legend>

                    <p>
                        <label for="product_name">Product Name: <span>*</span></label><br>
                        <input type="text" id="product_name" name="product_name"
                               value="<?php echo htmlspecialchars($formData['product_name']); ?>"
                               required>
                    </p>

                    <p>
                        <label for="category">Category: <span>*</span></label><br>
                        <select id="category" name="category" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($predefinedCategories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>"
                                    <?php echo ($formData['category'] === $cat) ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>

                    <p>
                        <label for="price">Price ($): <span>*</span></label><br>
                        <input type="number" id="price" name="price"
                               value="<?php echo htmlspecialchars($formData['price']); ?>"
                                min="0.01" step="0.1" required>
                    </p>

                    <p>
                        <label for="quantity">Quantity: <span>*</span></label><br>
                        <input type="number" id="quantity" name="quantity"
                               value="<?php echo htmlspecialchars($formData['quantity']); ?>"
                               min="0" required>
                    </p>

                    <p>
                        <label for="rating">Rating (1–5): <span>*</span></label><br>
                        <input type="number" id="rating" name="rating"
                               value="<?php echo htmlspecialchars($formData['rating']); ?>"
                                min="1" max="5" step="0.1" required>
                    </p>

                    <p>
                        <label for="description">Description: <span>*</span></label><br>
                        <textarea id="description" name="description" rows="5" cols="60" required><?php echo htmlspecialchars($formData['description']); ?></textarea>
                    </p>
                </fieldset>

                <fieldset>
                    <legend>Product Photos (JPEG only — all required)</legend>

                    <p>
                        <label for="photo1">Photo 1: <span>*</span></label><br>
                        <input type="file" id="photo1" name="photo1" accept="image/jpeg" required>
                    </p>

                    <p>
                        <label for="photo2">Photo 2: <span>*</span></label><br>
                        <input type="file" id="photo2" name="photo2" accept="image/jpeg" required>
                    </p>

                    <p>
                        <label for="photo3">Photo 3: <span>*</span></label><br>
                        <input type="file" id="photo3" name="photo3" accept="image/jpeg" required>
                    </p>

                    <fieldset>
                        <legend>Default Photo</legend>
                        <label><input type="radio" name="default_photo" value="1"
                            <?php echo ($formData['default_photo'] === '1') ? ' checked' : ''; ?>> Photo 1</label><br>
                        <label><input type="radio" name="default_photo" value="2"
                            <?php echo ($formData['default_photo'] === '2') ? ' checked' : ''; ?>> Photo 2</label><br>
                        <label><input type="radio" name="default_photo" value="3"
                            <?php echo ($formData['default_photo'] === '3') ? ' checked' : ''; ?>> Photo 3</label>
                    </fieldset>
                </fieldset>

                <p class="button-bar"><input type="submit" class="btn btn-primary" value="Insert Product"></p>

            </form>
        </section>

    <?php endif; ?>

    <p><a href="products.php" class="btn btn-neutral">Back to Products</a></p>
</main>

<?php require_once 'footer.inc.php'; ?>
