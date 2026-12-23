<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_login();$pdo=db();
$appointmentId=filter_input(INPUT_GET,'appointment',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare('SELECT a.*,p.id provider_id FROM appointments a JOIN providers p ON p.id=a.provider_id WHERE a.id=?');
$stmt->execute([$appointmentId]);$a=$stmt->fetch();
if(!$a||(int)$a['client_user_id']!==$user['id']||$a['status']!=='completed')exit('لا يمكنك تقييم هذا الحجز.');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf($_POST['csrf']??null);$rating=(int)$_POST['rating'];$comment=trim($_POST['comment']??'');
 if($rating<1||$rating>5){$error='اختر تقييمًا من نجمة إلى خمس نجوم.';}
 else{try{$stmt=$pdo->prepare('INSERT INTO reviews(appointment_id,client_user_id,provider_id,rating,comment) VALUES(?,?,?,?,?)');$stmt->execute([$appointmentId,$user['id'],(int)$a['provider_id'],$rating,$comment]);flash('شكرًا لتقييمك.');redirect('dashboard.php');}catch(PDOException $e){$error='تم تقييم هذا الحجز مسبقًا.';}}
}
$pageTitle='تقييم مقدم الخدمة';require __DIR__.'/includes/header.php';
?>
<section class="section"><div class="panel review-form"><h1>قيّم تجربتك</h1><?php if($error):?><div class="notice notice-error"><?=e($error)?></div><?php endif?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><div class="star-choice"><?php for($i=5;$i>=1;$i--):?><label><input type="radio" name="rating" value="<?=$i?>" required><span>★</span></label><?php endfor;?></div><label>تعليق اختياري<textarea name="comment" rows="4"></textarea></label><button class="button button-primary">حفظ التقييم</button></form></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
