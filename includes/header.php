<?php
$pageTitle = $pageTitle ?? 'موعدك';
$user = current_user();
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#153d35">
    <title><?= e($pageTitle) ?> | موعدك</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">م</span><span>موعدك<small>خدماتك في وقتك</small></span></a>
    <nav class="main-nav" aria-label="القائمة الرئيسية">
        <a href="index.php">الرئيسية</a>
        <a href="index.php#providers">مقدمو الخدمات</a>
        <?php if ($user): ?>
            <a href="dashboard.php">لوحة التحكم</a>
            <?php if (in_array($user['role'], ['provider','admin'], true)): ?><a href="reports.php">التقارير</a><?php endif; ?>
            <?php if ($user['role'] === 'provider'): ?><a href="provider_manage.php">إدارة نشأتي</a><?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?><a href="admin.php">الإدارة</a><?php endif; ?>
            <a href="notifications.php">الإشعارات</a>
            <a href="auth.php?logout=1">تسجيل الخروج</a>
        <?php else: ?>
            <a href="auth.php">تسجيل الدخول</a>
            <a class="nav-cta" href="auth.php?register=1">إنشاء حساب</a>
        <?php endif; ?>
    </nav>
</header>
<main class="page-shell">
    <?php if ($notice): ?>
        <div class="notice notice-<?= e($notice['kind']) ?>" role="status"><?= e($notice['message']) ?></div>
    <?php endif; ?>
