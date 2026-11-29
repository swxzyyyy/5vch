<?php
// ============================================================
//  关注 API
// ============================================================

require_once 'db.php';

class FollowAPI {
    // 关注用户
    public static function follow() {
        $data = Database::getRequestData();
        $follower = $data['follower'] ?? '';
        $following = $data['following'] ?? '';

        if (!$follower || !$following) {
            Database::jsonResponse(['success' => false, 'message' => '请提供完整信息']);
        }

        if ($follower === $following) {
            Database::jsonResponse(['success' => false, 'message' => '不能关注自己']);
        }

        $db = Database::read();
        $followerUser = null;
        $followingUser = null;

        foreach ($db['users'] as &$user) {
            if ($user['username'] === $follower) $followerUser = &$user;
            if ($user['username'] === $following) $followingUser = &$user;
        }

        if (!$followerUser || !$followingUser) {
            Database::jsonResponse(['success' => false, 'message' => '用户不存在']);
        }

        if (!isset($followerUser['following'])) $followerUser['following'] = [];
        if (in_array($following, $followerUser['following'])) {
            Database::jsonResponse(['success' => false, 'message' => '已关注该用户']);
        }

        $followerUser['following'][] = $following;
        if (!isset($followingUser['followers'])) $followingUser['followers'] = [];
        $followingUser['followers'][] = $follower;

        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '关注成功']);
    }

    // 取消关注
    public static function unfollow() {
        $data = Database::getRequestData();
        $follower = $data['follower'] ?? '';
        $following = $data['following'] ?? '';

        if (!$follower || !$following) {
            Database::jsonResponse(['success' => false, 'message' => '请提供完整信息']);
        }

        $db = Database::read();
        $followerUser = null;
        $followingUser = null;

        foreach ($db['users'] as &$user) {
            if ($user['username'] === $follower) $followerUser = &$user;
            if ($user['username'] === $following) $followingUser = &$user;
        }

        if (!$followerUser || !$followingUser) {
            Database::jsonResponse(['success' => false, 'message' => '用户不存在']);
        }

        if (!isset($followerUser['following'])) {
            Database::jsonResponse(['success' => false, 'message' => '未关注该用户']);
        }

        $idx = array_search($following, $followerUser['following']);
        if ($idx === false) {
            Database::jsonResponse(['success' => false, 'message' => '未关注该用户']);
        }

        unset($followerUser['following'][$idx]);
        $followerUser['following'] = array_values($followerUser['following']);

        if (isset($followingUser['followers'])) {
            $idx2 = array_search($follower, $followingUser['followers']);
            if ($idx2 !== false) {
                unset($followingUser['followers'][$idx2]);
                $followingUser['followers'] = array_values($followingUser['followers']);
            }
        }

        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '取消关注成功']);
    }

    // 检查是否已关注
    public static function isFollowing() {
        $follower = $_GET['follower'] ?? '';
        $following = $_GET['following'] ?? '';

        if (!$follower || !$following) {
            Database::jsonResponse(['success' => false, 'message' => '请提供完整信息']);
        }

        $db = Database::read();
        foreach ($db['users'] as $user) {
            if ($user['username'] === $follower) {
                $isFollowing = isset($user['following']) && in_array($following, $user['following']);
                Database::jsonResponse(['isFollowing' => $isFollowing]);
                return;
            }
        }
        Database::jsonResponse(['isFollowing' => false]);
    }

    // 获取关注列表
    public static function getFollowing() {
        $username = $_GET['username'] ?? '';
        if (!$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供用户名']);
        }

        $db = Database::read();
        foreach ($db['users'] as $user) {
            if ($user['username'] === $username) {
                Database::jsonResponse($user['following'] ?? []);
                return;
            }
        }
        Database::jsonResponse([]);
    }

    // 获取粉丝列表
    public static function getFollowers() {
        $username = $_GET['username'] ?? '';
        if (!$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供用户名']);
        }

        $db = Database::read();
        foreach ($db['users'] as $user) {
            if ($user['username'] === $username) {
                Database::jsonResponse($user['followers'] ?? []);
                return;
            }
        }
        Database::jsonResponse([]);
    }

    // 获取所有关注关系
    public static function getAll() {
        $db = Database::read();
        $follows = [];
        foreach ($db['users'] as $user) {
            foreach ($user['following'] ?? [] as $following) {
                $follows[] = [
                    'id' => $user['username'] . '_' . $following,
                    'follower' => $user['username'],
                    'following' => $following,
                    'createTime' => time() * 1000
                ];
            }
        }
        Database::jsonResponse($follows);
    }
}