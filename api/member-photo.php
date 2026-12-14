<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
$id=(int)($_GET['id']??0);
$user=currentUser();
if(!$user || $id<=0) {http_response_code(404);exit;}
if(!isAdmin()) {
    $member=currentMember();
    if(!$member || (int)$member['id']!==$id || $member['membership_status']!=='active' || (!empty($member['expiry_date'])&&$member['expiry_date']<date('Y-m-d'))) {http_response_code(404);exit;}
}
$stmt=getDB()->prepare('SELECT photo_path FROM members WHERE id=?');
$stmt->execute([$id]);$relative=(string)$stmt->fetchColumn();
if(!preg_match('~^uploads/avatars/[a-f0-9]{32}\\.(?:jpg|png|webp)$~D',$relative)){http_response_code(404);exit;}
$path=BOOKNEST_ROOT.'/'.$relative;
if(!is_file($path)){http_response_code(404);exit;}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
header('Content-Type: '.$mime);
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);
