<?php
// pages/edit_document.php - 编辑文档（管理员）
// 注意：此文件通过 index.php 加载，index.php 已包含所有必要依赖

$user = getCurrentUser();
if ($user['role'] !== 'admin') {
    header('Location: ?route=dashboard');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ?route=admin_documents');
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    header('Location: ?route=admin_documents');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $fileType = $_POST['file_type'] ?? '其他';
    $format = $_POST['format'] ?? 'pdf';
    $category = trim($_POST['category'] ?? '');
    $grade = trim($_POST['grade'] ?? '');
    $panUrl = trim($_POST['pan_url'] ?? '');
    $extractCode = trim($_POST['extract_code'] ?? '');
    $fileSize = trim($_POST['file_size'] ?? '');
    $status = $_POST['status'] ?? 'pending';
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($title)) {
        $error = '请输入文档标题';
    } elseif (empty($panUrl)) {
        $error = '请输入网盘链接';
    } else {
        try {
            $pdo->prepare("
                UPDATE documents SET 
                    title = ?, description = ?, file_type = ?, format = ?, category = ?, grade = ?,
                    pan_url = ?, extract_code = ?, file_size = ?, status = ?, is_featured = ?, sort_order = ?,
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([$title, $description, $fileType, $format, $category, $grade, $panUrl, $extractCode,
                        $fileSize, $status, $isFeatured, $sortOrder, $id]);
            $success = '✅ 文档已更新';
            // 重新加载
            $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
            $stmt->execute([$id]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = '更新失败：' . $e->getMessage();
        }
    }
}
?>
<div>
    <style>
        .edit-container { max-width: 700px; margin: 0 auto; }
        .edit-container .form-group { margin-bottom: 16px; }
        .edit-container .form-group label { font-weight: 600; font-size: 13px; color: #1f2937; display: block; margin-bottom: 4px; }
        .edit-container .form-group input, 
        .edit-container .form-group select,
        .edit-container .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            background: #fff;
            color: #1f2937;
        }
        .edit-container .form-group input:focus,
        .edit-container .form-group select:focus,
        .edit-container .form-group textarea:focus {
            border-color: #2f6fed;
            outline: none;
            box-shadow: 0 0 0 3px rgba(47,111,237,0.1);
        }
        .edit-container .form-group textarea { min-height: 80px; resize: vertical; }
        .edit-container .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .edit-container .checkbox-group { display: flex; align-items: center; gap: 8px; }
        .edit-container .checkbox-group input[type="checkbox"] { width: 18px; height: 18px; accent-color: #2f6fed; }
        
        body.dark-mode .edit-container .form-group label { color: #e2e8f0; }
        body.dark-mode .edit-container .form-group input,
        body.dark-mode .edit-container .form-group select,
        body.dark-mode .edit-container .form-group textarea {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        
        @media (max-width: 640px) {
            .edit-container .form-row { grid-template-columns: 1fr; }
        }
    </style>

    <div class="edit-container">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:16px;">
            <h2 class="section" style="margin:0;">✏️ 编辑文档</h2>
            <a href="?route=admin_documents" class="btn ghost sm">← 返回管理</a>
        </div>

        <?php if ($success): ?>
        <div style="color:#16a34a;padding:10px 14px;background:#e7f6ee;border-radius:8px;margin-bottom:14px;border:1px solid #bfe6cc;"><?= h($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div style="color:#dc2626;padding:10px 14px;background:#fdeaea;border-radius:8px;margin-bottom:14px;border:1px solid #fcd4d4;">❌ <?= h($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label>文档标题 *</label>
                    <input type="text" name="title" required value="<?= h($doc['title']) ?>">
                </div>
                <div class="form-group">
                    <label>文档描述</label>
                    <textarea name="description" rows="3"><?= h($doc['description']) ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>文件类型 *</label>
                        <select name="file_type">
                            <option value="课件" <?= $doc['file_type'] === '课件' ? 'selected' : '' ?>>课件</option>
                            <option value="试题" <?= $doc['file_type'] === '试题' ? 'selected' : '' ?>>试题</option>
                            <option value="教辅" <?= $doc['file_type'] === '教辅' ? 'selected' : '' ?>>教辅</option>
                            <option value="笔记" <?= $doc['file_type'] === '笔记' ? 'selected' : '' ?>>笔记</option>
                            <option value="教案" <?= $doc['file_type'] === '教案' ? 'selected' : '' ?>>教案</option>
                            <option value="试卷" <?= $doc['file_type'] === '试卷' ? 'selected' : '' ?>>试卷</option>
                            <option value="其他" <?= $doc['file_type'] === '其他' ? 'selected' : '' ?>>其他</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>文件格式 *</label>
                        <select name="format">
                            <option value="pdf" <?= $doc['format'] === 'pdf' ? 'selected' : '' ?>>PDF</option>
                            <option value="ppt" <?= $doc['format'] === 'ppt' ? 'selected' : '' ?>>PPT</option>
                            <option value="pptx" <?= $doc['format'] === 'pptx' ? 'selected' : '' ?>>PPTX</option>
                            <option value="doc" <?= $doc['format'] === 'doc' ? 'selected' : '' ?>>DOC</option>
                            <option value="docx" <?= $doc['format'] === 'docx' ? 'selected' : '' ?>>DOCX</option>
                            <option value="xls" <?= $doc['format'] === 'xls' ? 'selected' : '' ?>>XLS</option>
                            <option value="xlsx" <?= $doc['format'] === 'xlsx' ? 'selected' : '' ?>>XLSX</option>
                            <option value="epub" <?= $doc['format'] === 'epub' ? 'selected' : '' ?>>EPUB</option>
                            <option value="txt" <?= $doc['format'] === 'txt' ? 'selected' : '' ?>>TXT</option>
                            <option value="other" <?= $doc['format'] === 'other' ? 'selected' : '' ?>>其他</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>学科分类</label>
                        <input type="text" name="category" value="<?= h($doc['category']) ?>">
                    </div>
                    <div class="form-group">
                        <label>适用年级</label>
                        <input type="text" name="grade" value="<?= h($doc['grade']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>网盘链接 *</label>
                    <input type="url" name="pan_url" required value="<?= h($doc['pan_url']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>提取码</label>
                        <input type="text" name="extract_code" value="<?= h($doc['extract_code']) ?>">
                    </div>
                    <div class="form-group">
                        <label>文件大小</label>
                        <input type="text" name="file_size" value="<?= h($doc['file_size']) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>状态</label>
                        <select name="status">
                            <option value="pending" <?= $doc['status'] === 'pending' ? 'selected' : '' ?>>待审核</option>
                            <option value="approved" <?= $doc['status'] === 'approved' ? 'selected' : '' ?>>已通过</option>
                            <option value="rejected" <?= $doc['status'] === 'rejected' ? 'selected' : '' ?>>已拒绝</option>
                            <option value="hidden" <?= $doc['status'] === 'hidden' ? 'selected' : '' ?>>隐藏</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>排序</label>
                        <input type="number" name="sort_order" value="<?= $doc['sort_order'] ?>">
                    </div>
                </div>
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="is_featured" value="1" <?= $doc['is_featured'] ? 'checked' : '' ?>>
                    <label style="font-weight:400;cursor:pointer;">⭐ 设为推荐</label>
                </div>
                <div class="form-actions" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" class="btn">💾 保存修改</button>
                    <a href="?route=admin_documents" class="btn ghost">取消</a>
                </div>
            </form>
        </div>
    </div>
</div>