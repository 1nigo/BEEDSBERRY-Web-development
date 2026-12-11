<?php
require __DIR__.'/config.php'; require_customer_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: profile.php');exit;}
if(!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){header('Location: profile.php?view=personal&error=profile');exit;}
$f=trim($_POST['first_name']??'');$l=trim($_POST['last_name']??'');$e=trim($_POST['email']??'');
$np="/^\\p{L}[\\p{L} .'\\-]*$/u";
if(!preg_match($np,$f)||!preg_match($np,$l)){header('Location: profile.php?view=personal&error=profile');exit;}
$chk=$pdo->prepare('SELECT 1 FROM admins WHERE email=?');$chk->execute([$e]);if($chk->fetch()){header('Location: profile.php?view=personal&error=profile');exit;}
if($f===''||$l===''||mb_strlen($f)>100||mb_strlen($l)>100||!filter_var($e,FILTER_VALIDATE_EMAIL)||mb_strlen($e)>255){header('Location: profile.php?view=personal&error=profile');exit;}
try{$s=$pdo->prepare('UPDATE users SET first_name=?,last_name=?,email=? WHERE id=?');$s->execute([$f,$l,$e,$_SESSION['user_id']]);$_SESSION['first_name']=$f;}catch(PDOException $x){header('Location: profile.php?view=personal&error=profile');exit;}
header('Location: profile.php?view=personal&saved=profile');exit;
