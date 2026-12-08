<?php
require __DIR__.'/config.php';
require_admin_login();

$allowedSeries = ['Pink', 'Purple', 'Blue', 'Custom'];
$error = '';
$saved = isset($_GET['saved']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    // Handle product visibility changes.
    if (isset($_POST['toggle_id'])) {
        $q = $pdo->prepare(
            'UPDATE products SET is_active = 1 - is_active WHERE id = ?'
        );
        $q->execute([(int) $_POST['toggle_id']]);

        header('Location: admin-products.php');
        exit;
    }

    // Handle adding or editing products.
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $series = $_POST['series'] ?? '';
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $desc = trim($_POST['description'] ?? '');
    $image = basename($_POST['existing_image'] ?? '');

    if (
        $name === '' ||
        mb_strlen($name) > 150 ||
        !in_array($series, $allowedSeries, true) ||
        $price === false ||
        $price < 0
    ) {
        $error = 'Please complete all required fields with valid values.';
    }

    if (
        !$error &&
        isset($_FILES['product_image']) &&
        $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $f = $_FILES['product_image'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);

        $types = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (
            $f['error'] !== UPLOAD_ERR_OK ||
            $f['size'] > 5 * 1024 * 1024 ||
            !isset($types[$mime])
        ) {
            $error = 'Use a JPG, PNG, or WebP product image up to 5 MB.';
        } else {
            $dir = __DIR__ . '/uploads/products';

            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $image = 'product_' . bin2hex(random_bytes(12)) . '.' . $types[$mime];

            if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $image)) {
                $error = 'The product image could not be saved.';
            }
        }
    }

    if (!$error) {
        if ($id) {
            $q = $pdo->prepare(
                'UPDATE products SET name=?,series=?,price=?,description=?,image=? WHERE id=?'
            );
            $q->execute([$name, $series, $price, $desc, $image, $id]);
        } else {
            $q = $pdo->prepare(
                'INSERT INTO products(name,series,price,description,image) VALUES(?,?,?,?,?)'
            );
            $q->execute([$name, $series, $price, $desc, $image]);
        }

        header('Location: admin-products.php?saved=1');
        exit;
    }
}

// Handle GET requests for editing.
$edit = null;

if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM products WHERE id=?');
    $q->execute([(int) $_GET['edit']]);
    $edit = $q->fetch();
}

$rows = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$activeCount = count(array_filter($rows, fn($p) => (int)$p['is_active'] === 1));
$hiddenCount = count($rows) - $activeCount;

include __DIR__.'/includes/admin_head.php';
?>

<div class="admin-page-heading">
    <div>
        <p class="eyebrow">SHOP MANAGEMENT</p>
        <h1>Products</h1>
        <p class="muted">Manage the handmade accessories displayed in your BeedsBerry shop.</p>
    </div>
    <a class="pink-button" href="#productEditor" id="addProductButton">＋ Add Product</a>
</div>

<?php if ($saved): ?>
    <p class="notice" role="status">Product saved successfully.</p>
<?php endif; ?>

<?php if ($error): ?>
    <p class="error-note" role="alert"><?=htmlspecialchars($error)?></p>
<?php endif; ?>

<div class="admin-stats product-stats">
    <div class="stat-card">
        <span>Total Products</span>
        <strong><?=count($rows)?></strong>
    </div>
    <div class="stat-card">
        <span>Active Products</span>
        <strong><?=$activeCount?></strong>
    </div>
    <div class="stat-card">
        <span>Hidden Products</span>
        <strong><?=$hiddenCount?></strong>
    </div>
    <div class="stat-card">
        <span>Product Series</span>
        <strong><?=count(array_unique(array_column($rows,'series')))?></strong>
    </div>
</div>

<div class="products-admin-layout">
    <section class="panel product-list-panel">
        <div class="products-toolbar">
            <input id="adminProductSearch" type="search" placeholder="Search products…" aria-label="Search products">

            <select id="adminSeriesFilter" aria-label="Filter by series">
                <option value="">All Series</option>
                <?php foreach ($allowedSeries as $seriesName): ?>
                    <option value="<?=htmlspecialchars($seriesName)?>"><?=htmlspecialchars($seriesName)?> Series</option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="table-scroll">
            <table class="admin-products-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Series</th>
                        <th>Price</th>
                        <th>Visibility</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="adminProductsBody">
                    <?php foreach ($rows as $p):
                        $img = !empty($p['image'])
                            ? (str_starts_with($p['image'], 'uploads/')
                                ? $p['image']
                                : 'image/' . basename($p['image']))
                            : '';
                    ?>
                        <tr
                            data-name="<?=htmlspecialchars(strtolower($p['name']))?>"
                            data-series="<?=htmlspecialchars($p['series'])?>"
                        >
                            <td>
                                <div class="admin-product-cell">
                                    <?php if ($img): ?>
                                        <img src="<?=htmlspecialchars($img)?>" alt="">
                                    <?php else: ?>
                                        <span class="admin-product-placeholder">♡</span>
                                    <?php endif; ?>

                                    <strong><?=htmlspecialchars($p['name'])?></strong>
                                </div>
                            </td>

                            <td><?=htmlspecialchars($p['series'])?> Series</td>
                            <td>₱<?=number_format((float)$p['price'],2)?></td>

                            <td>
                                <span class="visibility-pill <?=$p['is_active']?'is-active':'is-hidden'?>">
                                    <?=$p['is_active']?'Active':'Hidden'?>
                                </span>
                            </td>

                            <td>
                                <div class="admin-product-actions">
                                    <a class="btn-soft" href="?edit=<?=(int)$p['id']?>#productEditor">Edit</a>

                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="toggle_id" value="<?=(int)$p['id']?>">
                                        <button class="btn-soft" type="submit">
                                            <?=$p['is_active']?'Hide':'Show'?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (!$rows): ?>
            <p class="empty-state">No products yet. Add your first BeedsBerry product.</p>
        <?php endif; ?>
    </section>

    <section class="panel product-editor" id="productEditor">
        <div class="panel-heading-row">
            <div>
                <p class="eyebrow">PRODUCT DETAILS</p>
                <h2><?=$edit?'Edit Product':'Add Product'?></h2>
            </div>

            <?php if ($edit): ?>
                <a class="text-back" href="admin-products.php">Cancel edit</a>
            <?php endif; ?>
        </div>

        <form method="post" enctype="multipart/form-data" class="product-form" id="adminProductForm">
            <?= csrf_field() ?>

            <input type="hidden" name="id" value="<?=$edit['id']??0?>">
            <input type="hidden" name="existing_image" value="<?=htmlspecialchars($edit['image']??'')?>">

            <label for="productName">Product Name *</label>
            <input
                id="productName"
                name="name"
                maxlength="150"
                required
                value="<?=htmlspecialchars($edit['name']??'')?>"
                placeholder="Enter product name"
            >

            <label for="productSeries">Series *</label>
            <select id="productSeries" name="series" required>
                <?php foreach ($allowedSeries as $seriesName): ?>
                    <option
                        value="<?=$seriesName?>"
                        <?=($edit['series']??'Pink')===$seriesName?'selected':''?>
                    >
                        <?=$seriesName?> Series
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="productPrice">Price (₱) *</label>
            <input
                id="productPrice"
                type="number"
                name="price"
                min="0"
                step="0.01"
                required
                value="<?=htmlspecialchars((string)($edit['price']??''))?>"
                placeholder="Enter price"
            >

            <label for="productImage">Product Image</label>
            <input
                id="productImage"
                type="file"
                name="product_image"
                accept="image/jpeg,image/png,image/webp"
            >

            <small class="form-help">JPG, PNG, or WebP · Maximum 5 MB</small>

            <label for="productDescription">Description</label>
            <textarea
                id="productDescription"
                name="description"
                rows="4"
                placeholder="Describe this handmade product…"
            ><?=htmlspecialchars($edit['description']??'')?></textarea>

            <button class="pink-button full" type="submit">♡ Save Product</button>
        </form>
    </section>
</div>

<script src="admin-products.js" defer></script>

<?php include __DIR__.'/includes/admin_foot.php'; ?>
