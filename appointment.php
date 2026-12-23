<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_login();$pdo=db();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare('SELECT a.*,p.business_name,p.user_id provider_user_id,s.name service_name,u.name client_name,u.phone FROM appointments a JOIN providers p ON p.id=a.provider_id JOIN services s ON s.id=a.service_id JOIN users u ON u.id=a.client_user_id WHERE a.id=?');
$stmt->execute([$id]);$appointment=$stmt->fetch();
if(!$appointment||(int)$appointment['client_user_id']!==$user['id']&&(int)$appointment['provider_user_id']!==$user['id']&&$user['role']!=='admin')exit('غير مصرح.');
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf($_POST['csrf']??null);$newStatus=$_POST['status']??'';
 $pdo->beginTransaction();
 try{
  $locked=$pdo->prepare('SELECT a.status,a.appointment_date,a.start_time,a.client_user_id,p.user_id provider_user_id FROM appointments a JOIN providers p ON p.id=a.provider_id WHERE a.id=? FOR UPDATE');
  $locked->execute([$id]);$current=$locked->fetch();
  if(!$current)throw new RuntimeException('الحجز غير موجود.');
  $isProvider=(int)$current['provider_user_id']===(int)$user['id'];
  $isClient=(int)$current['client_user_id']===(int)$user['id'];
  if(!$isProvider&&!$isClient&&$user['role']!=='admin')throw new RuntimeException('غير مصرح.');
  $allowed=[];
  if($user['role']==='admin'||$isProvider){
   if($current['status']==='pending')$allowed=['confirmed','rejected','cancelled'];
   if($current['status']==='confirmed')$allowed=['completed','cancelled'];
  }elseif($isClient&&in_array($current['status'],['pending','confirmed'],true)){
   $allowed=['cancelled'];
  }
  if(!in_array($newStatus,$allowed,true))throw new RuntimeException('انتقال حالة الحجز غير مسموح.');
  if($newStatus==='cancelled'&&$isClient){
   $hours=(int)$pdo->query('SELECT cancellation_hours FROM settings WHERE id=1')->fetchColumn();
   $appointmentTime=strtotime($current['appointment_date'].' '.$current['start_time']);
   if($appointmentTime-time()<$hours*3600)throw new RuntimeException('لا يمكن إلغاء الحجز خلال فترة الإلغاء المحددة قبل الموعد.');
  }
  $stmt=$pdo->prepare('UPDATE appointments SET status=? WHERE id=?');
  $stmt->execute([$newStatus,$id]);
  $recipient=$isProvider?(int)$current['client_user_id']:(int)$current['provider_user_id'];
  if($user['role']==='admin'){
   notify($pdo,(int)$current['client_user_id'],'appointment_status','تم تحديث حجزك إلى: '.$newStatus,$id);
   notify($pdo,(int)$current['provider_user_id'],'appointment_status','تم تحديث حالة الحجز إلى: '.$newStatus,$id);
  }else{
   notify($pdo,$recipient,'appointment_status','تم تحديث حجزك إلى: '.$newStatus,$id);
  }
  audit_log($pdo,(int)$user['id'],'status_'.$newStatus,'appointment',$id);
  $pdo->commit();flash('تم تحديث حالة الحجز.');
 }catch(RuntimeException|PDOException $e){
  if($pdo->inTransaction())$pdo->rollBack();
  flash($e instanceof RuntimeException?$e->getMessage():'تعذر تحديث الحجز. حاول مرة أخرى.','error');
 }
 redirect('appointment.php?id='.$id);
}
$pageTitle='تفاصيل الحجز';require __DIR__.'/includes/header.php';
?>
<section class="section">
<div class="panel appointment-detail"><span class="eyebrow">رقم الحجز</span><h1><?=e($appointment['booking_number'])?></h1><div class="appointment-grid"><div><span>مقدم الخدمة</span><b><?=e($appointment['business_name'])?></b></div><div><span>الخدمة</span><b><?=e($appointment['service_name'])?></b></div><div><span>التاريخ والوقت</span><b><?=e($appointment['appointment_date'].' '.substr($appointment['start_time'],0,5))?></b></div><div><span>العميل</span><b><?=e($appointment['client_name'])?></b></div></div><p>الحالة: <span class="status status-<?=e($appointment['status'])?>"><?=e($appointment['status'])?></span></p>
<?php if(in_array($appointment['status'],['pending','confirmed'],true)):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<?php if($user['role']==='provider'||$user['role']==='admin'):?><button class="button button-primary" name="status" value="confirmed">قبول الحجز</button><button class="button button-outline" name="status" value="rejected">رفض الحجز</button><button class="button button-outline" name="status" value="completed">تحديد كمكتمل</button><?php endif;?>
<button class="button button-outline" name="status" value="cancelled">إلغاء الحجز</button></form><?php endif;?>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
