<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require_once 'db.php';

// 新路径：统一放入data文件夹
$uploadRoot = __DIR__ . '/data';
$avatarDir = $uploadRoot . '/avatar_uploads';
$allowMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$maxSize = 5 * 1024 * 1024;

// 自动创建data和头像文件夹
if (!file_exists($uploadRoot)) mkdir($uploadRoot, 0755, true);
if (!file_exists($avatarDir)) mkdir($avatarDir, 0755, true);

if (!isset($_FILES['avatar'])) {
    Database::jsonResponse(['success' => false, 'msg' => '未上传图片']);
}
$file = $_FILES['avatar'];
if ($file['error'] !== 0) {
    Database::jsonResponse(['success' => false, 'msg' => '文件上传失败']);
}
if ($file['size'] > $maxSize) {
    Database::jsonResponse(['success' => false, 'msg' => '图片最大5MB']);
}
$mime = mime_content_type($file['tmp_name']);
if (!in_array($mime, $allowMime)) {
    Database::jsonResponse(['success' => false, 'msg' => '仅支持jpg/png/gif/webp']);
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid() . '.' . $ext;
$savePath = $avatarDir . '/' . $filename;
// 访问URL同步修改
$webUrl = 'http://localhost/5vch/api/data/avatar_uploads/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $savePath)) {
    Database::jsonResponse(['success' => false, 'msg' => '目录权限不足，无法保存图片']);
}

Database::jsonResponse([
    'success' => true,
    'url' => $webUrl
]);
