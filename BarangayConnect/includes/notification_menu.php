<?php
require_once __DIR__.'/csrf.php';
$bcUid=(int)($_SESSION['user_id']??0);$bcNotices=[];$bcUnread=0;
try {
 $bcSt=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');$bcSt->execute([$bcUid]);$bcUnread=(int)$bcSt->fetchColumn();
 $bcSt=db()->prepare('SELECT title,message,created_at,is_read FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 15');$bcSt->execute([$bcUid]);$bcNotices=$bcSt->fetchAll();
} catch(Throwable $ex){error_log('Notification menu: '.$ex->getMessage());}
$bcRoot=$root??$basePath??'';
?>
<details class="bc-notifications"><summary aria-label="Notifications">🔔 Notifications (<?= $bcUnread ?>)</summary><div class="bc-notifications-panel">
<?php if(!$bcNotices): ?><p>No notifications yet.</p><?php endif; ?>
<?php foreach($bcNotices as $bcN): ?><article><strong><?=!$bcN['is_read']?'● ':''?><?=e($bcN['title'])?></strong><p><?=e($bcN['message'])?></p><small><?=e($bcN['created_at'])?></small><?php if(($_SESSION['role']??'')==='citizen' && preg_match('/(?:BL|CL)-\d{4}-\d+/', $bcN['message'],$ref)):?><p><a href="<?=e($bcRoot)?>citizen/my-requests.php?type=all#request-<?=e($ref[0])?>">View request</a></p><?php elseif(($_SESSION['role']??'')==='administrator' && preg_match('/BL-\d{4}-\d+/', $bcN['message'],$ref)):?><p><a href="<?=e($bcRoot)?>blotter/requests.php#request-<?=e($ref[0])?>">Review request</a></p><?php elseif(($_SESSION['role']??'')==='administrator' && preg_match('/CL-\d{4}-\d+/', $bcN['message'],$ref)):?><p><a href="<?=e($bcRoot)?>clearance/index.php">Review document requests</a></p><?php endif;?></article><?php endforeach; ?>
<?php if($bcUnread): ?><form method="post" action="<?=e($bcRoot)?>notifications-read.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="portal" value="<?=e($_SESSION['role'])?>"><button type="submit">Mark all as read</button></form><?php endif; ?></div></details>
