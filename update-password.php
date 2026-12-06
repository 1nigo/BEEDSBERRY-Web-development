<?php
require __DIR__.'/config.php'; require_customer_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: profile.php?view=password');exit;}
if(!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){header('Location: profile.php?view=password&error=password');exit;}
$s=$pdo->prepare('SELECT password_hash FROM users WHERE id=?');$s->execute([$_SESSION['user_id']]);$u=$s->fetch();$n=$_POST['new_password']??'';$c=$_POST['confirm_password']??'';
if(!$u||!password_verify($_POST['current_password']??'',$u['password_hash'])||strlen($n)<6||$n!==$c){header('Location: profile.php?view=password&error=password');exit;}
$s=$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');$s->execute([password_hash($n,PASSWORD_DEFAULT),$_SESSION['user_id']]);header('Location: profile.php?view=password&saved=password');exit;
