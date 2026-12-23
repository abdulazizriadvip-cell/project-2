<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo=db();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id) redirect('index.php');
$stmt=$pdo->prepare('SELECT p.*,c.name category,u.name owner_name,COALESCE(AVG(r.rating),0) rating,COUNT(r.id) review_count FROM providers p JOIN categories c ON c.id=p.category_id JOIN users u ON u.id=p.user_id LEFT JOIN appointments a ON a.provider_id=p.id AND a.status="completed" LEFT JOIN reviews r ON r.appointment_id=a.id WHERE p.id=? AND p.is_active=1 GROUP BY p.id');
$stmt->execute([$id]); $provider=$stmt->fetch();
if(!$provider) redirect('index.php');
$services=$pdo->prepare('SELECT * FROM services WHERE provider_id=? AND is_active=1 ORDER BY name');
$services->execute([$id]); $services=$services->fetchAll();
$hours=$pdo->prepare('SELECT * FROM working_hours WHERE provider_id=? ORDER BY weekday');
$hours->execute([$id]); $hours=$hours->fetchAll();
$reviews=$pdo->prepare('SELECT r.*,u.name client_name,a.booking_number FROM reviews r JOIN users u ON u.id=r.client_user_id JOIN appointments a ON a.id=r.appointment_id WHERE r.provider_id=? ORDER BY r.created_at DESC LIMIT 10');
$reviews->execute([$id]); $reviews=$reviews->fetchAll();
$pageTitle=$provider['business_name'];
require __DIR__.'/includes/header.php';
$days=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
?>
<section class="section provider-detail">
  <div class="provider-cover" style="height:210px"><span class="provider-avatar" style="bottom:-38px;width:90px;height:90px"><?= e(mb_substr($provider['business_name'],0,1,'UTF-8')) ?></span></div>
  <div class="provider-detail-card">
    <div><span class="provider-category"><?= e($provider['category']) ?></span><h1><?= e($provider['business_name']) ?></h1><div class="rating">★ <?= number_format((float)$provider['rating'],1) ?> · <?= (int)$provider['review_count'] ?> تقييمًا</div></div>
    <div><p><?= e($provider['description'] ?: 'لا يوجد وصف متاح حاليًا.') ?></p><p>⌖ <?= e($provider['address'] ?: 'العنوان غير محدد') ?></p><p>☎ <?= e($provider['phone'] ?: 'غير متاح') ?></p></div>
  </div>
  <div class="booking-layout">
    <div>
      <h2>الخدمات المتاحة</h2>
      <?php foreach($services as $service): ?>
      <article class="service-row"><div><h3><?= e($service['name']) ?></h3><p><?= e($service['description'] ?: '') ?></p><span class="muted"><?= (int)$service['duration_minutes'] ?> دقيقة</span></div><strong><?= number_format((float)$service['price'],2) ?> ر.س</strong><a class="button button-outline" href="book.php?provider=<?= $id ?>&service=<?= (int)$service['id'] ?>">احجز الآن</a></article>
      <?php endforeach; if(!$services): ?><div class="empty-state">لا توجد خدمات متاحة حاليًا.</div><?php endif; ?>
      <h2>أيام العمل</h2>
      <div class="hours-grid"><?php foreach($hours as $h): ?><div><b><?= e($days[(int)$h['weekday']]) ?></b><span><?= e(substr($h['start_time'],0,5)) ?> - <?= e(substr($h['end_time'],0,5)) ?></span></div><?php endforeach; if(!$hours): ?><div class="muted">لم تحدد ساعات العمل بعد.</div><?php endif; ?></div>
      <h2>تقييمات العملاء</h2>
      <?php foreach($reviews as $review): ?><article class="review"><div><b><?= e($review['client_name']) ?></b><span class="rating"><?= str_repeat('★',(int)$review['rating']) ?></span></div><p><?= e($review['comment'] ?: 'تم التقييم بدون تعليق.') ?></p></article><?php endforeach; if(!$reviews): ?><div class="muted">لا توجد تقييمات بعد.</div><?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
