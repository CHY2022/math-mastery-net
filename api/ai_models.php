<?php
// api/ai_models.php - 获取模型详情时返回明文 API Key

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
$action = $_GET['action'] ?? '';

// ============================================================
// 获取系统模型详情（仅管理员）
// ============================================================
if ($action === 'get_system') {
    if ($user['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => '权限不足']);
        exit;
    }
    
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => '无效的模型ID']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM ai_system_models WHERE id = ?");
    $stmt->execute([$id]);
    $model = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($model) {
        // 【修复】返回明文 API Key（如果是加密存储的，需要解密）
        // 这里假设 API Key 是明文存储的，如果有加密，需要解密后返回
        echo json_encode(['success' => true, 'model' => $model]);
    } else {
        echo json_encode(['success' => false, 'error' => '模型不存在']);
    }
    exit;
}

// ============================================================
// 获取用户自定义模型详情
// ============================================================
if ($action === 'get_user') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => '无效的模型ID']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM ai_user_models WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user['id']]);
    $model = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($model) {
        // 【修复】返回明文 API Key
        echo json_encode(['success' => true, 'model' => $model]);
    } else {
        echo json_encode(['success' => false, 'error' => '模型不存在或无权访问']);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => '未知操作']);