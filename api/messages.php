<?php
// api/messages.php - 站内信API
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$user = getCurrentUser();
if (!$user) {
    echo json_encode(['success' => false, 'error' => '请先登录']);
    exit;
}

$pdo = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ============================================================
// 获取收件箱列表
// ============================================================
if ($action === 'list' && $method === 'GET') {
    $page = (int)($_GET['page'] ?? 1);
    $perPage = (int)($_GET['per_page'] ?? 20);
    $status = $_GET['status'] ?? 'all'; // all, unread, read
    $type = $_GET['type'] ?? 'all';
    $offset = ($page - 1) * $perPage;
    
    $params = [$user['id']];
    $where = "receiver_id = ? AND is_deleted = 0";
    
    if ($status === 'unread') {
        $where .= " AND is_read = 0";
    } elseif ($status === 'read') {
        $where .= " AND is_read = 1";
    }
    
    if ($type !== 'all') {
        $where .= " AND type = ?";
        $params[] = $type;
    }
    
    // 获取总数
    $countSql = "SELECT COUNT(*) FROM messages WHERE $where";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    
    // 获取列表
    $sql = "SELECT * FROM messages WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 格式化时间
    foreach ($messages as &$msg) {
        $msg['time_ago'] = timeAgo($msg['created_at']);
        $msg['content_preview'] = mb_substr(strip_tags($msg['content']), 0, 100);
        $msg['sender_name'] = $msg['sender_id'] ? getUserName($msg['sender_id']) : '系统';
        $msg['type_label'] = getMessageTypeLabel($msg['type']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $messages,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => ceil($total / $perPage)
        ]
    ]);
    exit;
}

// ============================================================
// 获取消息详情
// ============================================================
if ($action === 'detail' && $method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => '无效的消息ID']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND receiver_id = ? AND is_deleted = 0");
    $stmt->execute([$id, $user['id']]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$message) {
        echo json_encode(['success' => false, 'error' => '消息不存在或无权限']);
        exit;
    }
    
    // 标记为已读
    if (!$message['is_read']) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1, read_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $message['is_read'] = 1;
        $message['read_at'] = date('Y-m-d H:i:s');
    }
    
    $message['time_ago'] = timeAgo($message['created_at']);
    $message['sender_name'] = $message['sender_id'] ? getUserName($message['sender_id']) : '系统';
    $message['type_label'] = getMessageTypeLabel($message['type']);
    
    echo json_encode(['success' => true, 'data' => $message]);
    exit;
}

// ============================================================
// 标记为已读/未读
// ============================================================
if ($action === 'mark_read' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $ids = $data['ids'] ?? [];
    $readStatus = (int)($data['read'] ?? 1);
    
    if (empty($ids)) {
        echo json_encode(['success' => false, 'error' => '请选择消息']);
        exit;
    }
    
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge($ids, [$user['id']]);
    
    if ($readStatus) {
        $sql = "UPDATE messages SET is_read = 1, read_at = NOW() WHERE id IN ($placeholders) AND receiver_id = ?";
    } else {
        $sql = "UPDATE messages SET is_read = 0, read_at = NULL WHERE id IN ($placeholders) AND receiver_id = ?";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode(['success' => true, 'affected' => $stmt->rowCount()]);
    exit;
}

// ============================================================
// 删除消息（单个/批量）
// ============================================================
if ($action === 'delete' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $ids = $data['ids'] ?? [];
    
    if (empty($ids)) {
        echo json_encode(['success' => false, 'error' => '请选择消息']);
        exit;
    }
    
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge($ids, [$user['id']]);
    
    $sql = "UPDATE messages SET is_deleted = 1 WHERE id IN ($placeholders) AND receiver_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode(['success' => true, 'affected' => $stmt->rowCount()]);
    exit;
}

// ============================================================
// 发送消息（管理员）
// ============================================================
if ($action === 'send' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => '权限不足']);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $subject = trim($data['subject'] ?? '');
    $content = trim($data['content'] ?? '');
    $type = $data['type'] ?? 'custom';
    $receiverType = $data['receiver_type'] ?? 'role'; // role, user, all
    $receiverIds = $data['receiver_ids'] ?? [];
    $receiverRole = $data['receiver_role'] ?? '';
    
    if (empty($subject) || empty($content)) {
        echo json_encode(['success' => false, 'error' => '标题和内容不能为空']);
        exit;
    }
    
    // 构建接收者列表
    $receivers = [];
    $pdo = getDB();
    
    if ($receiverType === 'all') {
        $stmt = $pdo->query("SELECT id FROM users WHERE status = 'active'");
        $receivers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($receiverType === 'role' && $receiverRole) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ? AND status = 'active'");
        $stmt->execute([$receiverRole]);
        $receivers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($receiverType === 'user' && !empty($receiverIds)) {
        $placeholders = implode(',', array_fill(0, count($receiverIds), '?'));
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id IN ($placeholders) AND status = 'active'");
        $stmt->execute($receiverIds);
        $receivers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } else {
        echo json_encode(['success' => false, 'error' => '请选择接收者']);
        exit;
    }
    
    if (empty($receivers)) {
        echo json_encode(['success' => false, 'error' => '没有符合条件的接收者']);
        exit;
    }
    
    // 批量插入
    $insertSql = "INSERT INTO messages (sender_id, sender_type, receiver_id, receiver_role, subject, content, type) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $pdo->prepare($insertSql);
    
    $successCount = 0;
    foreach ($receivers as $receiverId) {
        try {
            $insertStmt->execute([$user['id'], 'admin', $receiverId, $receiverRole, $subject, $content, $type]);
            $successCount++;
        } catch (PDOException $e) {
            // 跳过失败的
        }
    }
    
    echo json_encode([
        'success' => true,
        'sent_count' => $successCount,
        'total_receivers' => count($receivers),
        'message' => "已发送给 {$successCount} 位用户"
    ]);
    exit;
}

// ============================================================
// 获取未读数量
// ============================================================
if ($action === 'unread_count' && $method === 'GET') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND is_deleted = 0");
    $stmt->execute([$user['id']]);
    $count = (int)$stmt->fetchColumn();
    
    echo json_encode(['success' => true, 'count' => $count]);
    exit;
}

// ============================================================
// 获取消息类型列表（用于筛选）
// ============================================================
if ($action === 'types' && $method === 'GET') {
    $types = [
        ['value' => 'system', 'label' => '📢 系统消息'],
        ['value' => 'welcome', 'label' => '👋 欢迎消息'],
        ['value' => 'password_reset', 'label' => '🔑 密码找回'],
        ['value' => 'achievement', 'label' => '🏆 成就祝贺'],
        ['value' => 'holiday', 'label' => '🎉 节日祝福'],
        ['value' => 'announcement', 'label' => '📢 公告'],
        ['value' => 'custom', 'label' => '✉️ 自定义']
    ];
    echo json_encode(['success' => true, 'data' => $types]);
    exit;
}

// ============================================================
// 获取用户角色列表（用于发送消息）
// ============================================================
if ($action === 'roles' && $method === 'GET') {
    if ($user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => '权限不足']);
        exit;
    }
    
    $roles = [
        ['value' => 'admin', 'label' => '👑 管理员'],
        ['value' => 'student', 'label' => '🎓 学生'],
        ['value' => 'parent', 'label' => '👨‍👩‍👦 家长'],
        ['value' => 'school', 'label' => '🏫 学校'],
        ['value' => 'training', 'label' => '📚 培训机构']
    ];
    echo json_encode(['success' => true, 'data' => $roles]);
    exit;
}

// ============================================================
// 搜索用户（用于发送消息）
// ============================================================
if ($action === 'search_users' && $method === 'GET') {
    if ($user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => '权限不足']);
        exit;
    }
    
    $keyword = $_GET['keyword'] ?? '';
    if (strlen($keyword) < 2) {
        echo json_encode(['success' => false, 'error' => '请输入至少2个字符']);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT id, username, name, role, email, grade 
        FROM users 
        WHERE status = 'active' 
        AND (username LIKE ? OR name LIKE ? OR email LIKE ?)
        LIMIT 20
    ");
    $like = '%' . $keyword . '%';
    $stmt->execute([$like, $like, $like]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $users]);
    exit;
}

// ============================================================
// 工具函数
// ============================================================
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return '刚刚';
    if ($diff < 3600) return floor($diff / 60) . '分钟前';
    if ($diff < 86400) return floor($diff / 3600) . '小时前';
    if ($diff < 2592000) return floor($diff / 86400) . '天前';
    if ($diff < 31536000) return floor($diff / 2592000) . '个月前';
    return date('Y-m-d', $timestamp);
}

function getUserName($userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT name, username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user ? ($user['name'] ?? $user['username']) : '未知用户';
}

function getMessageTypeLabel($type) {
    $labels = [
        'system' => '📢 系统',
        'welcome' => '👋 欢迎',
        'password_reset' => '🔑 密码找回',
        'achievement' => '🏆 成就',
        'holiday' => '🎉 节日',
        'announcement' => '📢 公告',
        'custom' => '✉️ 自定义'
    ];
    return $labels[$type] ?? $type;
}