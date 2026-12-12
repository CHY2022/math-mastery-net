<?php
// pages/users.php - 用户管理（显示最后登录时间和累计登录次数）
$currentUser = getCurrentUser();
if ($currentUser['role'] !== 'admin') {
    header('Location: ?route=dashboard');
    exit;
}

$pdo = getDB();
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// 角色标签映射
$roleLabels = [
    'admin' => '管理员',
    'parent' => '家长',
    'student' => '学生',
    'school' => '学校',
    'training' => '培训机构'
];

// ============================================================
// 格式化时间辅助函数
// ============================================================
function formatTimeAgo($datetime) {
    if (empty($datetime)) return '从未登录';
    
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return '刚刚';
    if ($diff < 3600) return floor($diff / 60) . '分钟前';
    if ($diff < 86400) return floor($diff / 3600) . '小时前';
    if ($diff < 2592000) return floor($diff / 86400) . '天前';
    if ($diff < 31536000) return floor($diff / 2592000) . '个月前';
    return date('Y-m-d', $timestamp);
}

function formatDateTime($datetime) {
    if (empty($datetime)) return '从未登录';
    return date('Y-m-d H:i', strtotime($datetime));
}
?>
<div>
    <style>
        .user-stats-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }
        .user-stats-bar .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            font-size: 13px;
        }
        .user-stats-bar .stat-item .label {
            color: #6b7280;
        }
        .user-stats-bar .stat-item .value {
            font-weight: 700;
            color: #1f2937;
        }
        
        .login-info-cell {
            font-size: 12px;
            line-height: 1.5;
        }
        .login-info-cell .last-login {
            color: #374151;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .login-info-cell .last-login .time-ago {
            font-size: 11px;
            color: #6b7280;
        }
        .login-info-cell .login-count {
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 2px;
        }
        .login-info-cell .login-count .count-badge {
            background: #eef3ff;
            color: #2f6fed;
            padding: 0 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
        }
        .login-info-cell .never-login {
            color: #9ca3af;
            font-style: italic;
        }
        
        .ip-info {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 2px;
        }
        
        body.dark-mode .user-stats-bar .stat-item {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .user-stats-bar .stat-item .label { color: #94a3b8; }
        body.dark-mode .user-stats-bar .stat-item .value { color: #e2e8f0; }
        body.dark-mode .login-info-cell .last-login { color: #c8c0d8; }
        body.dark-mode .login-info-cell .login-count { color: #94a3b8; }
        body.dark-mode .login-info-cell .login-count .count-badge {
            background: #1a2332;
            color: #60a5fa;
        }
        body.dark-mode .login-info-cell .never-login { color: #64748b; }
    </style>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h2 class="section" style="margin:0;">👥 用户管理</h2>
        <button class="btn" onclick="showAddUser()">+ 添加用户</button>
    </div>

    <!-- 统计信息 -->
    <?php
    $totalUsers = count($users);
    $activeUsers = 0;
    $onlineToday = 0;
    $totalLogins = 0;
    $today = date('Y-m-d');
    foreach ($users as $u) {
        if ($u['status'] === 'active') $activeUsers++;
        if (!empty($u['last_login_at']) && date('Y-m-d', strtotime($u['last_login_at'])) === $today) {
            $onlineToday++;
        }
        $totalLogins += (int)($u['login_count'] ?? 0);
    }
    ?>
    <div class="user-stats-bar">
        <div class="stat-item">
            <span class="label">👥 总用户</span>
            <span class="value"><?= $totalUsers ?></span>
        </div>
        <div class="stat-item">
            <span class="label">✅ 活跃用户</span>
            <span class="value"><?= $activeUsers ?></span>
        </div>
        <div class="stat-item">
            <span class="label">🟢 今日登录</span>
            <span class="value"><?= $onlineToday ?></span>
        </div>
        <div class="stat-item">
            <span class="label">📊 累计登录</span>
            <span class="value"><?= $totalLogins ?></span>
        </div>
    </div>

    <div class="user-table-wrap" style="overflow-x:auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:0;box-shadow:0 1px 3px rgba(0,0,0,.08);">
        <table class="user-table" style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="background:#f8fafc;border-bottom:2px solid #e5e7eb;">
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">ID</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">用户名</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">姓名</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">性别</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">邮箱</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">角色</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">状态</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">最后登录</th>
                    <th style="text-align:center;padding:12px 16px;font-weight:600;">登录次数</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">注册时间</th>
                    <th style="text-align:left;padding:12px 16px;font-weight:600;">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr style="border-bottom:1px solid #f1f3f5;">
                    <td style="padding:10px 16px;"><?= $user['id'] ?></td>
                    <td style="padding:10px 16px;font-weight:600;"><?= h($user['username']) ?></td>
                    <td style="padding:10px 16px;"><?= h($user['name'] ?? '') ?></td>
                    <td style="padding:10px 16px;"><?= h($user['gender'] ?? '保密') ?></td>
                    <td style="padding:10px 16px;font-size:12px;color:#6b7280;"><?= h($user['email']) ?></td>
                    <td style="padding:10px 16px;">
                        <span class="tag"><?= $roleLabels[$user['role']] ?? $user['role'] ?></span>
                    </td>
                    <td style="padding:10px 16px;"><?= getStatusBadge($user['status']) ?></td>
                    
                    <!-- ============================================================
                    最后登录时间
                    ============================================================ -->
                    <td style="padding:10px 16px;">
                        <div class="login-info-cell">
                            <?php if (!empty($user['last_login_at'])): ?>
                            <div class="last-login" title="<?= h(formatDateTime($user['last_login_at'])) ?>">
                                <span>🕐</span>
                                <span><?= h(formatDateTime($user['last_login_at'])) ?></span>
                                <span class="time-ago">(<?= h(formatTimeAgo($user['last_login_at'])) ?>)</span>
                            </div>
                            <?php if (!empty($user['last_login_ip'])): ?>
                            <div class="ip-info" title="IP地址">
                                🌐 <?= h($user['last_login_ip']) ?>
                            </div>
                            <?php endif; ?>
                            <?php else: ?>
                            <span class="never-login">从未登录</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    
                    <!-- ============================================================
                    累计登录次数
                    ============================================================ -->
                    <td style="padding:10px 16px;text-align:center;">
                        <?php if (($user['login_count'] ?? 0) > 0): ?>
                        <span class="count-badge" style="display:inline-block;padding:2px 12px;background:#eef3ff;color:#2f6fed;border-radius:12px;font-weight:600;font-size:13px;">
                            <?= (int)$user['login_count'] ?>
                        </span>
                        <?php else: ?>
                        <span style="color:#9ca3af;font-size:12px;">0</span>
                        <?php endif; ?>
                    </td>
                    
                    <td style="padding:10px 16px;font-size:12px;color:#6b7280;">
                        <?= date('Y-m-d H:i', strtotime($user['created_at'])) ?>
                    </td>
                    <td style="padding:10px 16px;white-space:nowrap;">
                        <button class="btn sm" onclick="editUser(<?= $user['id'] ?>)">编辑</button>
                        <?php if ($user['id'] != $currentUser['id']): ?>
                        <button class="btn sm ghost" onclick="toggleUser(<?= $user['id'] ?>)"><?= $user['status'] === 'active' ? '停用' : '启用' ?></button>
                        <button class="btn sm" style="background:#dc2626;" onclick="deleteUser(<?= $user['id'] ?>)">删除</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>