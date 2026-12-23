<?php
require __DIR__.'/includes/bootstrap.php';
$user=require_role('provider','admin');$pdo=db();
$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');
$providerParams=[];$providerSql='';
if($user['role']==='provider'){
 $stmt=$pdo->prepare('SELECT id FROM providers WHERE user_id=?');$stmt->execute([$user['id']]);$providerId=(int)$stmt->fetchColumn();$providerSql=' AND a.provider_id=?';$providerParams=[$providerId];
}
$sql='SELECT COUNT(*) total,SUM(status="completed") completed,SUM(status="cancelled") cancelled,SUM(status="rejected") rejected FROM appointments a WHERE a.appointment_date BETWEEN ? AND ?'.$providerSql;
$params=array_merge([$from,$to],$providerParams);
$stmt=$pdo->prepare($sql);
$stmt->execute($params);$summary=$stmt->fetch();
$serviceParams=array_merge([$from,$to],$providerParams);
$serviceSql='SELECT s.name,COUNT(*) total FROM appointments a JOIN services s ON s.id=a.service_id WHERE a.appointment_date BETWEEN ? AND ?'.$providerSql.' GROUP BY s.id ORDER BY total DESC LIMIT 10';
$stmt=$pdo->prepare($serviceSql);$stmt->execute($providerSql?$serviceParams:$serviceParams);$services=$stmt->fetchAll();
$pageTitle='التقارير';require __DIR__.'/includes/header.php';
?>
<section class="section"><div class="section-heading"><div><span class="eyebrow">إحصاءات البيانات</span><h1>تقارير الحجوزات</h1></div></div>
<form method="get" class="panel search-bar"><label>من<input type="date" name="from" value="<?=e($from)?>"></label><label>إلى<input type="date" name="to" value="<?=e($to)?>"></label><button class="button button-primary">عرض التقرير</button><button type="button" class="button button-outline" onclick="window.print()">طباعة</button></form>
<div class="stats-grid"><article class="stat-card"><span>إجمالي الحجوزات</span><strong><?= (int)$summary['total']?></strong></article><article class="stat-card"><span>مكتملة</span><strong><?= (int)$summary['completed']?></strong></article><article class="stat-card"><span>ملغاة</span><strong><?= (int)$summary['cancelled']?></strong></article><article class="stat-card"><span>مرفوضة</span><strong><?= (int)$summary['rejected']?></strong></article></div>
<div class="panel"><h2>أكثر الخدمات طلبًا</h2><div class="table-wrap"><table><thead><tr><th>الخدمة</th><th>عدد الحجوزات</th></tr></thead><tbody><?php foreach($services as $s):?><tr><td><?=e($s['name'])?></td><td><?= (int)$s['total']?></td></tr><?php endforeach;if(!$services):?><tr><td colspan="2">لا توجد بيانات في هذه الفترة.</td></tr><?php endif;?></tbody></table></div></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
