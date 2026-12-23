<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo = db();

if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf'] ?? null);
    $action = $_POST['action'] ?? 'login';
    if ($action === 'login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.email=?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
            audit_log($pdo, (int)$user['id'], 'login', 'auth');
            redirect('dashboard.php');
        }
        $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $registerType = $_POST['register_type'] ?? 'client';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 3 || mb_strlen($password) < 6) {
            $error = 'أدخل اسمًا صحيحًا وبريدًا وكلمة مرور لا تقل عن 6 أحرف.';
        } else {
            try {
                $pdo->beginTransaction();
                $roleName = $registerType === 'provider' ? 'provider' : 'client';
                $roleId = (int) $pdo->query("SELECT id FROM roles WHERE name=" . $pdo->quote($roleName))->fetchColumn();
                $stmt = $pdo->prepare('INSERT INTO users (role_id,name,email,phone,password_hash) VALUES (?,?,?,?,?)');
                $stmt->execute([$roleId, $name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) $pdo->lastInsertId();
                if ($roleName === 'provider') {
                    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
                    $business = trim($_POST['business_name'] ?? '');
                    if (!$categoryId || mb_strlen($business) < 3) {
                        throw new InvalidArgumentException('أدخل بيانات النشاط وفئته.');
                    }
                    $stmt = $pdo->prepare('INSERT INTO providers (user_id,category_id,business_name,phone,address) VALUES (?,?,?,?,?)');
                    $stmt->execute([$userId, $categoryId, $business, $phone, trim($_POST['address'] ?? '')]);
                }
                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION['user'] = ['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>$roleName];
                audit_log($pdo, $userId, 'register', 'auth');
                redirect('dashboard.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'البريد الإلكتروني مسجل بالفعل أو حدث خطأ في الحفظ.';
            } catch (InvalidArgumentException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}

$categories = $pdo->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name')->fetchAll();
$pageTitle = 'تسجيل الدخول';
require __DIR__ . '/includes/header.php';
$register = isset($_GET['register']);
$registerType = ($_GET['register'] ?? '') === 'provider' ? 'provider' : 'client';
?>
<section class="auth-layout">
    <div class="auth-panel">
        <span class="eyebrow">مرحبًا بك في موعدك</span>
        <h1><?= $register ? 'إنشاء حساب جديد' : 'تسجيل الدخول' ?></h1>
        <?php if ($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
        <?php if (!$register): ?>
        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="login">
            <label>البريد الإلكتروني<input type="email" name="email" required autocomplete="email"></label>
            <label>كلمة المرور<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="button button-primary button-full">تسجيل الدخول</button>
        </form>
        <p class="auth-switch">ليس لديك حساب؟ <a href="auth.php?register=1">إنشاء حساب عميل</a></p>
        <?php else: ?>
        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="register">
            <div class="role-choice">
                <label><input type="radio" name="register_type" value="client" <?= $registerType !== 'provider' ? 'checked' : '' ?>> عميل</label>
                <label><input type="radio" name="register_type" value="provider" <?= $registerType === 'provider' ? 'checked' : '' ?>> مقدم خدمة</label>
            </div>
            <label>الاسم الكامل<input name="name" required autocomplete="name"></label>
            <label>البريد الإلكتروني<input type="email" name="email" required autocomplete="email"></label>
            <label>رقم الهاتف<input name="phone" autocomplete="tel"></label>
            <label>كلمة المرور<input type="password" name="password" minlength="6" required autocomplete="new-password"></label>
            <div class="provider-fields" <?= $registerType === 'provider' ? '' : 'hidden' ?>>
                <label>اسم النشاط التجاري<input name="business_name"></label>
                <label>تصنيف النشاط<select name="category_id"><option value="">اختر التصنيف</option><?php foreach ($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option><?php endforeach; ?></select></label>
                <label>العنوان<input name="address"></label>
            </div>
            <button class="button button-primary button-full">إنشاء الحساب</button>
        </form>
        <p class="auth-switch">لديك حساب؟ <a href="auth.php">تسجيل الدخول</a></p>
        <?php endif; ?>
    </div>
    <div class="auth-side"><span class="auth-mark">م</span><h2>خدمتك أقرب مما تتخيل</h2><p>احجز، تابع، وأكّد موعدك من مكان واحد.</p></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
