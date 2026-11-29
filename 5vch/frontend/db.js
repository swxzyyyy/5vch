// ============================================================
//  5vch - PHP API 数据库层
//  数据存储在 database.json
// ============================================================

// 自动检测 API 路径
const API_URL = (function() {
    // 尝试多个可能的路径
    const candidates = [
        window.location.origin + '/5vch/api/index.php',
        window.location.origin + '/api/index.php',
        './api/index.php',
        '../api/index.php'
    ];
    // 使用第一个（可配置）
    return candidates[0];
})();

console.log('[DB] API_URL:', API_URL);

// ============================================================
//  通用 API 请求（带超时和日志）
// ============================================================

async function apiRequest(route, method, data, params) {
    let url = API_URL + '?route=' + route;
    if (params) {
        const query = new URLSearchParams(params);
        url += '&' + query.toString();
    }
    
    console.log(`[API] ${method} ${url}`);
    if (data) console.log('[API] 请求数据:', data);
    
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        }
    };
    if (data) {
        options.body = JSON.stringify(data);
    }

    // 超时控制
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 30000);
    options.signal = controller.signal;

    try {
        const response = await fetch(url, options);
        clearTimeout(timeoutId);
        const result = await response.json();
        console.log(`[API] ${route} 返回:`, result);
        return result;
    } catch (error) {
        clearTimeout(timeoutId);
        if (error.name === 'AbortError') {
            console.error(`❌ API 超时 (${route})`);
            return { success: false, message: '请求超时，请检查网络连接' };
        }
        console.error(`❌ API 失败 (${route}):`, error);
        return { success: false, message: error.message };
    }
}

async function apiGet(route, params) {
    let url = API_URL + '?route=' + route;
    if (params) {
        const query = new URLSearchParams(params);
        url += '&' + query.toString();
    }
    console.log(`[API] GET ${url}`);
    
    try {
        const response = await fetch(url);
        const result = await response.json();
        console.log(`[API] ${route} 返回:`, result);
        return result;
    } catch (error) {
        console.error(`❌ API 失败 (${route}):`, error);
        return { success: false, message: error.message };
    }
}

// ============================================================
//  匿名用户管理
// ============================================================

function generateAnonymousUsername() {
    const chars = '0123456789abcdefghijklmnopqrstuvwxyz';
    let result = '';
    for (let i = 0; i < 4; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return '匿名用户_' + result;
}

function isAnonymousUser(username) {
    return username && username.startsWith('匿名用户_');
}

function getAnonymousUser() {
    try {
        const data = sessionStorage.getItem('5vch_anonymous');
        if (data) {
            return JSON.parse(data);
        }
    } catch { /* 忽略 */ }
    return null;
}

function saveAnonymousUser(username) {
    const user = {
        username: username,
        loggedIn: true,
        anonymous: true,
        avatar: '👤'
    };
    sessionStorage.setItem('5vch_anonymous', JSON.stringify(user));
    return user;
}

function clearAnonymousUser() {
    sessionStorage.removeItem('5vch_anonymous');
}

// ============================================================
//  用户操作（支持匿名）
// ============================================================

async function registerUser(username, password, email) {
    return await apiRequest('register', 'POST', { username, password, email });
}

async function loginUser(username, password) {
    console.log('[DB] 登录请求:', username);
    const result = await apiRequest('login', 'POST', { username, password });
    if (result.success && result.user) {
        clearAnonymousUser();
        const userData = {
            username: result.user.username,
            email: result.user.email,
            regDate: result.user.regDate,
            avatar: result.user.avatar || '👤',
            loggedIn: true,
            anonymous: false
        };
        localStorage.setItem('5vch_user', JSON.stringify(userData));
        localStorage.setItem('5vch_session', JSON.stringify({ username: result.user.username }));
        console.log('[DB] 登录成功:', result.user.username);
    }
    return result;
}

async function anonymousLogin() {
    console.log('[DB] 匿名登录请求');
    let anonymous = getAnonymousUser();
    if (anonymous) {
        console.log('[DB] 已有匿名用户:', anonymous.username);
        return { success: true, user: anonymous, message: '已作为匿名用户登录' };
    }

    const username = generateAnonymousUsername();
    const password = 'anonymous_' + Math.random().toString(36).substr(2, 10);
    const email = username + '@anonymous.local';
    
    console.log('[DB] 创建匿名用户:', username);
    const result = await registerUser(username, password, email);
    
    if (result.success) {
        const user = saveAnonymousUser(username);
        localStorage.setItem('5vch_user', JSON.stringify({
            username: username,
            loggedIn: true,
            anonymous: true,
            avatar: '👤'
        }));
        console.log('[DB] 匿名登录成功:', username);
        return { success: true, user: user, message: '匿名登录成功' };
    } else {
        if (result.message === '用户名已存在') {
            const newUsername = generateAnonymousUsername();
            const newPassword = 'anonymous_' + Math.random().toString(36).substr(2, 10);
            const newEmail = newUsername + '@anonymous.local';
            const retryResult = await registerUser(newUsername, newPassword, newEmail);
            if (retryResult.success) {
                const user = saveAnonymousUser(newUsername);
                localStorage.setItem('5vch_user', JSON.stringify({
                    username: newUsername,
                    loggedIn: true,
                    anonymous: true,
                    avatar: '👤'
                }));
                console.log('[DB] 重试匿名登录成功:', newUsername);
                return { success: true, user: user, message: '匿名登录成功' };
            }
        }
        console.error('[DB] 匿名登录失败:', result.message);
        return { success: false, message: '匿名登录失败，请稍后重试' };
    }
}

async function getCurrentUserDB() {
    const anonymous = getAnonymousUser();
    if (anonymous) {
        return anonymous;
    }
    
    try {
        const data = localStorage.getItem('5vch_user');
        if (data) {
            const user = JSON.parse(data);
            if (user && user.loggedIn) {
                return user;
            }
        }
    } catch { /* 忽略 */ }
    return null;
}

async function logoutDB() {
    clearAnonymousUser();
    localStorage.removeItem('5vch_session');
    localStorage.removeItem('5vch_user');
    console.log('[DB] 已登出');
    return { success: true };
}

async function getAllUsers() {
    return await apiGet('users');
}

async function getUserByUsername(username) {
    return await apiGet('user', { username });
}

async function updateUser(username, updates) {
    return await apiRequest('user_update', 'PUT', updates, { username });
}

async function deleteUser(username) {
    return await apiRequest('user_delete', 'DELETE', null, { username });
}

// ============================================================
//  帖子操作（增强日志）
// ============================================================

async function getBoardPostsDB(boardId) {
    console.log('[DB] 获取板块帖子:', boardId);
    const result = await apiGet('posts_board', { boardId });
    if (Array.isArray(result)) {
        console.log('[DB] 获取到', result.length, '篇帖子');
        return result;
    }
    console.log('[DB] 获取结果:', result);
    return result || [];
}

async function getCategoryPostsDB(categoryId) {
    console.log('[DB] 获取分类帖子:', categoryId);
    const result = await apiGet('posts_board', { categoryId });
    if (Array.isArray(result)) {
        console.log('[DB] 获取到', result.length, '篇帖子');
        return result;
    }
    return result || [];
}

async function getAllPosts() {
    return await apiGet('posts_all');
}

async function addPostDB(boardId, postData) {
    console.log('[DB] 创建帖子:', boardId, postData.title);
    return await apiRequest('post_create', 'POST', { boardId, ...postData });
}

async function updatePostDB(postId, updates) {
    return await apiRequest('post_update', 'PUT', updates, { postId });
}

async function getPostByIdDB(postId) {
    console.log('[DB] 获取帖子详情:', postId);
    const result = await apiGet('post_get', { postId });
    // 如果返回的是包含 success:false 的错误对象，直接返回
    if (result && result.success === false) {
        console.log('[DB] 帖子不存在:', postId);
        return result;
    }
    // 否则返回帖子对象
    console.log('[DB] 帖子详情获取成功:', result ? result.id : 'null');
    return result;
}

async function deletePostDB(postId) {
    return await apiRequest('post_delete', 'DELETE', null, { postId });
}

async function incrementViews(postId) {
    return await apiRequest('post_view', 'POST', null, { postId });
}

async function toggleLike(postId, username) {
    console.log('[DB] 切换点赞:', postId, username);
    const result = await apiRequest('post_like', 'POST', { username }, { postId });
    console.log('[DB] 点赞结果:', result);
    return result;
}

async function addReply(postId, replyData) {
    console.log('[DB] 添加回复:', postId, replyData);
    return await apiRequest('post_reply', 'POST', replyData, { postId });
}

// ============================================================
//  关注操作
// ============================================================

async function followUserDB(follower, following) {
    return await apiRequest('follow', 'POST', { follower, following });
}

async function unfollowUserDB(follower, following) {
    return await apiRequest('unfollow', 'POST', { follower, following });
}

async function isFollowingDB(follower, following) {
    const result = await apiGet('follow_check', { follower, following });
    return result.isFollowing || false;
}

async function getFollowingDB(username) {
    return await apiGet('following', { username });
}

async function getFollowersDB(username) {
    return await apiGet('followers', { username });
}

async function getAllFollows() {
    return await apiGet('follows_all');
}

// ============================================================
//  分类/子版块操作
// ============================================================

async function getCategories() {
    const result = await apiGet('categories');
    if (result && !Array.isArray(result)) {
        return Object.keys(result).map(key => ({
            id: key,
            ...result[key]
        }));
    }
    return result || [];
}

async function getAllBoards() {
    return await apiGet('boards_all');
}

async function getBoardConfig(boardId) {
    return await apiGet('board_config', { boardId });
}

// ============================================================
//  回复点赞操作
// ============================================================

async function toggleReplyLike(postId, replyId, username) {
    console.log('[DB] 切换回复点赞:', postId, replyId, username);
    const result = await apiRequest('reply_like', 'POST', { replyId, username }, { postId });
    console.log('[DB] 回复点赞结果:', result);
    return result;
}

// ============================================================
//  点赞状态查询
// ============================================================

async function checkLike(type, targetId, username, postId) {
    const params = { type, targetId, username };
    if (postId) params.postId = postId;
    return await apiGet('like_check', params);
}

// ============================================================
//  工具
// ============================================================

function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2, 5);
}

function formatDate(timestamp) {
    const date = new Date(timestamp);
    return date.getFullYear() + '-' +
        String(date.getMonth() + 1).padStart(2, '0') + '-' +
        String(date.getDate()).padStart(2, '0') + ' ' +
        String(date.getHours()).padStart(2, '0') + ':' +
        String(date.getMinutes()).padStart(2, '0');
}

// ============================================================
//  导出
// ============================================================

window.DB = {
    // 用户
    register: registerUser,
    login: loginUser,
    getCurrentUser: getCurrentUserDB,
    logout: logoutDB,
    getAll: getAllUsers,
    get: getUserByUsername,
    put: updateUser,
    delete: deleteUser,
    
    // 匿名用户
    anonymousLogin: anonymousLogin,
    isAnonymous: isAnonymousUser,
    getAnonymousUser: getAnonymousUser,
    clearAnonymousUser: clearAnonymousUser,
    
    // 帖子
    getBoardPosts: getBoardPostsDB,
    getCategoryPosts: getCategoryPostsDB,
    addPost: addPostDB,
    updatePost: updatePostDB,
    getPostById: getPostByIdDB,
    deletePost: deletePostDB,
    incrementViews: incrementViews,
    toggleLike: toggleLike,
    toggleReplyLike: toggleReplyLike,
    checkLike: checkLike,
    addReply: addReply,
    getAllPosts: getAllPosts,
    getPostStoreName: (boardId) => boardId,
    
    // 关注
    follow: followUserDB,
    unfollow: unfollowUserDB,
    isFollowing: isFollowingDB,
    getFollowing: getFollowingDB,
    getFollowers: getFollowersDB,
    getAllFollows: getAllFollows,
    
    // 分类/子版块
    getCategories: getCategories,
    getAllBoards: getAllBoards,
    getBoardConfig: getBoardConfig,
    
    // 工具
    generateId: generateId,
    formatDate: formatDate,
    initDemoData: async () => {}
};

console.log('📁 PHP API 数据库层已加载 (支持匿名用户)');
console.log('📁 API_URL:', API_URL);