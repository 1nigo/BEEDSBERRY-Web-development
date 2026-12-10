<?php
require __DIR__ . '/_init.php';

/*
 * Products = "series", "bead types", and shop "products".
 */
const KINDS = [
    'series'  => ['table' => 'series',     'label' => 'Series',    'noun' => 'series'],
    'bead'    => ['table' => 'bead_types', 'label' => 'Bead type', 'noun' => 'bead type'],
    'product' => ['table' => 'products',   'label' => 'Product',   'noun' => 'product'],
];

/* ---------- POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $kind   = str_in($_POST, 'kind', 12);
    $action = str_in($_POST, 'action', 15);
    $id     = (int)($_POST['id'] ?? 0);
    if (!isset(KINDS[$kind])) redirect('products.php');
    $table  = KINDS[$kind]['table'];     // from a fixed whitelist, never user input
    $noun   = KINDS[$kind]['noun'];
    $ucNoun = ucfirst($noun);

    if ($action === 'delete') {
        $old = db_query("SELECT image FROM $table WHERE id = ?", [$id])->fetchColumn();
        try {
            $n = db_query("DELETE FROM $table WHERE id = ?", [$id])->rowCount();
            if ($n) {
                delete_product_image($old ?: null);
                flash("$ucNoun deleted.");
            } else {
                flash("That $noun no longer exists.", 'err');
            }
        } catch (PDOException $e) {
            if ($kind === 'bead') {
                flash('This bead type is used in orders, hide it instead of deleting.', 'err');
            } elseif ($kind === 'series') {
                flash("Move or delete this series' products first.", 'err');
            } else {
                flash("Cannot delete this $noun because it is in use.", 'err');
            }
        }
        redirect('products.php');
    }

    if ($action === 'toggle_active') {
        $existing = db_query("SELECT id, is_active FROM $table WHERE id = ?", [$id])->fetch();
        if (!$existing) {
            flash("That $noun no longer exists.", 'err');
            redirect('products.php');
        }
        $nextActive = $existing['is_active'] ? 0 : 1;
        db_query("UPDATE $table SET is_active = ? WHERE id = ?", [$nextActive, $id]);
        flash("$ucNoun " . ($nextActive ? 'shown.' : 'hidden.'));
        redirect('products.php');
    }

    if ($action === 'save') {
        $name      = str_in($_POST, 'name', 100);
        $desc      = str_in($_POST, 'description', 600);
        $active    = isset($_POST['is_active']) ? 1 : 0;
        $price     = str_in($_POST, 'extra_price', 20);
        $prodPrice = str_in($_POST, 'price', 20);
        $seriesId  = (int)($_POST['series_id'] ?? 0);
        $errors    = [];

        if ($name === '' || mb_strlen($name) > 50) {
            $errors[] = 'Name is required (max 50 characters).';
        }
        if (($kind === 'series' || $kind === 'product') && mb_strlen($desc) > 500) {
            $errors[] = 'Description is max 500 characters.';
        }
        if ($kind === 'bead') {
            if ($price === '') $price = '0';
            if (!is_numeric($price) || (float)$price < 0 || (float)$price > 99999) {
                $errors[] = 'Extra price must be a number between 0 and 99,999.';
            }
        }
        if ($kind === 'product') {
            if ($seriesId <= 0 || !db_query('SELECT id FROM series WHERE id = ?', [$seriesId])->fetchColumn()) {
                $errors[] = 'Please select a valid series.';
            }
            if ($prodPrice === '' || !is_numeric($prodPrice) || (float)$prodPrice < 0 || (float)$prodPrice > 99999) {
                $errors[] = 'Price must be a number between 0 and 99,999.';
            }
        }

        $existing = null;
        if ($id > 0) {
            $existing = db_query("SELECT * FROM $table WHERE id = ?", [$id])->fetch();
            if (!$existing) $errors[] = "That $noun no longer exists.";
        }
        if (!$errors) {
            $dupe = db_query("SELECT id FROM $table WHERE name = ? AND id <> ?", [$name, $id])->fetch();
            if ($dupe) {
                $errors[] = $kind === 'product'
                    ? 'A product with this name already exists.'
                    : "A $noun with that name already exists.";
            }
        }

        $newImage = null;
        if (!$errors) {
            try {
                $newImage = save_uploaded_image('image');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($errors) {
            foreach ($errors as $e) flash($e, 'err');
            redirect('products.php' . ($id > 0 ? '?edit_' . $kind . '=' . $id : ''));
        }

        $remove = isset($_POST['remove_image']) && $newImage === null;
        $image  = $id > 0
            ? ($newImage ?? ($remove ? null : $existing['image']))
            : $newImage;

        try {
            if ($id > 0) {
                if ($kind === 'series') {
                    db_query(
                        'UPDATE series SET name = ?, description = ?, image = ?, is_active = ? WHERE id = ?',
                        [$name, $desc, $image, $active, $id]
                    );
                } elseif ($kind === 'bead') {
                    db_query(
                        'UPDATE bead_types SET name = ?, extra_price = ?, image = ?, is_active = ? WHERE id = ?',
                        [$name, number_format((float)$price, 2, '.', ''), $image, $active, $id]
                    );
                } else {
                    db_query(
                        'UPDATE products SET name = ?, series_id = ?, price = ?, description = ?, image = ?, is_active = ? WHERE id = ?',
                        [$name, $seriesId, number_format((float)$prodPrice, 2, '.', ''), $desc, $image, $active, $id]
                    );
                }
                if (($newImage !== null || $remove) && $existing['image']) {
                    delete_product_image($existing['image']);
                }
                flash("$ucNoun updated.");
            } else {
                if ($kind === 'series') {
                    db_query(
                        'INSERT INTO series (name, description, image, is_active) VALUES (?, ?, ?, ?)',
                        [$name, $desc, $newImage, $active]
                    );
                } elseif ($kind === 'bead') {
                    db_query(
                        'INSERT INTO bead_types (name, extra_price, image, is_active) VALUES (?, ?, ?, ?)',
                        [$name, number_format((float)$price, 2, '.', ''), $newImage, $active]
                    );
                } else {
                    db_query(
                        'INSERT INTO products (name, series_id, price, description, image, is_active) VALUES (?, ?, ?, ?, ?, ?)',
                        [$name, $seriesId, number_format((float)$prodPrice, 2, '.', ''), $desc, $newImage, $active]
                    );
                }
                flash("$ucNoun added.");
            }
        } catch (PDOException $e) {
            if ($kind === 'product' && ((string)$e->getCode() === '23000' || stripos($e->getMessage(), 'Duplicate') !== false)) {
                flash('A product with this name already exists.', 'err');
            } else {
                flash("Could not save $noun.", 'err');
            }
        }
        redirect('products.php');
    }
    redirect('products.php');
}

/* ---------- GET ---------- */
$seriesRows  = db_query('SELECT * FROM series ORDER BY name')->fetchAll();
$beadRows    = db_query('SELECT * FROM bead_types ORDER BY name')->fetchAll();
$productRows = db_query(
    'SELECT p.*, s.name AS series_name
     FROM products p
     LEFT JOIN series s ON p.series_id = s.id
     ORDER BY p.id DESC'
)->fetchAll();

$editSeries  = isset($_GET['edit_series'])  ? db_query('SELECT * FROM series WHERE id = ?', [(int)$_GET['edit_series']])->fetch() : false;
$editBead    = isset($_GET['edit_bead'])    ? db_query('SELECT * FROM bead_types WHERE id = ?', [(int)$_GET['edit_bead']])->fetch() : false;
$editProduct = isset($_GET['edit_product']) ? db_query('SELECT * FROM products WHERE id = ?', [(int)$_GET['edit_product']])->fetch() : false;

/** Renders the add/edit form for one kind. */
function product_form(string $kind, $row, array $seriesRows = []): void
{
    $isSeries  = $kind === 'series';
    $isBead    = $kind === 'bead';
    $isProduct = $kind === 'product';
    $label     = KINDS[$kind]['label'];
    $selectedSeriesId = (int)($row['series_id'] ?? 0);
    ?>
  <form method="post" enctype="multipart/form-data" class="panel">
    <h2 style="margin-top:0"><?= $row ? 'Edit ' . h($label) : 'Add ' . h(strtolower($label)) ?></h2>
    <?= csrf_field() ?>
    <input type="hidden" name="kind" value="<?= h($kind) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $row ? (int)$row['id'] : 0 ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= UPLOAD_MAX_BYTES ?>">
    <div class="form-grid">
      <div class="field"><label>Name</label>
        <input type="text" name="name" maxlength="50" required value="<?= h($row['name'] ?? '') ?>"></div>
      <?php if ($isProduct): ?>
      <div class="field"><label>Series</label>
        <select name="series_id" required>
          <option value="">-- Select series --</option>
          <?php foreach ($seriesRows as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $selectedSeriesId === (int)$s['id'] ? 'selected' : '' ?>>
              <?= h($s['name']) ?>
            </option>
          <?php endforeach; ?>
        </select></div>
      <div class="field"><label>Price (₱)</label>
        <input type="number" name="price" min="0" max="99999" step="0.01" required value="<?= h($row['price'] ?? '') ?>"></div>
      <?php endif; ?>
      <?php if ($isBead): ?>
      <div class="field"><label>Extra price (₱)</label>
        <input type="number" name="extra_price" min="0" max="99999" step="0.01" value="<?= h($row['extra_price'] ?? '0') ?>"></div>
      <?php endif; ?>
      <div class="field"><label>Image <span class="muted">(JPG/PNG/WEBP/GIF, max 2 MB)</span></label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"></div>
    </div>
    <?php if ($isSeries || $isProduct): ?>
      <div class="field" style="margin-top:12px"><label>Description</label>
        <textarea name="description" maxlength="500"><?= h($row['description'] ?? '') ?></textarea></div>
    <?php endif; ?>
    <?php if ($row && $row['image']): ?>
      <p><?= product_img($row['image']) ?> <label><input type="checkbox" name="remove_image" value="1"> Remove current image</label></p>
    <?php endif; ?>
    <p><label><input type="checkbox" name="is_active" value="1" <?= !$row || $row['is_active'] ? 'checked' : '' ?>> Available to customers</label></p>
    <button class="btn" type="submit"><?= $row ? 'Save changes' : 'Add' ?></button>
    <?php if ($row): ?><a class="btn alt" href="products.php">Cancel</a><?php endif; ?>
  </form>
<?php
}

function toggle_form(string $kind, int $id, int $isActive): string
{
    return '<form method="post" style="display:inline">'
         . csrf_field()
         . '<input type="hidden" name="kind" value="' . h($kind) . '">'
         . '<input type="hidden" name="action" value="toggle_active">'
         . '<input type="hidden" name="id" value="' . $id . '">'
         . '<button class="btn sm alt" type="submit">' . ($isActive ? 'Hide' : 'Show') . '</button></form>';
}

function delete_form(string $kind, int $id): string
{
    return '<form method="post" style="display:inline" onsubmit="return confirm('Delete this item? Past orders keep their details.');">'
         . csrf_field()
         . '<input type="hidden" name="kind" value="' . h($kind) . '">'
         . '<input type="hidden" name="action" value="delete">'
         . '<input type="hidden" name="id" value="' . $id . '">'
         . '<button class="btn sm danger" type="submit">Delete</button></form>';
}

admin_header('Products', 'products');
?>
<h2>Products</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th></th><th>Name</th><th>Series</th><th>Price</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$productRows): ?><tr><td colspan="7" class="empty">No products yet.</td></tr><?php endif; ?>
    <?php foreach ($productRows as $r): ?>
      <tr>
        <td><?= product_img($r['image']) ?></td>
        <td><?= h($r['name']) ?></td>
        <td><?= h($r['series_name'] ?? '') ?></td>
        <td><?= h(peso($r['price'])) ?></td>
        <td><?= h($r['description'] ?? '') ?></td>
        <td><span class="badge <?= $r['is_active'] ? 'on' : 'off' ?>"><?= $r['is_active'] ? 'Available' : 'Hidden' ?></span></td>
        <td class="actions">
          <a class="btn sm alt" href="?edit_product=<?= (int)$r['id'] ?>">Edit</a>
          <?= toggle_form('product', (int)$r['id'], (int)$r['is_active']) ?>
          <?= delete_form('product', (int)$r['id']) ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div style="margin-top:14px"><?php product_form('product', $editProduct ?: null, $seriesRows); ?></div>

<h2>Series</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th></th><th>Name</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$seriesRows): ?><tr><td colspan="5" class="empty">No series yet.</td></tr><?php endif; ?>
    <?php foreach ($seriesRows as $r): ?>
      <tr>
        <td><?= product_img($r['image']) ?></td>
        <td><?= h($r['name']) ?></td>
        <td><?= h($r['description']) ?></td>
        <td><span class="badge <?= $r['is_active'] ? 'on' : 'off' ?>"><?= $r['is_active'] ? 'Available' : 'Hidden' ?></span></td>
        <td class="actions"><a class="btn sm alt" href="?edit_series=<?= (int)$r['id'] ?>">Edit</a> <?= delete_form('series', (int)$r['id']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div style="margin-top:14px"><?php product_form('series', $editSeries ?: null); ?></div>

<h2>Bead types</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th></th><th>Name</th><th>Extra price</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$beadRows): ?><tr><td colspan="5" class="empty">No bead types yet.</td></tr><?php endif; ?>
    <?php foreach ($beadRows as $r): ?>
      <tr>
        <td><?= product_img($r['image']) ?></td>
        <td><?= h($r['name']) ?></td>
        <td><?= h(peso($r['extra_price'])) ?></td>
        <td><span class="badge <?= $r['is_active'] ? 'on' : 'off' ?>"><?= $r['is_active'] ? 'Available' : 'Hidden' ?></span></td>
        <td class="actions"><a class="btn sm alt" href="?edit_bead=<?= (int)$r['id'] ?>">Edit</a> <?= delete_form('bead', (int)$r['id']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div style="margin-top:14px"><?php product_form('bead', $editBead ?: null); ?></div>
<?php admin_footer();
