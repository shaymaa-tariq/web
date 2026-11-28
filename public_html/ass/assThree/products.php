<?php

session_start();
require_once 'dbconfig.inc.php';
require_once 'Product.class.php';

$allowedSortCols = ['product_id', 'price', 'category'];

$PER_PAGE = 10;

$defaultState = [
    'name'         => '',
    'max_price'    => '',
    'category'     => '',
    'sort_col'     => 'product_id',
    'sort_dir'     => 'ASC',
    'current_page' => 1,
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
}


if (isset($_GET['sort_col']) && in_array($_GET['sort_col'], $allowedSortCols)
    && !isset($_GET['page'])) {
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

$perPage     = $PER_PAGE;
$totalPages  = ($totalRecords > 0) ? (int)ceil($totalRecords / $perPage) : 1;
$currentPage = min(max(1, (int)$state['current_page']), $totalPages);
$state['current_page'] = $currentPage;
$_SESSION['product_search_state'] = json_encode($state);
$offset = ($currentPage - 1) * $perPage;


$sql = 'SELECT product_id, product_name, category, description, price, quantity,
               rating, photo1, photo2, photo3, default_photo
        FROM products
        ' . $whereSQL . '
        ORDER BY ' . $sortCol . ' ' . $sortDir . '
        LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_CLASS, 'Product');

$catStmt = $pdo->prepare('SELECT DISTINCT category FROM products ORDER BY category ASC');
$catStmt->execute();
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

function buildUrl($overrides = []) {
    global $state;
    $p = array_merge([
        'sort_col' => $state['sort_col'],
        'sort_dir' => $state['sort_dir'],
        'page'     => $state['current_page'],
    ], $overrides);
    return 'products.php?' . http_build_query($p);
}

function sortLink($col, $label) {
    global $state;
    $arrow = '';
    if ($state['sort_col'] === $col) {
        $arrow = ($state['sort_dir'] === 'ASC') ? ' &#9650;' : ' &#9660;';
    }
  
    $url = 'products.php?' . http_build_query([
        'sort_col' => $col,
    ]);
    return '<a href="' . htmlspecialchars($url) . '">' . htmlspecialchars($label) . $arrow . '</a>';
}

$bodyClass = 'sidebar'; 
require_once 'header.inc.php';
?>

<aside class="sidebar">
    <h2>Filter products</h2>
    <form method="post" action="products.php" class="filter-form">
        <p>
            <label for="search_name">Product name</label>
            <input type="text" id="search_name" name="name"
                   placeholder="e.g. Keffiyeh"
                   value="<?php echo htmlspecialchars($state['name']); ?>">
        </p>

        <p>
            <label for="max_price">Max price ($)</label>
            <input type="number" id="max_price" name="max_price"
                   placeholder="e.g. 50" min="0"
                   value="<?php echo htmlspecialchars($state['max_price']); ?>">
        </p>

        <p>
            <label for="filter_category">Category</label>
            <select id="filter_category" name="category">
                <option value="">Select category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>"
                        <?php echo ($state['category'] === $cat) ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <input type="submit" class="btn-filter" value="Filter">
        <a href="products.php?reset=1" class="reset-link">Reset / Show all</a>
    </form>

    <p class="sort-links">
        Sort by:
        <?php echo sortLink('product_id', 'ID'); ?> &middot;
        <?php echo sortLink('price', 'Price'); ?> &middot;
        <?php echo sortLink('category', 'Category'); ?>
    </p>
</aside>

<main>
    <h2>Products</h2>

    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && $_SESSION['role'] === 'employee'): ?>
        <p><a href="add.php" class="btn btn-neutral">Add Product</a></p>
    <?php endif; ?>

    <?php if ($totalRecords === 0): ?>
        <p class="empty-message">No products found matching your search criteria.</p>
    <?php else: ?>

        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php echo $product->displayProductPage(); ?>
            <?php endforeach; ?>

            <nav class="pagination">
                <?php if ($currentPage > 1): ?>
                    <a class="page-btn" href="<?php echo htmlspecialchars(buildUrl(['page' => $currentPage - 1])); ?>">&larr; Previous</a>
                <?php else: ?>
                    <span class="page-btn-disabled">&larr; Previous</span>
                <?php endif; ?>

                <span class="page-indicator">Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></span>

                <?php if ($currentPage < $totalPages): ?>
                    <a class="page-btn" href="<?php echo htmlspecialchars(buildUrl(['page' => $currentPage + 1])); ?>">Next &rarr;</a>
                <?php else: ?>
                    <span class="page-btn-disabled">Next &rarr;</span>
                <?php endif; ?>
            </nav>
        </div>

    <?php endif; ?>
</main>

<?php require_once 'footer.inc.php'; ?>
