<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_role('admin');$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf($_POST['csrf']??null);
 $action=$_POST['action']??'';
 if($action==='category'){
  $name=trim($_POST['name']??'');
  if(mb_strlen($name)>=2){$stmt=$pdo->prepare('INSERT IGNORE INTO categories(name) VALUES(?)');$stmt->execute([$name]);flash('تم حفظ التصنيف.');}
 }elseif($action==='toggle_provider'){
  $id=(int)$_POST['provider_id'];$active=(int)!((bool)$_POST['is_active']);
  $stmt=$pdo->prepare('UPDATE providers SET is_active=? WHERE id=?');$stmt->execute([$active,$id]);flash('تم تحديث حالة مقدم الخدمة.');
 }elseif($action==='toggle_user'){
  $id=(int)$_POST['user_id'];$stmt=$pdo->prepare('SELECT is_active FROM users WHERE id=?');$stmt->execute([$id]);$active=(int)!((bool)$stmt->fetchColumn());
  $stmt=$pdo->prepare('UPDATE users SET is_active=? WHERE id=?');$stmt->execute([$active,$id]);flash('تم تحديث حالة الحساب.');
 }
 redirect('admin.php');
}
$categories=$pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$providers=$pdo->query('SELECT p.*,u.name,u.email,u.is_active user_active,c.name category FROM providers p JOIN users u ON u.id=p.user_id JOIN categories c ON c.id=p.category_id ORDER BY p.business_name')->fetchAll();
$users=$pdo->query('SELECT u.*,r.name role FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.created_at DESC')->fetchAll();
$stats=$pdo->query('SELECT (SELECT COUNT(*) FROM users) users,(SELECT COUNT(*) FROM providers) providers,(SELECT COUNT(*) FROM appointments) appointments,(SELECT COUNT(*) FROM complaints) complaints')->fetch();
$pageTitle='لوحة المدير';require __DIR__.'/includes/header.php';
?>
<section class="section"><div class="section-heading"><div><span class="eyebrow">إدارة المنصة</span><h1>لوحة المدير</h1></div></div>
<div class="stats-grid"><article class="stat-card"><span>المستخدمون</span><strong><?= (int)$stats['users']?></strong></article><article class="stat-card"><span>المقدمون</span><strong><?= (int)$stats['providers']?></strong></article><article class="stat-card"><span>الحجوزات</span><strong><?= (int)$stats['appointments']?></strong></article><article class="stat-card"><span>الشكاوى</span><strong><?= (int)$stats['complaints']?></strong></article></div>
<div class="manage-grid">
<div class="panel"><h2>التصنيفات</h2><form method="post" class="form-card"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="category"><label>تصنيف جديد<input name="name" required></label><button class="button button-primary">إضافة التصنيف</button></form><div class="hours-grid"><?php foreach($categories as$c):?><div><b><?=e($c['name'])?></b></div><?php endforeach;?></div></div>
<div class="panel"><h2>مقدمو الخدمات</h2><div class="table-wrap"><table><thead><tr><th>النشاط</th><th>التصنيف</th><th>الحالة</th><th></th></tr></thead><tbody><?php foreach($providers as$p):?><tr><td><?=e($p['business_name'])?></td><td><?=e($p['category'])?></td><td><?= (int)$p['is_active']?'نشط':'موقوف'?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle_provider"><input type="hidden" name="provider_id" value="<?= (int)$p['id']?>"><input type="hidden" name="is_active" value="<?= (int)$p['is_active']?>"><button class="button button-outline"><?= (int)$p['is_active']?'إيقاف':'تفعيل'?></button></form></td></tr><?php endforeach;?></tbody></table></div></div>
</div>
<div class="panel"><h2>جميع المستخدمين</h2><div class="table-wrap"><table><thead><tr><th>الاسم</th><th>البريد</th><th>الدور</th><th>الحالة</th><th></th></tr></thead><tbody><?php foreach($users as$u):?><tr><td><?=e($u['name'])?></td><td><?=e($u['email'])?></td><td><?=e($u['role'])?></td><td><?= (int)$u['is_active']?'نشط':'موقوف'?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="user_id" value="<?= (int)$u['id']?>"><button class="button button-outline">تبديل الحالة</button></form></td></tr><?php endforeach;?></tbody></table></div></div>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
