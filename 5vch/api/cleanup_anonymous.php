<?php
// ============================================================
//  清理匿名用户（建议通过定时任务运行）
// ============================================================

require_once 'db.php';

function cleanupAnonymousUsers($maxAge = 86400) { // 默认24小时
    $db = Database::read();
    $now = time();
    $cleaned = 0;
    
    foreach ($db['users'] as $key => $user) {
        // 检查是否为匿名用户
        if (strpos($user['username'], '匿名用户_') === 0) {
            $regTime = strtotime($user['regDate']);
            // 如果注册时间超过 maxAge，删除
            if ($now - $regTime > $maxAge) {
                unset($db['users'][$key]);
                $cleaned++;
            }
        }
    }
    
    if ($cleaned > 0) {
        $db['users'] = array_values($db['users']);
        Database::write($db);
        echo "✅ 清理了 {$cleaned} 个匿名用户\n";
    } else {
        echo "✅ 没有需要清理的匿名用户\n";
    }
}

// 如果通过命令行运行
if (php_sapi_name() === 'cli') {
    $maxAge = isset($argv[1]) ? intval($argv[1]) : 86400;
    cleanupAnonymousUsers($maxAge);
} else {
    // 通过浏览器访问时，需要密码验证
    $token = $_GET['token'] ?? '';
    if ($token === 'your_secret_token_here') {
        $maxAge = isset($_GET['maxAge']) ? intval($_GET['maxAge']) : 86400;
        cleanupAnonymousUsers($maxAge);
        echo "清理完成";
    } else {
        echo "权限不足";
    }
}