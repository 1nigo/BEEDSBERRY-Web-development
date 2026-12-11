<?php
require __DIR__ . '/config.php';
$activePage = 'products';

$seriesImages = [
    'Pink'   => 'drive_photos/02_pink_holder.jpg',
    'Purple' => 'drive_photos/20_Purple_holder.jpg',
    'Blue'   => 'drive_photos/21_Blue_holder.jpg',
    'Custom' => 'drive_photos/04_IMG_20261205_005117_216.jpg',
];

try {
    $products = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id')->fetchAll();
} catch (Throwable $e) {
    $products = [];
}

$dbSeries = [];
try {
    $rows = $pdo->query('SELECT DISTINCT series FROM products WHERE is_active = 1 AND series IS NOT NULL AND series <> "" ORDER BY series')->fetchAll();
    foreach ($rows as $r) {
        $dbSeries[] = (string)$r['series'];
    }
} catch (Throwable $e) {
    $dbSeries = [];
}

$filters = array_merge(['All'], !empty($dbSeries) ? $dbSeries : ['Pink', 'Purple', 'Blue', 'Custom']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Our Little Shop | BeedsBerry</title><link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix"></head><body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main class="catalog-page"><header class="page-heading"><h1>♡ &nbsp; Our Little Shop &nbsp; ♡</h1><p>Find your favorite handmade accessories.</p></header>
<div class="catalog-tools"><input id="productSearch" type="search" placeholder="⌕  Search products..."><button type="button" class="filter-button" id="filterButton">Filter&nbsp; ♧</button></div>
<div class="series-filter"><b>Browse by Series:</b><?php foreach ($filters as $f): ?><button type="button" class="series-chip <?= $f === 'All' ? 'selected' : '' ?>" data-series="<?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8') ?></button><?php endforeach; ?></div>
<div class="catalog-grid" id="catalogGrid">
<?php foreach ($products as $p): $series = $p['series'] ?? 'Pink'; $candidate = !empty($p['image']) ? basename($p['image']) : ''; $img = ($candidate && is_file(__DIR__ . '/image/' . $candidate)) ? $candidate : ($seriesImages[$series] ?? $seriesImages['Pink']); if ($candidate && !is_file(__DIR__ . '/image/' . $candidate) && is_file(__DIR__ . '/uploads/products/' . $candidate)) { $p['image'] = 'uploads/products/' . $candidate; } ?>
<article class="catalog-card" data-series="<?= htmlspecialchars($series, ENT_QUOTES, 'UTF-8') ?>" data-name="<?= htmlspecialchars(strtolower($p['name']), ENT_QUOTES, 'UTF-8') ?>"><img src="<?= str_starts_with((string)($p['image'] ?? ''), 'uploads/') ? htmlspecialchars($p['image'], ENT_QUOTES, 'UTF-8') : 'image/' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>"><h3><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></h3><strong>₱<?= number_format((float)$p['price'], 2) ?></strong><a class="small-pink-button" href="<?= !empty($_SESSION['user_id']) ? 'order.php?series=' . urlencode($series) : 'custsignup.php' ?>">View Series</a></article>
<?php endforeach; ?>
<?php if (!$products): ?><div class="empty-state catalog-empty"><h2>Our collection is being prepared ♡</h2><p>New handmade pieces will appear here soon.</p></div><?php endif; ?></div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
(()=>{const cards=[...document.querySelectorAll('.catalog-card')],chips=[...document.querySelectorAll('.series-chip')],search=document.getElementById('productSearch');const want=new URLSearchParams(location.search).get('series');let active=chips.some(c=>c.dataset.series===want)?want:'All';chips.forEach(x=>x.classList.toggle('selected',x.dataset.series===active));function apply(){const q=search.value.toLowerCase();cards.forEach(c=>c.hidden=!((active==='All'||c.dataset.series===active)&&c.dataset.name.includes(q)));}chips.forEach(b=>b.addEventListener('click',()=>{active=b.dataset.series;chips.forEach(x=>x.classList.toggle('selected',x===b));apply()}));search.addEventListener('input',apply);const fb=document.getElementById('filterButton'),sf=document.querySelector('.series-filter');fb.setAttribute('aria-expanded','true');fb.addEventListener('click',()=>{const hide=!sf.classList.contains('filter-collapsed');sf.classList.toggle('filter-collapsed',hide);fb.setAttribute('aria-expanded',hide?'false':'true');fb.innerHTML=hide?'Filter&nbsp; ♧':'Hide filter&nbsp; ♧';if(hide){active='All';chips.forEach(x=>x.classList.toggle('selected',x.dataset.series==='All'));search.value='';}apply();});fb.innerHTML='Hide filter&nbsp; ♧';apply();})();
</script><script src="main.js" defer></script></body></html>
