<?php
require __DIR__ . '/_init.php';

/*
 * Products = "series" and "bead types". Both share the same add / edit / delete flow,
 * so the two kinds are described once here.
 */
const KINDS = [
    'series' => ['table' => 'series',     'label' => 'Series',    'noun' => 'series'],
    'bead'   => ['table' => 'bead_types', 'label' => 'Bead type', 'noun' => 'bead type'],
];

/* ---------- POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $kind   = str_in($_POST, 'kind', 10);
    $action = str_in($_POST, 'action', 10);
    $id     = (int)($_POST['id'] ?? 0);
    if (!isset(KINDS[$kind])) redirect('products.php');
    $table  = KINDS[$kind]['table'];     // from a fixed whitelist, never user input
    $noun   = KINDS[$kind]['noun'];
    $ucNoun = ucfirst($noun);

    if ($action === 'delete') {
        $old = db_query("SELECT image FROM $table WHERE id = ?", [$id])->fetchColumn();
        $n   = db_query("DELETE FROM $table WHERE id = ?", [$id])->rowCount();
        if ($n) { delete_product_image($old ?: null); flash("$ucNoun deleted."); }
        else    { flash("That $noun no longer exists.", 'err'); }
        redirect('products.php');
    }

    if ($action === 'save') {
        $name   = str_in($_POST, 'name', 100);
        $desc   = str_in($_POST, 'description', 600);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $price  = str_in($_POST, 'extra_price', 20);
        $errors = [];

        if ($name === '' || mb_strlen($name) > 50) $errors[] = 'Name is required (max 50 characters).';
        if ($kind === 'series' && mb_strlen($desc) > 500) $errors[] = 'Description is max 500 characters.';
        if ($kind === 'bead') {
            if ($price === '') $price = '0';
            if (!is_numeric($price) || (float)$price < 0 || (float)$price > 99999) $errors[] = 'Extra price must be a number between 0 and 99,999.';
        }
        $existing = null;
        if ($id > 0) {
            $existing = db_query("SELECT * FROM $table WHERE id = ?", [$id])->fetch();
            if (!$existing) $errors[] = "That $noun no longer exists.";
        }
        if (!$errors) {
            $dupe = db_query("SELECT id FROM $table WHERE name = ? AND id <> ?", [$name, $id])->fetch();
            if ($dupe) $errors[] = "A $noun with that name already exists.";
        }

        $newImage = null;
        if (!$errors) {
            try { $newImage = save_uploaded_image('image'); }
            catch (RuntimeException $e) { $errors[] = $e->getMessage(); }
        }

        if ($errors) {
            foreach ($errors as $e) flash($e, 'err');
            redirect('products.php' . ($id > 0 ? '?edit_' . $kind . '=' . $id : ''));
        }

        $remove = isset($_POST['remove_image']) && $newImage === null;
        if ($id > 0) {
            $image = $newImage ?? ($remove ? null : $existing['image']);
            if ($kind === 'series') {
                db_query('UPDATE series SET name = ?, description = ?, image = ?, is_active = ? WHERE id = ?',
                         [$name, $desc, $image, $active, $id]);
            } else {
                db_query('UPDATE bead_types SET name = ?, extra_price = ?, image = ?, is_active = ? WHERE id = ?',
                         [$name, number_format((float)$price, 2, '.', ''), $image, $active, $id]);
            }
            if (($newImage !== null || $remove) && $existing['image']) delete_product_image($existing['image']);
            flash("$ucNoun updated.");
        } else {
            if ($kind === 'series') {
                db_query('INSERT INTO series (name, description, image, is_active) VALUES (?, ?, ?, ?)',
                         [$name, $desc, $newImage, $active]);
            } else {
                db_query('INSERT INTO bead_types (name, extra_price, image, is_active) VALUES (?, ?, ?, ?)',
                         [$name, number_format((float)$price, 2, '.', ''), $newImage, $active]);
            }
            flash("$ucNoun added.");
        }
        redirect('products.php');
    }
    redirect('products.php');
}

/* ---------- GET ---------- */
$seriesRows = db_query('SELECT * FROM series ORDER BY name')->fetchAll();
$beadRows   = db_query('SELECT * FROM bead_types ORDER BY name')->fetchAll();
$editSeries = isset($_GET['edit_series']) ? db_query('SELECT * FROM series WHERE id = ?', [(int)$_GET['edit_series']])->fetch() : false;
$editBead   = isset($_GET['edit_bead'])   ? db_query('SELECT * FROM bead_types WHERE id = ?', [(int)$_GET['edit_bead']])->fetch() : false;

/** Renders the add/edit form for one kind. */
function product_form(string $kind, $row): void
{
    $isSeries = $kind === 'series';
    $label = KINDS[$kind]['label'];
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
      <?php if (!$isSeries): ?>
      <div class="field"><label>Extra price (₱)</label>
        <input type="number" name="extra_price" min="0" max="99999" step="0.01" value="<?= h($row['extra_price'] ?? '0') ?>"></div>
      <?php endif; ?>
      <div class="field"><label>Image <span class="muted">(JPG/PNG/WEBP/GIF, max 2 MB)</span></label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif"></div>
    </div>
    <?php if ($isSeries): ?>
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

function delete_form(string $kind, int $id): string
{
    return '<form method="post" onsubmit="return confirm(\'Delete this item? Past orders keep their details.\');">'
         . csrf_field()
         . '<input type="hidden" name="kind" value="' . h($kind) . '">'
         . '<input type="hidden" name="action" value="delete">'
         . '<input type="hidden" name="id" value="' . $id . '">'
         . '<button class="btn sm danger" type="submit">Delete</button></form>';
}

admin_header('Products', 'products');
?>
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
