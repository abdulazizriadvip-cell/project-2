<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_role('provider');$pdo=db();
$provider=$pdo->prepare('SELECT * FROM providers WHERE user_id=?');$provider->execute([$user['id']]);$provider=$provider->fetch();
if(!$provider && $user['role']==='provider') exit('لم يتم إنشاء بيانات مقدم الخدمة.');
$providerId=(int)$provider['id'];
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf($_POST['csrf']??null);
 $action=$_POST['action']??'';
 try{
  if($action==='service'){
   $name=trim($_POST['name']??'');$price=(float)($_POST['price']??-1);$duration=(int)($_POST['duration']??0);
   if(mb_strlen($name)<2||$price<0||$duration<5)throw new InvalidArgumentException('أدخل اسمًا وسعرًا ومدة صحيحة.');
   $stmt=$pdo->prepare('INSERT INTO services (provider_id,name,description,price,duration_minutes) VALUES (?,?,?,?,?)');
   $stmt->execute([$providerId,$name,trim($_POST['description']??''),$price,$duration]);flash('تمت إضافة الخدمة.');
  }elseif($action==='hours'){
   $weekday=(int)$_POST['weekday'];$start=$_POST['start_time'];$end=$_POST['end_time'];$slot=(int)$_POST['slot_minutes'];
   if($weekday<0||$weekday>6||$start===''||$end===''||$start>=$end||$slot<5)throw new InvalidArgumentException('بيانات ساعات العمل غير صحيحة.');
   $stmt=$pdo->prepare('INSERT INTO working_hours(provider_id,weekday,start_time,end_time,slot_minutes) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE start_time=VALUES(start_time),end_time=VALUES(end_time),slot_minutes=VALUES(slot_minutes)');
   $stmt->execute([$providerId,$weekday,$start,$end,$slot]);flash('تم حفظ ساعات العمل.');
  }elseif($action==='dayoff'){
   $day=$_POST['day_off']??'';if(!$day)throw new InvalidArgumentException('اختر تاريخ الإجازة.');
   $stmt=$pdo->prepare('INSERT IGNORE INTO provider_days_off(provider_id,day_off,reason) VALUES(?,?,?)');
   $stmt->execute([$providerId,$day,trim($_POST['reason']??'')]);flash('تمت إضافة الإجازة.');
  }
 }catch(InvalidArgumentException $e){$error=$e->getMessage();}
 redirect('provider_manage.php');
}
$services=$pdo->prepare('SELECT * FROM services WHERE provider_id=? ORDER BY name');$services->execute([$providerId]);$services=$services->fetchAll();
$hours=$pdo->prepare('SELECT * FROM working_hours WHERE provider_id=? ORDER BY weekday');$hours->execute([$providerId]);$hours=$hours->fetchAll();
$days=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
$pageTitle='إدارة الخدمات والمواعيد';require __DIR__.'/includes/header.php';
?>
<section class="section manage-page">
<div class="section-heading"><div><span class="eyebrow">إدارة النشاط</span><h1>الخدمات والمواعيد</h1></div></div>
<?php if($error):?><div class="notice notice-error"><?=e($error)?></div><?php endif;?>
<div class="manage-grid">
<div class="panel"><h2>إضافة خدمة</h2><form method="post" class="form-card"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="service"><label>اسم الخدمة<input name="name" required></label><label>الوصف<textarea name="description" rows="3"></textarea></label><div class="two-col"><label>السعر (ر.س)<input type="number" name="price" min="0" step="0.01" required></label><label>المدة بالدقائق<input type="number" name="duration" min="5" required></label></div><button class="button button-primary">إضافة الخدمة</button></form></div>
<div class="panel"><h2>الخدمات الحالية</h2><?php foreach($services as $s):?><article class="manage-row"><div><b><?=e($s['name'])?></b><small><?= (int)$s['duration_minutes']?> دقيقة</small></div><strong><?=number_format((float)$s['price'],2)?> ر.س</strong></article><?php endforeach;if(!$services):?><div class="muted">لم تضف أي خدمات بعد.</div><?php endif;?></div>
</div>
<div class="manage-grid">
<div class="panel"><h2>ساعات العمل</h2><form method="post" class="form-card"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="hours"><label>اليوم<select name="weekday"><?php foreach($days as$i=>$d):?><option value="<?=$i?>"><?=e($d)?></option><?php endforeach;?></select></label><div class="two-col"><label>بداية العمل<input type="time" name="start_time" value="09:00" required></label><label>نهاية العمل<input type="time" name="end_time" value="17:00" required></label></div><label>فاصل المواعيد بالدقائق<input type="number" name="slot_minutes" value="30" min="5" required></label><button class="button button-primary">حفظ ساعات اليوم</button></form></div>
<div class="panel"><h2>الإجازات والأيام المغلقة</h2><form method="post" class="form-card"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="dayoff"><label>التاريخ<input type="date" name="day_off" min="<?=date('Y-m-d')?>" required></label><label>السبب<input name="reason"></label><button class="button button-outline">إضافة إجازة</button></form><div class="hours-grid"><?php foreach($hours as $h):?><div><b><?=e($days[(int)$h['weekday']])?></b><span><?=e(substr($h['start_time'],0,5))?> - <?=e(substr($h['end_time'],0,5))?></span></div><?php endforeach;?></div></div>
</div>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
