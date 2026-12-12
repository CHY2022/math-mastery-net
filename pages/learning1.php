<?php
// 在 learning.php, review.php, progress.php 开头添加

// 如果是学校/培训机构查看学生
if (isset($_GET['student_id']) && ($user['role'] === 'school' || $user['role'] === 'training')) {
    $studentId = (int)$_GET['student_id'];
    $orgName = $user['org_name'] ?? '';
    
    error_log('=== 查看学生 ===');
    error_log('当前机构: ' . $orgName);
    error_log('学生ID: ' . $studentId);
    
    // 验证该学生是否属于当前机构
    $stmt = $pdo->prepare("SELECT id, username, name FROM users WHERE id = ? AND role = 'student' AND status = 'active' AND (school = ? OR training = ?)");
    $stmt->execute([$studentId, $orgName, $orgName]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        $viewingUserId = $studentId;
        $viewingName = $student['name'] ?? $student['username'];
        error_log('✅ 验证通过，查看学生: ' . $viewingName);
    } else {
        error_log('❌ 验证失败，学生不属于该机构');
        header('Location: ?route=dashboard');
        exit;
    }
}
// pages/learning.php - 支持查看孩子/学生的学习路径
$user = getCurrentUser();
if (!$user) {
    header('Location: ?route=login');
    exit;
}

$userId = $user['id'];
$viewingUserId = $userId; // 默认查看自己的
$viewingRole = $user['role'];
$viewingName = $user['name'] ?? $user['username'];

// 家长查看孩子
if (isset($_GET['child_id']) && $user['role'] === 'parent') {
    $childId = (int)$_GET['child_id'];
    $pdo = getDB();
    // 验证是否绑定的孩子
    $childrenIds = !empty($user['children']) ? explode(',', $user['children']) : [];
    if (in_array($childId, $childrenIds)) {
        $stmt = $pdo->prepare("SELECT id, username, name, role FROM users WHERE id = ? AND role = 'student' AND status = 'active'");
        $stmt->execute([$childId]);
        $child = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($child) {
            $viewingUserId = $childId;
            $viewingRole = 'student';
            $viewingName = $child['name'] ?? $child['username'];
        }
    }
}

// 学校/培训机构查看学生
if (isset($_GET['student_id']) && ($user['role'] === 'school' || $user['role'] === 'training')) {
    $studentId = (int)$_GET['student_id'];
    $pdo = getDB();
    // 验证是否下属学生（通过学校/培训机构名称匹配）
    $schoolName = $user['org_name'] ?? $user['school'] ?? '';
    $trainingName = $user['org_name'] ?? $user['training'] ?? '';
    $stmt = $pdo->prepare("SELECT id, username, name, role FROM users WHERE id = ? AND role = 'student' AND status = 'active' AND (school = ? OR training = ?)");
    $stmt->execute([$studentId, $schoolName, $trainingName]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($student) {
        $viewingUserId = $studentId;
        $viewingRole = 'student';
        $viewingName = $student['name'] ?? $student['username'];
    }
}

// 如果是查看他人，在session中标记
if ($viewingUserId !== $user['id']) {
    $_SESSION['viewing_user_id'] = $viewingUserId;
    $_SESSION['viewing_user_name'] = $viewingName;
} else {
    unset($_SESSION['viewing_user_id']);
    unset($_SESSION['viewing_user_name']);
}
?>
<div>
    <h2 class="section">
        📚 学习路径
        <?php if ($viewingUserId !== $user['id']): ?>
        <span style="font-size:14px;color:#6b7280;font-weight:400;"> - 查看 <strong><?= h($viewingName) ?></strong> 的学习路径</span>
        <?php endif; ?>
    </h2>
    <div class="hint">
        按 小学 → 中学 → 高中 排列，细分到年级。小学各年级、初一·初二年级：年级内顺序解锁。初三及高中：所有技巧均可直接进入。
        <?php if ($viewingUserId !== $user['id']): ?>
        <br>💡 当前正在查看 <strong><?= h($viewingName) ?></strong> 的学习进度
        <?php endif; ?>
    </div>
    
    <div id="learningPath">
        <div style="text-align:center;padding:40px;color:#6b7280;">加载中...</div>
    </div>
</div>

<script>
// 使用全局变量传递查看的用户ID
window.VIEWING_USER_ID = <?= $viewingUserId ?>;
window.VIEWING_USER_NAME = '<?= addslashes($viewingName) ?>';
window.IS_VIEWING_OTHER = <?= $viewingUserId !== $user['id'] ? 'true' : 'false' ?>;

(function() {
    // 重写 loadProgress 以支持查看他人
    var originalLoadProgress = window.AppMain?.loadProgress;
    
    function loadProgressWithView() {
        var url = 'api/progress.php';
        if (window.VIEWING_USER_ID && window.IS_VIEWING_OTHER) {
            url += '?user_id=' + window.VIEWING_USER_ID;
        }
        return fetch(url)
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.success) {
                    window.VIEWING_PROGRESS = data.data || {};
                }
                return data;
            })
            .catch(function() { return {}; });
    }
    
    function initLearningPath() {
        if (typeof TECHNIQUES === 'undefined') {
            setTimeout(initLearningPath, 300);
            return;
        }
        
        // 加载指定用户的进度
        loadProgressWithView().then(function() {
            renderPathWithView();
        });
    }
    
    function renderPathWithView() {
        var container = document.getElementById('learningPath');
        if (!container) return;
        
        var techs = TECHNIQUES || [];
        if (!techs.length) {
            container.innerHTML = '<div class="empty">数据加载中...</div>';
            return;
        }
        
        var progress = window.VIEWING_PROGRESS || {};
        
        // 使用与app.js相同的渲染逻辑
        var stages = ['小学', '中学', '高中'];
        var groups = {};
        techs.forEach(function(t) {
            var key = t.stage + '|' + t.grade;
            if (!groups[key]) groups[key] = [];
            groups[key].push(t);
        });
        
        var html = '';
        stages.forEach(function(stage) {
            var grades = [];
            var gradeSet = {};
            techs.forEach(function(t) {
                if (t.stage === stage && !gradeSet[t.grade]) {
                    gradeSet[t.grade] = true;
                    grades.push(t.grade);
                }
            });
            grades.sort(function(a, b) {
                var num = {'一':1,'二':2,'三':3,'四':4,'五':5,'六':6,'七':7,'八':8,'九':9,'十':10,'十一':11,'十二':12};
                return (num[a[0]] || 99) - (num[b[0]] || 99);
            });
            if (!grades.length) return;
            
            html += '<div class="stage-banner"><span class="stage-name">' + stage + '</span></div>';
            
            grades.forEach(function(g) {
                var items = groups[stage + '|' + g] || [];
                html += '<div class="grade-sep"><span class="grade-tag">' + g + '</span><span class="grade-count">' + items.length + ' 个技巧</span></div>';
                
                var stepNo = 0;
                items.forEach(function(t) {
                    stepNo++;
                    var st = progress[t.id] || { mastered: false, weak: {} };
                    var isLocked = t.prereq && (!progress[t.prereq] || !progress[t.prereq].mastered);
                    var status = isLocked ? 'lock' : (st.mastered ? 'done' : 'learn');
                    var weakN = 0;
                    if (st.weak) {
                        for (var k in st.weak) {
                            if (!st.weak[k].cleared) weakN++;
                        }
                    }
                    
                    html += '<div class="node ' + (status === 'done' ? 'mastered' : status === 'lock' ? 'locked' : '') + '" id="node-' + t.id + '">';
                    html += '<div class="step">' + (status === 'done' ? '✓' : (status === 'lock' ? '🔒' : stepNo)) + '</div>';
                    html += '<div class="body">';
                    html += '<div class="title">' + t.name;
                    if (status === 'lock') html += '<span class="lock-ico">🔒</span>';
                    html += '<span class="status-pill ' + status + '">' + (status === 'lock' ? '未解锁' : status === 'done' ? '已掌握' : '学习中') + '</span>';
                    if (weakN) html += '<span class="tag w">薄弱点 ' + weakN + '</span>';
                    html += '</div>';
                    html += '<div class="meta">' + (t.summary || '') + '</div>';
                    html += '<div class="acts">';
                    if (status !== 'lock') html += '<a class="btn sm" href="#/learn/' + t.id + '">去学习</a>';
                    if (status !== 'lock') html += '<a class="btn sm ghost" href="#/practice/' + t.id + '">练习</a>';
                    if (status !== 'lock' && !st.mastered) html += '<a class="btn sm soft" href="#/gate/' + t.id + '">通关测试</a>';
                    html += '</div>';
                    if (status === 'lock' && t.prereq) {
                        var prereqTech = techs.find(function(x) { return x.id === t.prereq; });
                        html += '<div class="meta" style="color:var(--lock)">需先掌握：' + (prereqTech ? prereqTech.name : t.prereq) + '</div>';
                    }
                    html += '</div></div>';
                });
            });
        });
        
        container.innerHTML = html;
    }
    
    // 页面加载完成后初始化
    if (document.readyState === 'complete') {
        initLearningPath();
    } else {
        document.addEventListener('DOMContentLoaded', initLearningPath);
    }
})();
</script>