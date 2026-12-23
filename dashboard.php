<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_login();
$pdo=db();
$pageTitle='لوحة التحكم';
require __DIR__.'/includes/header.php';
?>
<section class="section dashboard">
  <div class="section-heading"><div><span class="eyebrow">مرحبًا <?= e($user['name']) ?></span><h1>لوحة التحكم</h1></div></div>
  <?php if($user['role']==='client'): 
    $stmt=$pdo->prepare('SELECT a.*,p.business_name,s.name service_name FROM appointments a JOIN providers p ON p.id=a.provider_id JOIN services s ON s.id=a.service_id WHERE a.client_user_id=? ORDER BY a.appointment_date DESC,a.start_time DESC');
    $stmt->execute([$user['id']]); $appointments=$stmt->fetchAll();
  ?>
  <div class="stats-grid">
    <?php $counts=['pending'=>'جديد','confirmed'=>'مؤكد','completed'=>'مكتمل','cancelled'=>'ملغى']; foreach($counts as $status=>$label): ?><article class="stat-card"><span><?= e($label) ?></span><strong><?= count(array_filter($appointments,fn($a)=>$a['status']===$status)) ?></strong></article><?php endforeach; ?>
  </div>
  <div class="panel"><h2>حجوزاتي</h2><div class="table-wrap"><table><thead><tr><th>رقم الحجز</th><th>مقدم الخدمة</th><th>الخدمة</th><th>الموعد</th><th>الحالة</th><th></th></tr></thead><tbody>
  <?php foreach($appointments as $a): ?><tr><td><?= e($a['booking_number']) ?></td><td><?= e($a['business_name']) ?></td><td><?= e($a['service_name']) ?></td><td><?= e($a['appointment_date'].' '.substr($a['start_time'],0,5)) ?></td><td><span class="status status-<?= e($a['status']) ?>"><?= e($a['status']) ?></span></td><td><a href="appointment.php?id=<?= (int)$a['id'] ?>">التفاصيل</a></td></tr><?php endforeach; if(!$appointments): ?><tr><td colspan="6">لا توجد حجوزات بعد. <a href="index.php#providers">ابدأ بالحجز</a></td></tr><?php endif; ?>
  </tbody></table></div></div>
  <?php elseif($user['role']==='provider'):
    $prov=$pdo->prepare('SELECT id FROM providers WHERE user_id=?');$prov->execute([$user['id']]);$providerId=(int)$prov->fetchColumn();
    $stmt=$pdo->prepare('SELECT a.*,p.business_name,s.name service_name,u.name client_name,u.phone FROM appointments a JOIN providers p ON p.id=a.provider_id JOIN services s ON s.id=a.service_id JOIN users u ON u.id=a.client_user_id WHERE a.provider_id=? ORDER BY a.appointment_date DESC,a.start_time DESC');
    $stmt->execute([$providerId]);$appointments=$stmt->fetchAll();
  ?>
  <div class="provider-actions"><a class="button button-primary" href="provider_manage.php">إدارة الخدمات والمواعيد</a></div>
  <div class="stats-grid"><?php foreach(['pending'=>'جديدة','confirmed'=>'مؤكدة','completed'=>'مكتملة','cancelled'=>'ملغاة'] as $status=>$label): ?><article class="stat-card"><span><?=e($label)?></span><strong><?=count(array_filter($appointments,fn($a)=>$a['status']===$status))?></strong></article><?php endforeach;?></div>
  <div class="panel"><h2>الحجوزات الواردة</h2><div class="table-wrap"><table><thead><tr><th>العميل</th><th>الخدمة</th><th>الموعد</th><th>الهاتف</th><th>الحالة</th><th></th></tr></thead><tbody><?php foreach($appointments as $a):?><tr><td><?=e($a['client_name'])?></td><td><?=e($a['service_name'])?></td><td><?=e($a['appointment_date'].' '.substr($a['start_time'],0,5))?></td><td><?=e($a['phone'])?></td><td><?=e($a['status'])?></td><td><a href="appointment.php?id=<?=(int)$a['id']?>">إدارة</a></td></tr><?php endforeach;if(!$appointments):?><tr><td colspan="6">لا توجد حجوزات واردة.</td></tr><?php endif;?></tbody></table></div></div>
  <?php else:
    $stats=$pdo->query("SELECT (SELECT COUNT(*) FROM users) users,(SELECT COUNT(*) FROM providers) providers,(SELECT COUNT(*) FROM appointments) appointments,(SELECT COUNT(*) FROM appointments WHERE DATE(created_at)=CURDATE()) today")->fetch();
  ?>
  <div class="stats-grid"><article class="stat-card"><span>المستخدمون</span><strong><?= (int)$stats['users'] ?></strong></article><article class="stat-card"><span>مقدمو الخدمات</span><strong><?= (int)$stats['providers'] ?></strong></article><article class="stat-card"><span>جميع الحجوزات</span><strong><?= (int)$stats['appointments'] ?></strong></article><article class="stat-card"><span>حجوزات اليوم</span><strong><?= (int)$stats['today'] ?></strong></article></div>
  <?php endif; ?>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
