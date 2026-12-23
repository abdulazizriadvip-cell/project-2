<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_login();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf($_POST['csrf']??null);
 $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$user['id']]);
 flash('تم تحديث الإشعارات.');
 redirect('notifications.php');
}
$stmt=$pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([$user['id']]);$notifications=$stmt->fetchAll();
$pageTitle='الإشعارات';require __DIR__.'/includes/header.php';
?>
<section class="section"><div class="section-heading"><div><span class="eyebrow">آخر التحديثات</span><h1>الإشعارات</h1></div></div>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><button class="button button-outline">تحديد الكل كمقروء</button></form>
<div class="panel"><?php foreach($notifications as$n):?><article class="manage-row"><div><b><?=e($n['message'])?></b><small><?=e($n['created_at'])?></small></div><?php if($n['appointment_id']):?><a href="appointment.php?id=<?=(int)$n['appointment_id']?>">فتح الحجز</a><?php endif;?></article><?php endforeach;if(!$notifications):?><div class="empty-state">لا توجد إشعارات حاليًا.</div><?php endif;?></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
