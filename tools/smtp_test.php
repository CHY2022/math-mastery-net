<?php
/**
 * SMTP 连接检测工具
 * 用于诊断邮件发送失败的原因
 * 访问: http://yourdomain.com/tools/smtp_test.php
 */

// 设置执行时间不限
set_time_limit(0);

// 加载配置
require_once '../config/database.php';
require_once '../includes/functions.php';

// 获取SMTP设置
$smtp_host = getSetting('smtp_host', '');
$smtp_port = getSetting('smtp_port', '587');
$smtp_username = getSetting('smtp_username', '');
$smtp_password = getSetting('smtp_password', '');
$smtp_from = getSetting('smtp_from', '');
$smtp_secure = getSetting('smtp_secure', 'tls');

$test_result = '';
$test_email = '';

// 处理测试请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_settings') {
        // 更新设置
        $smtp_host = trim($_POST['smtp_host'] ?? '');
        $smtp_port = trim($_POST['smtp_port'] ?? '587');
        $smtp_username = trim($_POST['smtp_username'] ?? '');
        $smtp_password = trim($_POST['smtp_password'] ?? '');
        $smtp_from = trim($_POST['smtp_from'] ?? '');
        $smtp_secure = $_POST['smtp_secure'] ?? 'tls';
        
        // 保存到数据库
        $pdo = getDB();
        $updates = [
            'smtp_host' => $smtp_host,
            'smtp_port' => $smtp_port,
            'smtp_username' => $smtp_username,
            'smtp_password' => $smtp_password,
            'smtp_from' => $smtp_from,
            'smtp_secure' => $smtp_secure
        ];
        foreach ($updates as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO site_settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
            $stmt->execute([$key, $value, $value]);
        }
        $test_result = '✅ 设置已保存';
    }
    
    if ($action === 'test_connection') {
        $test_email = trim($_POST['test_email'] ?? '');
        if (empty($test_email)) {
            $test_result = '❌ 请输入测试邮箱';
        } else {
            $test_result = testSmtpConnection($smtp_host, $smtp_port, $smtp_username, $smtp_password, $smtp_from, $smtp_secure, $test_email);
        }
    }
}

/**
 * 测试SMTP连接
 */
function testSmtpConnection($host, $port, $username, $password, $from, $secure, $to) {
    $results = [];
    
    // 1. 检查基本参数
    $results[] = '=== SMTP 诊断开始 ===';
    $results[] = '时间: ' . date('Y-m-d H:i:s');
    $results[] = '--- 配置信息 ---';
    $results[] = 'SMTP 服务器: ' . ($host ?: '❌ 未设置');
    $results[] = '端口: ' . ($port ?: '❌ 未设置');
    $results[] = '加密方式: ' . ($secure ?: '无');
    $results[] = '用户名: ' . ($username ?: '❌ 未设置');
    $results[] = '发件人邮箱: ' . ($from ?: '❌ 未设置');
    $results[] = '测试邮箱: ' . ($to ?: '❌ 未设置');
    $results[] = '--- 开始测试 ---';
    
    // 2. 检查PHP扩展
    if (!extension_loaded('openssl')) {
        $results[] = '❌ OpenSSL 扩展未加载（SSL/TLS 需要）';
    } else {
        $results[] = '✅ OpenSSL 扩展已加载';
    }
    
    if (!extension_loaded('sockets')) {
        $results[] = '⚠️ Sockets 扩展未加载（建议安装）';
    } else {
        $results[] = '✅ Sockets 扩展已加载';
    }
    
    // 3. 检查端口是否可连接
    $results[] = '--- 端口连通性测试 ---';
    $conn = @fsockopen($host, $port, $errno, $errstr, 10);
    if ($conn) {
        $results[] = "✅ 端口 $port 连接成功";
        fclose($conn);
    } else {
        $results[] = "❌ 端口 $port 连接失败: $errstr ($errno)";
        $results[] = '⚠️ 可能原因: 防火墙阻止、服务器未启动、端口错误';
        return implode("\n", $results);
    }
    
    // 4. 尝试发送测试邮件
    $results[] = '--- 发送测试邮件 ---';
    
    // 使用PHPMailer发送测试邮件
    $mail_result = sendTestMail($host, $port, $username, $password, $from, $secure, $to);
    $results[] = $mail_result;
    
    // 5. 检查邮件日志
    $results[] = '--- 最近邮件日志 ---';
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM email_logs ORDER BY id DESC LIMIT 5");
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($logs) {
            foreach ($logs as $log) {
                $results[] = 'ID: ' . $log['id'] . ' | ' . $log['to_email'] . ' | ' . $log['type'] . ' | ' . $log['status'] . ' | ' . $log['sent_at'];
            }
        } else {
            $results[] = '暂无邮件日志';
        }
    } catch (Exception $e) {
        $results[] = '读取日志失败: ' . $e->getMessage();
    }
    
    $results[] = '=== 诊断结束 ===';
    
    return implode("\n", $results);
}

/**
 * 发送测试邮件（使用PHPMailer）
 */
function sendTestMail($host, $port, $username, $password, $from, $secure, $to) {
    // 检查是否有PHPMailer
    $phpmailer_paths = [
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php',
        __DIR__ . '/../includes/phpmailer/PHPMailer.php'
    ];
    
    $phpmailer_loaded = false;
    foreach ($phpmailer_paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            $phpmailer_loaded = true;
            break;
        }
    }
    
    // 尝试使用PHPMailer
    if ($phpmailer_loaded && class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            
            if ($secure === 'ssl') {
                $mail->SMTPSecure = 'ssl';
            } elseif ($secure === 'tls') {
                $mail->SMTPSecure = 'tls';
            }
            
            $mail->setFrom($from, '系统测试');
            $mail->addAddress($to);
            $mail->Subject = 'SMTP 测试邮件 - ' . date('Y-m-d H:i:s');
            $mail->Body = "这是一封SMTP测试邮件。\n\n";
            $mail->Body .= "发送时间: " . date('Y-m-d H:i:s') . "\n";
            $mail->Body .= "SMTP服务器: $host:$port\n";
            $mail->Body .= "加密方式: $secure\n\n";
            $mail->Body .= "如果您收到此邮件，说明SMTP配置正确。";
            
            $mail->send();
            return '✅ PHPMailer: 邮件发送成功！';
        } catch (Exception $e) {
            return '❌ PHPMailer: ' . $e->getMessage();
        }
    }
    
    // 降级方案：使用mail函数
    $subject = 'SMTP 测试邮件 - ' . date('Y-m-d H:i:s');
    $body = "这是一封SMTP测试邮件。\n\n";
    $body .= "发送时间: " . date('Y-m-d H:i:s') . "\n";
    $body .= "如果您收到此邮件，说明邮件功能正常。";
    
    $headers = "From: $from\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    if (mail($to, $subject, $body, $headers)) {
        return '✅ mail() 函数: 邮件发送成功（使用PHP内置mail函数）';
    } else {
        return '❌ mail() 函数: 发送失败。请检查SMTP配置或安装PHPMailer。';
    }
}

// 重新获取最新设置
$smtp_host = getSetting('smtp_host', '');
$smtp_port = getSetting('smtp_port', '587');
$smtp_username = getSetting('smtp_username', '');
$smtp_password = getSetting('smtp_password', '');
$smtp_from = getSetting('smtp_from', '');
$smtp_secure = getSetting('smtp_secure', 'tls');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>SMTP 诊断工具</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Microsoft YaHei", sans-serif;
            background: #f5f7fa;
            padding: 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,.08);
        }
        h1 {
            font-size: 22px;
            color: #1f2937;
            margin: 0 0 4px 0;
        }
        .subtitle {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .form-group {
            margin-bottom: 12px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #1f2937;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            background: #2f6fed;
            color: #fff;
            transition: 0.2s;
        }
        .btn:hover {
            background: #1e4fb0;
        }
        .btn-danger {
            background: #dc2626;
        }
        .btn-danger:hover {
            background: #b91c1c;
        }
        .btn-success {
            background: #16a34a;
        }
        .btn-success:hover {
            background: #15803d;
        }
        .result-box {
            background: #1e293b;
            color: #e2e8f0;
            padding: 16px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            white-space: pre-wrap;
            word-wrap: break-word;
            max-height: 500px;
            overflow-y: auto;
            margin-top: 12px;
        }
        .result-box .success { color: #4ade80; }
        .result-box .error { color: #f87171; }
        .result-box .warning { color: #fbbf24; }
        .result-box .info { color: #60a5fa; }
        .status-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.ok { background: #e7f6ee; color: #16a34a; }
        .status-badge.fail { background: #fdeaea; color: #dc2626; }
        .mt-12 { margin-top: 12px; }
        .flex { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; }
            .card { padding: 14px 16px; }
        }
    </style>
</head>
<body>

<div class="card">
    <h1>🔧 SMTP 诊断工具</h1>
    <p class="subtitle">检测邮件服务器配置，帮助定位邮件发送失败的原因</p>
</div>

<!-- 设置表单 -->
<div class="card">
    <h3>📋 SMTP 配置</h3>
    <form method="POST">
        <input type="hidden" name="action" value="update_settings">
        <div class="form-row">
            <div class="form-group">
                <label>SMTP 服务器 *</label>
                <input type="text" name="smtp_host" value="<?= htmlspecialchars($smtp_host) ?>" placeholder="smtp.example.com" required>
            </div>
            <div class="form-group">
                <label>端口 *</label>
                <input type="number" name="smtp_port" value="<?= htmlspecialchars($smtp_port) ?>" placeholder="587" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>加密方式</label>
                <select name="smtp_secure">
                    <option value="tls" <?= $smtp_secure === 'tls' ? 'selected' : '' ?>>TLS (推荐)</option>
                    <option value="ssl" <?= $smtp_secure === 'ssl' ? 'selected' : '' ?>>SSL</option>
                    <option value="none" <?= $smtp_secure === 'none' ? 'selected' : '' ?>>无</option>
                </select>
            </div>
            <div class="form-group">
                <label>发件人邮箱 *</label>
                <input type="email" name="smtp_from" value="<?= htmlspecialchars($smtp_from) ?>" placeholder="sender@example.com" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="smtp_username" value="<?= htmlspecialchars($smtp_username) ?>" placeholder="邮箱地址或用户名">
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="smtp_password" value="<?= htmlspecialchars($smtp_password) ?>" placeholder="密码或授权码" autocomplete="off">
            </div>
        </div>
        <div class="flex mt-12">
            <button type="submit" class="btn">💾 保存配置</button>
            <?php if ($test_result && strpos($test_result, '✅ 设置已保存') !== false): ?>
            <span style="color:#16a34a;">✅ 已保存</span>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- 测试表单 -->
<div class="card">
    <h3>📨 发送测试邮件</h3>
    <form method="POST">
        <input type="hidden" name="action" value="test_connection">
        <div class="form-row">
            <div class="form-group">
                <label>测试邮箱 *</label>
                <input type="email" name="test_email" value="<?= htmlspecialchars($test_email) ?>" placeholder="your@email.com" required>
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;">
                <button type="submit" class="btn btn-success" style="width:100%;">🚀 开始诊断</button>
            </div>
        </div>
    </form>
    
    <?php if ($test_result && strpos($test_result, '=== SMTP 诊断开始 ===') !== false): ?>
    <div class="result-box">
        <?php 
        $lines = explode("\n", $test_result);
        foreach ($lines as $line):
            $class = '';
            if (strpos($line, '✅') !== false) $class = 'success';
            elseif (strpos($line, '❌') !== false) $class = 'error';
            elseif (strpos($line, '⚠️') !== false) $class = 'warning';
            elseif (strpos($line, '---') !== false || strpos($line, '===') !== false) $class = 'info';
        ?>
        <div class="<?= $class ?>"><?= htmlspecialchars($line) ?></div>
        <?php endforeach; ?>
    </div>
    <?php elseif ($test_result): ?>
    <div style="margin-top:12px;padding:12px 16px;background:#f8fafc;border-radius:8px;border-left:4px solid #16a34a;">
        <?= nl2br(htmlspecialchars($test_result)) ?>
    </div>
    <?php endif; ?>
</div>

<!-- 常见问题 -->
<div class="card">
    <h3>❓ 常见问题排查</h3>
    <ul style="font-size:14px;color:#374151;line-height:1.8;padding-left:20px;">
        <li><strong>❌ 端口连接失败</strong>：检查防火墙是否开放端口，服务器是否支持外部SMTP</li>
        <li><strong>❌ 认证失败</strong>：检查用户名/密码是否正确，部分邮箱需要<strong>授权码</strong>而非登录密码</li>
        <li><strong>❌ SSL/TLS 错误</strong>：尝试切换加密方式，或检查服务器时间是否正确</li>
        <li><strong>❌ 发送超时</strong>：检查网络连接，或尝试增大超时时间</li>
        <li><strong>⚠️ 邮件被标记为垃圾邮件</strong>：确保发件人邮箱已通过SPF/DKIM验证</li>
    </ul>
    <div style="margin-top:12px;padding:12px 16px;background:#fef3c7;border-radius:8px;border-left:4px solid #f59e0b;font-size:13px;">
        <strong>💡 提示：</strong> 163/QQ邮箱需要使用<strong>授权码</strong>，不是登录密码。<br>
        126/163邮箱：设置 → POP3/SMTP/IMAP → 开启服务 → 获取授权码<br>
        QQ邮箱：设置 → 账户 → POP3/IMAP/SMTP服务 → 生成授权码
    </div>
</div>

<!-- 快速检查 -->
<div class="card">
    <h3>📊 快速状态检查</h3>
    <div class="flex">
        <span>SMTP服务器: <?= $smtp_host ? '<span class="status-badge ok">已设置</span>' : '<span class="status-badge fail">未设置</span>' ?></span>
        <span>端口: <?= $smtp_port ? '<span class="status-badge ok">' . htmlspecialchars($smtp_port) . '</span>' : '<span class="status-badge fail">未设置</span>' ?></span>
        <span>发件人: <?= $smtp_from ? '<span class="status-badge ok">已设置</span>' : '<span class="status-badge fail">未设置</span>' ?></span>
        <span>用户名: <?= $smtp_username ? '<span class="status-badge ok">已设置</span>' : '<span class="status-badge fail">未设置</span>' ?></span>
        <span>密码: <?= $smtp_password ? '<span class="status-badge ok">已设置</span>' : '<span class="status-badge fail">未设置</span>' ?></span>
    </div>
</div>

</body>
</html>