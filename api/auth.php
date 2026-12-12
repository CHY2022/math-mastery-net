<?php
// api/auth.php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

switch ($action) {
    case 'login':
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'error' => '请填写用户名和密码']);
            exit;
        }
        
        $pdo = getDB();
        $loginUsername = $username;
        if (strpos($username, '@2li.xyz') !== false) {
            $loginUsername = str_replace('@2li.xyz', '', $username);
        }
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
        $stmt->execute([$loginUsername, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            
            // ============================================================
            // 【新增】记录登录信息
            // ============================================================
            $loginIp = getRealUserIP();
            $pdo->prepare("
                UPDATE users SET 
                    last_login_at = NOW(), 
                    last_login_ip = ?, 
                    login_count = login_count + 1 
                WHERE id = ?
            ")->execute([$loginIp, $user['id']]);
            
            echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']]]);
        } else {
            echo json_encode(['success' => false, 'error' => '用户名或密码错误']);
        }
        break;
        
    case 'logout':
        session_destroy();
        echo json_encode(['success' => true]);
        break;
        
    case 'check':
        $user = getCurrentUser();
        if ($user) {
            echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']]]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => '未知操作']);
}