<?php
require __DIR__ . '/includes/bootstrap.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('صفحة التهيئة متاحة محليًا فقط.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $pageTitle = 'تهيئة النظام';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="form-card"><h1>تهيئة حسابات العرض</h1><p>ينشئ الحسابات التجريبية بكلمات مرور آمنة ويحتاج إلى استيراد <code>database/schema.sql</code> أولًا.</p><form method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="button button-primary">إنشاء الحسابات التجريبية</button></form></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

verify_csrf($_POST['csrf'] ?? null);
$pdo = db();
$accounts = [
    ['admin','مدير النظام','admin@booking.local','123456'],
    ['provider','عيادة النور','provider@booking.local','123456'],
    ['client','عميل تجريبي','client@booking.local','123456'],
];
$pdo->beginTransaction();
foreach ($accounts as [$roleName,$name,$email,$password]) {
    $roleId = (int)$pdo->query("SELECT id FROM roles WHERE name=" . $pdo->quote($roleName))->fetchColumn();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email=?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) continue;
    $stmt = $pdo->prepare('INSERT INTO users (role_id,name,email,password_hash) VALUES (?,?,?,?)');
    $stmt->execute([$roleId,$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
    $userId=(int)$pdo->lastInsertId();
    if ($roleName === 'provider') {
        $cat=(int)$pdo->query("SELECT id FROM categories WHERE name='عيادات طبية'")->fetchColumn();
        $stmt=$pdo->prepare('INSERT INTO providers (user_id,category_id,business_name,description,address,phone) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$userId,$cat,'عيادة النور','رعاية صحية وتشخيص في مواعيد مرنة','شارع الجامعة','0500000001']);
    }
}
$pdo->commit();
flash('تم إنشاء الحسابات التجريبية بنجاح.');
redirect('auth.php');
