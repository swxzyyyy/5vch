<?php
// ============================================================
//  帖子 API（支持两级分类 + 嵌套回复）
// ============================================================

require_once 'db.php';

class PostAPI
{
    // 获取板块帖子（支持子版块或分类聚合）
    public static function getByBoard()
    {
        $boardId = $_GET['boardId'] ?? '';
        $categoryId = $_GET['categoryId'] ?? '';

        $db = Database::read();
        $posts = [];

        if ($boardId) {
            $posts = array_filter($db['posts'], function ($post) use ($boardId) {
                return $post['boardId'] === $boardId;
            });
        } elseif ($categoryId) {
            $category = $db['categories'][$categoryId] ?? null;
            if ($category) {
                $boardIds = array_column($category['boards'], 'id');
                $posts = array_filter($db['posts'], function ($post) use ($boardIds) {
                    return in_array($post['boardId'], $boardIds);
                });
            }
        } else {
            $posts = [];
        }

        Database::jsonResponse(array_values($posts));
    }

    // 获取所有帖子
    public static function getAll()
    {
        $db = Database::read();
        Database::jsonResponse($db['posts']);
    }

    // 获取单个帖子
    public static function getById()
    {
        $postId = $_GET['postId'] ?? '';
        if (!$postId) {
            Database::jsonResponse(['success' => false, 'message' => '请提供帖子ID']);
        }

        $db = Database::read();
        foreach ($db['posts'] as $post) {
            if ($post['id'] === $postId) {
                if (isset($post['replyList'])) {
                    $post['replyList'] = self::ensureReplyStructure($post['replyList']);
                }
                Database::jsonResponse($post);
            }
        }
        Database::jsonResponse(['success' => false, 'message' => '帖子不存在'], 404);
    }

    // 确保回复数据结构完整
    private static function ensureReplyStructure($replyList)
    {
        foreach ($replyList as &$reply) {
            if (!isset($reply['id'])) {
                $reply['id'] = Database::generateId();
            }
            if (!isset($reply['likes'])) {
                $reply['likes'] = 0;
            }
            if (!isset($reply['likedUsers'])) {
                $reply['likedUsers'] = [];
            }
            if (!isset($reply['replies'])) {
                $reply['replies'] = [];
            }
            if (!empty($reply['replies'])) {
                $reply['replies'] = self::ensureReplyStructure($reply['replies']);
            }
        }
        return $replyList;
    }

    // 创建帖子
    public static function create()
    {
        $data = Database::getRequestData();
        $boardId = $data['boardId'] ?? '';
        $title = $data['title'] ?? '';
        $content = $data['content'] ?? '';

        if (!$boardId || !$title || !$content) {
            Database::jsonResponse(['success' => false, 'message' => '请填写完整信息']);
        }

        $boardConfig = Database::getBoardConfig($boardId);
        if (!$boardConfig) {
            Database::jsonResponse(['success' => false, 'message' => '无效的子版块']);
        }

        $db = Database::read();
        $newPost = [
            'id' => Database::generateId(),
            'boardId' => $boardId,
            'categoryId' => $boardConfig['categoryId'],
            'title' => $title,
            'content' => $content,
            'author' => $data['author'] ?? '匿名用户',
            'anonymous' => $data['anonymous'] ?? false,
            'timestamp' => time() * 1000,
            'replies' => 0,
            'views' => 0,
            'likes' => 0,
            'likedUsers' => [],
            'attachments' => $data['attachments'] ?? [],
            'replyList' => []
        ];

        $db['posts'][] = $newPost;
        Database::write($db);

        Database::jsonResponse(['success' => true, 'message' => '帖子发布成功', 'post' => $newPost]);
    }

    // 更新帖子
    public static function update()
    {
        $postId = $_GET['postId'] ?? '';
        $data = Database::getRequestData();

        if (!$postId) {
            Database::jsonResponse(['success' => false, 'message' => '请提供帖子ID']);
        }

        $db = Database::read();
        $found = false;

        foreach ($db['posts'] as &$post) {
            if ($post['id'] === $postId) {
                foreach ($data as $key => $value) {
                    if ($key !== 'id' && $key !== 'boardId' && $key !== 'categoryId' && $key !== 'timestamp') {
                        $post[$key] = $value;
                    }
                }
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '帖子不存在'], 404);
        }

        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '帖子已更新']);
    }

    // 删除帖子
    public static function delete()
    {
        $postId = $_GET['postId'] ?? '';
        if (!$postId) {
            Database::jsonResponse(['success' => false, 'message' => '请提供帖子ID']);
        }

        $db = Database::read();
        $found = false;

        foreach ($db['posts'] as $key => $post) {
            if ($post['id'] === $postId) {
                unset($db['posts'][$key]);
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '帖子不存在'], 404);
        }

        $db['posts'] = array_values($db['posts']);
        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '帖子已删除']);
    }

    // 增加浏览量
    public static function incrementViews()
    {
        $postId = $_GET['postId'] ?? '';
        if (!$postId) {
            Database::jsonResponse(['success' => false, 'message' => '请提供帖子ID']);
        }

        $db = Database::read();
        $found = false;

        foreach ($db['posts'] as &$post) {
            if ($post['id'] === $postId) {
                $post['views'] = ($post['views'] ?? 0) + 1;
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '帖子不存在'], 404);
        }

        Database::write($db);
        Database::jsonResponse(['success' => true]);
    }

    // 点赞/取消点赞帖子
    public static function toggleLike()
    {
        $postId = $_GET['postId'] ?? '';
        $data = Database::getRequestData();
        $username = $data['username'] ?? '';

        if (!$postId || !$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供完整信息']);
        }

        $db = Database::read();
        $found = false;
        $liked = false;
        $likes = 0;

        foreach ($db['posts'] as &$post) {
            if ($post['id'] === $postId) {
                if (!isset($post['likedUsers'])) $post['likedUsers'] = [];
                $idx = array_search($username, $post['likedUsers']);

                if ($idx !== false) {
                    unset($post['likedUsers'][$idx]);
                    $post['likedUsers'] = array_values($post['likedUsers']);
                    $post['likes'] = max(0, ($post['likes'] ?? 0) - 1);
                    $liked = false;
                } else {
                    $post['likedUsers'][] = $username;
                    $post['likes'] = ($post['likes'] ?? 0) + 1;
                    $liked = true;
                }
                $likes = $post['likes'];
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '帖子不存在'], 404);
        }

        Database::write($db);
        Database::jsonResponse(['success' => true, 'liked' => $liked, 'likes' => $likes]);
    }

    // ============================================================
    //  回复点赞/取消点赞
    // ============================================================

    public static function toggleReplyLike()
    {
        $postId = $_GET['postId'] ?? '';
        $data = Database::getRequestData();
        $replyId = $data['replyId'] ?? '';
        $username = $data['username'] ?? '';

        if (!$postId || !$replyId || !$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供完整信息']);
        }

        $db = Database::read();
        $found = false;
        $liked = false;
        $likes = 0;

        foreach ($db['posts'] as &$post) {
            if ($post['id'] === $postId) {
                $result = self::findAndToggleReplyLike($post['replyList'], $replyId, $username);
                if ($result !== null) {
                    $found = true;
                    $liked = $result['liked'];
                    $likes = $result['likes'];
                    break;
                }
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '回复不存在'], 404);
        }

        Database::write($db);
        Database::jsonResponse(['success' => true, 'liked' => $liked, 'likes' => $likes]);
    }

    // 递归查找并切换回复点赞
    private static function findAndToggleReplyLike(&$replyList, $replyId, $username)
    {
        foreach ($replyList as &$reply) {
            if ($reply['id'] === $replyId) {
                // 确保字段存在
                if (!isset($reply['likedUsers'])) $reply['likedUsers'] = [];
                if (!isset($reply['likes'])) $reply['likes'] = 0;

                $idx = array_search($username, $reply['likedUsers']);
                if ($idx !== false) {
                    unset($reply['likedUsers'][$idx]);
                    $reply['likedUsers'] = array_values($reply['likedUsers']);
                    $reply['likes'] = max(0, $reply['likes'] - 1);
                    return ['liked' => false, 'likes' => $reply['likes']];
                } else {
                    $reply['likedUsers'][] = $username;
                    $reply['likes'] += 1;
                    return ['liked' => true, 'likes' => $reply['likes']];
                }
            }
            if (!empty($reply['replies'])) {
                $result = self::findAndToggleReplyLike($reply['replies'], $replyId, $username);
                if ($result !== null) return $result;
            }
        }
        return null;
    }

    // 添加回复（支持嵌套）
    public static function addReply()
    {
        $postId = $_GET['postId'] ?? '';
        $data = Database::getRequestData();
        $content = $data['content'] ?? '';
        $parentId = $data['parentId'] ?? null;

        if (!$postId || !$content) {
            Database::jsonResponse(['success' => false, 'message' => '请填写完整信息']);
        }

        $db = Database::read();
        $found = false;
        $replyId = Database::generateId();

        foreach ($db['posts'] as &$post) {
            if ($post['id'] === $postId) {
                if (!isset($post['replyList'])) $post['replyList'] = [];

                $newReply = [
                    'id' => $replyId,
                    'author' => $data['author'] ?? '匿名用户',
                    'anonymous' => $data['anonymous'] ?? false,
                    'content' => $content,
                    'timestamp' => time() * 1000,
                    'parentId' => $parentId,
                    'likes' => 0,           // ← 新增
                    'likedUsers' => [],     // ← 新增
                    'replies' => []
                ];

                if ($parentId) {
                    $parentFound = self::findAndAddReply($post['replyList'], $parentId, $newReply);
                    if (!$parentFound) {
                        $post['replyList'][] = $newReply;
                    }
                } else {
                    $post['replyList'][] = $newReply;
                }

                $post['replies'] = ($post['replies'] ?? 0) + 1;
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '帖子不存在'], 404);
        }

        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '回复成功', 'replyId' => $replyId]);
    }

    // 递归查找并添加回复
    private static function findAndAddReply(&$replyList, $parentId, $newReply)
    {
        foreach ($replyList as &$reply) {
            if ($reply['id'] === $parentId) {
                if (!isset($reply['replies'])) $reply['replies'] = [];
                $reply['replies'][] = $newReply;
                return true;
            }
            if (!empty($reply['replies'])) {
                if (self::findAndAddReply($reply['replies'], $parentId, $newReply)) {
                    return true;
                }
            }
        }
        return false;
    }
}