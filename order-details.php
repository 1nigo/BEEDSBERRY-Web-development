<?php
require __DIR__.'/config.php'; require_customer_login();
$id=(int)($_GET['id']??0);
$s=$pdo->prepare('SELECT o.*,u.first_name,u.last_name,u.email,oi.series,oi.layers,oi.bead_type,oi.theme_notes,oi.letters_text FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN order_items oi ON oi.order_id=o.id WHERE o.id=? AND o.user_id=?');
$s->execute([$id,$_SESSION['user_id']]);$o=$s->fetch();if(!$o){http_response_code(404);exit('Order not found.');}
$steps=['pending','confirmed','in_production','ready','completed'];$current=array_search(strtolower($o['status']),$steps,true);
$imgs=['Pink'=>'ref_catalog_classic.jpg','Purple'=>'ref_catalog_custom.jpg','Blue'=>'ref_catalog_floral.jpg','Custom'=>'ref_catalog_special.jpg'];
$basePrices=['Pink'=>199,'Purple'=>219,'Blue'=>209,'Custom'=>249];$custom=max(0,(int)$o['layers']-3)*10+strlen($o['letters_text']??'')*.25;$base=max(0,(float)$o['total']-$custom);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Order Details | BeedsBerry</title><link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix"></head><body>
<?php include __DIR__.'/includes/header.php';?>
<main class="account-wrap"><h1>Order Details ♡</h1><p class="muted">Here are the details of your order.</p>
<div class="tracking-steps"><?php foreach($steps as $i=>$step):?><div class="track-step <?=($current!==false&&$i<=$current)?'done':''?>"><span><?=['✓','♡','✿','▣','♥'][$i]?></span><?=htmlspecialchars(ucwords(str_replace('_',' ',$step)))?></div><?php endforeach;?></div>
<div class="details-grid"><section class="panel"><h2>Order #ORD-<?=str_pad($o['id'],3,'0',STR_PAD_LEFT)?></h2><p class="muted"><?=htmlspecialchars(date('F j, Y',strtotime($o['created_at'])))?></p>
<div class="order-product-detail"><img src="image/<?=htmlspecialchars($imgs[$o['series']??'Pink']??$imgs['Pink'])?>" alt="Ordered handmade bracelet"><div><strong><?=htmlspecialchars($o['series']??'Beaded accessory')?> Series</strong><p>Layers: <?= (int)$o['layers']?></p><p>Bead Type: <?=htmlspecialchars($o['bead_type']??'—')?></p><p>Letters: <?=htmlspecialchars($o['letters_text']?:'None')?></p></div></div>
<h3>Customer Information</h3><p><b>Name:</b> <?=htmlspecialchars($o['first_name'].' '.$o['last_name'])?></p><p><b>Email:</b> <?=htmlspecialchars($o['email'])?></p><p><b>Delivery Address:</b> <?=nl2br(htmlspecialchars($o['delivery_address']??'Not provided'))?></p><p><b>Payment Method:</b> <?=htmlspecialchars($o['payment_method']??'Not provided')?></p></section>
<aside class="panel order-detail-summary"><h2>Order Summary</h2><p>Base Price <strong>₱<?=number_format($base,2)?></strong></p><p>Customization <strong>₱<?=number_format($custom,2)?></strong></p><hr><p class="grand-total">Total <strong>₱<?=number_format($o['total'],2)?></strong></p><span class="status-pill status-<?=htmlspecialchars(strtolower(str_replace([' ','_'],'-',$o['status'])))?>"><?=htmlspecialchars(ucwords(str_replace('_',' ',$o['status'])))?></span><a class="btn btn-soft full" href="contact.php">Contact Support</a><a class="pink-button full" href="my-orders.php">Back to Orders</a></aside></div></main>
<?php include __DIR__.'/includes/footer.php';?><script src="main.js" defer></script></body></html>