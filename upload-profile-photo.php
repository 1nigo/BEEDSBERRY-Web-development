<?php
require __DIR__.'/config.php'; require_customer_login();
header('Content-Type: application/json; charset=utf-8');
function upload_fail($message,$code=400){http_response_code($code);echo json_encode(['success'=>false,'message'=>$message]);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')upload_fail('Invalid request method.',405);
if(!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??''))upload_fail('Your session expired. Refresh the page and try again.',403);
$kind=$_POST['kind']??''; if(!in_array($kind,['profile','cover'],true))upload_fail('Invalid photo type.');
if(!isset($_FILES['photo'])||$_FILES['photo']['error']!==UPLOAD_ERR_OK)upload_fail('Please choose an image to upload.');
$file=$_FILES['photo']; if($file['size']>4*1024*1024)upload_fail('Image must be 4 MB or smaller.');
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
if(!isset($extensions[$mime]))upload_fail('Only JPG, PNG, and WebP images are allowed.');
$uploadDir=__DIR__.'/uploads/profile';if(!is_dir($uploadDir)&&!mkdir($uploadDir,0755,true))upload_fail('Unable to prepare the upload folder.',500);
$filename=$kind.'_'.$_SESSION['user_id'].'_'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];$relative='uploads/profile/'.$filename;$target=__DIR__.'/'.$relative;
if(!move_uploaded_file($file['tmp_name'],$target))upload_fail('Unable to save the uploaded image.',500);
$column=$kind==='profile'?'profile_photo':'cover_photo';
try{$stmt=$pdo->prepare("UPDATE users SET {$column}=? WHERE id=?");$stmt->execute([$relative,$_SESSION['user_id']]);}
catch(Throwable $e){@unlink($target);upload_fail('Photo storage is not ready. Import the profile photo migration and try again.',500);}
echo json_encode(['success'=>true,'url'=>$relative.'?v='.time()]);
