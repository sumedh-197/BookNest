<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
$admin=requireAdmin();
$pdo=getDB();
if($_SERVER['REQUEST_METHOD']==='POST') {
    requireCsrf();
    $id=(int)($_POST['id']??0);
    $status=(string)($_POST['status']??'');
    if(in_array($status,['read','replied'],true) && $id>0) {
        $pdo->prepare('UPDATE contact_messages SET status=? WHERE id=?')->execute([$status,$id]);
        logActivity((int)$admin['id'],'inquiry_'.$status,'inquiry',$id,'Inquiry marked '.$status);
        flash('success','Inquiry status saved.');
    }
    redirect('admin/inquiries.php');
}
$filter=(string)($_GET['status']??'unread');
if(!in_array($filter,['unread','read','replied','all'],true)) $filter='all';
$params=$filter==='all'?[]:[$filter];
$where=$filter==='all'?'1=1':'status=?';
$count=$pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE {$where}");
$count->execute($params);
$total=(int)$count->fetchColumn();$pages=max(1,(int)ceil($total/20));
$page=min($pages,max(1,(int)($_GET['page']??1)));$offset=($page-1)*20;
$stmt=$pdo->prepare("SELECT * FROM contact_messages WHERE {$where} ORDER BY created_at DESC,id DESC LIMIT 20 OFFSET {$offset}");
$stmt->execute($params);$rows=$stmt->fetchAll();
$pageTitle='Library Inquiries';$activeMenu='inquiries';
require dirname(__DIR__).'/layouts/admin_layout_top.php';
?>
<div class="page-header"><div><h1>Library Inquiries</h1><p class="page-subtitle">Review messages submitted from the public contact page.</p></div></div>
<div class="panel">
  <form method="get" class="table-toolbar"><label for="inquiry-filter">Filter messages</label>
    <select id="inquiry-filter" name="status" class="form-control" style="max-width:220px">
      <?php foreach(['unread','read','replied','all'] as $state): ?><option value="<?= e($state) ?>" <?= $state===$filter?'selected':'' ?>><?= e(ucfirst($state)) ?></option><?php endforeach; ?>
    </select><button class="btn btn-primary" type="submit">Filter</button></form>
  <?php if(!$rows): ?><p class="text-muted" style="padding:24px">No matching inquiries.</p><?php endif; ?>
  <?php foreach($rows as $row): ?>
  <article style="padding:18px;border-bottom:1px solid var(--border)">
    <div class="panel-header"><h3><?= e($row['subject']) ?></h3><?= renderStatus($row['status']) ?></div>
    <p class="text-muted"><?= e($row['name']) ?> · <?= e($row['email']) ?> · <?= e(formatDateTime($row['created_at'])) ?></p>
    <p style="white-space:pre-wrap;overflow-wrap:anywhere;margin:14px 0"><?= e($row['message']) ?></p>
    <form method="post" style="display:flex;gap:8px;flex-wrap:wrap"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
      <?php if($row['status']==='unread'): ?><button name="status" value="read" class="btn btn-secondary btn-sm">Mark read</button><?php endif; ?>
      <?php if($row['status']!=='replied'): ?><button name="status" value="replied" class="btn btn-primary btn-sm">Mark replied externally</button><?php endif; ?>
      <a href="mailto:<?= e(rawurlencode($row['email'])) ?>" class="btn btn-secondary btn-sm">Open email</a>
    </form>
  </article>
  <?php endforeach; ?>
  <?= renderPagination($page,$pages,$_GET) ?>
</div>
<?php require dirname(__DIR__).'/layouts/admin_layout_bottom.php'; ?>
