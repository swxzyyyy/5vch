<?php
// ============================================================
//  5vch API 路由入口
//  所有请求通过 ?route=xxx 路由
// ============================================================

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'db.php';
require_once 'users.php';
require_once 'posts.php';
require_once 'follows.php';
require_once 'likes.php';

$route = isset($_GET['route']) ? $_GET['route'] : '';
$method = $_SERVER['REQUEST_METHOD'];

// 路由分发
switch ($route) {
    // ===== 用户 =====
    case 'register':
        UserAPI::register();
        break;
    case 'login':
        UserAPI::login();
        break;
    case 'users':
        if ($method === 'GET') {
            UserAPI::getAll();
        } else {
            Database::jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        break;
    case 'user':
        UserAPI::getByUsername();
        break;
    case 'user_update':
        UserAPI::update();
        break;
    case 'user_delete':
        UserAPI::delete();
        break;
    case 'upload_avatar':
        require_once 'upload_avatar.php';
        break;

    // ===== 帖子 =====
    case 'posts_board':
        // 支持 boardId 或 categoryId
        PostAPI::getByBoard();
        break;
    case 'posts_all':
        PostAPI::getAll();
        break;
    case 'post_get':
        PostAPI::getById();
        break;
    case 'post_create':
        PostAPI::create();
        break;
    case 'post_update':
        PostAPI::update();
        break;
    case 'post_delete':
        PostAPI::delete();
        break;
    case 'post_view':
        PostAPI::incrementViews();
        break;
    case 'post_like':
        LikeAPI::togglePostLike();
        break;
    case 'post_reply':
        PostAPI::addReply();
        break;
    case 'reply_like':
        LikeAPI::toggleReplyLike();
        break;

    case 'like_check':
        LikeAPI::checkLikeStatus();
        break;
    // ===== 关注 =====
    case 'follow':
        FollowAPI::follow();
        break;
    case 'unfollow':
        FollowAPI::unfollow();
        break;
    case 'follow_check':
        FollowAPI::isFollowing();
        break;
    case 'following':
        FollowAPI::getFollowing();
        break;
    case 'followers':
        FollowAPI::getFollowers();
        break;
    case 'follows_all':
        FollowAPI::getAll();
        break;

    // ===== 分类 =====
    case 'categories':
        $db = Database::read();
        Database::jsonResponse($db['categories']);
        break;
    
    case 'boards_all':
        $boards = Database::getAllBoards();
        Database::jsonResponse($boards);
        break;
    
    case 'board_config':
        $boardId = $_GET['boardId'] ?? '';
        if (!$boardId) {
            Database::jsonResponse(['success' => false, 'message' => '请提供子版块ID']);
        }
        $board = Database::getBoardConfig($boardId);
        if ($board) {
            Database::jsonResponse($board);
        } else {
            Database::jsonResponse(['success' => false, 'message' => '子版块不存在'], 404);
        }
        break;

    // ===== 旧版兼容 =====
    case 'boards':
        $db = Database::read();
        // 返回分类列表（兼容旧版）
        $categories = [];
        foreach ($db['categories'] as $catId => $cat) {
            $categories[] = [
                'id' => $catId,
                'name' => $cat['name'],
                'icon' => $cat['icon']
            ];
        }
        Database::jsonResponse($categories);
        break;

    default:
        Database::jsonResponse(['success' => false, 'message' => 'Route not found'], 404);
}