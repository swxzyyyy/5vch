<?php
// ============================================================
//  点赞系统 - 独立模块
//  彻底从 posts.php 中抽离，独立维护
//  支持：帖子点赞、回复点赞、点赞状态查询
// ============================================================

require_once 'db.php';

class LikeAPI
{
    // ============================================================
    //  帖子点赞 / 取消点赞
    //  POST ?route=post_like&postId=xxx
    //  Body: { "username": "xxx" }
    // ============================================================
    public static function togglePostLike()
    {
        // 1. 读取参数
        $postId = $_GET['postId'] ?? '';
        $data = Database::getRequestData();
        $username = $data['username'] ?? '';

        // 2. 参数校验
        if (!$postId) {
            self::error('缺少帖子ID (postId)', 400);
        }
        if (!$username) {
            self::error('缺少用户名 (username)', 400);
        }

        // 3. 获取排他锁 + 读取数据
        $lock = self::acquireLock();
        $db = Database::read();

        // 4. 查找帖子
        $postIdx = null;
        foreach ($db['posts'] as $idx => $post) {
            if (($post['id'] ?? '') === $postId) {
                $postIdx = $idx;
                break;
            }
        }

        if ($postIdx === null) {
            self::releaseLock($lock);
            self::error('帖子不存在: ' . $postId, 404);
        }

        // 5. 确保字段存在
        if (!isset($db['posts'][$postIdx]['likedUsers'])) {
            $db['posts'][$postIdx]['likedUsers'] = [];
        }
        if (!isset($db['posts'][$postIdx]['likes'])) {
            $db['posts'][$postIdx]['likes'] = 0;
        }

        // 6. 切换点赞状态
        $likedUsers = &$db['posts'][$postIdx]['likedUsers'];
        $userPos = array_search($username, $likedUsers);

        if ($userPos !== false) {
            // 取消点赞
            unset($likedUsers[$userPos]);
            $likedUsers = array_values($likedUsers);
            $db['posts'][$postIdx]['likes'] = max(0, (int)$db['posts'][$postIdx]['likes'] - 1);
            $liked = false;
        } else {
            // 点赞
            $likedUsers[] = $username;
            $db['posts'][$postIdx]['likes'] = (int)$db['posts'][$postIdx]['likes'] + 1;
            $liked = true;
        }

        $likes = (int)$db['posts'][$postIdx]['likes'];

        // 7. 写入 + 释放锁
        Database::write($db);
        self::releaseLock($lock);

        // 8. 返回
        Database::jsonResponse([
            'success' => true,
            'liked' => $liked,
            'likes' => $likes,
            'postId' => $postId,
            'username' => $username
        ]);
    }

    // ============================================================
    //  回复点赞 / 取消点赞
    //  POST ?route=reply_like&postId=xxx
    //  Body: { "replyId": "xxx", "username": "xxx" }
    // ============================================================
    public static function toggleReplyLike()
    {
        // 1. 读取参数
        $postId = $_GET['postId'] ?? '';
        $data = Database::getRequestData();
        $replyId = $data['replyId'] ?? '';
        $username = $data['username'] ?? '';

        // 2. 参数校验
        if (!$postId) {
            self::error('缺少帖子ID (postId)', 400);
        }
        if (!$replyId) {
            self::error('缺少回复ID (replyId)', 400);
        }
        if (!$username) {
            self::error('缺少用户名 (username)', 400);
        }

        // 3. 获取排他锁 + 读取数据
        $lock = self::acquireLock();
        $db = Database::read();

        // 4. 查找帖子
        $postIdx = null;
        foreach ($db['posts'] as $idx => $post) {
            if (($post['id'] ?? '') === $postId) {
                $postIdx = $idx;
                break;
            }
        }

        if ($postIdx === null) {
            self::releaseLock($lock);
            self::error('帖子不存在: ' . $postId, 404);
        }

        // 5. 确保 replyList 存在
        if (!isset($db['posts'][$postIdx]['replyList'])) {
            $db['posts'][$postIdx]['replyList'] = [];
        }

        // 6. 递归查找并切换回复点赞
        $result = self::toggleReplyRecursive(
            $db['posts'][$postIdx]['replyList'],
            $replyId,
            $username
        );

        if ($result === null) {
            self::releaseLock($lock);
            self::error('回复不存在: ' . $replyId, 404);
        }

        // 7. 写入 + 释放锁
        Database::write($db);
        self::releaseLock($lock);

        // 8. 返回
        Database::jsonResponse([
            'success' => true,
            'liked' => $result['liked'],
            'likes' => $result['likes'],
            'replyId' => $replyId,
            'postId' => $postId,
            'username' => $username
        ]);
    }

    // ============================================================
    //  查询点赞状态（新增接口）
    //  GET ?route=like_check&type=post|reply&targetId=xxx&username=xxx&postId=xxx
    // ============================================================
    public static function checkLikeStatus()
    {
        $type = $_GET['type'] ?? 'post';
        $targetId = $_GET['targetId'] ?? '';
        $username = $_GET['username'] ?? '';
        $postId = $_GET['postId'] ?? '';

        if (!$targetId || !$username) {
            self::error('缺少参数 targetId 或 username', 400);
        }

        $db = Database::read();
        $isLiked = false;
        $likeCount = 0;

        if ($type === 'post') {
            foreach ($db['posts'] as $post) {
                if (($post['id'] ?? '') === $targetId) {
                    $likedUsers = $post['likedUsers'] ?? [];
                    $isLiked = in_array($username, $likedUsers);
                    $likeCount = (int)($post['likes'] ?? 0);
                    break;
                }
            }
        } elseif ($type === 'reply') {
            if (!$postId) {
                self::error('查询回复点赞需要 postId 参数', 400);
            }
            foreach ($db['posts'] as $post) {
                if (($post['id'] ?? '') === $postId) {
                    $reply = self::findReplyRecursive($post['replyList'] ?? [], $targetId);
                    if ($reply) {
                        $likedUsers = $reply['likedUsers'] ?? [];
                        $isLiked = in_array($username, $likedUsers);
                        $likeCount = (int)($reply['likes'] ?? 0);
                    }
                    break;
                }
            }
        } else {
            self::error('无效的 type 参数，只能是 post 或 reply', 400);
        }

        Database::jsonResponse([
            'success' => true,
            'isLiked' => $isLiked,
            'likes' => $likeCount,
            'type' => $type,
            'targetId' => $targetId,
            'username' => $username
        ]);
    }

    // ============================================================
    //  私有辅助方法
    // ============================================================

    /**
     * 递归查找回复（只读）
     */
    private static function findReplyRecursive($replyList, $replyId)
    {
        if (!is_array($replyList)) return null;
        foreach ($replyList as $reply) {
            if (($reply['id'] ?? '') === $replyId) {
                return $reply;
            }
            if (!empty($reply['replies'])) {
                $found = self::findReplyRecursive($reply['replies'], $replyId);
                if ($found) return $found;
            }
        }
        return null;
    }

    /**
     * 递归查找并切换回复点赞（引用传递，直接修改）
     */
    private static function toggleReplyRecursive(&$replyList, $replyId, $username)
    {
        if (!is_array($replyList)) return null;

        foreach ($replyList as &$reply) {
            if (($reply['id'] ?? '') === $replyId) {
                // 确保字段存在
                if (!isset($reply['likedUsers'])) $reply['likedUsers'] = [];
                if (!isset($reply['likes'])) $reply['likes'] = 0;

                $idx = array_search($username, $reply['likedUsers']);
                if ($idx !== false) {
                    unset($reply['likedUsers'][$idx]);
                    $reply['likedUsers'] = array_values($reply['likedUsers']);
                    $reply['likes'] = max(0, (int)$reply['likes'] - 1);
                    return ['liked' => false, 'likes' => (int)$reply['likes']];
                } else {
                    $reply['likedUsers'][] = $username;
                    $reply['likes'] = (int)$reply['likes'] + 1;
                    return ['liked' => true, 'likes' => (int)$reply['likes']];
                }
            }

            if (!empty($reply['replies'])) {
                $result = self::toggleReplyRecursive($reply['replies'], $replyId, $username);
                if ($result !== null) return $result;
            }
        }
        return null;
    }

    // ============================================================
    //  文件锁机制（并发安全）
    // ============================================================

    /**
     * 获取排他文件锁
     * 返回锁文件句柄，用于后续释放
     */
    private static function acquireLock()
    {
        $lockDir = __DIR__ . '/data';
        if (!is_dir($lockDir)) {
            mkdir($lockDir, 0755, true);
        }
        $lockFile = $lockDir . '/likes.lock';
        $handle = fopen($lockFile, 'w');
        if ($handle) {
            // LOCK_EX = 排他锁，阻塞等待
            flock($handle, LOCK_EX);
            return $handle;
        }
        return null;
    }

    /**
     * 释放文件锁
     */
    private static function releaseLock($handle)
    {
        if ($handle) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    // ============================================================
    //  统一错误响应
    // ============================================================

    /**
     * 统一错误响应
     */
    private static function error($message, $statusCode = 400)
    {
        Database::jsonResponse([
            'success' => false,
            'error' => true,
            'message' => $message,
            'statusCode' => $statusCode
        ], $statusCode);
    }
}
