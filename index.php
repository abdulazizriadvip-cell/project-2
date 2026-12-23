<?php
require __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$search = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();

$sql = 'SELECT p.id, p.business_name, p.description, p.address, p.phone, c.name AS category,
               COALESCE(AVG(r.rating), 0) AS rating, COUNT(DISTINCT r.id) AS review_count
        FROM providers p
        JOIN users u ON u.id = p.user_id AND u.is_active = 1
        JOIN categories c ON c.id = p.category_id
        LEFT JOIN services s ON s.provider_id = p.id AND s.is_active = 1
        LEFT JOIN appointments a ON a.provider_id = p.id AND a.status = "completed"
        LEFT JOIN reviews r ON r.appointment_id = a.id
        WHERE p.is_active = 1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (p.business_name LIKE ? OR p.description LIKE ? OR p.address LIKE ?)';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}
if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $categoryId;
}
$sql .= ' GROUP BY p.id ORDER BY rating DESC, p.business_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$providers = $stmt->fetchAll();

$pageTitle = 'احجز خدمتك بسهولة';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">حجز أذكى، انتظار أقل</span>
        <h1>موعدك القادم<br><em>على بُعد خطوات.</em></h1>
        <p>اكتشف مقدمي الخدمات في منطقتك، اختر الخدمة والوقت المناسب، وتابع حجزك من مكان واحد.</p>
        <a class="button button-light" href="#providers">اكتشف الخدمات <span aria-hidden="true">←</span></a>
        <div class="hero-trust"><span>✓ مواعيد واضحة</span><span>✓ متابعة سهلة</span><span>✓ بدون رسوم حجز</span></div>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="calendar-card"><div class="calendar-top"><span>موعد جديد</span><span class="calendar-dot">●</span></div><div class="calendar-date">٢٤ <small>ديسمبر</small></div><div class="calendar-line"></div><div class="calendar-service"><span class="service-icon">✦</span><span><b>استشارة طبية</b><small>اليوم · ١٠:٣٠ صباحًا</small></span><span class="checkmark">✓</span></div></div>
        <div class="floating-note"><span class="floating-icon">✓</span><span><b>تم تأكيد الموعد</b><small>نتمنى لك تجربة سعيدة</small></span></div>
    </div>
</section>
<section class="section" id="categories">
    <div class="section-heading"><div><span class="eyebrow">ابدأ من هنا</span><h2>ابحث حسب نوع الخدمة</h2></div><span class="muted">اختر التصنيف المناسب لاحتياجك</span></div>
    <div class="category-grid">
        <?php
        $icons = ['عيادات طبية' => '✚', 'مراكز صيانة' => '⚙', 'تدريب وتعليم' => '▤', 'صالونات حلاقة' => '✂', 'مراكز تجميل' => '✧'];
        foreach ($categories as $category):
        ?>
            <a class="category-card" href="index.php?category=<?= (int) $category['id'] ?>#providers">
                <span class="category-icon"><?= e($icons[$category['name']] ?? '✦') ?></span>
                <strong><?= e($category['name']) ?></strong><span>استعرض المواعيد <b>←</b></span>
            </a>
        <?php endforeach; ?>
        <?php if (!$categories): ?><div class="empty-state">سيتم عرض التصنيفات هنا بعد إعداد قاعدة البيانات.</div><?php endif; ?>
    </div>
</section>
<section class="section providers-section" id="providers">
    <div class="section-heading"><div><span class="eyebrow">أماكن موثوقة</span><h2>مقدمو الخدمات</h2></div><span class="muted"><?= count($providers) ?> مقدم خدمة متاح</span></div>
    <form class="search-bar" method="get" action="index.php#providers">
        <label class="search-input"><span>⌕</span><input name="q" value="<?= e($search) ?>" placeholder="ابحث عن خدمة أو مقدم خدمة أو منطقة" aria-label="ابحث عن خدمة"></label>
        <select name="category" aria-label="تصنيف الخدمة"><option value="">كل التصنيفات</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select>
        <button class="button button-primary">بحث</button>
    </form>
    <div class="provider-grid">
        <?php foreach ($providers as $provider): ?>
            <article class="provider-card">
                <div class="provider-cover"><span class="provider-avatar"><?= e(mb_substr($provider['business_name'], 0, 1, 'UTF-8')) ?></span><span class="provider-category"><?= e($provider['category']) ?></span></div>
                <div class="provider-content">
                    <div class="provider-title"><h3><?= e($provider['business_name']) ?></h3><span class="rating">★ <?= number_format((float) $provider['rating'], 1) ?></span></div>
                    <p><?= e(mb_strimwidth($provider['description'] ?? '', 0, 110, '…', 'UTF-8')) ?></p>
                    <div class="provider-location">⌖ <?= e($provider['address'] ?: 'العنوان غير محدد') ?></div>
                    <a class="button button-outline button-full" href="provider.php?id=<?= (int) $provider['id'] ?>">عرض التفاصيل وحجز موعد <span>←</span></a>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$providers): ?><div class="empty-state wide"><span class="empty-icon">⌕</span><h3>لا توجد نتائج حتى الآن</h3><p>جرّب تغيير البحث أو أضف مقدمي خدمات من لوحة الإدارة.</p></div><?php endif; ?>
    </div>
</section>
<section class="how-section">
    <div class="section-heading"><div><span class="eyebrow">بكل سهولة</span><h2>كيف تحجز موعدك؟</h2></div></div>
    <div class="steps-grid"><div class="step"><span>01</span><h3>اختر الخدمة</h3><p>تصفح مقدمي الخدمات واختر ما يناسبك.</p></div><div class="step"><span>02</span><h3>حدد الوقت</h3><p>شاهد الأوقات المتاحة واختر موعدك.</p></div><div class="step"><span>03</span><h3>تابع حجزك</h3><p>استقبل تحديثات حالة الحجز من حسابك.</p></div></div>
</section>
<section class="cta-band"><div><span class="eyebrow">هل تقدم خدمة؟</span><h2>نظّم مواعيدك مع موعدك</h2><p>أنشئ حساب مقدم خدمة وابدأ باستقبال الحجوزات إلكترونيًا.</p></div><a class="button button-light" href="auth.php?register=provider">انضم كمقدم خدمة <span>←</span></a></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
