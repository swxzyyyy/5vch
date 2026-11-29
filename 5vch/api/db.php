<?php
// ============================================================
//  数据库工具 - 读写 database.json
// ============================================================
class Database
{
    private static $dbPath = __DIR__ . '/data/database.json';
    private static $defaultDB = [
        'users' => [],
        'posts' => [],
        // ===== 两级分类 =====
        'categories' => [
            'animation' => [
                'id' => 'animation',
                'name' => 'animation',
                'icon' => '📺',
                'title' => '动画 分区',
                'description' => '关于日本动画、美国动画、漫画的讨论。',
                'rules' => '版规：禁止引战、禁止剧透不预警、禁止无意义刷屏。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'jpn_anime', 'name' => 'JPN Anime', 'icon' => '🇯🇵', 'desc' => '日本新番、老动画、OVA剧场讨论，剧透必须加预警'],
                    ['id' => 'usa_anime', 'name' => 'USA Anime', 'icon' => '🇺🇸', 'desc' => '欧美动画、迪士尼、DC/漫威动画剧集'],
                    ['id' => 'manga', 'name' => 'Manga', 'icon' => '📖', 'desc' => '日系漫画单行本、分镜、剧情解析讨论'],
                    ['id' => 'comics', 'name' => 'Comics', 'icon' => '💬', 'desc' => '美漫、独立短篇漫画、图像小说交流']
                ]
            ],
            'videogames' => [
                'id' => 'videogames',
                'name' => 'videogames',
                'icon' => '🎮',
                'title' => '游戏 分区',
                'description' => '关于电子游戏、桌游、游戏文化的讨论。',
                'rules' => '版规：禁止剧透、禁止引战、禁止讨论盗版。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'pc_games', 'name' => 'PC Games', 'icon' => '🖥️', 'desc' => 'Steam、单机、网游、模组、硬件评测'],
                    ['id' => 'console_games', 'name' => 'Console Games', 'icon' => '🎮', 'desc' => 'PS/Xbox/Switch主机独占游戏'],
                    ['id' => 'mobile_games', 'name' => 'Mobile Games', 'icon' => '📱', 'desc' => '手游、二次元抽卡、休闲小游戏'],
                    ['id' => 'tabletop', 'name' => 'Tabletop', 'icon' => '🎲', 'desc' => '桌游、卡牌、跑团、战棋交流']
                ]
            ],
            'politics' => [
                'id' => 'politics',
                'name' => 'politics',
                'icon' => '🏛️',
                'title' => '政治 分区',
                'description' => '关于政治、社会、历史的讨论。',
                'rules' => '版规：理性讨论、禁止人身攻击、禁止极端言论。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'world_news', 'name' => 'World News', 'icon' => '🌍', 'desc' => '国际时事、全球社会热点客观讨论'],
                    ['id' => 'china', 'name' => 'China', 'icon' => '🇨🇳', 'desc' => '国内社会、民生、发展相关话题'],
                    ['id' => 'history', 'name' => 'History', 'icon' => '📜', 'desc' => '中外历史事件、人物、史料分析']
                ]
            ],
            'meme' => [
                'id' => 'meme',
                'name' => 'meme',
                'icon' => '😂',
                'title' => '迷因 分区',
                'description' => '关于迷因、梗图、网络文化的讨论。',
                'rules' => '版规：禁止低俗、禁止恶意刷屏。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'memes', 'name' => 'Memes', 'icon' => '😂', 'desc' => '各类梗图、表情包、搞笑段子分享'],
                    ['id' => 'internet_culture', 'name' => 'Internet Culture', 'icon' => '🌐', 'desc' => '网络流行文化、社群、热梗溯源'],
                    ['id' => 'viral', 'name' => 'Viral', 'icon' => '🔥', 'desc' => '热门短视频、全网爆款内容讨论']
                ]
            ],
            'misc' => [
                'id' => 'misc',
                'name' => 'misc',
                'icon' => '📦',
                'title' => '杂项 分区',
                'description' => '其他所有话题的讨论。',
                'rules' => '版规：请遵守基本社区礼仪。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'general', 'name' => 'General', 'icon' => '💬', 'desc' => '综合闲聊、无分类日常话题'],
                    ['id' => 'tech', 'name' => 'Tech', 'icon' => '💻', 'desc' => '数码硬件、软件、编程、互联网科普'],
                    ['id' => 'life', 'name' => 'Life', 'icon' => '🌿', 'desc' => '生活、美食、穿搭、情感、读书分享']
                ]
            ],
            'horror' => [
                'id' => 'horror',
                'name' => 'horror',
                'icon' => '👻',
                'title' => '恐怖 分区',
                'description' => '分享真实的、虚构的、都市传说类的恐怖故事。',
                'rules' => '版规：禁止过度血腥、禁止真实伤害他人。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'true_horror', 'name' => 'True Horror', 'icon' => '😱', 'desc' => '亲身经历真实灵异、惊悚事件分享'],
                    ['id' => 'urban_legend', 'name' => 'Urban Legend', 'icon' => '🏚️', 'desc' => '各地都市传说、怪谈故事'],
                    ['id' => 'creepypasta', 'name' => 'Creepypasta', 'icon' => '💀', 'desc' => '原创恐怖短篇、猎奇虚构故事']
                ]
            ],
            'infotoilet' => [
                'id' => 'infotoilet',
                'name' => 'infotoilet',
                'icon' => '🚽',
                'title' => '信息茅房 分区',
                'description' => '荒诞、离谱、反套路、赛博精神病的内容集散地。',
                'rules' => '版规：保持荒诞、保持快乐、不要当真。',
                'ruleImg' => '',
                'boards' => [
                    ['id' => 'absurd', 'name' => 'Absurd', 'icon' => '🤪', 'desc' => '无厘头、离谱脑洞、抽象整活内容'],
                    ['id' => 'conspiracy', 'name' => 'Conspiracy', 'icon' => '🛸', 'desc' => '各类阴谋论、脑洞假设理性闲聊'],
                    ['id' => 'cyber', 'name' => 'Cyber', 'icon' => '🤖', 'desc' => '赛博生活、互联网怪现象吐槽']
                ]
            ]
        ],
        // 保留旧版 boardConfig 用于兼容
        'boardConfig' => []
    ];
    // 读取数据库
    public static function read()
    {
        if (!file_exists(self::$dbPath)) {
            file_put_contents(self::$dbPath, json_encode(self::$defaultDB, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return self::$defaultDB;
        }
        $content = file_get_contents(self::$dbPath);
        return json_decode($content, true);
    }
    // 写入数据库
    public static function write($data)
    {
        return file_put_contents(self::$dbPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    // 生成 ID
    public static function generateId()
    {
        return uniqid() . substr(md5(mt_rand()), 0, 8);
    }
    // 格式化时间
    public static function formatDate($timestamp)
    {
        return date('Y-m-d H:i:s', $timestamp / 1000);
    }
    // 返回 JSON 响应
    public static function jsonResponse($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
    // 获取请求数据（POST/PUT）
    public static function getRequestData()
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true);
    }
    // 获取所有子版块
    public static function getAllBoards()
    {
        $db = self::read();
        $boards = [];
        foreach ($db['categories'] as $catId => $cat) {
            foreach ($cat['boards'] as $board) {
                $boards[] = [
                    'id' => $board['id'],
                    'name' => $board['name'],
                    'icon' => $board['icon'],
                    'desc' => $board['desc'],
                    'categoryId' => $catId,
                    'categoryName' => $cat['name'],
                    'categoryIcon' => $cat['icon']
                ];
            }
        }
        return $boards;
    }
    // 获取子版块配置
    public static function getBoardConfig($boardId)
    {
        $boards = self::getAllBoards();
        foreach ($boards as $board) {
            if ($board['id'] === $boardId) {
                return $board;
            }
        }
        return null;
    }
    // 获取分类
    public static function getCategory($categoryId)
    {
        $db = self::read();
        return $db['categories'][$categoryId] ?? null;
    }
    // 获取所有分类（数组输出）
    public static function getCategories()
    {
        $db = self::read();
        $result = [];
        foreach ($db['categories'] as $catId => $cat) {
            $result[] = [
                'id' => $catId,
                'name' => $cat['name'],
                'icon' => $cat['icon'],
                'title' => $cat['title'] ?? ($cat['name'] ?? $catId) . ' 分区',
                'description' => $cat['description'] ?? '讨论区',
                'rules' => $cat['rules'] ?? '请遵守社区基本礼仪。',
                'ruleImg' => $cat['ruleImg'] ?? '',
                'boards' => $cat['boards'] ?? []
            ];
        }
        return $result;
    }

    // 在 Database 类中添加
    public static function initAnonymousUser($username)
    {
        $db = self::read();
        $userExists = false;
        foreach ($db['users'] as $user) {
            if ($user['username'] === $username) {
                $userExists = true;
                break;
            }
        }
        if (!$userExists) {
            $db['users'][] = [
                'username' => $username,
                'password' => 'anonymous_' . md5($username . time()),
                'email' => $username . '@anonymous.local',
                'regDate' => date('c'),
                'avatar' => '👤',
                'following' => [],
                'followers' => [],
                'profileSettings' => [
                    'showTopics' => true,
                    'showReplies' => true,
                    'showLikes' => true,
                    'showFollowStats' => true
                ]
            ];
            self::write($db);
            return true;
        }
        return false;
    }
}
