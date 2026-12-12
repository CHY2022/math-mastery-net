<?php
// pages/dashboard.php - 完整修复版控制台（包含文档和视频统计）
$user = getCurrentUser();
if (!$user) {
    header('Location: ?route=login');
    exit;
}

$pdo = getDB();
$userId = $user['id'];
$role = $user['role'];

// 获取用户自己的统计
$myStats = getUserStats($userId);

// 根据角色获取不同的数据
$students = [];
$stats = getStats();
$trend = getLearningTrend();
$roleLabel = '';

// ============================================================
// 获取文档和视频统计数据（仅管理员）
// ============================================================
$docStats = [];
$videoStats = [];
if ($role === 'admin') {
    try {
        // 文档统计
        $docStats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
        $docStats['pending'] = (int)$pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'pending'")->fetchColumn();
        $docStats['approved'] = (int)$pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'approved'")->fetchColumn();
        $docStats['rejected'] = (int)$pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'rejected'")->fetchColumn();
        $docStats['reports'] = (int)$pdo->query("SELECT COUNT(*) FROM document_reports WHERE status = 'pending'")->fetchColumn();
        
        // 从数据库读取视频统计
        $stmt = $pdo->query("SELECT value FROM site_settings WHERE key_name = 'video_count'");
        $videoCount = (int)$stmt->fetchColumn();
        $videoStats['total'] = $videoCount > 0 ? $videoCount : 0;
        
    } catch (PDOException $e) {
        $docStats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'reports' => 0];
        $videoStats = ['total' => 0];
    }
}

if ($role === 'admin') {
    $roleLabel = '管理员';
} elseif ($role === 'parent') {
    $roleLabel = '家长';
    // 获取绑定的孩子
    $childrenIds = [];
    if (!empty($user['children'])) {
        $childrenIds = array_filter(explode(',', $user['children']));
    }
    if (!empty($childrenIds)) {
        $placeholders = implode(',', array_fill(0, count($childrenIds), '?'));
        $stmt = $pdo->prepare("SELECT id, username, name, grade, school, training FROM users WHERE id IN ($placeholders) AND role = 'student' AND status = 'active'");
        $stmt->execute($childrenIds);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 修复：使用普通循环，避免引用覆盖
        $studentsWithStats = [];
        foreach ($students as $s) {
            $stats = getUserStats($s['id']);
            $studentsWithStats[] = array_merge($s, ['stats' => $stats]);
        }
        $students = $studentsWithStats;
    }
} elseif ($role === 'student') {
    $roleLabel = '学生';
} elseif ($role === 'school') {
    $roleLabel = '学校';
    $orgName = $user['org_name'] ?? $user['school'] ?? '';
    
    if (empty($orgName)) {
        $stmt = $pdo->prepare("SELECT id, username, name, grade, school FROM users WHERE school_id = ? AND role = 'student' AND status = 'active'");
        $stmt->execute([$userId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT id, username, name, grade, school, training FROM users WHERE school = ? AND role = 'student' AND status = 'active'");
        $stmt->execute([$orgName]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($students)) {
            $stmt = $pdo->prepare("SELECT id, username, name, grade, school, training FROM users WHERE training = ? AND role = 'student' AND status = 'active'");
            $stmt->execute([$orgName]);
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    // 修复：使用普通循环，避免引用覆盖
    $studentsWithStats = [];
    foreach ($students as $s) {
        $stats = getUserStats($s['id']);
        $studentsWithStats[] = array_merge($s, ['stats' => $stats]);
    }
    $students = $studentsWithStats;
    
} elseif ($role === 'training') {
    $roleLabel = '培训机构';
    $orgName = $user['org_name'] ?? $user['training'] ?? '';
    
    if (empty($orgName)) {
        $stmt = $pdo->prepare("SELECT id, username, name, grade, training FROM users WHERE training_id = ? AND role = 'student' AND status = 'active'");
        $stmt->execute([$userId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT id, username, name, grade, school, training FROM users WHERE training = ? AND role = 'student' AND status = 'active'");
        $stmt->execute([$orgName]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($students)) {
            $stmt = $pdo->prepare("SELECT id, username, name, grade, school, training FROM users WHERE school = ? AND role = 'student' AND status = 'active'");
            $stmt->execute([$orgName]);
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    // 修复：使用普通循环，避免引用覆盖
    $studentsWithStats = [];
    foreach ($students as $s) {
        $stats = getUserStats($s['id']);
        $studentsWithStats[] = array_merge($s, ['stats' => $stats]);
    }
    $students = $studentsWithStats;
    
} else {
    $roleLabel = '未知角色';
}

// 按年级分组统计
$gradeStats = [];
foreach ($students as $s) {
    $grade = $s['grade'] ?? '未设置';
    if (!isset($gradeStats[$grade])) {
        $gradeStats[$grade] = 0;
    }
    $gradeStats[$grade]++;
}
?>
<div>
    <input type="hidden" id="dashboard-loaded" value="true">
    
    <h2 class="section">📊 控制台</h2>
    
    <!-- 角色欢迎信息 -->
    <div class="card" style="background:linear-gradient(135deg,#eef3ff,#fff);border-color:#dbe4ff;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
            <div>
                <span style="font-size:14px;color:#6b7280;">欢迎回来，</span>
                <span style="font-size:18px;font-weight:700;color:#1f2937;"><?= h($user['name'] ?? $user['username']) ?></span>
                <span style="margin-left:8px;background:#2f6fed;color:#fff;padding:2px 12px;border-radius:12px;font-size:12px;"><?= $roleLabel ?></span>
            </div>
            <div style="font-size:13px;color:#6b7280;">
                角色：<?= $role ?> | ID：<?= $userId ?>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 管理员控制台（含文档和视频统计） -->
    <!-- ============================================================ -->
    <?php if ($role === 'admin'): ?>
    
    <!-- 原有统计 -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:16px;">
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#2f6fed;"><?= $stats['total_users'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">总用户数</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#16a34a;"><?= $stats['active_users'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">活跃用户</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#2f6fed;"><?= $stats['role_student'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">学生</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#d97706;"><?= $stats['role_parent'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">家长</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#7c3aed;"><?= ($stats['role_school'] ?? 0) + ($stats['role_training'] ?? 0) ?></div>
            <div style="font-size:12px;color:#6b7280;">学校/培训机构</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#dc2626;"><?= $stats['total_weak'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">薄弱点总数</div>
        </div>
    </div>

    <!-- ============================================================
    文档与视频统计
    ============================================================ -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:16px;">
        <!-- 文档统计 -->
        <div class="card" style="text-align:center;padding:14px;border-left:3px solid #2f6fed;">
            <div style="font-size:26px;font-weight:800;color:#2f6fed;"><?= $docStats['total'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">📚 文档总数</div>
        </div>
        <?php if (($docStats['pending'] ?? 0) > 0): ?>
        <div class="card" style="text-align:center;padding:14px;border-left:3px solid #d97706;background:#fef3c7;">
            <div style="font-size:26px;font-weight:800;color:#d97706;"><?= $docStats['pending'] ?></div>
            <div style="font-size:12px;color:#92400e;">⏳ 待审核文档</div>
        </div>
        <?php endif; ?>
        <div class="card" style="text-align:center;padding:14px;border-left:3px solid #16a34a;">
            <div style="font-size:26px;font-weight:800;color:#16a34a;"><?= $docStats['approved'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">✅ 已通过文档</div>
        </div>
        <?php if (($docStats['reports'] ?? 0) > 0): ?>
        <div class="card" style="text-align:center;padding:14px;border-left:3px solid #dc2626;background:#fdeaea;">
            <div style="font-size:26px;font-weight:800;color:#dc2626;"><?= $docStats['reports'] ?></div>
            <div style="font-size:12px;color:#991b1b;">🚨 待处理举报</div>
        </div>
        <?php endif; ?>
        <!-- 教学视频统计 -->
        <div class="card" style="text-align:center;padding:14px;border-left:3px solid #7c3aed;">
            <div style="font-size:26px;font-weight:800;color:#7c3aed;">
                <span id="videoCountDisplay"><?= $videoStats['total'] ?? 0 ?></span>
            </div>
            <div style="font-size:12px;color:#6b7280;">🎬 教学视频总数</div>
            <div style="font-size:10px;color:#9ca3af;margin-top:2px;">（所有技巧下的视频合计）</div>
        </div>
    </div>

    <!-- 近7天学习趋势 -->
<div class="card">
    <h3 style="margin-bottom:12px;">📈 近7天学习趋势</h3>
    <div style="display:flex;align-items:flex-end;gap:6px;height:120px;padding:8px 0 0 0;margin-top:4px;">
        <?php 
        $maxCount = 1;
        foreach ($trend as $item) {
            if ($item['count'] > $maxCount) $maxCount = $item['count'];
        }
        foreach ($trend as $item): 
        ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;">
            <div style="height:<?= max(4, ($item['count'] / max(1, $maxCount)) * 100) ?>px;width:100%;background:#2f6fed;border-radius:3px 3px 0 0;min-height:4px;"></div>
            <span style="font-size:10px;color:#6b7280;margin-top:3px;"><?= substr($item['date'], 5) ?></span>
            <span style="font-size:10px;font-weight:600;"><?= $item['count'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

    <!-- ============================================================ -->
    <!-- 学生控制台 -->
    <!-- ============================================================ -->
    <?php elseif ($role === 'student'): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:16px;">
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#2f6fed;"><?= $myStats['learn_count'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">📖 学习次数</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#16a34a;"><?= $myStats['practice_count'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">✏️ 练习次数</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#7c3aed;"><?= $myStats['passed_gates'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">🏆 通关数</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#dc2626;"><?= $myStats['weak_count'] ?? 0 ?></div>
            <div style="font-size:12px;color:#6b7280;">📌 薄弱点</div>
        </div>
    </div>

    <div class="card">
        <h3>👤 我的信息</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <div><span style="color:#6b7280;">姓名：</span><strong><?= h($user['name'] ?? '未设置') ?></strong></div>
            <div><span style="color:#6b7280;">用户名：</span><strong><?= h($user['username']) ?></strong></div>
            <div><span style="color:#6b7280;">年级：</span><strong><?= h($user['grade'] ?? '未设置') ?></strong></div>
            <div><span style="color:#6b7280;">学校：</span><strong><?= h($user['school'] ?? '未设置') ?></strong></div>
            <div><span style="color:#6b7280;">培训机构：</span><strong><?= h($user['training'] ?? '未设置') ?></strong></div>
            <div><span style="color:#6b7280;">邮箱：</span><strong><?= h($user['email']) ?></strong></div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- 家长控制台 -->
    <!-- ============================================================ -->
    <?php elseif ($role === 'parent'): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:16px;">
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#2f6fed;"><?= count($students) ?></div>
            <div style="font-size:12px;color:#6b7280;">👶 已绑定孩子</div>
        </div>
        <?php 
        $totalLearn = 0;
        $totalWeak = 0;
        foreach ($students as $s) {
            $totalLearn += $s['stats']['learn_count'] ?? 0;
            $totalWeak += $s['stats']['weak_count'] ?? 0;
        }
        ?>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#16a34a;"><?= $totalLearn ?></div>
            <div style="font-size:12px;color:#6b7280;">📖 总学习次数</div>
        </div>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#dc2626;"><?= $totalWeak ?></div>
            <div style="font-size:12px;color:#6b7280;">📌 总薄弱点</div>
        </div>
    </div>

    <!-- 始终显示绑定孩子按钮 -->
    <div class="card" style="background:#f0f4ff;border:1px dashed #2f6fed;margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <div>
                <span style="font-size:16px;">👶 绑定更多孩子</span>
                <span style="font-size:13px;color:#6b7280;margin-left:8px;">输入孩子的用户名，即可查看孩子的学习情况</span>
            </div>
            <button class="btn" onclick="showBindChild()" style="background:#2f6fed;color:#fff;">➕ 绑定孩子</button>
        </div>
    </div>

    <?php if (empty($students)): ?>
    <div class="card" style="text-align:center;padding:24px;">
        <div style="font-size:42px;margin-bottom:8px;">👶</div>
        <h3 style="margin:0 0 6px 0;">还没有绑定孩子</h3>
        <p style="color:#6b7280;">点击上方「绑定孩子」按钮，输入孩子的用户名即可绑定。</p>
    </div>
    <?php else: ?>
    <div class="card">
        <h3>👶 孩子的学习情况</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px;">
            <?php foreach ($students as $s): ?>
            <div style="border:1px solid #e5e7eb;border-radius:8px;padding:14px;position:relative;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;">
                    <div>
                        <span style="font-weight:700;font-size:15px;"><?= h($s['name'] ?? $s['username']) ?></span>
                        <span style="color:#6b7280;font-size:12px;margin-left:8px;"><?= h($s['grade'] ?? '未设置年级') ?></span>
                    </div>
                    <span style="font-size:11px;color:#6b7280;">@<?= h($s['username']) ?></span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:10px;">
                    <div style="text-align:center;background:#f8fafc;border-radius:4px;padding:4px;">
                        <div style="font-size:16px;font-weight:700;color:#2f6fed;"><?= $s['stats']['learn_count'] ?? 0 ?></div>
                        <div style="font-size:10px;color:#6b7280;">学习</div>
                    </div>
                    <div style="text-align:center;background:#f8fafc;border-radius:4px;padding:4px;">
                        <div style="font-size:16px;font-weight:700;color:#16a34a;"><?= $s['stats']['practice_count'] ?? 0 ?></div>
                        <div style="font-size:10px;color:#6b7280;">练习</div>
                    </div>
                    <div style="text-align:center;background:#f8fafc;border-radius:4px;padding:4px;">
                        <div style="font-size:16px;font-weight:700;color:#7c3aed;"><?= $s['stats']['passed_gates'] ?? 0 ?></div>
                        <div style="font-size:10px;color:#6b7280;">通关</div>
                    </div>
                    <div style="text-align:center;background:#f8fafc;border-radius:4px;padding:4px;">
                        <div style="font-size:16px;font-weight:700;color:#dc2626;"><?= $s['stats']['weak_count'] ?? 0 ?></div>
                        <div style="font-size:10px;color:#6b7280;">薄弱点</div>
                    </div>
                </div>
                <div style="margin-top:10px;display:flex;gap:4px;flex-wrap:wrap;align-items:center;">
                    <button class="btn sm ghost" onclick="viewChild('<?= $s['id'] ?>', 'learning')">📚 学习路径</button>
                    <button class="btn sm ghost" onclick="viewChild('<?= $s['id'] ?>', 'review')">🔍 薄弱点</button>
                    <button class="btn sm ghost" onclick="viewChild('<?= $s['id'] ?>', 'progress')">📈 进度</button>
                    <!-- 解除绑定按钮 -->
                    <button class="btn sm" style="background:#dc2626;color:#fff;margin-left:auto;" onclick="unbindChild('<?= $s['id'] ?>', '<?= addslashes($s['name'] ?? $s['username']) ?>')">🔗 解除绑定</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- 学校/培训机构控制台 -->
    <!-- ============================================================ -->
    <?php elseif ($role === 'school' || $role === 'training'): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:16px;">
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#2f6fed;"><?= count($students) ?></div>
            <div style="font-size:12px;color:#6b7280;">📚 下属学生总数</div>
        </div>
        <?php foreach ($gradeStats as $g => $count): ?>
        <div class="card" style="text-align:center;padding:14px;">
            <div style="font-size:26px;font-weight:800;color:#16a34a;"><?= $count ?></div>
            <div style="font-size:12px;color:#6b7280;"><?= h($g) ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3>🏢 机构信息</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <div><span style="color:#6b7280;">机构名称：</span><strong><?= h($user['org_name'] ?? '未设置') ?></strong></div>
            <div><span style="color:#6b7280;">类型：</span><strong><?= $role === 'school' ? '学校' : '培训机构' ?></strong></div>
            <?php 
            $orgLevels = json_decode($user['org_levels'] ?? '[]', true);
            if (!empty($orgLevels)):
            ?>
            <div style="grid-column:1/-1;"><span style="color:#6b7280;">机构层级：</span>
                <?php foreach ($orgLevels as $level): ?>
                <span class="tag"><?= h($level) ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($students)): ?>
    <div class="card" style="text-align:center;padding:24px;">
        <div style="font-size:42px;margin-bottom:8px;">📚</div>
        <h3 style="margin:0 0 6px 0;">还没有学生</h3>
        <p style="color:#6b7280;">目前还没有学生关联到您的<?= $role === 'school' ? '学校' : '培训机构' ?>。</p>
        <p style="color:#6b7280;font-size:13px;">请确保学生注册时填写了您的机构名称。</p>
    </div>
    <?php else: ?>
    <div class="card">
        <h3>📚 下属学生列表</h3>
        
        <!-- ========== 搜索、排序、分页控制 ========== -->
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:12px;padding:10px;background:#f8fafc;border-radius:8px;align-items:center;">
            <div style="flex:2;min-width:150px;">
                <input type="text" id="studentSearchInput" placeholder="🔍 搜索用户名或姓名..." style="width:100%;padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;" oninput="filterStudents()">
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <label style="font-size:12px;color:#6b7280;">排序：</label>
                <select id="studentSortSelect" onchange="filterStudents()" style="padding:5px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                    <option value="name_asc">姓名 ↑</option>
                    <option value="name_desc">姓名 ↓</option>
                    <option value="weak_asc">薄弱点 ↑（少→多）</option>
                    <option value="weak_desc">薄弱点 ↓（多→少）</option>
                    <option value="learn_asc">学习次数 ↑</option>
                    <option value="learn_desc">学习次数 ↓</option>
                </select>
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <label style="font-size:12px;color:#6b7280;">显示：</label>
                <select id="studentPerPageSelect" onchange="filterStudents()" style="padding:5px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                    <option value="5">5条</option>
                    <option value="10" selected>10条</option>
                    <option value="20">20条</option>
                    <option value="50">50条</option>
                    <option value="9999">全部</option>
                </select>
            </div>
        </div>
        
        <!-- ========== 学生表格 ========== -->
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:2px solid #e5e7eb;">
                        <th style="text-align:left;padding:8px 10px;">#</th>
                        <th style="text-align:left;padding:8px 10px;">姓名</th>
                        <th style="text-align:left;padding:8px 10px;">用户名</th>
                        <th style="text-align:left;padding:8px 10px;">年级</th>
                        <th style="text-align:center;padding:8px 10px;">📖学习</th>
                        <th style="text-align:center;padding:8px 10px;">✏️练习</th>
                        <th style="text-align:center;padding:8px 10px;">🏆通关</th>
                        <th style="text-align:center;padding:8px 10px;">📌薄弱点</th>
                        <th style="text-align:center;padding:8px 10px;">操作</th>
                    </tr>
                </thead>
                <tbody id="studentTableBody">
                    <?php 
                    $index = 0;
                    foreach ($students as $s): 
                        $index++;
                        $studentId = (int)($s['id'] ?? 0);
                        $studentName = htmlspecialchars($s['name'] ?? $s['username'] ?? '未知');
                        $studentUsername = htmlspecialchars($s['username'] ?? '未知');
                        $studentGrade = htmlspecialchars($s['grade'] ?? '未设置');
                        $stats = $s['stats'] ?? ['learn_count' => 0, 'practice_count' => 0, 'passed_gates' => 0, 'weak_count' => 0];
                    ?>
                    <tr class="student-row" data-student-id="<?= $studentId ?>" data-index="<?= $index ?>" data-name="<?= $studentName ?>" data-username="<?= $studentUsername ?>" data-weak="<?= (int)($stats['weak_count'] ?? 0) ?>" data-learn="<?= (int)($stats['learn_count'] ?? 0) ?>" style="border-bottom:1px solid #f1f3f5;">
                        <td style="padding:8px 10px;color:#6b7280;"><?= $index ?></td>
                        <td style="padding:8px 10px;font-weight:600;"><?= $studentName ?></td>
                        <td style="padding:8px 10px;color:#6b7280;"><?= $studentUsername ?></td>
                        <td style="padding:8px 10px;"><?= $studentGrade ?></td>
                        <td style="text-align:center;padding:8px 10px;color:#2f6fed;font-weight:600;"><?= (int)($stats['learn_count'] ?? 0) ?></td>
                        <td style="text-align:center;padding:8px 10px;color:#16a34a;font-weight:600;"><?= (int)($stats['practice_count'] ?? 0) ?></td>
                        <td style="text-align:center;padding:8px 10px;color:#7c3aed;font-weight:600;"><?= (int)($stats['passed_gates'] ?? 0) ?></td>
                        <td style="text-align:center;padding:8px 10px;color:#dc2626;font-weight:600;"><?= (int)($stats['weak_count'] ?? 0) ?></td>
                        <td style="text-align:center;padding:8px 10px;">
                            <button class="btn sm ghost" onclick="viewStudent(<?= $studentId ?>, 'learning')" title="学习路径">📚</button>
                            <button class="btn sm ghost" onclick="viewStudent(<?= $studentId ?>, 'review')" title="薄弱点">🔍</button>
                            <button class="btn sm ghost" onclick="viewStudent(<?= $studentId ?>, 'progress')" title="进度">📈</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- ========== 分页控件 ========== -->
        <div id="paginationControls" style="display:flex;flex-wrap:wrap;gap:6px;justify-content:center;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;">
            <button class="btn sm ghost" onclick="goToPage(1)" id="pageFirst">⏮ 首页</button>
            <button class="btn sm ghost" onclick="goToPage(currentPage - 1)" id="pagePrev">◀ 上一页</button>
            <span id="pageInfo" style="font-size:13px;color:#6b7280;">第 1 / 1 页</span>
            <button class="btn sm ghost" onclick="goToPage(currentPage + 1)" id="pageNext">下一页 ▶</button>
            <button class="btn sm ghost" onclick="goToPage(totalPages)" id="pageLast">尾页 ⏭</button>
            <span style="font-size:13px;color:#6b7280;">跳至</span>
            <input type="number" id="pageJumpInput" min="1" style="width:50px;padding:4px 6px;border:1px solid #d1d5db;border-radius:4px;font-size:13px;text-align:center;">
            <button class="btn sm" onclick="goToPage(parseInt(document.getElementById('pageJumpInput').value))">跳转</button>
            <span id="totalRecordsInfo" style="font-size:12px;color:#6b7280;margin-left:8px;">共 0 条记录</span>
        </div>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <!-- 未知角色 -->
    <div class="card" style="text-align:center;padding:24px;">
        <div style="font-size:42px;margin-bottom:8px;">⚠️</div>
        <h3 style="margin:0 0 6px 0;">未知角色</h3>
        <p style="color:#6b7280;">您的角色 (<?= h($role) ?>) 暂不支持控制台显示，请联系管理员。</p>
    </div>
    <?php endif; ?>

    <!-- 快捷入口 -->
    <div class="card">
        <h3>🚀 快捷入口</h3>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if ($role === 'admin'): ?>
            <a href="?route=users" class="btn" style="background:#2f6fed;">👥 用户管理</a>
            <a href="?route=admin_documents" class="btn" style="background:#d97706;">📚 文档管理</a>
            <a href="?route=ai_models" class="btn" style="background:#7c3aed;">🤖 AI模型</a>
            <a href="?route=settings" class="btn" style="background:#16a34a;">⚙️ 网站设置</a>
            <?php elseif ($role === 'student'): ?>
            <a href="?route=learning" class="btn" style="background:#2f6fed;">📚 学习路径</a>
            <a href="?route=review" class="btn" style="background:#d97706;">🔍 薄弱点复习</a>
            <a href="?route=progress" class="btn" style="background:#7c3aed;">📈 我的进度</a>
            <?php elseif ($role === 'parent' && !empty($students)): ?>
            <button class="btn" style="background:#2f6fed;" onclick="viewChild('<?= $students[0]['id'] ?>', 'learning')">📚 查看孩子学习</button>
            <button class="btn" style="background:#d97706;" onclick="viewChild('<?= $students[0]['id'] ?>', 'review')">🔍 查看薄弱点</button>
            <button class="btn" style="background:#7c3aed;" onclick="viewChild('<?= $students[0]['id'] ?>', 'progress')">📈 查看进度</button>
            <?php elseif (($role === 'school' || $role === 'training') && !empty($students)): ?>
            <button class="btn" style="background:#2f6fed;" onclick="viewStudent('<?= $students[0]['id'] ?>', 'learning')">📚 查看学生学习</button>
            <button class="btn" style="background:#d97706;" onclick="viewStudent('<?= $students[0]['id'] ?>', 'review')">🔍 查看薄弱点</button>
            <button class="btn" style="background:#7c3aed;" onclick="viewStudent('<?= $students[0]['id'] ?>', 'progress')">📈 查看进度</button>
            <?php else: ?>
            <a href="?route=profile" class="btn" style="background:#16a34a;">👤 个人信息</a>
            <?php endif; ?>
            <a href="?route=profile" class="btn ghost">👤 个人信息</a>
            <a href="?route=help" class="btn ghost">❓ 帮助</a>
        </div>
    </div>
</div>

<!-- ============================================================
JavaScript 统计教学视频数量（在浏览器中执行）
统计所有技巧下的所有视频总数
============================================================ -->
<?php if ($role === 'admin'): ?>
<script>
// ============================================================
// 统计教学视频总数（所有技巧下的所有视频）
// ============================================================
(function() {
    'use strict';
    
    function countVideos() {
        // 检查 TECHNIQUES 是否已加载
        if (typeof TECHNIQUES === 'undefined' || !TECHNIQUES || !TECHNIQUES.length) {
            setTimeout(countVideos, 500);
            return;
        }
        
        var totalVideoCount = 0;
        var techWithVideos = [];
        var detailLog = [];
        
        TECHNIQUES.forEach(function(tech) {
            var count = 0;
            var hasVideo = false;
            
            // 检查 videos 数组
            if (tech.videos && Array.isArray(tech.videos) && tech.videos.length > 0) {
                // 过滤掉空视频条目
                var validVideos = tech.videos.filter(function(v) {
                    return v && (v.url || v.embed || v.title);
                });
                count = validVideos.length;
                if (count > 0) {
                    hasVideo = true;
                    techWithVideos.push(tech.id);
                    detailLog.push(tech.id + ' (' + count + '个)');
                    totalVideoCount += count;
                }
            }
            
            // 检查旧版视频字段（每个算1个）
            if (!hasVideo && (tech.video_url || tech.video_embed)) {
                hasVideo = true;
                count = 1;
                techWithVideos.push(tech.id);
                detailLog.push(tech.id + ' (1个)');
                totalVideoCount += 1;
            }
        });
        
        console.log('📹 统计到教学视频总数: ' + totalVideoCount + ' (来自 ' + techWithVideos.length + ' 个技巧)');
        if (detailLog.length > 0) {
            console.log('  详细: ' + detailLog.join(', '));
        }
        
        // 更新显示
        var displayEl = document.getElementById('videoCountDisplay');
        if (displayEl) {
            var currentCount = parseInt(displayEl.textContent);
            if (currentCount !== totalVideoCount) {
                displayEl.textContent = totalVideoCount;
                // 保存到数据库
                saveVideoStats(totalVideoCount);
            }
        }
    }
    
    function saveVideoStats(count) {
        var formData = new FormData();
        formData.append('count', count);
        
        fetch('api/stats.php?action=update_video_stats', {
            method: 'POST',
            body: formData
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                console.log('✅ 视频统计已保存: ' + data.count);
            } else {
                console.warn('⚠️ 视频统计保存失败:', data.error);
            }
        })
        .catch(function(err) {
            console.warn('⚠️ 视频统计保存失败:', err.message);
        });
    }
    
    // 页面加载完成后统计
    if (document.readyState === 'complete') {
        setTimeout(countVideos, 300);
    } else {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(countVideos, 300);
        });
    }
    
    // 暴露到全局方便调试
    window.recountVideos = countVideos;
})();
</script>
<?php endif; ?>

<script>
// ============================================================
// 家长查看孩子
// ============================================================
function viewChild(childId, type) {
    window.location.href = '?route=' + type + '&child_id=' + childId;
}

// ============================================================
// 学校/培训机构查看学生
// ============================================================
function viewStudent(studentId, type) {
    if (!studentId || studentId === '0') {
        alert('❌ 错误：学生ID无效');
        return;
    }
    console.log('📚 查看学生 ID: ' + studentId + ', 类型: ' + type);
    window.location.href = '?route=' + type + '&student_id=' + studentId;
}

// ============================================================
// 家长绑定孩子弹窗
// ============================================================
function showBindChild() {
    // 移除已存在的弹窗
    var existing = document.getElementById('bindChildModal');
    if (existing) {
        existing.remove();
    }
    
    // 创建模态框
    var modal = document.createElement('div');
    modal.id = 'bindChildModal';
    modal.style.cssText = 'position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:2000;display:flex;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px);';
    
    modal.innerHTML = `
        <div style="background:#fff;border-radius:12px;max-width:420px;width:100%;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                <h3 style="margin:0;">👶 绑定孩子</h3>
                <button onclick="closeBindChild()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#9ca3af;padding:0 4px;">&times;</button>
            </div>
            <p style="color:#6b7280;font-size:13px;margin-bottom:16px;">输入孩子的用户名（注册时填写的用户名），绑定后即可查看孩子的学习进度。</p>
            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:13px;font-weight:600;color:#1f2937;margin-bottom:4px;">孩子用户名 *</label>
                <input type="text" id="childUsername" placeholder="请输入孩子的用户名" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
            </div>
            <div id="bindResult" style="margin-bottom:12px;display:none;"></div>
            <div style="display:flex;gap:10px;">
                <button onclick="submitBindChild()" class="btn" style="flex:1;justify-content:center;">✅ 确认绑定</button>
                <button onclick="closeBindChild()" class="btn ghost" style="flex:1;justify-content:center;">取消</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // 点击外部关闭
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeBindChild();
        }
    });
    
    // 回车提交
    document.getElementById('childUsername').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            submitBindChild();
        }
    });
    
    // 自动聚焦
    setTimeout(function() {
        var input = document.getElementById('childUsername');
        if (input) input.focus();
    }, 100);
}

function closeBindChild() {
    var modal = document.getElementById('bindChildModal');
    if (modal) {
        modal.remove();
    }
}

function submitBindChild() {
    var username = document.getElementById('childUsername').value.trim();
    var resultDiv = document.getElementById('bindResult');
    
    if (!username) {
        resultDiv.style.display = 'block';
        resultDiv.style.cssText = 'padding:10px;background:#fdeaea;border-radius:6px;color:#dc2626;font-size:13px;';
        resultDiv.textContent = '❌ 请输入孩子用户名';
        return;
    }
    
    resultDiv.style.display = 'block';
    resultDiv.style.cssText = 'padding:10px;background:#f8fafc;border-radius:6px;color:#6b7280;font-size:13px;';
    resultDiv.textContent = '⏳ 正在绑定...';
    
    fetch('api/bind.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'bind_child',
            child_username: username
        })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.success) {
            resultDiv.style.cssText = 'padding:10px;background:#e7f6ee;border-radius:6px;color:#16a34a;font-size:13px;';
            resultDiv.innerHTML = '✅ ' + data.message + '（' + (data.child ? data.child.name || data.child.username : '') + '）';
            setTimeout(function() {
                closeBindChild();
                location.reload();
            }, 1500);
        } else {
            resultDiv.style.cssText = 'padding:10px;background:#fdeaea;border-radius:6px;color:#dc2626;font-size:13px;';
            resultDiv.textContent = '❌ ' + (data.error || '绑定失败');
        }
    })
    .catch(function(err) {
        resultDiv.style.cssText = 'padding:10px;background:#fdeaea;border-radius:6px;color:#dc2626;font-size:13px;';
        resultDiv.textContent = '❌ 网络错误，请重试';
    });
}

// ============================================================
// 解除绑定孩子
// ============================================================
function unbindChild(childId, childName) {
    if (!childId) {
        alert('❌ 错误：无效的孩子ID');
        return;
    }
    
    if (!confirm('确定要解除与「' + childName + '」的绑定吗？\n\n解除后，您将无法再查看该孩子的学习情况。')) {
        return;
    }
    
    // 显示加载状态
    var btns = document.querySelectorAll('button[onclick*="unbindChild(' + childId + ')"]');
    btns.forEach(function(btn) {
        btn.textContent = '⏳ 解除中...';
        btn.disabled = true;
    });
    
    fetch('api/bind.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'unbind_child',
            child_id: childId
        })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.success) {
            alert('✅ 已解除与「' + childName + '」的绑定');
            location.reload();
        } else {
            alert('❌ ' + (data.error || '解除绑定失败'));
            // 恢复按钮状态
            btns.forEach(function(btn) {
                btn.textContent = '🔗 解除绑定';
                btn.disabled = false;
            });
        }
    })
    .catch(function(err) {
        alert('❌ 网络错误，请重试');
        btns.forEach(function(btn) {
            btn.textContent = '🔗 解除绑定';
            btn.disabled = false;
        });
    });
}

// ESC 键关闭弹窗
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeBindChild();
    }
});

// ============================================================
// 学校/培训机构 - 学生列表分页、排序、搜索
// ============================================================
var allRows = [];
var currentPage = 1;
var perPage = 10;
var totalPages = 1;
var filteredRows = [];

function initStudentTable() {
    var rows = document.querySelectorAll('.student-row');
    allRows = [];
    
    console.log('🔍 找到 ' + rows.length + ' 个学生行');
    
    rows.forEach(function(row, idx) {
        var tds = row.querySelectorAll('td');
        var name = tds[1] ? tds[1].textContent.trim() : '';
        var username = tds[2] ? tds[2].textContent.trim() : '';
        var weak = tds[7] ? parseInt(tds[7].textContent.trim()) || 0 : 0;
        var learn = tds[4] ? parseInt(tds[4].textContent.trim()) || 0 : 0;
        var studentId = row.dataset.studentId || '0';
        
        console.log('  行 ' + idx + ': ID=' + studentId + ', 姓名=' + name + ', 用户名=' + username);
        
        allRows.push({
            element: row,
            name: name,
            username: username,
            weak: weak,
            learn: learn,
            studentId: studentId,
            index: parseInt(row.dataset.index) || idx + 1
        });
    });
    
    var perPageSelect = document.getElementById('studentPerPageSelect');
    if (perPageSelect) {
        perPage = parseInt(perPageSelect.value) || 10;
    }
    filterStudents();
}

function filterStudents() {
    var searchInput = document.getElementById('studentSearchInput');
    var keyword = searchInput ? searchInput.value.toLowerCase().trim() : '';
    
    filteredRows = allRows.filter(function(row) {
        if (!keyword) return true;
        var name = (row.name || '').toLowerCase();
        var username = (row.username || '').toLowerCase();
        return name.indexOf(keyword) > -1 || username.indexOf(keyword) > -1;
    });
    
    var sortSelect = document.getElementById('studentSortSelect');
    var sortBy = sortSelect ? sortSelect.value : 'name_asc';
    filteredRows.sort(function(a, b) {
        switch(sortBy) {
            case 'name_asc': return (a.name || '').localeCompare(b.name || '');
            case 'name_desc': return (b.name || '').localeCompare(a.name || '');
            case 'weak_asc': return a.weak - b.weak;
            case 'weak_desc': return b.weak - a.weak;
            case 'learn_asc': return a.learn - b.learn;
            case 'learn_desc': return b.learn - a.learn;
            default: return 0;
        }
    });
    
    var perPageSelect = document.getElementById('studentPerPageSelect');
    if (perPageSelect) {
        perPage = parseInt(perPageSelect.value) || 10;
    }
    
    totalPages = Math.ceil(filteredRows.length / perPage);
    if (totalPages < 1) totalPages = 1;
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;
    
    renderPage();
}

function renderPage() {
    allRows.forEach(function(row) {
        row.element.style.display = 'none';
    });
    
    var start = (currentPage - 1) * perPage;
    var end = Math.min(start + perPage, filteredRows.length);
    
    console.log('📄 显示第 ' + currentPage + ' 页，行 ' + start + ' 到 ' + (end - 1));
    
    for (var i = start; i < end; i++) {
        if (filteredRows[i]) {
            filteredRows[i].element.style.display = '';
            var td = filteredRows[i].element.querySelector('td:first-child');
            if (td) td.textContent = i + 1;
        }
    }
    
    var pageInfo = document.getElementById('pageInfo');
    if (pageInfo) {
        pageInfo.textContent = '第 ' + currentPage + ' / ' + totalPages + ' 页';
    }
    
    var totalRecordsInfo = document.getElementById('totalRecordsInfo');
    if (totalRecordsInfo) {
        totalRecordsInfo.textContent = '共 ' + filteredRows.length + ' 条记录';
    }
    
    var pageFirst = document.getElementById('pageFirst');
    var pagePrev = document.getElementById('pagePrev');
    var pageNext = document.getElementById('pageNext');
    var pageLast = document.getElementById('pageLast');
    
    if (pageFirst) pageFirst.disabled = (currentPage <= 1);
    if (pagePrev) pagePrev.disabled = (currentPage <= 1);
    if (pageNext) pageNext.disabled = (currentPage >= totalPages);
    if (pageLast) pageLast.disabled = (currentPage >= totalPages);
    
    var jumpInput = document.getElementById('pageJumpInput');
    if (jumpInput) {
        jumpInput.value = currentPage;
        jumpInput.max = totalPages;
    }
}

function goToPage(page) {
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    currentPage = page;
    renderPage();
}

// ============================================================
// 页面初始化
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    initStudentTable();
    
    var jumpInput = document.getElementById('pageJumpInput');
    if (jumpInput) {
        jumpInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                var page = parseInt(this.value);
                if (!isNaN(page) && page >= 1 && page <= totalPages) {
                    goToPage(page);
                } else {
                    alert('请输入有效的页码（1-' + totalPages + '）');
                }
            }
        });
    }
});

// 标记 dashboard 已加载
(function() {
    window.__IS_DASHBOARD = true;
    var view = document.getElementById('view');
    if (view) {
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) {
                            var h2 = node.querySelector('h2.section');
                            if (h2 && h2.textContent === '学习路径') {
                                window.location.reload();
                            }
                        }
                    });
                }
            });
        });
        observer.observe(view, { childList: true, subtree: true });
    }
})();
</script>

<style>
/* ============================================================
绑定孩子弹窗暗色模式适配
============================================================ */
body.dark-mode #bindChildModal > div {
    background: #1e293b;
    color: #e2e8f0;
}
body.dark-mode #bindChildModal h3 {
    color: #e2e8f0;
}
body.dark-mode #bindChildModal label {
    color: #c8c0d8 !important;
}
body.dark-mode #bindChildModal input {
    background: #0f172a;
    border-color: #334155;
    color: #e2e8f0;
}
body.dark-mode #bindChildModal input:focus {
    border-color: #2f6fed;
    outline: none;
    box-shadow: 0 0 0 3px rgba(47,111,237,0.12);
}
body.dark-mode #bindChildModal p {
    color: #94a3b8;
}
</style>