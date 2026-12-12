<?php
// pages/admin_documents.php - 管理员后台文档管理（修复批量通过）
$user = getCurrentUser();
if ($user['role'] !== 'admin') {
    header('Location: ?route=dashboard');
    exit;
}

$pdo = getDB();
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$success = '';
$error = '';

// ============================================================
// 处理 POST 请求
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    $docId = isset($_POST['doc_id']) ? (int)$_POST['doc_id'] : 0;
    $ids = isset($_POST['ids']) ? $_POST['ids'] : [];
    
    // 调试日志
    error_log("📌 POST action: " . $postAction);
    error_log("📌 POST ids: " . json_encode($ids));
    error_log("📌 POST doc_id: " . $docId);
    
    // 确保 ids 是数组
    if (!is_array($ids)) {
        $ids = [];
    }
    $ids = array_filter($ids, function($id) {
        return is_numeric($id) && $id > 0;
    });
    $ids = array_map('intval', $ids);
    
    error_log("📌 处理后的 ids: " . json_encode($ids));
    
    try {
        switch ($postAction) {
            // ============================================================
            // 单个通过
            // ============================================================
            case 'approve':
                if ($docId > 0) {
                    $pdo->prepare("UPDATE documents SET status = 'approved', reviewer_id = ?, updated_at = NOW() WHERE id = ?")
                        ->execute([$user['id'], $docId]);
                    $success = '✅ 文档已审核通过';
                    error_log("✅ 单个通过文档 ID: $docId");
                } else {
                    $error = '❌ 无效的文档ID';
                }
                break;
            
            // ============================================================
            // 单个拒绝
            // ============================================================
            case 'reject':
                if ($docId > 0) {
                    $comment = $_POST['review_comment'] ?? '';
                    $pdo->prepare("UPDATE documents SET status = 'rejected', reviewer_id = ?, review_comment = ?, updated_at = NOW() WHERE id = ?")
                        ->execute([$user['id'], $comment, $docId]);
                    $success = '✅ 文档已拒绝';
                } else {
                    $error = '❌ 无效的文档ID';
                }
                break;
            
            // ============================================================
            // 单个删除
            // ============================================================
            case 'delete':
                if ($docId > 0) {
                    $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
                    $success = '✅ 文档已删除';
                } else {
                    $error = '❌ 无效的文档ID';
                }
                break;
            
            // ============================================================
            // 【修复】批量通过
            // ============================================================
            case 'batch_approve':
                if (!empty($ids)) {
                    // 构建占位符
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $sql = "UPDATE documents SET status = 'approved', updated_at = NOW() WHERE id IN ($placeholders)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($ids);
                    $count = $stmt->rowCount();
                    $success = "✅ 已批量通过 {$count} 个文档";
                    error_log("✅ 批量通过 {$count} 个文档, IDs: " . json_encode($ids));
                } else {
                    $error = '❌ 请至少选择一个文档';
                    error_log("❌ 批量通过失败: 没有选中的文档");
                }
                break;
            
            // ============================================================
            // 【修复】批量删除
            // ============================================================
            case 'batch_delete':
                if (!empty($ids)) {
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $sql = "DELETE FROM documents WHERE id IN ($placeholders)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($ids);
                    $count = $stmt->rowCount();
                    $success = "✅ 已批量删除 {$count} 个文档";
                    error_log("✅ 批量删除 {$count} 个文档, IDs: " . json_encode($ids));
                } else {
                    $error = '❌ 请至少选择一个文档';
                    error_log("❌ 批量删除失败: 没有选中的文档");
                }
                break;
            
            // ============================================================
            // 切换推荐状态
            // ============================================================
            case 'toggle_featured':
                if ($docId > 0) {
                    $stmt = $pdo->prepare("SELECT is_featured FROM documents WHERE id = ?");
                    $stmt->execute([$docId]);
                    $current = (int)$stmt->fetchColumn();
                    
                    $new = $current ? 0 : 1;
                    
                    if ($new == 1) {
                        $pdo->prepare("UPDATE documents SET is_featured = 0 WHERE is_featured = 1")->execute();
                    }
                    
                    $pdo->prepare("UPDATE documents SET is_featured = ? WHERE id = ?")->execute([$new, $docId]);
                    $success = $new ? '✅ 已设为推荐' : '✅ 已取消推荐';
                } else {
                    $error = '❌ 无效的文档ID';
                }
                break;
            
            // ============================================================
            // 处理举报
            // ============================================================
            case 'resolve_report':
                $reportId = (int)($_POST['report_id'] ?? 0);
                $reportStatus = $_POST['report_status'] ?? 'resolved';
                $comment = $_POST['admin_comment'] ?? '';
                if ($reportId > 0) {
                    $pdo->prepare("UPDATE document_reports SET status = ?, admin_comment = ?, resolved_at = NOW() WHERE id = ?")
                        ->execute([$reportStatus, $comment, $reportId]);
                    $success = '✅ 举报已处理';
                } else {
                    $error = '❌ 无效的举报ID';
                }
                break;
            
            default:
                $error = '❌ 未知操作: ' . $postAction;
                error_log("❌ 未知操作: " . $postAction);
        }
    } catch (PDOException $e) {
        $error = '操作失败：' . $e->getMessage();
        error_log("❌ 数据库错误: " . $e->getMessage());
    }
}

// 获取统计
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'pending'")->fetchColumn(),
    'approved' => $pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'approved'")->fetchColumn(),
    'rejected' => $pdo->query("SELECT COUNT(*) FROM documents WHERE status = 'rejected'")->fetchColumn(),
    'reports' => $pdo->query("SELECT COUNT(*) FROM document_reports WHERE status = 'pending'")->fetchColumn()
];

// 获取文档列表
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$sql = "SELECT d.*, u.username as submitter_name, r.name as reviewer_name 
        FROM documents d
        LEFT JOIN users u ON d.submitted_by = u.id
        LEFT JOIN users r ON d.reviewer_id = r.id
        WHERE 1=1";
$params = [];

if ($status !== 'all') {
    $sql .= " AND d.status = ?";
    $params[] = $status;
}
if ($keyword) {
    $sql .= " AND (d.title LIKE ? OR d.description LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}
$sql .= " ORDER BY d.created_at DESC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 获取举报列表
$reports = [];
if ($status === 'reports' || $action === 'reports') {
    $stmt = $pdo->prepare("
        SELECT r.*, d.title as doc_title, u.username as reporter_name
        FROM document_reports r
        JOIN documents d ON r.document_id = d.id
        LEFT JOIN users u ON r.user_id = u.id
        WHERE r.status = 'pending'
        ORDER BY r.created_at DESC
    ");
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<div>
    <style>
        .admin-doc-container { max-width: 1200px; margin: 0 auto; }
        .admin-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .admin-stats .stat-card { text-align: center; padding: 14px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; }
        .admin-stats .stat-card .num { font-size: 28px; font-weight: 800; }
        .admin-stats .stat-card .label { font-size: 12px; color: #6b7280; }
        .admin-stats .stat-card.pending .num { color: #d97706; }
        .admin-stats .stat-card.approved .num { color: #16a34a; }
        .admin-stats .stat-card.rejected .num { color: #dc2626; }
        .admin-stats .stat-card.reports .num { color: #7c3aed; }
        .admin-stats .stat-card.total .num { color: #2f6fed; }
        
        .admin-toolbar { display: flex; flex-wrap: wrap; gap: 10px; padding: 12px 16px; background: #f8fafc; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 16px; align-items: center; }
        .admin-toolbar select, .admin-toolbar input { padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; }
        .admin-toolbar .status-filter { display: flex; gap: 4px; flex-wrap: wrap; }
        .admin-toolbar .status-filter a { padding: 4px 14px; border-radius: 14px; border: 1px solid #d1d5db; font-size: 13px; text-decoration: none; color: #1f2937; transition: 0.2s; }
        .admin-toolbar .status-filter a.active { background: #2f6fed; color: #fff; border-color: #2f6fed; }
        .admin-toolbar .status-filter a:hover:not(.active) { border-color: #2f6fed; }
        
        .admin-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .admin-table th { text-align: left; padding: 10px 12px; background: #f8fafc; border-bottom: 2px solid #e5e7eb; font-weight: 600; }
        .admin-table td { padding: 8px 12px; border-bottom: 1px solid #f1f3f5; vertical-align: middle; }
        .admin-table tr:hover td { background: #fafafa; }
        .admin-table .status-badge { padding: 1px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
        .admin-table .status-badge.pending { background: #fef3c7; color: #d97706; }
        .admin-table .status-badge.approved { background: #e7f6ee; color: #16a34a; }
        .admin-table .status-badge.rejected { background: #fdeaea; color: #dc2626; }
        .admin-table .status-badge.hidden { background: #f1f3f5; color: #6b7280; }
        .admin-table .actions { display: flex; gap: 4px; flex-wrap: wrap; }
        .admin-table .actions .btn { font-size: 11px; padding: 3px 10px; min-height: 26px; }
        
        .batch-toolbar {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            flex-wrap: wrap;
            align-items: center;
        }
        .batch-toolbar .info {
            font-size: 13px;
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .batch-toolbar .info strong { color: #1f2937; }
        
        body.dark-mode .admin-stats .stat-card { background: #1e293b; border-color: #334155; }
        body.dark-mode .admin-toolbar { background: #1a2332; border-color: #334155; }
        body.dark-mode .admin-toolbar select, .admin-toolbar input { background: #0f172a; border-color: #334155; color: #e2e8f0; }
        body.dark-mode .admin-toolbar .status-filter a { color: #e2e8f0; border-color: #334155; }
        body.dark-mode .admin-toolbar .status-filter a.active { background: #2f6fed; color: #fff; border-color: #2f6fed; }
        body.dark-mode .admin-table th { background: #1a2332; border-color: #334155; color: #e2e8f0; }
        body.dark-mode .admin-table td { border-color: #334155; color: #e2e8f0; }
        body.dark-mode .admin-table tr:hover td { background: #1a2332; }
        body.dark-mode .batch-toolbar { background: #1a2332; border-color: #334155; }
        body.dark-mode .batch-toolbar .info { color: #94a3b8; }
        body.dark-mode .batch-toolbar .info strong { color: #e2e8f0; }
        
        @media (max-width: 768px) {
            .admin-table { font-size: 12px; }
            .admin-table th, .admin-table td { padding: 6px 8px; }
            .admin-toolbar { flex-direction: column; align-items: stretch; }
            .admin-toolbar .status-filter { flex-wrap: wrap; }
            .batch-toolbar { flex-direction: column; align-items: stretch; }
        }
    </style>

    <div class="admin-doc-container">
        <h2 class="section">📚 文档管理</h2>

        <?php if ($success): ?>
        <div style="color:#16a34a;padding:10px 14px;background:#e7f6ee;border-radius:8px;margin-bottom:14px;border:1px solid #bfe6cc;">✅ <?= h($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div style="color:#dc2626;padding:10px 14px;background:#fdeaea;border-radius:8px;margin-bottom:14px;border:1px solid #fcd4d4;">❌ <?= h($error) ?></div>
        <?php endif; ?>

        <!-- 统计 -->
        <div class="admin-stats">
            <div class="stat-card total"><div class="num"><?= $stats['total'] ?></div><div class="label">📚 全部</div></div>
            <div class="stat-card pending"><div class="num"><?= $stats['pending'] ?></div><div class="label">⏳ 待审核</div></div>
            <div class="stat-card approved"><div class="num"><?= $stats['approved'] ?></div><div class="label">✅ 已通过</div></div>
            <div class="stat-card rejected"><div class="num"><?= $stats['rejected'] ?></div><div class="label">❌ 已拒绝</div></div>
            <div class="stat-card reports"><div class="num"><?= $stats['reports'] ?></div><div class="label">🚨 待处理举报</div></div>
        </div>

        <!-- 工具栏 -->
        <div class="admin-toolbar">
            <div class="status-filter">
                <a href="?route=admin_documents&status=all" class="<?= $status === 'all' ? 'active' : '' ?>">全部</a>
                <a href="?route=admin_documents&status=pending" class="<?= $status === 'pending' ? 'active' : '' ?>">待审核</a>
                <a href="?route=admin_documents&status=approved" class="<?= $status === 'approved' ? 'active' : '' ?>">已通过</a>
                <a href="?route=admin_documents&status=rejected" class="<?= $status === 'rejected' ? 'active' : '' ?>">已拒绝</a>
                <a href="?route=admin_documents&action=reports" class="<?= $action === 'reports' ? 'active' : '' ?>">🚨 举报</a>
            </div>
            <div style="flex:1;"></div>
            <form method="GET" style="display:flex;gap:6px;align-items:center;">
                <input type="hidden" name="route" value="admin_documents">
                <input type="hidden" name="status" value="<?= h($status) ?>">
                <input type="text" name="keyword" placeholder="🔍 搜索..." value="<?= h($keyword) ?>" style="padding:6px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                <button type="submit" class="btn sm">搜索</button>
            </form>
        </div>

        <?php if ($action === 'reports'): ?>
        <!-- 举报列表 -->
        <h3 style="margin-bottom:12px;">🚨 待处理举报</h3>
        <?php if (empty($reports)): ?>
        <div style="text-align:center;padding:30px;color:#6b7280;">暂无待处理举报</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>文档</th>
                        <th>举报人</th>
                        <th>原因</th>
                        <th>描述</th>
                        <th>举报时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $r): ?>
                    <tr>
                        <td><a href="?route=doc_detail&id=<?= $r['document_id'] ?>" target="_blank"><?= h($r['doc_title']) ?></a></td>
                        <td><?= h($r['reporter_name'] ?: '匿名') ?></td>
                        <td><span class="status-badge pending"><?= h($r['reason']) ?></span></td>
                        <td style="max-width:200px;"><?= h($r['description'] ?: '无') ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($r['created_at'])) ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('确认已处理此举报？')">
                                <input type="hidden" name="action" value="resolve_report">
                                <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="report_status" value="resolved">
                                <input type="hidden" name="admin_comment" value="已处理">
                                <button type="submit" class="btn sm" style="background:#16a34a;">✅ 已处理</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('确认驳回此举报？')">
                                <input type="hidden" name="action" value="resolve_report">
                                <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                <input type="hidden" name="report_status" value="dismissed">
                                <input type="hidden" name="admin_comment" value="举报不成立">
                                <button type="submit" class="btn sm" style="background:#6b7280;">驳回</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <!-- 文档列表 -->
        <form method="POST" id="batchForm">
            <input type="hidden" name="action" id="batchAction" value="">
            
            <!-- 批量操作工具栏 -->
            <div class="batch-toolbar">
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <button type="button" class="btn sm" onclick="setBatchAction('batch_approve')" style="background:#16a34a;color:#fff;">✅ 批量通过</button>
                    <button type="button" class="btn sm" style="background:#dc2626;color:#fff;" onclick="setBatchAction('batch_delete')">🗑️ 批量删除</button>
                </div>
                <div class="info">
                    已选 <strong id="selectedCount">0</strong> 项
                </div>
                <div style="flex:1;"></div>
                <div style="font-size:12px;color:#6b7280;">
                    💡 勾选文档后点击批量操作按钮
                </div>
            </div>
            
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width:30px;"><input type="checkbox" id="selectAll" onchange="toggleAll()"></th>
                            <th>标题</th>
                            <th>类型</th>
                            <th>格式</th>
                            <th>提交者</th>
                            <th>状态</th>
                            <th>推荐</th>
                            <th>下载</th>
                            <th>提交时间</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                        <tr>
                            <td colspan="10" style="text-align:center;padding:30px;color:#6b7280;">没有找到文档</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                        <tr id="doc-row-<?= $doc['id'] ?>">
                            <td><input type="checkbox" class="doc-checkbox" name="ids[]" value="<?= $doc['id'] ?>" onchange="updateSelectedCount()"></td>
                            <td><a href="?route=doc_detail&id=<?= $doc['id'] ?>" target="_blank" style="color:#2f6fed;text-decoration:none;"><?= h($doc['title']) ?></a></td>
                            <td><?= h($doc['file_type']) ?></td>
                            <td><span style="background:#f1f3f5;padding:1px 6px;border-radius:4px;font-size:11px;"><?= strtoupper(h($doc['format'])) ?></span></td>
                            <td><?= h($doc['submitted_name'] ?: '匿名') ?></td>
                            <td><span class="status-badge <?= $doc['status'] ?>"><?= h($doc['status']) ?></span></td>
                            <td id="featured-status-<?= $doc['id'] ?>"><?= $doc['is_featured'] ? '⭐' : '-' ?></td>
                            <td><?= $doc['download_count'] ?></td>
                            <td><?= date('Y-m-d', strtotime($doc['created_at'])) ?></td>
                            <td>
                                <div class="actions">
                                    <?php if ($doc['status'] === 'pending'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('确认通过此文档？')">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                                        <button type="submit" class="btn sm" style="background:#16a34a;color:#fff;">通过</button>
                                    </form>
                                    <button type="button" class="btn sm" style="background:#dc2626;color:#fff;" onclick="rejectDoc(<?= $doc['id'] ?>)">拒绝</button>
                                    <?php endif; ?>
                                    <button type="button" class="btn sm ghost" onclick="toggleFeatured(<?= $doc['id'] ?>, <?= $doc['is_featured'] ? 1 : 0 ?>)">
                                        <?= $doc['is_featured'] ? '取消推荐' : '⭐推荐' ?>
                                    </button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('确认删除此文档？')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                                        <button type="submit" class="btn sm" style="background:#dc2626;color:#fff;">删除</button>
                                    </form>
                                    <a href="?route=edit_document&id=<?= $doc['id'] ?>" class="btn sm ghost">编辑</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- 拒绝弹窗 -->
    <div id="rejectModal" style="display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px);">
        <div style="background:#fff;border-radius:12px;max-width:420px;width:100%;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h3 style="margin:0;">❌ 拒绝文档</h3>
                <button onclick="closeRejectModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#9ca3af;">&times;</button>
            </div>
            <form method="POST" id="rejectForm">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="doc_id" id="rejectDocId">
                <div class="form-group">
                    <label style="display:block;font-size:13px;font-weight:600;color:#1f2937;margin-bottom:4px;">拒绝原因</label>
                    <textarea name="review_comment" id="rejectComment" rows="3" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;resize:vertical;" placeholder="请输入拒绝原因（可选）"></textarea>
                </div>
                <div style="display:flex;gap:10px;margin-top:12px;">
                    <button type="submit" class="btn" style="background:#dc2626;">确认拒绝</button>
                    <button type="button" class="btn ghost" onclick="closeRejectModal()">取消</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // ============================================================
    // 全选/取消全选
    // ============================================================
    function toggleAll() {
        var checked = document.getElementById('selectAll').checked;
        document.querySelectorAll('.doc-checkbox').forEach(function(cb) {
            cb.checked = checked;
        });
        updateSelectedCount();
    }

    // ============================================================
    // 更新已选数量
    // ============================================================
    function updateSelectedCount() {
        var count = document.querySelectorAll('.doc-checkbox:checked').length;
        document.getElementById('selectedCount').textContent = count;
        console.log('📌 已选数量:', count);
    }

    // ============================================================
    // 【修复】批量操作
    // ============================================================
    function setBatchAction(action) {
        var checked = document.querySelectorAll('.doc-checkbox:checked');
        var ids = [];
        checked.forEach(function(cb) {
            ids.push(cb.value);
        });
        
        console.log('📌 批量操作:', action);
        console.log('📌 选中的ID:', ids);
        
        if (ids.length === 0) {
            alert('❌ 请至少选择一个文档');
            return;
        }
        
        var actionNames = {
            'batch_approve': '批量通过',
            'batch_delete': '批量删除'
        };
        
        var confirmMsg = '确认' + (actionNames[action] || action) + ' ' + ids.length + ' 个文档？';
        if (!confirm(confirmMsg)) {
            return;
        }
        
        // 【修复】直接设置表单的 action 和提交
        var form = document.getElementById('batchForm');
        var actionInput = document.getElementById('batchAction');
        actionInput.value = action;
        
        // 确保所有选中的 checkbox 都被提交
        // 注意：checkbox 的 name 是 ids[]，这样提交时才会作为数组
        console.log('📌 提交表单，action:', action);
        form.submit();
    }

    // ============================================================
    // 推荐切换
    // ============================================================
    function toggleFeatured(docId, currentStatus) {
        var confirmMsg = currentStatus ? '确认取消推荐此文档？' : '确认推荐此文档？';
        if (!confirm(confirmMsg)) {
            return;
        }
        
        var btn = document.querySelector('button[onclick*="toggleFeatured(' + docId + ')"]');
        if (btn) {
            btn.disabled = true;
            btn.textContent = '处理中...';
        }
        
        var formData = new FormData();
        formData.append('action', 'toggle_featured');
        formData.append('doc_id', docId);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(function(response) {
            window.location.reload();
        })
        .catch(function(error) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = currentStatus ? '取消推荐' : '⭐推荐';
            }
            alert('❌ 操作失败，请重试');
        });
    }

    // ============================================================
    // 拒绝文档
    // ============================================================
    function rejectDoc(id) {
        document.getElementById('rejectDocId').value = id;
        document.getElementById('rejectModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeRejectModal() {
        document.getElementById('rejectModal').style.display = 'none';
        document.body.style.overflow = '';
    }

    // ESC 关闭弹窗
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeRejectModal();
        }
    });

    // 点击弹窗外部关闭
    document.getElementById('rejectModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeRejectModal();
        }
    });

    // 页面加载完成后的初始化
    document.addEventListener('DOMContentLoaded', function() {
        updateSelectedCount();
        console.log('📌 文档管理页面加载完成');
    });
    </script>
</div>

<!-- 暗色模式适配 -->
<style>
body.dark-mode #rejectModal > div {
    background: #1e293b;
    color: #e2e8f0;
}
body.dark-mode #rejectModal .form-group label {
    color: #c8c0d8;
}
body.dark-mode #rejectModal textarea {
    background: #0f172a;
    border-color: #334155;
    color: #e2e8f0;
}
body.dark-mode #rejectModal textarea:focus {
    border-color: #2f6fed;
    outline: none;
    box-shadow: 0 0 0 3px rgba(47,111,237,0.1);
}
</style>