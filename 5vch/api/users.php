<?php
// ============================================================
//  用户 API
// ============================================================

require_once 'db.php';

class UserAPI
{
    // 注册
    public static function register()
    {
        $data = Database::getRequestData();
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
        $email = $data['email'] ?? '';

        if (!$username || !$password || !$email) {
            Database::jsonResponse(['success' => false, 'message' => '请填写完整信息']);
        }

        $db = Database::read();

        // 检查用户名
        foreach ($db['users'] as $user) {
            if ($user['username'] === $username) {
                Database::jsonResponse(['success' => false, 'message' => '用户名已存在']);
            }
            if ($user['email'] === $email) {
                Database::jsonResponse(['success' => false, 'message' => '邮箱已被注册']);
            }
        }

        $newUser = [
            'username' => $username,
            'password' => $password,
            'email' => $email,
            'regDate' => date('c'),
            'avatar' => '👤', // 默认头像使用 emoji
            'following' => [],
            'followers' => [],
            'profileSettings' => [
                'showTopics' => true,
                'showReplies' => true,
                'showLikes' => true,
                'showFollowStats' => true
            ]
        ];

        $db['users'][] = $newUser;
        Database::write($db);

        Database::jsonResponse(['success' => true, 'message' => '注册成功', 'user' => $newUser]);
    }

    // 登录
    public static function login()
    {
        $data = Database::getRequestData();
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (!$username || !$password) {
            Database::jsonResponse(['success' => false, 'message' => '请填写用户名和密码']);
        }

        $db = Database::read();

        foreach ($db['users'] as $user) {
            if ($user['username'] === $username && $user['password'] === $password) {
                // 移除密码再返回
                $safeUser = $user;
                unset($safeUser['password']);
                Database::jsonResponse(['success' => true, 'message' => '登录成功', 'user' => $safeUser]);
            }
        }

        Database::jsonResponse(['success' => false, 'message' => '用户名或密码错误']);
    }

    // 获取所有用户
    public static function getAll()
    {
        $db = Database::read();
        $users = array_map(function ($user) {
            unset($user['password']);
            return $user;
        }, $db['users']);
        Database::jsonResponse($users);
    }

    // 获取单个用户
    public static function getByUsername()
    {
        $username = $_GET['username'] ?? '';
        if (!$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供用户名']);
        }

        $db = Database::read();
        foreach ($db['users'] as $user) {
            if ($user['username'] === $username) {
                unset($user['password']);
                Database::jsonResponse($user);
            }
        }
        Database::jsonResponse(['success' => false, 'message' => '用户不存在'], 404);
    }

    // 更新用户
    public static function update()
    {
        $username = $_GET['username'] ?? '';
        $data = Database::getRequestData();

        if (!$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供用户名']);
        }

        $db = Database::read();
        $found = false;

        foreach ($db['users'] as &$user) {
            if ($user['username'] === $username) {
                foreach ($data as $key => $value) {
                    if ($key !== 'username' && $key !== 'regDate') {
                        $user[$key] = $value;
                    }
                }
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '用户不存在'], 404);
        }

        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '用户已更新']);
    }

    // 删除用户
    public static function delete()
    {
        $username = $_GET['username'] ?? '';
        if (!$username) {
            Database::jsonResponse(['success' => false, 'message' => '请提供用户名']);
        }

        $db = Database::read();
        $found = false;

        foreach ($db['users'] as $key => $user) {
            if ($user['username'] === $username) {
                unset($db['users'][$key]);
                $found = true;
                break;
            }
        }

        if (!$found) {
            Database::jsonResponse(['success' => false, 'message' => '用户不存在'], 404);
        }

        $db['users'] = array_values($db['users']);
        Database::write($db);
        Database::jsonResponse(['success' => true, 'message' => '用户已删除']);
    }
}
