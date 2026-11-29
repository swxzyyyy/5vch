// ============================================================
//  5vch - 统一本地数据管理
// ============================================================
//  两级分类（每个子板块补全desc，分类新增ruleImg字段）
const CATEGORIES = {
    'animation': {
        id: 'animation',
        name: 'animation',
        icon: '📺',
        title: '动画 分区',
        description: '关于日本动画、美国动画、漫画的讨论。',
        rules: '版规：禁止引战、禁止剧透不预警、禁止无意义刷屏。',
        ruleImg: '',
        boards: [
            { id: 'jpn_anime', name: 'JPN Anime', icon: '🇯🇵', desc: '日本新番、老动画、OVA剧场讨论，剧透必须加预警' },
            { id: 'usa_anime', name: 'USA Anime', icon: '🇺🇸', desc: '欧美动画、迪士尼、DC/漫威动画剧集' },
            { id: 'manga', name: 'Manga', icon: '📖', desc: '日系漫画单行本、分镜、剧情解析讨论' },
            { id: 'comics', name: 'Comics', icon: '💬', desc: '美漫、独立短篇漫画、图像小说交流' }
        ]
    },
    'videogames': {
        id: 'videogames',
        name: 'videogames',
        icon: '🎮',
        title: '游戏 分区',
        description: '关于电子游戏、桌游、游戏文化的讨论。',
        rules: '版规：禁止剧透、禁止引战、禁止讨论盗版。',
        ruleImg: '',
        boards: [
            { id: 'pc_games', name: 'PC Games', icon: '🖥️', desc: 'Steam、单机、网游、模组、硬件评测' },
            { id: 'console_games', name: 'Console Games', icon: '🎮', desc: 'PS/Xbox/Switch主机独占游戏' },
            { id: 'mobile_games', name: 'Mobile Games', icon: '📱', desc: '手游、二次元抽卡、休闲小游戏' },
            { id: 'tabletop', name: 'Tabletop', icon: '🎲', desc: '桌游、卡牌、跑团、战棋交流' }
        ]
    },
    'politics': {
        id: 'politics',
        name: 'politics',
        icon: '🏛️',
        title: '政治 分区',
        description: '关于政治、社会、历史的讨论。',
        rules: '版规：理性讨论、禁止人身攻击、禁止极端言论。',
        ruleImg: '',
        boards: [
            { id: 'world_news', name: 'World News', icon: '🌍', desc: '国际时事、全球社会热点客观讨论' },
            { id: 'china', name: 'China', icon: '🇨🇳', desc: '国内社会、民生、发展相关话题' },
            { id: 'history', name: 'History', icon: '📜', desc: '中外历史事件、人物、史料分析' }
        ]
    },
    'meme': {
        id: 'meme',
        name: 'meme',
        icon: '😂',
        title: '迷因 分区',
        description: '关于迷因、梗图、网络文化的讨论。',
        rules: '版规：禁止低俗、禁止恶意刷屏。',
        ruleImg: '',
        boards: [
            { id: 'memes', name: 'Memes', icon: '😂', desc: '各类梗图、表情包、搞笑段子分享' },
            { id: 'internet_culture', name: 'Internet Culture', icon: '🌐', desc: '网络流行文化、社群、热梗溯源' },
            { id: 'viral', name: 'Viral', icon: '🔥', desc: '热门短视频、全网爆款内容讨论' }
        ]
    },
    'misc': {
        id: 'misc',
        name: 'misc',
        icon: '📦',
        title: '杂项 分区',
        description: '其他所有话题的讨论。',
        rules: '版规：请遵守社区基本礼仪。',
        ruleImg: '',
        boards: [
            { id: 'general', name: 'General', icon: '💬', desc: '综合闲聊、无分类日常话题' },
            { id: 'tech', name: 'Tech', icon: '💻', desc: '数码硬件、软件、编程、互联网科普' },
            { id: 'life', name: 'Life', icon: '🌿', desc: '生活、美食、穿搭、情感、读书分享' }
        ]
    },
    'horror': {
        id: 'horror',
        name: 'horror',
        icon: '👻',
        title: '恐怖 分区',
        description: '分享真实的、虚构的、都市传说类的恐怖故事。',
        rules: '版规：禁止过度血腥、禁止真实伤害他人。',
        ruleImg: '',
        boards: [
            { id: 'true_horror', name: 'True Horror', icon: '😱', desc: '亲身经历真实灵异、惊悚事件分享' },
            { id: 'urban_legend', name: 'Urban Legend', icon: '🏚️', desc: '各地都市传说、怪谈故事' },
            { id: 'creepypasta', name: 'Creepypasta', icon: '💀', desc: '原创恐怖短篇、猎奇虚构故事' }
        ]
    },
    'infotoilet': {
        id: 'infotoilet',
        name: 'infotoilet',
        icon: '🚽',
        title: '信息茅房 分区',
        description: '荒诞、离谱、反套路、赛博精神病的内容集散地。',
        rules: '版规：保持荒诞、保持快乐、不要当真。',
        ruleImg: '',
        boards: [
            { id: 'absurd', name: 'Absurd', icon: '🤪', desc: '无厘头、离谱脑洞、抽象整活内容' },
            { id: 'conspiracy', name: 'Conspiracy', icon: '🛸', desc: '各类阴谋论、脑洞假设理性闲聊' },
            { id: 'cyber', name: 'Cyber', icon: '🤖', desc: '赛博生活、互联网怪现象吐槽' }
        ]
    }
};

// 生成所有子版块列表（用于快速查找，自动携带desc、ruleImg字段）
const ALL_BOARDS = [];
Object.keys(CATEGORIES).forEach(catId => {
    const cat = CATEGORIES[catId];
    cat.boards.forEach(board => {
        ALL_BOARDS.push({
            ...board,
            categoryId: catId,
            categoryName: cat.name,
            categoryIcon: cat.icon
        });
    });
});

// 获取子版块配置（携带desc）
function getBoardConfig(boardId) {
    return ALL_BOARDS.find(b => b.id === boardId) || null;
}

// 获取分类下所有子版块
function getBoardsByCategory(categoryId) {
    const cat = CATEGORIES[categoryId];
    return cat ? cat.boards : [];
}

// 获取全部分类
function getCategories() {
    return Object.keys(CATEGORIES).map(key => ({
        id: key,
        ...CATEGORIES[key]
    }));
}

// ============================================================
// 帖子本地存储函数（兼容旧本地存储逻辑）
// ============================================================
function getBoardPosts(boardId) {
    const config = getBoardConfig(boardId);
    if (!config) return [];
    const key = '5vch_posts_' + boardId;
    try {
        const data = localStorage.getItem(key);
        return data ? JSON.parse(data) : [];
    } catch { return []; }
}
function saveBoardPosts(boardId, posts) {
    const config = getBoardConfig(boardId);
    if (!config) return;
    const key = '5vch_posts_' + boardId;
    localStorage.setItem(key, JSON.stringify(posts));
}
function getPostById(boardId) {
    const posts = getBoardPosts(boardId);
    return posts.find(p => p.id === postId) || null;
}
function updatePost(boardId, postId, updates) {
    const posts = getBoardPosts(boardId);
    const idx = posts.findIndex(p => p.id === postId);
    if (idx === -1) return null;
    posts[idx] = { ...posts[idx], ...updates };
    saveBoardPosts(boardId, posts);
    return posts[idx];
}
function addPost(boardId, postData) {
    const posts = getBoardPosts(boardId);
    const newPost = {
        id: generateId(),
        ...postData,
        timestamp: Date.now(),
        replies: 0,
        views: 0,
        likes: 0,
        likedUsers: [],
        replyList: []
    };
    posts.unshift(newPost);
    saveBoardPosts(boardId, posts);
    return newPost;
}
function deletePost(boardId, postId) {
    const posts = getBoardPosts(boardId);
    const filtered = posts.filter(p => p.id !== postId);
    saveBoardPosts(boardId, filtered);
}
function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2, 5);
}

// ============================================================
// 统计工具
// ============================================================
function getAllBoardsStats() {
    const stats = {};
    ALL_BOARDS.forEach(board => {
        const posts = getBoardPosts(board.id);
        stats[board.id] = {
            total: posts.length,
            latest: posts.length > 0 ? posts[0] : null
        };
    });
    return stats;
}
function getCategoryStats() {
    const stats = {};
    Object.keys(CATEGORIES).forEach(catId => {
        const cat = CATEGORIES[catId];
        let total = 0;
        cat.boards.forEach(board => {
            const posts = getBoardPosts(board.id);
            total += posts.length;
        });
        stats[catId] = {
            total: total,
            boardCount: cat.boards.length
        };
    });
    return stats;
}

// ============================================================
// 通用工具函数
// ============================================================
function formatDate(timestamp) {
    const date = new Date(timestamp);
    return date.getFullYear() + '-' +
        String(date.getMonth() + 1).padStart(2, '0') + '-' +
        String(date.getDate()).padStart(2, '0') + ' ' +
        String(date.getHours()).padStart(2, '0') + ':' +
        String(date.getMinutes()).padStart(2, '0');
}
function getUrlParam(name) {
    return new URLSearchParams(window.location.search).get(name);
}
function truncateText(text, maxLen) {
    if (text.length <= maxLen) return text;
    return text.substring(0, maxLen) + '...';
}

// ============================================================
// 用户本地数据
// ============================================================
const USER_STORAGE_KEY = '5vch_users';
function getUsers() {
    try {
        const data = localStorage.getItem(USER_STORAGE_KEY);
        return data ? JSON.parse(data) : {};
    } catch { return {}; }
}
function saveUsers(users) {
    localStorage.setItem(USER_STORAGE_KEY, JSON.stringify(users));
}
function getUser(username) {
    const users = getUsers();
    return users[username] || null;
}
function createUser(username, password, email) {
    const users = getUsers();
    if (users[username]) return null;
    users[username] = {
        username: username,
        password: password,
        email: email,
        regDate: new Date().toISOString(),
        avatar: '👤'
    };
    saveUsers(users);
    return users[username];
}
function validateUser(username, password) {
    const user = getUser(username);
    if (!user) return null;
    if (user.password !== password) return null;
    return user;
}

// ============================================================
// 关注系统本地方法
// ============================================================
function getFollows(username) {
    const users = getUsers();
    const user = users[username];
    if (!user) return { following: [], followers: [] };
    return {
        following: user.following || [],
        followers: user.followers || []
    };
}
function followUser(currentUser, targetUser) {
    if (currentUser === targetUser) return { success: false, message: '不能关注自己' };
    const users = getUsers();
    if (!users[currentUser]) return { success: false, message: '当前用户不存在' };
    if (!users[targetUser]) return { success: false, message: '目标用户不存在' };
    if (!users[currentUser].following) users[currentUser].following = [];
    if (!users[targetUser].followers) users[targetUser].followers = [];
    if (users[currentUser].following.includes(targetUser)) {
        return { success: false, message: '已关注该用户' };
    }
    users[currentUser].following.push(targetUser);
    users[targetUser].followers.push(currentUser);
    saveUsers(users);
    return { success: true, message: '关注成功' };
}
function unfollowUser(currentUser, targetUser) {
    const users = getUsers();
    if (!users[currentUser]) return { success: false, message: '当前用户不存在' };
    if (!users[targetUser]) return { success: false, message: '目标用户不存在' };
    if (!users[currentUser].following) users[currentUser].following = [];
    if (!users[targetUser].followers) users[targetUser].followers = [];
    const idx1 = users[currentUser].following.indexOf(targetUser);
    const idx2 = users[targetUser].followers.indexOf(currentUser);
    if (idx1 === -1) return { success: false, message: '未关注该用户' };
    users[currentUser].following.splice(idx1, 1);
    if (idx2 > -1) users[targetUser].followers.splice(idx2, 1);
    saveUsers(users);
    return { success: true, message: '取消关注成功' };
}
function isFollowing(currentUser, targetUser) {
    if (!currentUser || !targetUser) return false;
    const users = getUsers();
    const user = users[currentUser];
    if (!user || !user.following) return false;
    return user.following.includes(targetUser);
}
function getFollowers(username) {
    const users = getUsers();
    const user = users[username];
    return user && user.followers ? user.followers : [];
}
function getFollowing(username) {
    const users = getUsers();
    const user = users[username];
    return user && user.following ? user.following : [];
}
function getLocalCategories() {
    return Object.keys(CATEGORIES).map(key => ({
        id: key,
        ...CATEGORIES[key]
    }));
}