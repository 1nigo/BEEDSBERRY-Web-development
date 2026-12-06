<?php
require __DIR__.'/config.php'; require_admin_login();
if(isset($_GET['delete'])){$s=$pdo->prepare('DELETE FROM messages WHERE id=?');$s->execute([(int)$_GET['delete']]);header('Location: admin-messages.php?deleted=1');exit;}
$rows=$pdo->query('SELECT * FROM messages ORDER BY created_at DESC')->fetchAll();
include __DIR__.'/includes/admin_head.php';
?>
<header class="admin-page-heading"><div><p class="eyebrow">CUSTOMER SUPPORT</p><h1>Messages & Feedback</h1><p class="muted">Read customer questions, requests, and feedback in one place.</p></div><span class="message-count-pill"><?=count($rows)?> <?=count($rows)===1?'message':'messages'?></span></header>
<?php if(isset($_GET['deleted'])): ?><p class="notice" role="status">The message was deleted.</p><?php endif; ?>
<?php if(!$rows): ?><section class="panel admin-empty-state"><span>✉</span><h3>Your inbox is clear</h3><p>Customer messages will appear here when someone contacts BeedsBerry.</p></section>
<?php else: ?><div class="message-grid">
<?php foreach($rows as $m): ?><article class="message-card"><span class="msg-badge"><?=htmlspecialchars($m['concern'])?></span><h3><?=htmlspecialchars($m['first_name'].' '.$m['last_name'])?></h3><p class="muted"><?=htmlspecialchars($m['email'])?></p><p><?=nl2br(htmlspecialchars($m['message']))?></p><small>Received <?=htmlspecialchars(date('M j, Y · g:i a',strtotime($m['created_at'])))?></small><div class="message-actions"><a class="message-reply" href="mailto:<?=htmlspecialchars($m['email'],ENT_QUOTES)?>?subject=BeedsBerry%20Inquiry">Reply by Email</a><a class="message-delete" href="?delete=<?=(int)$m['id']?>" onclick="return confirm('Are you sure you want to delete this message?')">Delete</a></div></article><?php endforeach; ?>
</div><?php endif; ?>
<?php include __DIR__.'/includes/admin_foot.php'; ?>
