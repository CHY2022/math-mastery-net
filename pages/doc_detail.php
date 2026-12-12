<?php
// pages/doc_detail.php - 文档详情页（修复下载 + 分享功能）
$user = getCurrentUser();
$isLoggedIn = $user !== null;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ?route=documents');
    exit;
}

$pdo = getDB();

// 获取文档详情
$stmt = $pdo->prepare("
    SELECT d.*, u.username as reviewer_name,
           (SELECT COUNT(*) FROM document_favorites WHERE document_id = d.id) as favorite_count,
           (SELECT COUNT(*) FROM document_reports WHERE document_id = d.id AND status = 'pending') as report_count
    FROM documents d
    LEFT JOIN users u ON d.reviewer_id = u.id
    WHERE d.id = ? AND d.status = 'approved'
");
$stmt->execute([$id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    header('Location: ?route=documents');
    exit;
}

// 增加浏览次数
$pdo->prepare("UPDATE documents SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);

// 检查是否已收藏
$isFavorited = false;
if ($isLoggedIn) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM document_favorites WHERE user_id = ? AND document_id = ?");
    $stmt->execute([$user['id'], $id]);
    $isFavorited = $stmt->fetchColumn() > 0;
}

// 格式图标
$formatIcons = [
    'pdf' => '/uploads/ico/pdf.png',
    'ppt' => '/uploads/ico/ppt.png',
    'pptx' => '/uploads/ico/pptx.png',
    'doc' => '/uploads/ico/doc.png',
    'docx' => '/uploads/ico/docx.png',
    'xls' => '/uploads/ico/xls.png',
    'xlsx' => '/uploads/ico/xlsx.png',
    'txt' => '/uploads/ico/txt.png',
    'epub' => '/uploads/ico/epub.png',
    'other' => '/uploads/ico/other.png'
];
$icon = $formatIcons[$doc['format']] ?? '/uploads/ico/other.png';
$formatColor = [
    'ppt' => '#d97706', 'pptx' => '#d97706',
    'pdf' => '#dc2626', 'doc' => '#2563eb', 'docx' => '#2563eb',
    'xls' => '#16a34a', 'xlsx' => '#16a34a',
    'epub' => '#7c3aed', 'txt' => '#6b7280',
    'other' => '#6b7280'
];
$color = $formatColor[$doc['format']] ?? '#6b7280';
?>
<div>
    <style>
        .doc-detail-container { max-width: 800px; margin: 0 auto; }
        .doc-detail-card { padding: 28px; }
        .doc-detail-card .doc-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
        }
        .doc-detail-card .doc-icon img {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }
        .doc-detail-card .doc-title {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }
        .doc-detail-card .doc-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }
        .doc-detail-card .doc-meta .tag {
            padding: 2px 12px;
            border-radius: 14px;
            font-size: 13px;
        }
        .doc-detail-card .doc-meta .tag.type { background: #eef3ff; color: #2f6fed; }
        .doc-detail-card .doc-meta .tag.format { background: #f1f3f5; color: #6b7280; }
        .doc-detail-card .doc-meta .tag.grade { background: #e7f6ee; color: #16a34a; }
        .doc-detail-card .doc-meta .tag.category { background: #fef3c7; color: #d97706; }
        .doc-detail-card .doc-meta .tag.featured { background: #fef3c7; color: #d97706; }
        
        .doc-detail-card .stats-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 16px 24px;
            font-size: 14px;
            color: #6b7280;
            padding: 12px 0;
            border-top: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 16px;
        }
        .doc-detail-card .stats-bar span strong { color: #1f2937; }
        
        .doc-detail-card .doc-desc {
            font-size: 15px;
            line-height: 1.8;
            color: #374151;
            padding: 16px;
            background: #f8fafc;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        
        .doc-detail-card .doc-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 16px;
        }
        
        .doc-detail-card .doc-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding-top: 16px;
            border-top: 1px solid #e5e7eb;
            align-items: center;
        }
        
        .doc-detail-card .btn-download {
            padding: 10px 30px;
            background: #2f6fed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .doc-detail-card .btn-download:hover { background: #1e4fb0; }
        
        .doc-detail-card .btn-favorite {
            padding: 10px 24px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            font-size: 14px;
            cursor: pointer;
            transition: 0.2s;
        }
        .doc-detail-card .btn-favorite:hover { border-color: #2f6fed; }
        .doc-detail-card .btn-favorite.active { background: #eef3ff; border-color: #2f6fed; color: #2f6fed; }
        
        .doc-detail-card .btn-share {
            padding: 10px 24px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            font-size: 14px;
            cursor: pointer;
            transition: 0.2s;
            color: #1f2937;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .doc-detail-card .btn-share:hover { border-color: #2f6fed; background: #eef3ff; }
        
        .doc-detail-card .btn-report {
            padding: 8px 16px;
            border: 1px solid #dc2626;
            border-radius: 6px;
            background: #fff;
            color: #dc2626;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
        }
        .doc-detail-card .btn-report:hover { background: #fdeaea; }
        
        .doc-detail-card .btn-login {
            padding: 10px 30px;
            background: #2f6fed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .doc-detail-card .btn-login:hover { background: #1e4fb0; }
        
        .doc-detail-card .btn-register {
            padding: 10px 24px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            color: #1f2937;
        }
        .doc-detail-card .btn-register:hover { border-color: #2f6fed; background: #eef3ff; }
        
        .doc-detail-card .login-prompt {
            padding: 16px 20px;
            background: #f0f4ff;
            border-radius: 8px;
            border: 1px dashed #2f6fed;
            text-align: center;
            margin-bottom: 16px;
        }
        .doc-detail-card .login-prompt p {
            margin: 0 0 8px 0;
            color: #1f2937;
            font-size: 14px;
        }
        .doc-detail-card .login-prompt .actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .share-modal {
            display: none;
            position: fixed;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 16px;
            backdrop-filter: blur(4px);
        }
        .share-modal.show { display: flex; }
        .share-modal-content {
            background: #fff;
            border-radius: 12px;
            max-width: 480px;
            width: 100%;
            padding: 28px 32px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: modalIn 0.25s ease;
        }
        .share-modal-content h3 {
            margin: 0 0 8px 0;
            font-size: 18px;
            color: #1f2937;
        }
        .share-modal-content .close-btn {
            float: right;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #9ca3af;
        }
        .share-modal-content .close-btn:hover { color: #1f2937; }
        .share-modal-content .share-url {
            display: flex;
            gap: 8px;
            margin: 12px 0;
        }
        .share-modal-content .share-url input {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 13px;
            background: #f8fafc;
            color: #1f2937;
        }
        .share-modal-content .share-url input:focus {
            border-color: #2f6fed;
            outline: none;
        }
        .share-modal-content .share-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .share-modal-content .share-buttons button {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            transition: 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .share-modal-content .share-buttons .btn-copy { background: #2f6fed; color: #fff; }
        .share-modal-content .share-buttons .btn-copy:hover { background: #1e4fb0; }
        .share-modal-content .share-buttons .btn-wechat { background: #07c160; color: #fff; }
        .share-modal-content .share-buttons .btn-wechat:hover { background: #06ad56; }
        .share-modal-content .share-buttons .btn-qq { background: #12b7f5; color: #fff; }
        .share-modal-content .share-buttons .btn-qq:hover { background: #0ea5e0; }
        .share-modal-content .share-buttons .btn-weibo { background: #ff8200; color: #fff; }
        .share-modal-content .share-buttons .btn-weibo:hover { background: #e67500; }
        
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.95) translateY(-20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        
        body.dark-mode .doc-detail-card .doc-title { color: #e2e8f0; }
        body.dark-mode .doc-detail-card .doc-desc { background: #1a2332; color: #c8c0d8; }
        body.dark-mode .doc-detail-card .doc-info { color: #94a3b8; }
        body.dark-mode .doc-detail-card .stats-bar { border-color: #334155; }
        body.dark-mode .doc-detail-card .stats-bar span strong { color: #e2e8f0; }
        body.dark-mode .doc-detail-card .btn-favorite { background: #1a2332; border-color: #334155; color: #e2e8f0; }
        body.dark-mode .doc-detail-card .btn-favorite.active { background: #1a2332; border-color: #2f6fed; color: #60a5fa; }
        body.dark-mode .doc-detail-card .btn-share { background: #1a2332; border-color: #334155; color: #e2e8f0; }
        body.dark-mode .doc-detail-card .btn-share:hover { border-color: #2f6fed; background: #1a2332; }
        body.dark-mode .doc-detail-card .btn-register { background: #1a2332; border-color: #334155; color: #e2e8f0; }
        body.dark-mode .doc-detail-card .btn-register:hover { border-color: #2f6fed; background: #1a2332; }
        body.dark-mode .doc-detail-card .login-prompt { background: #1a2332; border-color: #2f6fed; }
        body.dark-mode .doc-detail-card .login-prompt p { color: #e2e8f0; }
        body.dark-mode .share-modal-content { background: #1e293b; color: #e2e8f0; }
        body.dark-mode .share-modal-content h3 { color: #e2e8f0; }
        body.dark-mode .share-modal-content .share-url input { background: #0f172a; border-color: #334155; color: #e2e8f0; }
        body.dark-mode .share-modal-content .close-btn { color: #94a3b8; }
        body.dark-mode .share-modal-content .close-btn:hover { color: #e2e8f0; }
        
        @media (max-width: 640px) {
            .doc-detail-card { padding: 16px; }
            .doc-detail-card .doc-title { font-size: 20px; }
            .doc-detail-card .doc-info { grid-template-columns: 1fr; }
            .doc-detail-card .doc-actions { flex-direction: column; align-items: stretch; }
            .doc-detail-card .doc-actions .btn-download { width: 100%; justify-content: center; }
            .doc-detail-card .doc-actions .btn-login { width: 100%; justify-content: center; }
            .doc-detail-card .doc-header { flex-wrap: wrap; }
            .share-modal-content { padding: 20px; }
            .share-modal-content .share-buttons { flex-direction: column; }
        }
    </style>

    <div class="doc-detail-container">
        <div style="margin-bottom:12px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <a href="?route=documents" class="btn ghost sm">← 返回文档列表</a>
            <button class="btn sm ghost" onclick="shareDocument()">📤 分享</button>
        </div>

        <div class="card doc-detail-card">
            <div class="doc-header">
                <div class="doc-icon">
                    <img src="<?= $icon ?>" alt="<?= strtoupper(h($doc['format'])) ?>">
                </div>
                <div>
                    <h1 class="doc-title"><?= h($doc['title']) ?></h1>
                    <?php if ($doc['is_featured']): ?>
                    <span class="tag featured">⭐ 推荐</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="doc-meta">
                <span class="tag type"><?= h($doc['file_type']) ?></span>
                <span class="tag format" style="background:<?= $color ?>20;color:<?= $color ?>;"><?= strtoupper(h($doc['format'])) ?></span>
                <?php if ($doc['category']): ?>
                <span class="tag category"><?= h($doc['category']) ?></span>
                <?php endif; ?>
                <?php if ($doc['grade']): ?>
                <span class="tag grade"><?= h($doc['grade']) ?></span>
                <?php endif; ?>
            </div>

            <div class="stats-bar">
                <span>👁️ <strong><?= $doc['view_count'] ?></strong> 浏览</span>
                <span>⬇️ <strong><?= $doc['download_count'] ?></strong> 下载</span>
                <span>❤️ <strong><?= $doc['favorite_count'] ?? 0 ?></strong> 收藏</span>
                <?php if ($doc['file_size']): ?>
                <span>📦 <strong><?= h($doc['file_size']) ?></strong></span>
                <?php endif; ?>
            </div>

            <div class="doc-desc"><?= nl2br(h($doc['description'] ?: '暂无描述')) ?></div>

            <div class="doc-info">
                <div><strong>提交者：</strong><?= h($doc['submitted_name'] ?: '匿名') ?></div>
                <div><strong>提交时间：</strong><?= date('Y-m-d H:i', strtotime($doc['created_at'])) ?></div>
                <?php if ($doc['extract_code']): ?>
                <div><strong>提取码：</strong><code><?= h($doc['extract_code']) ?></code></div>
                <?php endif; ?>
                <?php if ($doc['reviewer_name']): ?>
                <div><strong>审核人：</strong><?= h($doc['reviewer_name']) ?></div>
                <?php endif; ?>
            </div>

            <!-- ============================================================
            未登录时显示登录/注册提示
            ============================================================ -->
            <?php if (!$isLoggedIn): ?>
            <div class="login-prompt">
                <p>🔒 登录后即可下载文档</p>
                <div class="actions">
                    <a href="?route=login" class="btn">🔑 登录</a>
                    <a href="?route=register" class="btn ghost">📝 注册</a>
                </div>
            </div>
            <?php endif; ?>

            <!-- ============================================================
            操作按钮
            ============================================================ -->
            <div class="doc-actions">
                <?php if ($isLoggedIn): ?>
                <!-- 已登录：显示下载按钮 -->
                <button class="btn-download" onclick="downloadDocument(<?= $doc['id'] ?>, '<?= addslashes($doc['pan_url']) ?>', '<?= addslashes($doc['extract_code']) ?>')">
                    ⬇️ 下载文档
                </button>
                <button class="btn-favorite <?= $isFavorited ? 'active' : '' ?>" onclick="toggleFavorite(<?= $doc['id'] ?>, this)">
                    <?= $isFavorited ? '❤️ 已收藏' : '🤍 收藏' ?>
                </button>
                <button class="btn-report" onclick="showReportModal(<?= $doc['id'] ?>, '<?= addslashes($doc['title']) ?>')">
                    🚨 举报
                </button>
                <?php else: ?>
                <!-- 未登录：显示登录和注册按钮 -->
                <a href="?route=login" class="btn-login">🔑 登录后下载</a>
                <a href="?route=register" class="btn-register">📝 注册</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================
    分享弹窗
    ============================================================ -->
    <div class="share-modal" id="shareModal">
        <div class="share-modal-content">
            <button class="close-btn" onclick="closeShareModal()">&times;</button>
            <h3>📤 分享文档</h3>
            <p style="color:#6b7280;font-size:14px;">复制链接分享给好友，让他们也能查看此文档</p>
            <div class="share-url">
                <input type="text" id="shareUrlInput" value="<?= htmlspecialchars('https://' . $_SERVER['HTTP_HOST'] . '/?route=doc_detail&id=' . $doc['id']) ?>" readonly>
                <button class="btn sm" onclick="copyShareUrl()">📋 复制</button>
            </div>
            <div class="share-buttons">
                <button class="btn-copy" onclick="copyShareUrl()">📋 复制链接</button>
                <button class="btn-wechat" onclick="shareToWechat()">💬 微信</button>
                <button class="btn-qq" onclick="shareToQQ()">🐧 QQ</button>
                <button class="btn-weibo" onclick="shareToWeibo()">📱 微博</button>
            </div>
            <div style="margin-top:12px;font-size:12px;color:#9ca3af;">
                💡 分享链接不需要登录即可查看文档详情
            </div>
        </div>
    </div>

    <!-- ============================================================
    举报弹窗
    ============================================================ -->
    <div id="reportModal" style="display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px);">
        <div style="background:#fff;border-radius:12px;max-width:480px;width:100%;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                <h3 style="margin:0;">🚨 举报文档</h3>
                <button onclick="closeReportModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#9ca3af;">&times;</button>
            </div>
            <form id="reportForm" onsubmit="submitReport(event)">
                <input type="hidden" id="reportDocId" value="<?= $doc['id'] ?>">
                <p style="font-size:13px;color:#6b7280;margin-bottom:12px;">
                    举报文档：<strong id="reportDocTitle"><?= h($doc['title']) ?></strong>
                </p>
                <div class="form-group" style="margin-bottom:12px;">
                    <label style="display:block;font-size:13px;font-weight:600;color:#1f2937;margin-bottom:4px;">举报原因 *</label>
                    <select id="reportReason" required style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;">
                        <option value="">请选择</option>
                        <option value="侵权">侵权（侵犯版权）</option>
                        <option value="低质量">低质量/内容错误</option>
                        <option value="链接失效">链接失效</option>
                        <option value="色情">色情/低俗</option>
                        <option value="暴力">暴力/不良内容</option>
                        <option value="其他">其他</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label style="display:block;font-size:13px;font-weight:600;color:#1f2937;margin-bottom:4px;">详细描述</label>
                    <textarea id="reportDesc" rows="3" style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;resize:vertical;" placeholder="请详细描述问题..."></textarea>
                </div>
                <div class="form-actions" style="margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;display:flex;gap:10px;">
                    <button type="submit" class="btn" style="background:#dc2626;">提交举报</button>
                    <button type="button" class="btn ghost" onclick="closeReportModal()">取消</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // ============================================================
    // 下载文档（与 documents.php 保持一致）
    // ============================================================
    function downloadDocument(id, panUrl, extractCode) {
        // 检查今天是否已经显示过提示
        var today = new Date().toDateString();
        var lastShown = localStorage.getItem('doc_download_tip_date');
        
        if (lastShown !== today) {
            showDownloadTip(id, panUrl, extractCode);
        } else {
            openDownloadLink(id, panUrl, extractCode);
        }
    }

    // ============================================================
    // 显示下载提示弹窗
    // ============================================================
    function showDownloadTip(id, panUrl, extractCode) {
        var existing = document.getElementById('downloadTipModal');
        if (existing) {
            existing.remove();
        }
        
        var modal = document.createElement('div');
        modal.id = 'downloadTipModal';
        modal.style.cssText = 'position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px);animation:fadeIn 0.3s ease;';
        
        modal.innerHTML = `
            <div style="background:#fff;border-radius:16px;max-width:460px;width:100%;padding:32px 28px;box-shadow:0 20px 60px rgba(0,0,0,0.3);text-align:center;position:relative;animation:slideUp 0.3s ease;">
                <div style="font-size:48px;margin-bottom:12px;">📚</div>
                <h3 style="margin:0 0 8px 0;color:#1f2937;font-size:18px;">温馨提示</h3>
                <p style="color:#6b7280;font-size:14px;line-height:1.8;margin:0 0 20px 0;">
                    本平台的文档资源为<strong style="color:#dc2626;">内部资料</strong>，<br>
                    仅提供给本站用户学习使用，<strong style="color:#dc2626;">请勿对外传播</strong>。<br>
                    感谢您的理解与配合！ 🙏
                </p>
                <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                    <button onclick="confirmDownload(${id}, '${panUrl.replace(/'/g, "\\'")}', '${extractCode ? extractCode.replace(/'/g, "\\'") : ''}')" 
                            style="padding:10px 32px;background:#2f6fed;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:0.2s;">
                        ✅ 我知道了，继续下载
                    </button>
                    <button onclick="closeDownloadTip()" 
                            style="padding:10px 24px;background:#f1f3f5;color:#6b7280;border:none;border-radius:8px;font-size:14px;cursor:pointer;transition:0.2s;">
                        取消
                    </button>
                </div>
                <div style="margin-top:12px;font-size:12px;color:#9ca3af;">
                    💡 今天不再显示此提示
                </div>
            </div>
        `;
        
        var style = document.createElement('style');
        style.id = 'downloadTipStyle';
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes slideUp {
                from { transform: translateY(30px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
        document.body.appendChild(modal);
        
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeDownloadTip();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeDownloadTip();
        });
    }

    function confirmDownload(id, panUrl, extractCode) {
        var today = new Date().toDateString();
        localStorage.setItem('doc_download_tip_date', today);
        closeDownloadTip();
        openDownloadLink(id, panUrl, extractCode);
    }

    function closeDownloadTip() {
        var modal = document.getElementById('downloadTipModal');
        if (modal) modal.remove();
        var style = document.getElementById('downloadTipStyle');
        if (style) style.remove();
    }

    function openDownloadLink(id, panUrl, extractCode) {
        fetch('api/documents.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'record_download', document_id: id })
        }).catch(function() {});
        
        if (panUrl) {
            var url = panUrl;
            if (!url.startsWith('http://') && !url.startsWith('https://')) {
                url = 'https://' + url;
            }
            if (extractCode) {
                var separator = url.indexOf('?') > -1 ? '&' : '?';
                url += separator + 'pwd=' + encodeURIComponent(extractCode);
            }
            window.open(url, '_blank');
        } else {
            alert('❌ 链接无效');
        }
    }

    // ============================================================
    // 收藏切换
    // ============================================================
    function toggleFavorite(docId, btn) {
        var isFav = btn.classList.contains('active');
        fetch('api/documents.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: isFav ? 'unfavorite' : 'favorite',
                document_id: docId
            })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                if (isFav) {
                    btn.classList.remove('active');
                    btn.textContent = '🤍 收藏';
                } else {
                    btn.classList.add('active');
                    btn.textContent = '❤️ 已收藏';
                }
                var stats = document.querySelector('.stats-bar');
                if (stats) {
                    var favSpan = stats.querySelector('span:nth-child(3)');
                    if (favSpan) {
                        var current = parseInt(favSpan.textContent.match(/\d+/)?.[0] || 0);
                        favSpan.innerHTML = '❤️ <strong>' + (isFav ? current - 1 : current + 1) + '</strong> 收藏';
                    }
                }
            } else {
                alert('❌ ' + (data.error || '操作失败'));
            }
        })
        .catch(function() {
            alert('❌ 网络错误');
        });
    }

    // ============================================================
    // 分享功能
    // ============================================================
    function shareDocument() {
        document.getElementById('shareModal').classList.add('show');
        document.body.style.overflow = 'hidden';
        // 选中链接文本方便复制
        var input = document.getElementById('shareUrlInput');
        if (input) {
            input.select();
            input.setSelectionRange(0, input.value.length);
        }
    }

    function closeShareModal() {
        document.getElementById('shareModal').classList.remove('show');
        document.body.style.overflow = '';
    }

    function copyShareUrl() {
        var input = document.getElementById('shareUrlInput');
        if (!input) return;
        input.select();
        input.setSelectionRange(0, input.value.length);
        try {
            document.execCommand('copy');
            alert('✅ 链接已复制到剪贴板');
        } catch(e) {
            // 降级方案
            navigator.clipboard.writeText(input.value).then(function() {
                alert('✅ 链接已复制到剪贴板');
            }).catch(function() {
                alert('📋 请手动复制链接：\n' + input.value);
            });
        }
    }

    function shareToWechat() {
        var url = encodeURIComponent('https://' + window.location.host + '/?route=doc_detail&id=<?= $doc['id'] ?>');
        var title = encodeURIComponent('<?= addslashes($doc['title']) ?>');
        // 微信无法直接跳转，复制链接提示
        copyShareUrl();
        alert('💡 请将复制的链接发送给微信好友');
    }

    function shareToQQ() {
        var url = encodeURIComponent('https://' + window.location.host + '/?route=doc_detail&id=<?= $doc['id'] ?>');
        var title = encodeURIComponent('<?= addslashes($doc['title']) ?>');
        window.open('https://connect.qq.com/widget/shareqq/index.html?url=' + url + '&title=' + title, '_blank');
    }

    function shareToWeibo() {
        var url = encodeURIComponent('https://' + window.location.host + '/?route=doc_detail&id=<?= $doc['id'] ?>');
        var title = encodeURIComponent('<?= addslashes($doc['title']) ?>');
        window.open('https://service.weibo.com/share/share.php?url=' + url + '&title=' + title, '_blank');
    }

    // ============================================================
    // 举报功能
    // ============================================================
    function showReportModal(docId, docTitle) {
        document.getElementById('reportDocId').value = docId;
        document.getElementById('reportDocTitle').textContent = docTitle;
        document.getElementById('reportModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeReportModal() {
        document.getElementById('reportModal').style.display = 'none';
        document.body.style.overflow = '';
    }

    function submitReport(e) {
        e.preventDefault();
        var docId = document.getElementById('reportDocId').value;
        var reason = document.getElementById('reportReason').value;
        var description = document.getElementById('reportDesc').value;
        
        if (!reason) {
            alert('❌ 请选择举报原因');
            return;
        }
        
        var btn = e.target.querySelector('button[type="submit"]');
        var originalText = btn.textContent;
        btn.textContent = '提交中...';
        btn.disabled = true;
        
        fetch('api/documents.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: 'report',
                document_id: parseInt(docId),
                reason: reason,
                description: description
            })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                alert('✅ 举报已提交，管理员将尽快处理');
                closeReportModal();
                document.getElementById('reportForm').reset();
            } else {
                alert('❌ ' + (data.error || '举报提交失败'));
            }
        })
        .catch(function() {
            alert('❌ 网络错误');
        })
        .finally(function() {
            btn.textContent = originalText;
            btn.disabled = false;
        });
    }

    // ESC 关闭弹窗
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeReportModal();
            closeShareModal();
            closeDownloadTip();
        }
    });

    // 点击弹窗外部关闭
    document.getElementById('shareModal').addEventListener('click', function(e) {
        if (e.target === this) closeShareModal();
    });
    document.getElementById('reportModal').addEventListener('click', function(e) {
        if (e.target === this) closeReportModal();
    });
    </script>
</div>

<!-- 暗色模式适配 -->
<style>
body.dark-mode #reportModal > div {
    background: #1e293b;
    color: #e2e8f0;
}
body.dark-mode #reportModal .form-group label {
    color: #c8c0d8;
}
body.dark-mode #reportModal textarea,
body.dark-mode #reportModal select {
    background: #0f172a;
    border-color: #334155;
    color: #e2e8f0;
}
body.dark-mode #downloadTipModal > div {
    background: #1e293b;
    color: #e2e8f0;
}
body.dark-mode #downloadTipModal h3 {
    color: #e2e8f0;
}
body.dark-mode #downloadTipModal p {
    color: #94a3b8;
}
body.dark-mode #downloadTipModal button:last-child {
    background: #334155;
    color: #e2e8f0;
}
</style>