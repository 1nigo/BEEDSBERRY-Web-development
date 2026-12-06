<?php
require __DIR__.'/config.php'; require_admin_login();
$allowed=['pending','confirmed','in_production','ready','completed'];
if($_SERVER['REQUEST_METHOD']==='POST'){$id=(int)($_POST['id']??0);$st=$_POST['status']??'';if(in_array($st,$allowed,true)){$q=$pdo->prepare('UPDATE orders SET status=? WHERE id=?');$q->execute([$st,$id]);}header('Location: admin-orders.php?updated=1');exit;}
$q=trim($_GET['q']??'');$filter=$_GET['status']??'all';$where=[];$args=[];
if($q!==''){$where[]='(CAST(o.id AS CHAR) LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';array_push($args,"%$q%","%$q%","%$q%");}
if(in_array($filter,$allowed,true)){$where[]='o.status=?';$args[]=$filter;}
$sql='SELECT o.*,u.first_name,u.last_name FROM orders o JOIN users u ON u.id=o.user_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY o.created_at DESC';
$s=$pdo->prepare($sql);$s->execute($args);$rows=$s->fetchAll();include __DIR__.'/includes/admin_head.php';
?>
<h1>Order Management</h1><p class="muted">Review customer orders and keep every handmade piece on track.</p>
<?php if(isset($_GET['updated'])):?><p class="notice">Order status updated successfully.</p><?php endif;?>
<form class="toolbar admin-order-toolbar" method="get"><input name="q" value="<?=htmlspecialchars($q)?>" placeholder="⌕  Search orders..."><select name="status"><option value="all">All Status</option><?php foreach($allowed as $st):?><option value="<?=$st?>" <?=$filter===$st?'selected':''?>><?=ucwords(str_replace('_',' ',$st))?></option><?php endforeach;?></select><button class="pink-button">Search</button></form>
<section class="panel table-scroll"><table><thead><tr><th>Order ID</th><th>Customer</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $o):?><tr><td>#ORD-<?=str_pad($o['id'],3,'0',STR_PAD_LEFT)?></td><td><?=htmlspecialchars($o['first_name'].' '.$o['last_name'])?></td><td>₱<?=number_format($o['total'],0)?></td><td><span class="status-pill status-<?=htmlspecialchars(str_replace('_','-',$o['status']))?>"><?=htmlspecialchars(ucwords(str_replace('_',' ',$o['status'])))?></span></td><td><a href="admin-order-details.php?id=<?=$o['id']?>">View</a></td></tr><?php endforeach;?></tbody></table></section>
<?php include __DIR__.'/includes/admin_foot.php';?>