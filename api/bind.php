<?php
// api/bind.php - 家长绑定/解除绑定孩子API
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$user = getCurrentUser();
if (!$user) {
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit;
}

// 只有家长可以管理绑定
if ($user['role'] !== 'parent') {
    echo json_encode(['success' => false, 'error' => '只有家长可以管理绑定']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$pdo = getDB();

// ============================================================
// 绑定孩子
// ============================================================
if ($action === 'bind_child') {
    $childUsername = trim($data['child_username'] ?? '');
    
    if (empty($childUsername)) {
        echo json_encode(['success' => false, 'error' => '请输入孩子用户名']);
        exit;
    }
    
    // 查找孩子用户
    $stmt = $pdo->prepare("SELECT id, username, name FROM users WHERE username = ? AND role = 'student' AND status = 'active'");
    $stmt->execute([$childUsername]);
    $child = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$child) {
        echo json_encode(['success' => false, 'error' => '未找到该学生用户，请确认用户名正确']);
        exit;
    }
    
    // 检查是否已经绑定
    $stmt = $pdo->prepare("SELECT children FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $parent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $children = [];
    if (!empty($parent['children'])) {
        $children = explode(',', $parent['children']);
    }
    
    if (in_array($child['id'], $children)) {
        echo json_encode(['success' => false, 'error' => '该孩子已经绑定过了']);
        exit;
    }
    
    // 添加绑定
    $children[] = $child['id'];
    $childrenStr = implode(',', array_filter($children));
    
    $stmt = $pdo->prepare("UPDATE users SET children = ? WHERE id = ?");
    $stmt->execute([$childrenStr, $user['id']]);
    
    echo json_encode([
        'success' => true,
        'message' => '绑定成功',
        'child' => ['id' => $child['id'], 'username' => $child['username'], 'name' => $child['name']]
    ]);
    exit;
}

// ============================================================
// 解除绑定孩子
// ============================================================
if ($action === 'unbind_child') {
    $childId = (int)($data['child_id'] ?? 0);
    
    if ($childId <= 0) {
        echo json_encode(['success' => false, 'error' => '无效的孩子ID']);
        exit;
    }
    
    // 获取当前家长信息
    $stmt = $pdo->prepare("SELECT children FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $parent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (empty($parent['children'])) {
        echo json_encode(['success' => false, 'error' => '没有绑定的孩子']);
        exit;
    }
    
    $children = explode(',', $parent['children']);
    
    // 检查孩子是否在绑定列表中
    if (!in_array((string)$childId, $children)) {
        echo json_encode(['success' => false, 'error' => '该孩子未绑定']);
        exit;
    }
    
    // 移除孩子
    $children = array_filter($children, function($id) use ($childId) {
        return (int)$id !== $childId;
    });
    
    $childrenStr = implode(',', array_filter($children));
    
    $stmt = $pdo->prepare("UPDATE users SET children = ? WHERE id = ?");
    $stmt->execute([$childrenStr, $user['id']]);
    
    echo json_encode([
        'success' => true,
        'message' => '解除绑定成功',
        'child_id' => $childId
    ]);
    exit;
}

echo json_encode(['success' => false, 'error' => '未知操作']);