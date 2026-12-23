<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_login();
if($user['role']!=='client'){
    http_response_code(403);
    exit('حجز المواعيد متاح لحسابات العملاء فقط.');
}
$pdo=db();
$providerId=filter_input(INPUT_GET,'provider',FILTER_VALIDATE_INT);
$serviceId=filter_input(INPUT_GET,'service',FILTER_VALIDATE_INT);
$date=$_GET['date'] ?? date('Y-m-d');
$error='';
$date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))
  ? $date : date('Y-m-d');
$selectedDate=new DateTime($date);
$today=new DateTimeImmutable('today');
if($selectedDate->format('Y-m-d') < $today->format('Y-m-d')) $selectedDate=new DateTime($today->format('Y-m-d'));
$stmt=$pdo->prepare('SELECT s.*,p.business_name,p.id provider_id FROM services s JOIN providers p ON p.id=s.provider_id JOIN users u ON u.id=p.user_id WHERE s.id=? AND p.id=? AND s.is_active=1 AND p.is_active=1 AND u.is_active=1');
$stmt->execute([$serviceId,$providerId]);$service=$stmt->fetch();
if(!$service) redirect('index.php');

$weekday=(int)$selectedDate->format('w');
$stmt=$pdo->prepare('SELECT * FROM working_hours WHERE provider_id=? AND weekday=?');
$stmt->execute([$providerId,$weekday]);$hours=$stmt->fetch();
$slots=[];
if($hours){
  $stmt=$pdo->prepare('SELECT day_off FROM provider_days_off WHERE provider_id=? AND day_off=?');
  $stmt->execute([$providerId,$selectedDate->format('Y-m-d')]);
  $isOff=(bool)$stmt->fetch();
  if(!$isOff){
    $start=strtotime($selectedDate->format('Y-m-d').' '.$hours['start_time']);
    $end=strtotime($selectedDate->format('Y-m-d').' '.$hours['end_time']);
    $duration=(int)$service['duration_minutes']; $step=(int)$hours['slot_minutes'];
    $booked=$pdo->prepare('SELECT start_time,end_time FROM appointments WHERE provider_id=? AND appointment_date=? AND status IN ("pending","confirmed")');
    $booked->execute([$providerId,$selectedDate->format('Y-m-d')]);$bookedSlots=$booked->fetchAll();
    for($t=$start;$t+$duration*60<=$end;$t+=($step*60)){
      $time=date('H:i:s',$t);
      $isPast=$selectedDate->format('Y-m-d')===date('Y-m-d') && $time<=date('H:i:s');
      $slotEnd=date('H:i:s',$t+$duration*60);
      $overlaps=false;
      foreach($bookedSlots as $bookedSlot){
        if($bookedSlot['start_time']<$slotEnd&&$bookedSlot['end_time']>$time){$overlaps=true;break;}
      }
      if(!$isPast&&!$overlaps) $slots[]=$time;
    }
  }
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf($_POST['csrf']??null);
  $postDate=$_POST['date']??'';$postTime=$_POST['time']??'';$notes=trim($_POST['notes']??'');
  if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$postDate)||!checkdate((int)substr($postDate,5,2),(int)substr($postDate,8,2),(int)substr($postDate,0,4))||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',$postTime)){
    $error='بيانات الموعد غير صحيحة.';
  }else{
    $postTime=strlen($postTime)==5?$postTime.':00':$postTime;
    $start=strtotime($postDate.' '.$postTime);
    if(!$start||$start<=time()) $error='لا يمكن حجز موعد في الماضي.';
    else{
      $endDate=date('Y-m-d H:i:s',$start+(int)$service['duration_minutes']*60);
      $endTime=substr($endDate,11,8);
      $postWeekday=(int)date('w',$start);
      $workStmt=$pdo->prepare('SELECT * FROM working_hours WHERE provider_id=? AND weekday=?');
      $workStmt->execute([$providerId,$postWeekday]);
      $work=$workStmt->fetch();
      $offStmt=$pdo->prepare('SELECT 1 FROM provider_days_off WHERE provider_id=? AND day_off=?');
      $offStmt->execute([$providerId,$postDate]);
      $startSeconds=(int)date('H',$start)*3600+(int)date('i',$start)*60;
      $workEnd=$work?strtotime($postDate.' '.$work['end_time']):false;
      $workStartSeconds=$work?(int)substr($work['start_time'],0,2)*3600+(int)substr($work['start_time'],3,2)*60:0;
      $stepSeconds=$work?(int)$work['slot_minutes']*60:0;
      $isValidSlot=$work&&!$offStmt->fetchColumn()&&$stepSeconds>0
        &&$startSeconds >= $workStartSeconds
        &&($startSeconds-$workStartSeconds)%$stepSeconds===0
        &&$start+(int)$service['duration_minutes']*60<=$workEnd;
      if(!$isValidSlot){
        $error='الوقت المحدد خارج أوقات العمل أو غير متاح.';
      }else{
       $lockName='booking_'.$providerId.'_'.str_replace('-','',$postDate);
       $lockStmt=$pdo->prepare('SELECT GET_LOCK(?, 5)');
       $lockStmt->execute([$lockName]);
       $lockAcquired=(int)$lockStmt->fetchColumn()===1;
       if(!$lockAcquired){
         $error='تعذر تأمين الموعد الآن. حاول مرة أخرى.';
       }else{
        try{
        $pdo->beginTransaction();
        $lock=$pdo->prepare('SELECT id FROM appointments WHERE provider_id=? AND appointment_date=? AND status IN ("pending","confirmed") AND start_time < ? AND end_time > ? LIMIT 1');
        $lock->execute([$providerId,$postDate,$endTime,$postTime]);
        if($lock->fetch()) throw new RuntimeException('هذا الموعد محجوز حاليًا، اختر وقتًا آخر.');
        $bookingNumber='BK'.date('ymd').str_pad((string)random_int(1,999999),6,'0',STR_PAD_LEFT);
        $stmt=$pdo->prepare('INSERT INTO appointments (booking_number,client_user_id,provider_id,service_id,appointment_date,start_time,end_time,status,notes) VALUES (?,?,?,?,?,?,?, "pending",?)');
        $stmt->execute([$bookingNumber,(int)$user['id'],$providerId,$serviceId,$postDate,$postTime,$endTime,$notes]);
        $appointmentId=(int)$pdo->lastInsertId();
        notify($pdo,(int)$user['id'],'booking_received','تم استلام طلب حجزك. رقم الحجز '.$bookingNumber,$appointmentId);
        $prov=$pdo->prepare('SELECT user_id FROM providers WHERE id=?');$prov->execute([$providerId]);$providerUser=(int)$prov->fetchColumn();
        notify($pdo,$providerUser,'new_booking','تم استلام حجز جديد برقم '.$bookingNumber,$appointmentId);
        audit_log($pdo,(int)$user['id'],'create','appointment',$appointmentId);
        $pdo->commit();
        flash('تم إرسال طلب الحجز بنجاح. رقم الحجز: '.$bookingNumber);
        }catch(RuntimeException|PDOException $e){
        if($pdo->inTransaction())$pdo->rollBack();
        $error=$e instanceof RuntimeException?$e->getMessage():'تعذر حفظ الحجز. تحقق من البيانات وحاول مرة أخرى.';
        }finally{
          $release=$pdo->prepare('SELECT RELEASE_LOCK(?)');
          $release->execute([$lockName]);
        }
        if(!$error) redirect('appointment.php?id='.$appointmentId);
       }
      }
    }
  }
}
$pageTitle='حجز موعد';
require __DIR__.'/includes/header.php';
?>
<section class="section booking-page">
  <div class="section-heading"><div><span class="eyebrow">حجز موعد</span><h1><?= e($service['name']) ?></h1></div><span class="muted"><?= e($service['business_name']) ?></span></div>
  <?php if($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
  <div class="booking-layout">
    <form method="get" class="panel date-panel"><input type="hidden" name="provider" value="<?= (int)$providerId ?>"><input type="hidden" name="service" value="<?= (int)$serviceId ?>"><label>اختر التاريخ<input type="date" name="date" value="<?= e($selectedDate->format('Y-m-d')) ?>" min="<?= date('Y-m-d') ?>" required></label><button class="button button-outline">عرض المواعيد</button></form>
    <form method="post" class="panel slot-panel"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="date" value="<?= e($selectedDate->format('Y-m-d')) ?>">
      <h2>المواعيد المتاحة — <?= e($selectedDate->format('Y-m-d')) ?></h2>
      <?php if($slots): ?><div class="slots"><?php foreach($slots as $slot): ?><label><input type="radio" name="time" value="<?= e($slot) ?>" required><span><?= e(substr($slot,0,5)) ?></span></label><?php endforeach; ?></div><label>ملاحظات إضافية<textarea name="notes" rows="3" placeholder="اذكر أي تفاصيل تساعد مقدم الخدمة"></textarea></label><button class="button button-primary button-full">تأكيد طلب الحجز</button>
      <?php else:?><div class="empty-state">لا توجد مواعيد متاحة في هذا اليوم.</div><?php endif;?>
    </form>
  </div>
  <article class="panel booking-summary"><h3>ملخص الخدمة</h3><p><b><?= e($service['name']) ?></b></p><p>المدة: <?= (int)$service['duration_minutes'] ?> دقيقة</p><p>السعر: <?= number_format((float)$service['price'],2) ?> ر.س</p></article>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
