<?php
// includes/message_triggers.php - 自动消息触发器

/**
 * 发送欢迎消息（注册后）
 */
function sendWelcomeMessage($userId) {
    $pdo = getDB();
    $user = getUserFull($userId);
    if (!$user) return;
    
    $subject = '👋 欢迎来到 ' . SITE_NAME;
    $content = '
        <p>亲爱的 <strong>' . ($user['name'] ?? $user['username']) . '</strong>：</p>
        <p>🎉 欢迎加入 <strong>' . SITE_NAME . '</strong>！</p>
        <p>在这里你可以：</p>
        <ul>
            <li>📚 学习 <strong>49+</strong> 个核心数学技巧</li>
            <li>✏️ 通过随机出题进行练习</li>
            <li>🏆 通关测试，获得成就</li>
            <li>🤖 使用 AI 智慧学习助手</li>
        </ul>
        <p>💡 建议从 <a href="?route=learning">学习路径</a> 开始你的学习之旅！</p>
        <p style="color:#6b7280;font-size:12px;">—— ' . SITE_NAME . ' 团队</p>
    ';
    
    $stmt = $pdo->prepare("INSERT INTO messages (sender_type, receiver_id, subject, content, type) 
                           VALUES ('system', ?, ?, ?, 'welcome')");
    return $stmt->execute([$userId, $subject, $content]);
}

/**
 * 发送成就祝贺（通关完成）
 */
function sendAchievementMessage($userId, $techniqueId, $score) {
    $pdo = getDB();
    $user = getUserFull($userId);
    if (!$user) return;
    
    // 获取技巧名称
    $techniques = getTechniques();
    $techName = $techniqueId;
    foreach ($techniques as $t) {
        if ($t['id'] === $techniqueId) {
            $techName = $t['name'];
            break;
        }
    }
    
    $subject = '🏆 恭喜通关！';
    $content = '
        <p>🎉 太棒了，<strong>' . ($user['name'] ?? $user['username']) . '</strong>！</p>
        <p>你成功通关了 <strong>' . $techName . '</strong> 的测试！</p>
        <p>📊 得分：<strong style="color:#16a34a;">' . $score . '分</strong></p>
        <p>💪 继续保持，下一个技巧等着你！</p>
        <p><a href="?route=learning">继续学习 →</a></p>
    ';
    
    $stmt = $pdo->prepare("INSERT INTO messages (sender_type, receiver_id, subject, content, type) 
                           VALUES ('system', ?, ?, ?, 'achievement')");
    return $stmt->execute([$userId, $subject, $content]);
}

/**
 * 发送节日祝福
 */
function sendHolidayMessage($userId, $holidayName) {
    $pdo = getDB();
    $user = getUserFull($userId);
    if (!$user) return;
    
    $subject = '🎉 ' . $holidayName . ' 快乐！';
    $content = '
        <p>🎊 亲爱的 <strong>' . ($user['name'] ?? $user['username']) . '</strong>：</p>
        <p>祝您 <strong>' . $holidayName . '</strong> 快乐！🎉</p>
        <p>愿您在学习和生活中都能收获满满！</p>
        <p>📚 记得来 <a href="?route=learning">学习路径</a> 继续提升自己哦！</p>
        <p style="color:#6b7280;font-size:12px;">—— ' . SITE_NAME . ' 团队</p>
    ';
    
    $stmt = $pdo->prepare("INSERT INTO messages (sender_type, receiver_id, subject, content, type) 
                           VALUES ('system', ?, ?, ?, 'holiday')");
    return $stmt->execute([$userId, $subject, $content]);
}

/**
 * 发送密码找回确认
 */
function sendPasswordResetMessage($userId) {
    $pdo = getDB();
    $user = getUserFull($userId);
    if (!$user) return;
    
    $subject = '🔑 密码已重置';
    $content = '
        <p>亲爱的 <strong>' . ($user['name'] ?? $user['username']) . '</strong>：</p>
        <p>您的密码已成功重置。🔑</p>
        <p>如果您没有进行此操作，请立即 <a href="?route=login">登录</a> 并修改密码。</p>
        <p style="color:#6b7280;font-size:12px;">—— ' . SITE_NAME . ' 安全团队</p>
    ';
    
    $stmt = $pdo->prepare("INSERT INTO messages (sender_type, receiver_id, subject, content, type) 
                           VALUES ('system', ?, ?, ?, 'password_reset')");
    return $stmt->execute([$userId, $subject, $content]);
}

/**
 * 发送班级/机构成就祝贺
 */
function sendGroupAchievementMessage($role, $roleValue, $achievement) {
    $pdo = getDB();
    
    // 获取该角色所有用户
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ? AND status = 'active'");
    $stmt->execute([$role]);
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $subject = '🏆 ' . $achievement;
    $content = '
        <p>🎉 好消息！</p>
        <p><strong>' . $roleValue . '</strong> 完成了 <strong>' . $achievement . '</strong>！</p>
        <p>🎊 这是大家共同努力的结果，继续加油！</p>
        <p><a href="?route=learning">查看学习路径 →</a></p>
    ';
    
    foreach ($users as $userId) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_type, receiver_id, subject, content, type) 
                               VALUES ('system', ?, ?, ?, 'achievement')");
        $stmt->execute([$userId, $subject, $content]);
    }
}