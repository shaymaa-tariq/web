<?php

session_start();
require_once 'dbconfig.inc.php';
require_once 'Product.class.php';

$allowedSortCols = ['product_id', 'price', 'category'];

$defaultState = [
    'name'         => '',
    'max_price'    => '',
    'category'     => '',
    'sort_col'     => 'product_id',
    'sort_dir'     => 'ASC',
    'current_page' => 1,
    'per_page'     => 5,
];

if (isset($_SESSION['product_search_state'])) {
    $savedState = json_decode($_SESSION['product_search_state'], true);
    $state = (is_array($savedState)) ? array_merge($defaultState, $savedState) : $defaultState;
} else {
    $state = $defaultState;
}

if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    $state = $defaultState;
    unset($_SESSION['product_search_state']);
    header('Location: products.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $state['name']         = trim($_POST['name']      ?? '');
    $state['max_price']    = trim($_POST['max_price'] ?? '');
    $state['category']     = trim($_POST['category']  ?? '');
    $state['current_page'] = 1;
    $perPagePost = isset($_POST['per_page']) ? (int)$_POST['per_page'] : 5;
    $state['per_page'] = in_array($perPagePost, [5, 10, 15, 20, 0]) ? $perPagePost : 5;
}

if (isset($_GET['sort_col']) && in_array($_GET['sort_col'], $allowedSortCols)) {
    $newCol = $_GET['sort_col'];
    if ($state['sort_col'] === $newCol) {
        $state['sort_dir'] = ($state['sort_dir'] === 'ASC') ? 'DESC' : 'ASC';
    } else {
        $state['sort_col'] = $newCol;
        $state['sort_dir'] = 'ASC';
    }
    $state['current_page'] = 1;
}

if (isset($_GET['page'])) {
    $state['current_page'] = max(1, (int)$_GET['page']);
}

if (isset($_GET['per_page'])) {
    $pp = (int)$_GET['per_page'];
    $state['per_page'] = in_array($pp, [5, 10, 15, 20, 0]) ? $pp : 5;
    $state['current_page'] = 1;
}

$_SESSION['product_search_state'] = json_encode($state);

$whereClauses = [];
$params       = [];

if ($state['name'] !== '') {
    $whereClauses[] = 'product_name LIKE :name';
    $params[':name'] = '%' . $state['name'] . '%';
}
if ($state['max_price'] !== '' && is_numeric($state['max_price'])) {
    $whereClauses[] = 'price <= :max_price';
    $params[':max_price'] = (float)$state['max_price'];
}
if ($state['category'] !== '') {
    $whereClauses[] = 'category = :category';
    $params[':category'] = $state['category'];
}

$whereSQL = empty($whereClauses) ? '' : ('WHERE ' . implode(' AND ', $whereClauses));

$sortCol = in_array($state['sort_col'], $allowedSortCols) ? $state['sort_col'] : 'product_id';
$sortDir = ($state['sort_dir'] === 'DESC') ? 'DESC' : 'ASC';

$countSQL  = 'SELECT COUNT(*) FROM products ' . $whereSQL;
$countStmt = $pdo->prepare($countSQL);
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();

$perPage = (int)$state['per_page'];
if ($perPage <= 0) {
    $totalPages  = 1;
    $currentPage = 1;
    $offset      = 0;
    $limitSQL    = '';
} else {
    $totalPages  = ($totalRecords > 0) ? (int)ceil($totalRecords / $perPage) : 1;
    $currentPage = min(max(1, (int)$state['current_page']), $totalPages);
    $state['current_page'] = $currentPage;
    $_SESSION['product_search_state'] = json_encode($state);
    $offset   = ($currentPage - 1) * $perPage;
    $limitSQL = 'LIMIT :limit OFFSET :offset';
}

$sql = 'SELECT product_id, product_name, category, description, price, quantity,
               rating, photo1, photo2, photo3, default_photo
        FROM products
        ' . $whereSQL . '
        ORDER BY ' . $sortCol . ' ' . $sortDir . '
        ' . $limitSQL;

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}

if ($limitSQL !== '') {
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_CLASS | PDO::FETCH_PROPS_LATE, 'Product');

$catStmt = $pdo->prepare('SELECT DISTINCT category FROM products ORDER BY category ASC');
$catStmt->execute();
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

function buildUrl($overrides = []) {
    global $state;
    $p = array_merge([
        'sort_col' => $state['sort_col'],
        'sort_dir' => $state['sort_dir'],
        'page'     => $state['current_page'],
        'per_page' => $state['per_page'],
    ], $overrides);
    return 'products.php?' . http_build_query($p);
}

function sortLink($col, $label) {
    global $state;
    $newDir = ($state['sort_col'] === $col && $state['sort_dir'] === 'ASC') ? 'DESC' : 'ASC';
    $arrow  = '';
    if ($state['sort_col'] === $col) {
        $arrow = ($state['sort_dir'] === 'ASC') ? ' &#9650;' : ' &#9660;';
    }
    $url = 'products.php?' . http_build_query([
        'sort_col' => $col,
        'page'     => 1,
        'per_page' => $state['per_page'],
    ]);
    return '<a href="' . htmlspecialchars($url) . '">' . htmlspecialchars($label) . $arrow . '</a>';
}

require_once 'header.inc.php';
?>

<main>
    <h2>Products</h2>

    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && $_SESSION['role'] === 'employee'): ?>
        <p><a href="add.php">Add Product</a></p>
    <?php endif; ?>

    <section>
        <h3>Advanced Product Search</h3>
        <form method="post" action="products.php">

            <fieldset>
                <legend>Filter Products</legend>

                <p>
                    <label for="search_name">Product Name:</label><br>
                    <input type="text" id="search_name" name="name"
                           placeholder="Product Name"
                           value="<?php echo htmlspecialchars($state['name']); ?>">
                </p>

                <p>
                    <label for="max_price">Maximum Price ($):</label><br>
                    <input type="number" id="max_price" name="max_price"
                           placeholder="Max Price"  min="0"
                           value="<?php echo htmlspecialchars($state['max_price']); ?>">
                </p>

                <p>
                    <label for="filter_category">Category:</label><br>
                    <select id="filter_category" name="category">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo ($state['category'] === $cat) ? ' selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label for="per_page_select">Items per page:</label><br>
                    <select id="per_page_select" name="per_page">
                        <?php foreach ([5, 10, 15, 20, 0] as $pp): ?>
                            <option value="<?php echo $pp; ?>"
                                <?php echo ((int)$state['per_page'] === $pp) ? ' selected' : ''; ?>>
                                <?php echo ($pp === 0) ? 'All' : $pp; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <input type="submit" value="Filter">
                    &nbsp;
                    <a href="products.php?reset=1">Reset / Show All</a>
                </p>
            </fieldset>

        </form>
    </section>

    <section>
        <h3>Product Results</h3>

        <?php if ($totalRecords === 0): ?>
            <p>No products found matching your search criteria.</p>
        <?php else: ?>

            <table border="1">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th><?php echo sortLink('product_id', 'Product ID'); ?></th>
                        <th>Product Name</th>
                        <th><?php echo sortLink('category', 'Category'); ?></th>
                        <th><?php echo sortLink('price', 'Price'); ?></th>
                        <th>Quantity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <?php echo $product->displayInTable(); ?>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p>
                Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?>
                &nbsp;|&nbsp; Total: <?php echo $totalRecords; ?> products
            </p>
            <p>
                <?php if ($currentPage > 1): ?>
                    <a href="<?php echo htmlspecialchars(buildUrl(['page' => $currentPage - 1])); ?>">Previous</a>
                    &nbsp;
                <?php endif; ?>
                <?php if ($perPage > 0 && $currentPage < $totalPages): ?>
                    <a href="<?php echo htmlspecialchars(buildUrl(['page' => $currentPage + 1])); ?>">Next</a>
                <?php endif; ?>
            </p>

        <?php endif; ?>
    </section>
</main>

<?php require_once 'footer.inc.php'; ?>
