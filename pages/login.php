<?php
// pages/login.php - 完整修复版（含12时段昼夜自适应背景 + 装饰元素）
$error = '';

// 获取网站设置
$siteName = getSetting('site_name') ?: '融会贯通';
$logo = getSetting('logo_large');

// 获取当前时段、天气、月相
$currentSlot = getCurrentTimeSlot();
$weather = getUserWeatherWithCache();
$lunar = getLunarDate();

$timeLabel = $currentSlot['label'];
$weatherIcon = $weather['icon'] ?? '🌤';
$weatherTemp = $weather['temp'] ?? '--';
$weatherCondition = $weather['condition'] ?? '--';
$weatherLocation = $weather['location'] ?? '--';
$bgClass = $currentSlot['bgClass'];

$moonPhase = $lunar['phase'];
$moonEmoji = $lunar['phase_emoji'];
$moonIcon = $lunar['phase_icon'];
$moonDesc = $lunar['phase_desc'];
$moonSVG = getMoonPhaseSVG($moonIcon);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = '请填写用户名和密码';
    } else {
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
                $loginIp = getRealUserIP();
    $pdo->prepare("
        UPDATE users SET 
            last_login_at = NOW(), 
            last_login_ip = ?, 
            login_count = login_count + 1 
        WHERE id = ?
    ")->execute([$loginIp, $user['id']]);
            if ($remember) {
                ini_set('session.cookie_lifetime', 86400 * 30);
            }
            echo '<script>window.location.href="?route=dashboard";</script>';
            exit;
        } else {
            $error = '用户名或密码错误';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>登录 · <?= h($siteName) ?></title>
    <link rel="stylesheet" href="css/styles.css" />
    <style>
    /* ============================================================
       登录页面 - 12时段昼夜自适应背景
       ============================================================ */
    .login-container {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        margin: 0;
        transition: background 1.5s ease;
        overflow: hidden;
    }

    .login-bg {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 0;
        transition: opacity 2s ease;
    }

    /* 黎明背景 */
    .bg-dawn {
        background: linear-gradient(170deg, #2b1a3a 0%, #6b3a6b 20%, #c77d5a 50%, #f5c882 75%, #fce8b0 100%);
    }
    .bg-dawn .dawn-sun {
        position: absolute;
        bottom: 25%;
        left: 15%;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: radial-gradient(circle, #ffeaa7 0%, #fdcb6e 40%, #f6b026 70%, transparent 100%);
        box-shadow: 0 0 80px rgba(253, 203, 110, 0.3);
        animation: sunRise 8s ease-in-out infinite;
    }
    .bg-dawn .dawn-cloud {
        position: absolute;
        background: rgba(255, 200, 180, 0.3);
        border-radius: 50px;
        animation: cloudFloat 25s linear infinite;
    }
    .bg-dawn .dawn-cloud1 { width: 120px; height: 35px; top: 15%; left: 5%; }
    .bg-dawn .dawn-cloud2 { width: 80px; height: 28px; top: 25%; right: 15%; animation-duration: 20s; }

    /* 中午背景 */
    .bg-noon {
        background: linear-gradient(170deg, #1a8a8a 0%, #4ac0c0 30%, #ffd93d 70%, #f6b026 100%);
    }
    .bg-noon .noon-sun {
        position: absolute;
        top: 8%;
        right: 20%;
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: radial-gradient(circle, #fff7a0 0%, #ffd93d 40%, #f6b026 70%, transparent 100%);
        box-shadow: 0 0 120px rgba(255, 217, 61, 0.6), 0 0 200px rgba(255, 217, 61, 0.2);
        animation: sunPulse 3s ease-in-out infinite;
    }
    .bg-noon .tree-noon {
        position: absolute;
        bottom: 5%;
        font-size: 50px;
        opacity: 0.2;
    }
    .bg-noon .tree-noon1 { left: 3%; }
    .bg-noon .tree-noon2 { right: 5%; font-size: 60px; }

    /* 午后背景 */
    .bg-afternoon {
        background: linear-gradient(170deg, #4facfe 0%, #7ec8e3 30%, #f5c882 60%, #fce8b0 85%);
    }
    .bg-afternoon .afternoon-sun {
        position: absolute;
        top: 15%;
        right: 10%;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: radial-gradient(circle, #ffeaa7 0%, #fdcb6e 50%, #f6b026 80%, transparent 100%);
        box-shadow: 0 0 100px rgba(253, 203, 110, 0.4);
        animation: sunPulse 4s ease-in-out infinite;
    }
    .bg-afternoon .tree-afternoon {
        position: absolute;
        bottom: 5%;
        font-size: 50px;
        opacity: 0.25;
    }
    .bg-afternoon .tree-afternoon1 { left: 5%; }
    .bg-afternoon .tree-afternoon2 { right: 8%; font-size: 60px; }

    /* 黄昏背景（傍晚） */
    .bg-dusk {
        background: linear-gradient(170deg, #2d1b69 0%, #5a2d7a 20%, #c77d5a 50%, #f5c882 75%, #fce8b0 95%);
    }
    .bg-dusk .dusk-moon {
        position: absolute;
        top: 10%;
        right: 15%;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: radial-gradient(circle at 35% 35%, #f5f0d7 0%, #e8dca8 60%, #d4c48a 100%);
        box-shadow: 0 0 60px rgba(232, 220, 168, 0.2);
    }
    .bg-dusk .dusk-stars {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        pointer-events: none;
    }
    .bg-dusk .dusk-star {
        position: absolute;
        border-radius: 50%;
        background: #fff;
        animation: starTwinkle var(--duration) ease-in-out infinite;
    }
    .bg-dusk .dusk-star1 { width: 2px; height: 2px; top: 5%; left: 10%; --duration: 3s; }
    .bg-dusk .dusk-star2 { width: 2.5px; height: 2.5px; top: 8%; left: 30%; --duration: 2.5s; }
    .bg-dusk .dusk-star3 { width: 1.5px; height: 1.5px; top: 3%; left: 55%; --duration: 4s; }
    .bg-dusk .dusk-star4 { width: 2px; height: 2px; top: 12%; left: 75%; --duration: 3.5s; }
    .bg-dusk .dusk-star5 { width: 2.5px; height: 2.5px; top: 6%; left: 88%; --duration: 2.8s; }
    .bg-dusk .tree-dusk {
        position: absolute;
        bottom: 3%;
        font-size: 45px;
        opacity: 0.15;
    }
    .bg-dusk .tree-dusk1 { left: 3%; }
    .bg-dusk .tree-dusk2 { right: 5%; }

    /* 日间背景 */
    .bg-day {
        background: linear-gradient(170deg, #4facfe 0%, #00f2fe 100%);
    }
    .bg-day::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 45%;
        background: linear-gradient(0deg, #2d8a4e 0%, #4caf50 30%, transparent 100%);
        border-radius: 0 0 50% 50% / 0 0 30% 30%;
    }
    .bg-day .sun {
        position: absolute;
        top: 12%;
        right: 15%;
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: radial-gradient(circle, #fff7a0 0%, #ffd93d 40%, #f6b026 70%, transparent 100%);
        box-shadow: 0 0 80px rgba(255, 217, 61, 0.6), 0 0 160px rgba(255, 217, 61, 0.3);
        animation: sunPulse 4s ease-in-out infinite;
    }
    .bg-day .cloud {
        position: absolute;
        background: rgba(255, 255, 255, 0.7);
        border-radius: 50px;
        animation: cloudFloat 20s linear infinite;
    }
    .bg-day .cloud1 { width: 120px; height: 40px; top: 8%; left: 5%; animation-duration: 25s; }
    .bg-day .cloud2 { width: 80px; height: 30px; top: 18%; left: 60%; animation-duration: 18s; animation-delay: -5s; }
    .bg-day .cloud3 { width: 100px; height: 35px; top: 5%; left: 35%; animation-duration: 22s; animation-delay: -10s; }
    .bg-day .tree {
        position: absolute;
        bottom: 8%;
        font-size: 60px;
        opacity: 0.6;
        filter: drop-shadow(0 4px 20px rgba(0,0,0,0.1));
    }
    .bg-day .tree1 { left: 5%; font-size: 50px; }
    .bg-day .tree2 { left: 18%; font-size: 70px; opacity: 0.5; }
    .bg-day .tree3 { right: 8%; font-size: 55px; }
    .bg-day .tree4 { right: 22%; font-size: 65px; opacity: 0.5; }
    .bg-day .grass {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 60px;
        background: linear-gradient(0deg, #2d8a4e 0%, #4caf50 60%, transparent 100%);
        border-radius: 0 0 50% 50% / 0 0 100% 100%;
    }

    /* 早晨背景 */
    .bg-morning {
        background: linear-gradient(170deg, #fddb92 0%, #d1fdff 100%);
    }
    .bg-morning .morning-sun {
        position: absolute;
        bottom: 30%;
        left: 15%;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: radial-gradient(circle, #fff7a0 0%, #ffd93d 50%, #f6b026 80%, transparent 100%);
        box-shadow: 0 0 80px rgba(255, 217, 61, 0.4);
        animation: sunRise 8s ease-in-out infinite;
    }
    .bg-morning .morning-dew {
        position: absolute;
        bottom: 5%;
        left: 0;
        right: 0;
        height: 80px;
        background: linear-gradient(0deg, rgba(76, 175, 80, 0.3) 0%, transparent 100%);
        border-radius: 0 0 50% 50% / 0 0 40% 40%;
    }
    .bg-morning .tree-morning {
        position: absolute;
        bottom: 10%;
        font-size: 50px;
        opacity: 0.3;
        filter: drop-shadow(0 4px 20px rgba(0,0,0,0.05));
    }
    .bg-morning .tree-morning1 { left: 8%; }
    .bg-morning .tree-morning2 { right: 10%; font-size: 60px; opacity: 0.25; }

    /* 黄昏背景（日落） */
    .bg-sunset {
        background: linear-gradient(170deg, #ff6b35 0%, #f7931e 30%, #ffd93d 55%, #4facfe 85%);
    }
    .bg-sunset .sunset-sun {
        position: absolute;
        bottom: 25%;
        left: 50%;
        transform: translateX(-50%);
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: radial-gradient(circle, #ff6b35 0%, #ff4500 50%, transparent 100%);
        box-shadow: 0 0 120px rgba(255, 69, 0, 0.4), 0 0 200px rgba(255, 69, 0, 0.2);
        animation: sunsetGlow 3s ease-in-out infinite;
    }
    .bg-sunset .cloud-sunset {
        position: absolute;
        background: rgba(255, 200, 150, 0.5);
        border-radius: 50px;
        animation: cloudFloat 25s linear infinite;
    }
    .bg-sunset .cloud-sunset1 { width: 150px; height: 45px; top: 10%; left: 5%; }
    .bg-sunset .cloud-sunset2 { width: 100px; height: 35px; top: 20%; right: 10%; animation-duration: 20s; }
    .bg-sunset .cloud-sunset3 { width: 120px; height: 40px; top: 5%; left: 40%; animation-duration: 22s; animation-delay: -8s; }
    .bg-sunset .tree-sunset {
        position: absolute;
        bottom: 5%;
        font-size: 45px;
        opacity: 0.2;
    }
    .bg-sunset .tree-sunset1 { left: 5%; }
    .bg-sunset .tree-sunset2 { right: 8%; }

    /* 夜间背景 */
    .bg-night {
        background: linear-gradient(180deg, #0a0e27 0%, #1a1a3e 40%, #2d1b4e 70%, #1a0a2e 100%);
    }
    .bg-night .moon {
        position: absolute;
        top: 10%;
        right: 18%;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: radial-gradient(circle at 35% 35%, #f5f0d7 0%, #e8dca8 40%, #d4c48a 70%, #b8a870 100%);
        box-shadow: 0 0 60px rgba(232, 220, 168, 0.3), 0 0 120px rgba(232, 220, 168, 0.1);
        animation: moonGlow 6s ease-in-out infinite;
    }
    .bg-night .moon::after {
        content: '';
        position: absolute;
        top: 12px;
        left: 20px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: rgba(180, 160, 100, 0.3);
        box-shadow: 30px 15px 0 4px rgba(180, 160, 100, 0.2), 10px 35px 0 6px rgba(180, 160, 100, 0.15);
    }
    .bg-night .stars {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        pointer-events: none;
    }
    .bg-night .star {
        position: absolute;
        border-radius: 50%;
        background: #fff;
        animation: starTwinkle var(--duration) ease-in-out infinite;
    }
    .bg-night .star1 { width: 2px; height: 2px; top: 5%; left: 10%; --duration: 3s; }
    .bg-night .star2 { width: 3px; height: 3px; top: 8%; left: 25%; --duration: 2.5s; }
    .bg-night .star3 { width: 1.5px; height: 1.5px; top: 3%; left: 45%; --duration: 4s; }
    .bg-night .star4 { width: 2.5px; height: 2.5px; top: 12%; left: 60%; --duration: 3.5s; }
    .bg-night .star5 { width: 2px; height: 2px; top: 6%; left: 78%; --duration: 2.8s; }
    .bg-night .star6 { width: 3px; height: 3px; top: 15%; left: 85%; --duration: 3.2s; }
    .bg-night .star7 { width: 1.5px; height: 1.5px; top: 20%; left: 5%; --duration: 4.5s; }
    .bg-night .star8 { width: 2px; height: 2px; top: 18%; left: 50%; --duration: 2.2s; }
    .bg-night .star9 { width: 3px; height: 3px; top: 25%; left: 70%; --duration: 3.8s; }
    .bg-night .star10 { width: 2px; height: 2px; top: 30%; left: 15%; --duration: 3s; }
    .bg-night .tree-night {
        position: absolute;
        bottom: 0;
        font-size: 50px;
        opacity: 0.2;
        filter: drop-shadow(0 0 20px rgba(100, 80, 200, 0.2));
    }
    .bg-night .tree-night1 { left: 3%; font-size: 45px; }
    .bg-night .tree-night2 { right: 5%; font-size: 55px; }
    .bg-night .ground-night {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 30px;
        background: linear-gradient(0deg, #0a0a1a 0%, transparent 100%);
    }

    /* ---------- 动画 ---------- */
    @keyframes sunPulse {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.05); opacity: 0.9; }
    }
    @keyframes sunRise {
        0%, 100% { transform: translateY(0) scale(1); opacity: 0.7; }
        50% { transform: translateY(-20px) scale(1.08); opacity: 1; }
    }
    @keyframes moonGlow {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.03); opacity: 0.9; }
    }
    @keyframes sunsetGlow {
        0%, 100% { transform: translateX(-50%) scale(1); opacity: 1; }
        50% { transform: translateX(-50%) scale(1.05); opacity: 0.85; }
    }
    @keyframes starTwinkle {
        0%, 100% { opacity: 0.2; transform: scale(1); }
        50% { opacity: 1; transform: scale(1.3); }
    }
    @keyframes cloudFloat {
        0% { transform: translateX(-100px); opacity: 0; }
        10% { opacity: 1; }
        90% { opacity: 1; }
        100% { transform: translateX(calc(100vw + 100px)); opacity: 0; }
    }

    /* ---------- 登录卡片 ---------- */
    .login-card {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 420px;
        padding: 40px 32px;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15), 0 0 0 1px rgba(255, 255, 255, 0.1);
        transition: background 0.8s ease, box-shadow 0.8s ease;
    }

    body.night-mode .login-card {
        background: rgba(20, 20, 50, 0.88);
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.05);
    }
    body.night-mode .login-card .login-brand h1 { color: #e8e0c8; }
    body.night-mode .login-card .login-brand p { color: #9a8ab0; }
    body.night-mode .login-card .form-group label { color: #c8c0d8; }
    body.night-mode .login-card .form-group input {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.1);
        color: #e8e0d0;
    }
    body.night-mode .login-card .form-group input::placeholder { color: #6a6a8a; }
    body.night-mode .login-card .login-options { color: #a8a0b8; }
    body.night-mode .login-card .login-options a { color: #7a8af0; }
    body.night-mode .login-card .login-footer { color: #a8a0b8; }
    body.night-mode .login-card .login-footer a { color: #7a8af0; }
    body.night-mode .login-card .login-error {
        background: rgba(220, 38, 38, 0.2);
        color: #f87171;
        border-color: rgba(220, 38, 38, 0.2);
    }

    .login-brand { text-align: center; margin-bottom: 28px; }
    .login-logo { font-size: 48px; font-weight: 700; color: #2f6fed; margin-bottom: 4px; display: inline-block; }
    .login-logo-img { max-height: 60px; max-width: 180px; margin-bottom: 8px; display: inline-block; border-radius: 8px; }
    .login-brand h1 { font-size: 24px; margin: 0; color: #1f2937; font-weight: 700; }
    .login-brand p { font-size: 14px; color: #6b7280; margin: 4px 0 0; }

    .login-form .form-group { margin-bottom: 16px; }
    .login-form .form-group label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 4px; }
    .login-form .form-group input {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        font-size: 15px;
        transition: 0.25s;
        background: #fff;
        color: #1f2937;
        box-sizing: border-box;
    }
    .login-form .form-group input:focus {
        border-color: #2f6fed;
        outline: none;
        box-shadow: 0 0 0 3px rgba(47, 111, 237, 0.15);
    }

    .login-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        color: #6b7280;
        margin-bottom: 20px;
    }
    .login-options a { color: #2f6fed; text-decoration: none; }
    .login-options a:hover { text-decoration: underline; }

    .login-btn {
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 10px;
        font-size: 16px;
        font-weight: 700;
        color: #fff;
        background: linear-gradient(135deg, #2f6fed, #1e4fb0);
        cursor: pointer;
        transition: 0.25s;
    }
    .login-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(47, 111, 237, 0.35); }
    .login-btn:active { transform: translateY(0); }

    .login-error {
        padding: 10px 14px;
        background: #fdeaea;
        color: #dc2626;
        border-radius: 10px;
        margin-bottom: 16px;
        border: 1px solid #fcd4d4;
        font-size: 14px;
    }

    .login-footer {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
        color: #6b7280;
    }
    .login-footer a { color: #2f6fed; text-decoration: none; font-weight: 600; }
    .login-footer a:hover { text-decoration: underline; }

    /* 测试账号弹窗按钮 */
    .test-account-btn {
        display: inline-block;
        margin-top: 12px;
        padding: 6px 16px;
        background: rgba(47, 111, 237, 0.1);
        border: 1px dashed #2f6fed;
        border-radius: 20px;
        font-size: 12px;
        color: #2f6fed;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
    }
    .test-account-btn:hover {
        background: rgba(47, 111, 237, 0.2);
    }

    /* 测试账号弹窗 */
    .test-modal {
        display: none;
        position: fixed;
        left: 0;
        top: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 16px;
        backdrop-filter: blur(4px);
    }
    .test-modal.show {
        display: flex;
    }
    .test-modal-content {
        background: #fff;
        border-radius: 16px;
        padding: 28px 32px;
        max-width: 480px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        animation: modalIn 0.25s ease;
    }
    body.night-mode .test-modal-content {
        background: #1e293b;
        color: #e2e8f0;
    }
    .test-modal-content h3 {
        margin: 0 0 16px 0;
        font-size: 18px;
        color: #1f2937;
        text-align: center;
    }
    body.night-mode .test-modal-content h3 {
        color: #e2e8f0;
    }
    .test-modal-content .close-btn {
        float: right;
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #9ca3af;
        padding: 0 4px;
    }
    .test-modal-content .close-btn:hover {
        color: #1f2937;
    }
    body.night-mode .test-modal-content .close-btn:hover {
        color: #e2e8f0;
    }
    .test-account-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 14px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 13px;
        cursor: pointer;
        transition: 0.15s;
        border-radius: 6px;
    }
    body.night-mode .test-account-item {
        border-bottom-color: #334155;
    }
    .test-account-item:hover {
        background: #f0f4ff;
    }
    body.night-mode .test-account-item:hover {
        background: #1a2332;
    }
    .test-account-item .role-tag {
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    .test-account-item .role-tag.student { background: #eef3ff; color: #2f6fed; }
    .test-account-item .role-tag.parent { background: #e7f6ee; color: #16a34a; }
    .test-account-item .role-tag.school { background: #fef3c7; color: #d97706; }
    .test-account-item .role-tag.training { background: #ede9fe; color: #7c3aed; }
    body.night-mode .test-account-item .role-tag.student { background: #1a2332; color: #60a5fa; }
    body.night-mode .test-account-item .role-tag.parent { background: #1a2332; color: #4ade80; }
    body.night-mode .test-account-item .role-tag.school { background: #1a2332; color: #fbbf24; }
    body.night-mode .test-account-item .role-tag.training { background: #1a2332; color: #a78bfa; }
    .test-account-item .copy-hint {
        font-size: 11px;
        color: #6b7280;
        margin-left: 8px;
    }
    body.night-mode .test-account-item .copy-hint {
        color: #94a3b8;
    }
    .test-modal-content .test-note {
        font-size: 12px;
        color: #6b7280;
        text-align: center;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #e5e7eb;
    }
    body.night-mode .test-modal-content .test-note {
        color: #94a3b8;
        border-top-color: #334155;
    }

    @keyframes modalIn {
        from { opacity: 0; transform: scale(0.95) translateY(-20px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }

    /* 状态栏 - 时间 + 天气 + 月相 */
    .status-bar {
        position: fixed;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 8px 22px;
        border-radius: 30px;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.9);
        background: rgba(0, 0, 0, 0.35);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        font-weight: 500;
        letter-spacing: 0.3px;
        pointer-events: none;
        transition: opacity 0.8s ease;
        flex-wrap: wrap;
        justify-content: center;
    }
    body.night-mode .status-bar {
        background: rgba(0, 0, 0, 0.5);
        color: rgba(255, 255, 255, 0.8);
    }
    .status-bar .separator {
        opacity: 0.25;
        font-size: 10px;
    }
    .status-bar .weather-info {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .status-bar .weather-info .temp {
        font-weight: 600;
    }
    .status-bar .moon-display {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .status-bar .moon-display .moon-icon {
        width: 28px;
        height: 28px;
        display: inline-block;
        flex-shrink: 0;
    }
    .status-bar .moon-display .moon-icon svg {
        width: 100%;
        height: 100%;
    }
    .status-bar .moon-display .moon-name {
        font-size: 12px;
        opacity: 0.85;
        white-space: nowrap;
    }
    .status-bar .moon-display .moon-detail {
        font-size: 10px;
        opacity: 0.55;
        display: none;
    }

    @media (max-width: 480px) {
        .login-card { padding: 28px 20px; margin: 10px; border-radius: 16px; }
        .login-logo { font-size: 36px; }
        .login-logo-img { max-height: 45px; max-width: 140px; }
        .login-brand h1 { font-size: 20px; }
        .status-bar { font-size: 11px; padding: 5px 14px; bottom: 12px; gap: 8px; }
        .status-bar .moon-display .moon-icon { width: 20px; height: 20px; }
        .status-bar .moon-display .moon-name { font-size: 10px; }
        .status-bar .separator { display: none; }
        .bg-day .sun { width: 50px; height: 50px; top: 8%; right: 10%; }
        .bg-night .moon { width: 45px; height: 45px; top: 6%; right: 12%; }
        .bg-sunset .sunset-sun { width: 60px; height: 60px; bottom: 30%; }
        .test-modal-content { padding: 20px; }
        .test-account-item { flex-wrap: wrap; gap: 4px; }
        .bg-day .tree { font-size: 30px !important; }
        .bg-night .tree-night { font-size: 30px !important; }
        .bg-morning .tree-morning { font-size: 30px !important; }
        .bg-afternoon .tree-afternoon { font-size: 30px !important; }
        .bg-dusk .tree-dusk { font-size: 28px !important; }
        .bg-sunset .tree-sunset { font-size: 28px !important; }
        .bg-noon .tree-noon { font-size: 28px !important; }
    }
    @media (min-width: 481px) and (max-width: 768px) {
        .login-card { padding: 32px 24px; }
        .login-logo-img { max-height: 50px; max-width: 160px; }
        .bg-day .sun { width: 60px; height: 60px; }
        .bg-night .moon { width: 55px; height: 55px; }
        .bg-sunset .sunset-sun { width: 75px; height: 75px; }
        .status-bar .moon-display .moon-detail { display: none; }
        .bg-day .tree { font-size: 40px !important; }
        .bg-night .tree-night { font-size: 35px !important; }
    }
    @media (min-width: 769px) {
        .status-bar .moon-display .moon-detail { display: inline; }
    }
        /* ============================================================
       版权信息
       ============================================================ */
    .footpad {
        position: relative;
        z-index: 1;
        width: 100%;
        margin-top: 0;
    }
    .footpad div {
        text-align: center;
        padding: 16px 0;
        font-size: 12px;
        color: #6b7280;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        margin-top: 0;
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 0 0 12px 12px;
    }
    .footpad a {
        color: #6b7280;
        text-decoration: none;
        transition: 0.2s;
    }
    .footpad a:hover {
        color: #2f6fed;
        text-decoration: underline;
    }
    body.night-mode .footpad div {
        color: #a8a0b8;
        border-top-color: rgba(255, 255, 255, 0.05);
        background: rgba(0, 0, 0, 0.2);
    }
    body.night-mode .footpad a {
        color: #a8a0b8;
    }
    body.night-mode .footpad a:hover {
        color: #7a8af0;
    }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- 动态背景层 -->
        <div class="login-bg <?= $bgClass ?>" id="loginBg">
            <?php if ($bgClass === 'bg-day'): ?>
            <div class="sun"></div>
            <div class="cloud cloud1"></div>
            <div class="cloud cloud2"></div>
            <div class="cloud cloud3"></div>
            <div class="tree tree1">🌳</div>
            <div class="tree tree2">🌲</div>
            <div class="tree tree3">🌳</div>
            <div class="tree tree4">🌲</div>
            <div class="grass"></div>
            <?php elseif ($bgClass === 'bg-night'): ?>
            <div class="moon"></div>
            <div class="stars">
                <div class="star star1"></div>
                <div class="star star2"></div>
                <div class="star star3"></div>
                <div class="star star4"></div>
                <div class="star star5"></div>
                <div class="star star6"></div>
                <div class="star star7"></div>
                <div class="star star8"></div>
                <div class="star star9"></div>
                <div class="star star10"></div>
            </div>
            <div class="tree-night tree-night1">🌲</div>
            <div class="tree-night tree-night2">🌲</div>
            <div class="ground-night"></div>
            <?php elseif ($bgClass === 'bg-sunset'): ?>
            <div class="sunset-sun"></div>
            <div class="cloud-sunset cloud-sunset1"></div>
            <div class="cloud-sunset cloud-sunset2"></div>
            <div class="cloud-sunset cloud-sunset3"></div>
            <div class="tree-sunset tree-sunset1">🌳</div>
            <div class="tree-sunset tree-sunset2">🌲</div>
            <?php elseif ($bgClass === 'bg-morning'): ?>
            <div class="morning-sun"></div>
            <div class="morning-dew"></div>
            <div class="tree-morning tree-morning1">🌳</div>
            <div class="tree-morning tree-morning2">🌲</div>
            <?php elseif ($bgClass === 'bg-dawn'): ?>
            <div class="dawn-sun"></div>
            <div class="dawn-cloud dawn-cloud1"></div>
            <div class="dawn-cloud dawn-cloud2"></div>
            <?php elseif ($bgClass === 'bg-noon'): ?>
            <div class="noon-sun"></div>
            <div class="tree-noon tree-noon1">🌳</div>
            <div class="tree-noon tree-noon2">🌲</div>
            <?php elseif ($bgClass === 'bg-afternoon'): ?>
            <div class="afternoon-sun"></div>
            <div class="tree-afternoon tree-afternoon1">🌳</div>
            <div class="tree-afternoon tree-afternoon2">🌳</div>
            <?php elseif ($bgClass === 'bg-dusk'): ?>
            <div class="dusk-moon"></div>
            <div class="dusk-stars">
                <div class="dusk-star dusk-star1"></div>
                <div class="dusk-star dusk-star2"></div>
                <div class="dusk-star dusk-star3"></div>
                <div class="dusk-star dusk-star4"></div>
                <div class="dusk-star dusk-star5"></div>
            </div>
            <div class="tree-dusk tree-dusk1">🌳</div>
            <div class="tree-dusk tree-dusk2">🌲</div>
            <?php endif; ?>
        </div>

        <div class="login-card">
            <div class="login-brand">
                <?php if ($logo): ?>
                <img src="<?= h($logo) ?>" alt="<?= h($siteName) ?>" class="login-logo-img">
                <?php else: ?>
                <div class="login-logo">∑</div>
                <?php endif; ?>
                <h1><?= h($siteName) ?></h1>
                <p>中小学数学技巧教练</p>
            </div>

            <?php if ($error): ?>
            <div class="login-error"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label>用户名或邮箱</label>
                    <input type="text" name="username" required placeholder="请输入用户名或邮箱" autofocus>
                </div>
                <div class="form-group">
                    <label>密码</label>
                    <input type="password" name="password" required placeholder="请输入密码">
                </div>
                <div class="login-options">
                    <label><input type="checkbox" name="remember"> 记住我</label>
                    <a href="?route=forgot">忘记密码？</a>
                </div>
                <button type="submit" class="login-btn">登 录</button>
            </form>

            <div style="text-align:center;">
                <button class="test-account-btn" onclick="showTestAccounts()">🔑 测试账号登录</button>
            </div>

            <div class="login-footer">
                还没有账号？<a href="?route=register">立即注册</a>
                <br>
                <a href="/help.html" target="_blank">📖 使用帮助</a>·<a href="https://my.feishu.cn/wiki/Sfi9w0TcbiHIuMkwahhcsBR3ntf" target="_blank">📖 使用文档</a>
            </div>
        </div>

        <!-- 测试账号弹窗 -->
        <div class="test-modal" id="testModal">
            <div class="test-modal-content">
                <button class="close-btn" onclick="closeTestAccounts()">&times;</button>
                <h3>🔑 测试账号</h3>
                <div style="margin-bottom:6px;">
                    <div class="test-account-item" onclick="fillLogin('test', '123456789')">
                        <span><strong>test</strong><span class="copy-hint">密码: 123456789</span></span>
                        <span class="role-tag student">学生</span>
                    </div>
                    <div class="test-account-item" onclick="fillLogin('test1', '123456789')">
                        <span><strong>test1</strong><span class="copy-hint">密码: 123456789</span></span>
                        <span class="role-tag parent">家长</span>
                    </div>
                    <div class="test-account-item" onclick="fillLogin('test2', '123456789')">
                        <span><strong>test2</strong><span class="copy-hint">密码: 123456789</span></span>
                        <span class="role-tag school">学校</span>
                    </div>
                    <div class="test-account-item" onclick="fillLogin('test3', '123456789')">
                        <span><strong>test3</strong><span class="copy-hint">密码: 123456789</span></span>
                        <span class="role-tag training">培训机构</span>
                    </div>
                </div>
                <div style="font-size:12px;color:#6b7280;text-align:center;padding:6px 0;">
                    💡 点击账号自动填入，也可在用户名后加 <code>@2li.xyz</code> 登录(仅限测试账号)
                </div>
                <div class="test-note">
                    点击账号自动填入，点击登录按钮即可
                </div>
            </div>
        </div>

        <!-- 状态栏：时间 + 天气 + 月相 -->
        <div class="status-bar" id="statusBar">
            <span id="timeDisplay"><?= $timeLabel ?></span>
            <span class="separator">|</span>
            <span class="moon-display" id="moonDisplay">
                <span class="moon-icon"><?= $moonSVG ?></span>
                <span class="moon-name"><?= $moonEmoji ?> <?= $moonPhase ?></span>
                <span class="moon-detail"><?= $moonDesc ?></span>
            </span>
            <span class="separator">|</span>
            <span class="weather-info" id="weatherDisplay">
                <span id="weatherIcon"><?= $weatherIcon ?></span>
                <span class="temp" id="weatherTemp"><?= $weatherTemp ?></span>
                <span id="weatherCondition"><?= $weatherCondition ?></span>
                <span style="opacity:0.5;font-size:11px;" id="weatherLocation"><?= $weatherLocation ?></span>
            </span>
        </div>
    </div>
    <!-- ============================================================
    版权信息
    ============================================================ -->
    <?php 
    // 获取版权信息
    $icpNumber = getSetting('icp_number') ?: ICP_NUMBER;
    $siteNameFooter = getSetting('site_name') ?: SITE_NAME;
    ?>
    <footer class="footpad">
        <div style="text-align:center;padding:16px 0;font-size:12px;color:#6b7280;border-top:1px solid #e5e7eb;margin-top:20px;">
            <a href="https://www.2li.xyz/" title="而立居" target="_blank" style="color:#6b7280;text-decoration:none;">而立居</a> 
            <?= date('Y') ?> &copy; <?= h($siteNameFooter) ?> 
            <?php if ($icpNumber): ?>
            · <a href="https://beian.miit.gov.cn/" target="_blank" style="color:#6b7280;text-decoration:none;"><?= h($icpNumber) ?></a>
            <?php endif; ?>
            · <a href="/help.html" target="_blank">📖 使用帮助</a>
        </div>
    </footer>
    <script>
    // ============================================================
    // 登录页面 - 12时段自适应 + 天气 + 月相
    // ============================================================
    (function() {
        'use strict';

        var TIME_SLOTS = [
            { start: 0, end: 2, label: '🌙 深夜 · 万籁俱寂', bgClass: 'bg-night' },
            { start: 2, end: 5, label: '🌃 凌晨 · 星光点点', bgClass: 'bg-night' },
            { start: 5, end: 7, label: '🌅 黎明 · 东方既白', bgClass: 'bg-dawn' },
            { start: 7, end: 9, label: '🌤 早晨 · 清新晨光', bgClass: 'bg-morning' },
            { start: 9, end: 11, label: '☀️ 上午 · 阳光明媚', bgClass: 'bg-day' },
            { start: 11, end: 13, label: '🌞 中午 · 烈日当空', bgClass: 'bg-noon' },
            { start: 13, end: 15, label: '☀️ 午后 · 暖阳和煦', bgClass: 'bg-afternoon' },
            { start: 15, end: 17, label: '🌤 下午 · 斜阳微醺', bgClass: 'bg-day' },
            { start: 17, end: 19, label: '🌇 黄昏 · 落日熔金', bgClass: 'bg-sunset' },
            { start: 19, end: 21, label: '🌆 傍晚 · 华灯初上', bgClass: 'bg-dusk' },
            { start: 21, end: 23, label: '🌙 夜晚 · 月明星稀', bgClass: 'bg-night' },
            { start: 23, end: 24, label: '🌙 深夜 · 夜深人静', bgClass: 'bg-night' }
        ];

        function getCurrentTimeSlot() {
            var now = new Date();
            var hours = now.getHours();
            var minutes = now.getMinutes();
            var totalMinutes = hours * 60 + minutes;
            
            for (var i = 0; i < TIME_SLOTS.length; i++) {
                var slot = TIME_SLOTS[i];
                var startMin = slot.start * 60;
                var endMin = slot.end * 60;
                
                if (slot.end < slot.start) {
                    if (totalMinutes >= startMin || totalMinutes < endMin) {
                        return slot;
                    }
                } else {
                    if (totalMinutes >= startMin && totalMinutes < endMin) {
                        return slot;
                    }
                }
            }
            return TIME_SLOTS[0];
        }

        function updateTimeAndBackground() {
            var slot = getCurrentTimeSlot();
            var container = document.querySelector('.login-container');
            if (!container) return;
            
            var bg = document.getElementById('loginBg');
            if (bg) {
                bg.className = 'login-bg ' + slot.bgClass;
            }
            
            var timeDisplay = document.getElementById('timeDisplay');
            if (timeDisplay) {
                var now = new Date();
                var hours = String(now.getHours()).padStart(2, '0');
                var minutes = String(now.getMinutes()).padStart(2, '0');
                timeDisplay.textContent = slot.label + '  ·  ' + hours + ':' + minutes;
            }
            
            var isNight = (slot.bgClass === 'bg-night' || slot.bgClass === 'bg-dusk' || slot.bgClass === 'bg-dawn');
            document.body.classList.toggle('night-mode', isNight);
        }

        function updateWeather() {
            fetch('api/weather.php')
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data.success) {
                        var icon = document.getElementById('weatherIcon');
                        var temp = document.getElementById('weatherTemp');
                        var condition = document.getElementById('weatherCondition');
                        var location = document.getElementById('weatherLocation');
                        if (icon) icon.textContent = data.icon || '🌤';
                        if (temp) temp.textContent = data.temp || '--';
                        if (condition) condition.textContent = data.condition || '--';
                        if (location) location.textContent = data.location || '--';
                    }
                })
                .catch(function() {});
        }

        function updateMoon() {
            fetch('api/moon.php')
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data.success) {
                        var moonDisplay = document.getElementById('moonDisplay');
                        if (moonDisplay) {
                            moonDisplay.innerHTML = `
                                <span class="moon-icon">${data.svg}</span>
                                <span class="moon-name">${data.phase_emoji} ${data.phase}</span>
                                <span class="moon-detail">${data.phase_desc}</span>
                            `;
                        }
                    }
                })
                .catch(function() {});
        }

        // ============================================================
        // 测试账号功能
        // ============================================================
        window.showTestAccounts = function() {
            document.getElementById('testModal').classList.add('show');
        };

        window.closeTestAccounts = function() {
            document.getElementById('testModal').classList.remove('show');
        };

        window.fillLogin = function(username, password) {
            var usernameInput = document.querySelector('input[name="username"]');
            var passwordInput = document.querySelector('input[name="password"]');
            if (usernameInput) usernameInput.value = username;
            if (passwordInput) passwordInput.value = password;
            closeTestAccounts();
            setTimeout(function() {
                var form = document.querySelector('.login-form');
                if (form) form.submit();
            }, 300);
        };

        document.getElementById('testModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTestAccounts();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeTestAccounts();
            }
        });

        setInterval(updateTimeAndBackground, 60000);
        setInterval(updateWeather, 600000);
        setInterval(updateMoon, 3600000);
        
        updateTimeAndBackground();
        updateWeather();
        updateMoon();
    })();
    </script>
</body>
</html>