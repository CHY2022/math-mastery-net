<?php
// pages/submit_document.php - 用户提交文档（所有用户可访问）
$user = getCurrentUser();
$isLoggedIn = $user !== null;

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
    $submitterName = trim($_POST['submitter_name'] ?? '');
    $submitterEmail = trim($_POST['submitter_email'] ?? '');
    $agreeTerms = isset($_POST['agree_terms']);
    
    if (empty($title)) {
        $error = '请输入文档标题';
    } elseif (empty($panUrl)) {
        $error = '请输入网盘链接';
    } elseif (!filter_var($panUrl, FILTER_VALIDATE_URL) && strpos($panUrl, 'pan.baidu.com') === false && strpos($panUrl, 'aliyundrive.com') === false) {
        $error = '请输入有效的网盘链接（支持百度网盘、阿里云盘等）';
    } elseif (!$isLoggedIn && empty($submitterName)) {
        $error = '请填写您的姓名';
    } elseif (!$isLoggedIn && empty($submitterEmail)) {
        $error = '请填写您的邮箱';
    } elseif (!$isLoggedIn && !filter_var($submitterEmail, FILTER_VALIDATE_EMAIL)) {
        $error = '请输入有效的邮箱地址';
    } elseif (!$agreeTerms) {
        $error = '请同意提交条款';
    } else {
        $pdo = getDB();
        
        $submittedBy = $isLoggedIn ? $user['id'] : 0;
        $submittedName = $isLoggedIn ? ($user['name'] ?? $user['username']) : $submitterName;
        $submittedEmail = $isLoggedIn ? $user['email'] : $submitterEmail;
        
        $stmt = $pdo->prepare("
            INSERT INTO documents (title, description, file_type, format, category, grade, pan_url, extract_code, file_size, 
                                  submitted_by, submitted_name, submitted_email, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$title, $description, $fileType, $format, $category, $grade, $panUrl, $extractCode, $fileSize,
                        $submittedBy, $submittedName, $submittedEmail]);
        
        $success = '✅ 文档提交成功！管理员审核后将发布。';
    }
}
?>
<div>
    <style>
        .submit-container { max-width: 700px; margin: 0 auto; }
        .submit-container .card { padding: 24px; }
        .submit-container .form-group { margin-bottom: 16px; }
        .submit-container .form-group label { font-weight: 600; font-size: 13px; color: #1f2937; display: block; margin-bottom: 4px; }
        .submit-container .form-group input, 
        .submit-container .form-group select,
        .submit-container .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            background: #fff;
            color: #1f2937;
        }
        .submit-container .form-group input:focus,
        .submit-container .form-group select:focus,
        .submit-container .form-group textarea:focus {
            border-color: #2f6fed;
            outline: none;
            box-shadow: 0 0 0 3px rgba(47,111,237,0.1);
        }
        .submit-container .form-group textarea { min-height: 80px; resize: vertical; }
        .submit-container .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .submit-container .terms { display: flex; align-items: flex-start; gap: 8px; font-size: 13px; color: #6b7280; }
        .submit-container .terms input { margin-top: 2px; width: 16px; height: 16px; accent-color: #2f6fed; }
        .submit-container .note {
            font-size: 13px;
            color: #6b7280;
            background: #f8fafc;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            border: 1px solid #e5e7eb;
        }
        .submit-container .note strong { color: #1f2937; }
        
        body.dark-mode .submit-container .form-group label { color: #e2e8f0; }
        body.dark-mode .submit-container .form-group input,
        body.dark-mode .submit-container .form-group select,
        body.dark-mode .submit-container .form-group textarea {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .submit-container .note {
            background: #1a2332;
            border-color: #334155;
            color: #94a3b8;
        }
        body.dark-mode .submit-container .note strong { color: #e2e8f0; }
        
        @media (max-width: 640px) {
            .submit-container .form-row { grid-template-columns: 1fr; }
        }
    </style>

    <div class="submit-container">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:16px;">
            <h2 class="section" style="margin:0;">📤 分享文档</h2>
            <a href="?route=documents" class="btn ghost sm">← 返回文档列表</a>
        </div>

        <div class="note">
            💡 <strong>分享说明：</strong> 欢迎分享优质学习资源！提交后需要管理员审核，通过后所有用户都可以浏览和下载。
            <?php if (!$isLoggedIn): ?>
            <br>👤 您当前为<strong>未登录</strong>状态，请填写您的姓名和邮箱以便我们联系。
            <?php else: ?>
            <br>👤 您已登录为 <strong><?= h($user['name'] ?? $user['username']) ?></strong>，将自动关联到您的账号。
            <?php endif; ?>
        </div>

        <?php if ($success): ?>
        <div style="color:#16a34a;padding:14px 18px;background:#e7f6ee;border-radius:8px;border:1px solid #bfe6cc;margin-bottom:16px;">
            <?= h($success) ?>
            <div style="margin-top:8px;">
                <a href="?route=documents" class="btn">📚 浏览文档</a>
            </div>
        </div>
        <?php else: ?>

        <?php if ($error): ?>
        <div style="color:#dc2626;padding:10px 14px;background:#fdeaea;border-radius:8px;margin-bottom:16px;border:1px solid #fcd4d4;">
            ❌ <?= h($error) ?>
        </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" onsubmit="return validateSubmitForm()">
                <div class="form-group">
                    <label>文档标题 *</label>
                    <input type="text" name="title" required placeholder="如：人教版七年级数学上册课件" value="<?= h($_POST['title'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>文档描述</label>
                    <textarea name="description" placeholder="简单描述文档内容、适用场景等"><?= h($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>文件类型 *</label>
                        <select name="file_type" required>
                            <option value="课件" <?= ($_POST['file_type'] ?? '') === '课件' ? 'selected' : '' ?>>课件</option>
                            <option value="试题" <?= ($_POST['file_type'] ?? '') === '试题' ? 'selected' : '' ?>>试题</option>
                            <option value="教辅" <?= ($_POST['file_type'] ?? '') === '教辅' ? 'selected' : '' ?>>教辅</option>
                            <option value="笔记" <?= ($_POST['file_type'] ?? '') === '笔记' ? 'selected' : '' ?>>笔记</option>
                            <option value="教案" <?= ($_POST['file_type'] ?? '') === '教案' ? 'selected' : '' ?>>教案</option>
                            <option value="试卷" <?= ($_POST['file_type'] ?? '') === '试卷' ? 'selected' : '' ?>>试卷</option>
                            <option value="其他" <?= ($_POST['file_type'] ?? '') === '其他' ? 'selected' : '' ?>>其他</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>文件格式 *</label>
                        <select name="format" required>
                            <option value="pdf" <?= ($_POST['format'] ?? '') === 'pdf' ? 'selected' : '' ?>>PDF</option>
                            <option value="ppt" <?= ($_POST['format'] ?? '') === 'ppt' ? 'selected' : '' ?>>PPT</option>
                            <option value="pptx" <?= ($_POST['format'] ?? '') === 'pptx' ? 'selected' : '' ?>>PPTX</option>
                            <option value="doc" <?= ($_POST['format'] ?? '') === 'doc' ? 'selected' : '' ?>>DOC</option>
                            <option value="docx" <?= ($_POST['format'] ?? '') === 'docx' ? 'selected' : '' ?>>DOCX</option>
                            <option value="xls" <?= ($_POST['format'] ?? '') === 'xls' ? 'selected' : '' ?>>XLS</option>
                            <option value="xlsx" <?= ($_POST['format'] ?? '') === 'xlsx' ? 'selected' : '' ?>>XLSX</option>
                            <option value="epub" <?= ($_POST['format'] ?? '') === 'epub' ? 'selected' : '' ?>>EPUB</option>
                            <option value="txt" <?= ($_POST['format'] ?? '') === 'txt' ? 'selected' : '' ?>>TXT</option>
                            <option value="other" <?= ($_POST['format'] ?? '') === 'other' ? 'selected' : '' ?>>其他</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>学科分类</label>
                        <input type="text" name="category" placeholder="如：数学、语文、英语" value="<?= h($_POST['category'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>适用年级</label>
                        <input type="text" name="grade" placeholder="如：七年级、高三" value="<?= h($_POST['grade'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>网盘链接 *</label>
                    <input type="url" name="pan_url" required placeholder="https://pan.baidu.com/s/xxxxx" value="<?= h($_POST['pan_url'] ?? '') ?>">
                    <div style="font-size:12px;color:#6b7280;margin-top:2px;">支持百度网盘、阿里云盘等分享链接</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>提取码</label>
                        <input type="text" name="extract_code" placeholder="如：abcd" value="<?= h($_POST['extract_code'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>文件大小</label>
                        <input type="text" name="file_size" placeholder="如：15.6 MB" value="<?= h($_POST['file_size'] ?? '') ?>">
                    </div>
                </div>

                <?php if (!$isLoggedIn): ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>您的姓名 *</label>
                        <input type="text" name="submitter_name" required placeholder="请输入您的姓名" value="<?= h($_POST['submitter_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>您的邮箱 *</label>
                        <input type="email" name="submitter_email" required placeholder="请输入您的邮箱" value="<?= h($_POST['submitter_email'] ?? '') ?>">
                    </div>
                </div>
                <?php endif; ?>

                <div class="terms">
                    <input type="checkbox" name="agree_terms" id="agreeTerms" <?= isset($_POST['agree_terms']) ? 'checked' : '' ?>>
                    <label for="agreeTerms">
                        我保证提交的文档不侵犯他人版权，内容健康合法，并同意管理员审核后发布。
                        如有侵权行为，本人承担全部责任。
                    </label>
                </div>

                <div class="form-actions" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;">
                    <button type="submit" class="btn">📤 提交审核</button>
                    <a href="?route=documents" class="btn ghost">取消</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function validateSubmitForm() {
        var agree = document.getElementById('agreeTerms');
        if (!agree.checked) {
            alert('❌ 请同意提交条款');
            return false;
        }
        return true;
    }
    </script>
</div>