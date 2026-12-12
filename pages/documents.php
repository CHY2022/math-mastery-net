<?php
// pages/documents.php - 文档列表（无 Cookie，使用 URL 参数）

// 1. 获取视图模式 - 只从 URL 参数获取
$viewMode = isset($_GET['view']) ? $_GET['view'] : 'card';
// 验证有效值
if (!in_array($viewMode, ['card', 'list'])) {
    $viewMode = 'card';
}

// 2. 获取当前用户（header.php 已经做了，但为了安全再获取一次）
$user = getCurrentUser();
$isLoggedIn = $user !== null;

$pdo = getDB();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// 筛选参数
$filterType = isset($_GET['type']) ? trim($_GET['type']) : '';
$filterFormat = isset($_GET['format']) ? trim($_GET['format']) : '';
$filterCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$filterGrade = isset($_GET['grade']) ? trim($_GET['grade']) : '';
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// 构建查询
$sql = "SELECT d.*, u.username as reviewer_name 
        FROM documents d 
        LEFT JOIN users u ON d.reviewer_id = u.id 
        WHERE d.status = 'approved'";
$params = [];

if ($filterType) {
    $sql .= " AND d.file_type = ?";
    $params[] = $filterType;
}
if ($filterFormat) {
    $sql .= " AND d.format = ?";
    $params[] = $filterFormat;
}
if ($filterCategory) {
    $sql .= " AND d.category = ?";
    $params[] = $filterCategory;
}
if ($filterGrade) {
    $sql .= " AND d.grade = ?";
    $params[] = $filterGrade;
}
if ($keyword) {
    $sql .= " AND (d.title LIKE ? OR d.description LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

// 排序
switch ($sort) {
    case 'popular':
        $sql .= " ORDER BY d.download_count DESC";
        break;
    case 'featured':
        $sql .= " ORDER BY d.is_featured DESC, d.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY d.created_at DESC";
}

// 获取总数
$countSql = str_replace("d.*, u.username as reviewer_name", "COUNT(*)", $sql);
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$sql .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 获取所有筛选选项
$types = $pdo->query("SELECT DISTINCT file_type FROM documents WHERE status='approved'")->fetchAll(PDO::FETCH_COLUMN);
$formats = $pdo->query("SELECT DISTINCT format FROM documents WHERE status='approved'")->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query("SELECT DISTINCT category FROM documents WHERE status='approved' AND category IS NOT NULL AND category != ''")->fetchAll(PDO::FETCH_COLUMN);
$grades = $pdo->query("SELECT DISTINCT grade FROM documents WHERE status='approved' AND grade IS NOT NULL AND grade != ''")->fetchAll(PDO::FETCH_COLUMN);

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

// 格式颜色
$formatColors = [
    'ppt' => '#d97706', 'pptx' => '#d97706',
    'pdf' => '#dc2626', 'doc' => '#2563eb', 'docx' => '#2563eb',
    'xls' => '#16a34a', 'xlsx' => '#16a34a',
    'epub' => '#7c3aed', 'txt' => '#6b7280',
    'other' => '#6b7280'
];

// 构建 URL 参数（用于视图切换时保留筛选条件）
function buildUrlParams($extra = []) {
    $params = ['route' => 'documents'];
    // 保留视图模式
    if (isset($_GET['view'])) {
        $params['view'] = $_GET['view'];
    }
    // 保留筛选参数
    foreach (['type', 'format', 'category', 'grade', 'keyword', 'sort', 'page'] as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $params[$key] = $_GET[$key];
        }
    }
    // 合并额外参数
    foreach ($extra as $key => $value) {
        $params[$key] = $value;
    }
    return '?' . http_build_query($params);
}
?>
<div>
    <style>
        .documents-container { max-width: 1200px; margin: 0 auto; }
        
        /* 顶部工具栏 */
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 16px;
        }
        .doc-header .title-section {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .doc-header .title-section h2 {
            margin: 0;
        }
        .doc-header .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .doc-header .actions .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 20px;
            background: #2f6fed;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
        }
        .doc-header .actions .btn-submit:hover { background: #1e4fb0; }
        
        /* 视图切换按钮 */
        .view-toggle {
            display: flex;
            gap: 2px;
            background: #f1f3f5;
            border-radius: 8px;
            padding: 3px;
            border: 1px solid #e5e7eb;
        }
        .view-toggle a {
            padding: 4px 12px;
            border: none;
            border-radius: 6px;
            background: transparent;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
            color: #6b7280;
            text-decoration: none;
            display: inline-block;
        }
        .view-toggle a.active {
            background: #fff;
            color: #1f2937;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .view-toggle a:hover:not(.active) {
            color: #1f2937;
        }
        body.dark-mode .view-toggle {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .view-toggle a.active {
            background: #1e293b;
            color: #e2e8f0;
        }
        
        /* 筛选栏 */
        .doc-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            margin-bottom: 16px;
            align-items: center;
        }
        .doc-filter-bar select, .doc-filter-bar input {
            padding: 6px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 13px;
            background: #fff;
        }
        .doc-filter-bar select:focus, .doc-filter-bar input:focus {
            border-color: #2f6fed;
            outline: none;
            box-shadow: 0 0 0 3px rgba(47,111,237,0.1);
        }
        .doc-filter-bar .filter-group {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .doc-filter-bar .filter-group label {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
            white-space: nowrap;
        }
        .doc-filter-bar .filter-group input[type="text"] {
            min-width: 150px;
        }
        
        body.dark-mode .doc-filter-bar {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .doc-filter-bar select,
        body.dark-mode .doc-filter-bar input {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        
        /* ============================================================
           卡片模式
           ============================================================ */
        .doc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }
        .doc-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            transition: 0.25s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            position: relative;
        }
        .doc-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            border-color: #2f6fed;
        }
        .doc-card .doc-icon {
            font-size: 32px;
            margin-bottom: 6px;
        }
        .doc-card .doc-title {
            font-size: 15px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .doc-card .doc-title a {
            color: #1f2937;
            text-decoration: none;
        }
        .doc-card .doc-title a:hover { color: #2f6fed; }
        .doc-card .doc-desc {
            font-size: 13px;
            color: #6b7280;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 8px;
            min-height: 36px;
        }
        .doc-card .doc-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 8px;
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 8px;
        }
        .doc-card .doc-meta .tag {
            padding: 1px 10px;
            border-radius: 12px;
            font-size: 11px;
        }
        .doc-card .doc-meta .tag.type { background: #eef3ff; color: #2f6fed; }
        .doc-card .doc-meta .tag.format { background: #f1f3f5; color: #6b7280; }
        .doc-card .doc-meta .tag.grade { background: #e7f6ee; color: #16a34a; }
        .doc-card .doc-meta .tag.category { background: #fef3c7; color: #d97706; }
        .doc-card .doc-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 10px;
            border-top: 1px solid #f1f3f5;
        }
        .doc-card .doc-footer .stats {
            font-size: 12px;
            color: #9ca3af;
        }
        .doc-card .doc-footer .actions {
            display: flex;
            gap: 4px;
        }
        .doc-card .featured-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            background: #d97706;
            color: #fff;
            padding: 1px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .doc-card .btn-download {
            padding: 4px 14px;
            background: #2f6fed;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .doc-card .btn-download:hover { background: #1e4fb0; }
        
        body.dark-mode .doc-card {
            background: #1e293b;
            border-color: #334155;
        }
        body.dark-mode .doc-card .doc-title { color: #e2e8f0; }
        body.dark-mode .doc-card .doc-title a { color: #e2e8f0; }
        body.dark-mode .doc-card .doc-desc { color: #94a3b8; }
        body.dark-mode .doc-card .doc-footer { border-color: #334155; }
        
        /* ============================================================
           列表模式
           ============================================================ */
        .doc-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 16px;
        }
        .doc-list-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            transition: 0.2s;
        }
        .doc-list-item:hover {
            border-color: #2f6fed;
            background: #fafcff;
        }
        .doc-list-item .doc-icon {
            font-size: 28px;
            flex-shrink: 0;
            width: 44px;
            text-align: center;
        }
        .doc-list-item .doc-info {
            flex: 1;
            min-width: 0;
        }
        .doc-list-item .doc-title {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
        }
        .doc-list-item .doc-title a {
            color: #1f2937;
            text-decoration: none;
        }
        .doc-list-item .doc-title a:hover { color: #2f6fed; }
        .doc-list-item .doc-desc {
            font-size: 13px;
            color: #6b7280;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .doc-list-item .doc-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 8px;
            font-size: 12px;
            color: #6b7280;
        }
        .doc-list-item .doc-meta .tag {
            padding: 0 8px;
            border-radius: 10px;
            font-size: 11px;
        }
        .doc-list-item .doc-meta .tag.type { background: #eef3ff; color: #2f6fed; }
        .doc-list-item .doc-meta .tag.format { background: #f1f3f5; color: #6b7280; }
        .doc-list-item .doc-meta .tag.grade { background: #e7f6ee; color: #16a34a; }
        .doc-list-item .doc-meta .tag.category { background: #fef3c7; color: #d97706; }
        .doc-list-item .doc-stats {
            font-size: 12px;
            color: #9ca3af;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .doc-list-item .doc-actions {
            flex-shrink: 0;
        }
        .doc-list-item .btn-download {
            padding: 4px 14px;
            background: #2f6fed;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .doc-list-item .btn-download:hover { background: #1e4fb0; }
        .doc-list-item .featured-badge-list {
            background: #d97706;
            color: #fff;
            padding: 0 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
        }
        
        body.dark-mode .doc-list-item {
            background: #1e293b;
            border-color: #334155;
        }
        body.dark-mode .doc-list-item:hover {
            background: #1a2332;
        }
        body.dark-mode .doc-list-item .doc-title { color: #e2e8f0; }
        body.dark-mode .doc-list-item .doc-title a { color: #e2e8f0; }
        body.dark-mode .doc-list-item .doc-desc { color: #94a3b8; }
        
        /* ============================================================
           分页
           ============================================================ */
        .pagination {
            display: flex;
            gap: 4px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 16px;
        }
        .pagination .page-btn {
            padding: 6px 14px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #fff;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
            color: #1f2937;
        }
        .pagination .page-btn.active {
            background: #2f6fed;
            color: #fff;
            border-color: #2f6fed;
        }
        .pagination .page-btn:hover:not(.active) { border-color: #2f6fed; }
        .pagination .page-btn:disabled { opacity: 0.4; cursor: not-allowed; }

        body.dark-mode .pagination .page-btn {
            background: #1a2332;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .pagination .page-btn.active {
            background: #2f6fed;
            border-color: #2f6fed;
            color: #fff;
        }

        /* ============================================================
           空状态
           ============================================================ */
        .doc-empty {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        .doc-empty .icon {
            font-size: 64px;
            margin-bottom: 12px;
            display: block;
        }
        .doc-empty h3 {
            color: #1f2937;
            margin: 0 0 8px 0;
        }
        
        .doc-stats {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 12px;
        }
        .doc-stats strong {
            color: #1f2937;
        }
        
        @media (max-width: 768px) {
            .doc-grid { grid-template-columns: 1fr; }
            .doc-list-item {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .doc-list-item .doc-stats {
                white-space: normal;
            }
            .doc-filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .doc-filter-bar .filter-group {
                flex-wrap: wrap;
            }
            .doc-filter-bar select,
            .doc-filter-bar input {
                flex: 1;
                min-width: 80px;
            }
            .doc-header {
                flex-direction: column;
                align-items: stretch;
            }
            .doc-header .actions {
                justify-content: flex-start;
            }
        }
        @media (max-width: 480px) {
            .doc-list-item .doc-meta {
                flex-wrap: wrap;
            }
            .doc-list-item .doc-actions {
                align-self: flex-start;
            }
        }
    </style>

    <div class="documents-container">
        <!-- 头部 -->
        <div class="doc-header">
            <div class="title-section">
                <h2 class="section" style="margin:0;">📚 文档资源</h2>
                <span style="font-size:13px;color:#6b7280;">共 <?= $total ?> 份</span>
            </div>
            <div class="actions">
                <!-- 视图切换 - 使用链接而不是按钮 -->
                <div class="view-toggle">
                    <a href="<?= buildUrlParams(['view' => 'card']) ?>" class="<?= $viewMode === 'card' ? 'active' : '' ?>" title="卡片视图">📇 卡片</a>
                    <a href="<?= buildUrlParams(['view' => 'list']) ?>" class="<?= $viewMode === 'list' ? 'active' : '' ?>" title="列表视图">📋 列表</a>
                </div>
                <?php if ($isLoggedIn): ?>
                <a href="?route=submit_document" class="btn-submit">📤 分享文档</a>
                <?php endif; ?>
                <?php if ($isLoggedIn && $user['role'] === 'admin'): ?>
                <a href="?route=admin_documents" class="btn-submit" style="background:#6b7280;">📋 管理</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 筛选栏 -->
        <div class="doc-filter-bar">
            <div class="filter-group">
                <label>类型：</label>
                <select id="filterType" onchange="applyFilter()">
                    <option value="">全部</option>
                    <?php foreach ($types as $t): ?>
                    <option value="<?= h($t) ?>" <?= $filterType === $t ? 'selected' : '' ?>><?= h($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>格式：</label>
                <select id="filterFormat" onchange="applyFilter()">
                    <option value="">全部</option>
                    <?php foreach ($formats as $f): ?>
                    <option value="<?= h($f) ?>" <?= $filterFormat === $f ? 'selected' : '' ?>><?= strtoupper(h($f)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>学科：</label>
                <select id="filterCategory" onchange="applyFilter()">
                    <option value="">全部</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= h($c) ?>" <?= $filterCategory === $c ? 'selected' : '' ?>><?= h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>年级：</label>
                <select id="filterGrade" onchange="applyFilter()">
                    <option value="">全部</option>
                    <?php foreach ($grades as $g): ?>
                    <option value="<?= h($g) ?>" <?= $filterGrade === $g ? 'selected' : '' ?>><?= h($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" style="flex:1;min-width:150px;">
                <input type="text" id="filterKeyword" placeholder="🔍 搜索文档..." value="<?= h($keyword) ?>" onkeyup="if(event.key==='Enter') applyFilter()">
            </div>
            <div class="filter-group">
                <label>排序：</label>
                <select id="sortOrder" onchange="applyFilter()">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>最新</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>热门下载</option>
                    <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>推荐</option>
                </select>
            </div>
            <button class="btn" onclick="applyFilter()" style="padding:6px 16px;">筛选</button>
            <button class="btn ghost" onclick="resetFilter()" style="padding:6px 16px;">重置</button>
        </div>

        <!-- 文档列表 -->
        <?php if (empty($documents)): ?>
        <div class="doc-empty">
            <span class="icon">📭</span>
            <h3>暂无文档</h3>
            <p>还没有符合条件的文档，<a href="?route=submit_document" style="color:#2f6fed;">分享你的文档</a> 让更多人受益！</p>
        </div>
        <?php else: ?>
        
        <?php if ($viewMode === 'card'): ?>
        <!-- ============================================================
        卡片模式
        ============================================================ -->
        <div class="doc-grid" id="docContainer">
            <?php foreach ($documents as $doc): 
                $icon = $formatIcons[$doc['format']] ?? '📁';
                $isFeatured = $doc['is_featured'] == 1;
                $formatColor = $formatColors[$doc['format']] ?? '#6b7280';
            ?>
            <div class="doc-card">
                <?php if ($isFeatured): ?>
                <span class="featured-badge">⭐ 推荐</span>
                <?php endif; ?>
                <div class="doc-icon">
    <img src="<?= $icon ?>" alt="<?= strtoupper(h($doc['format'])) ?>" style="width:36px;height:36px;object-fit:contain;">
</div>
                <div class="doc-title">
                    <a href="?route=doc_detail&id=<?= $doc['id'] ?>"><?= h($doc['title']) ?></a>
                </div>
                <div class="doc-desc"><?= h($doc['description'] ?: '暂无描述') ?></div>
                <div class="doc-meta">
                    <span class="tag type"><?= h($doc['file_type']) ?></span>
                    <span class="tag format" style="background:<?= $formatColor ?>20;color:<?= $formatColor ?>;"><?= strtoupper(h($doc['format'])) ?></span>
                    <?php if ($doc['category']): ?>
                    <span class="tag category"><?= h($doc['category']) ?></span>
                    <?php endif; ?>
                    <?php if ($doc['grade']): ?>
                    <span class="tag grade"><?= h($doc['grade']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="doc-footer">
                    <div class="stats">
                        👁️ <?= $doc['view_count'] ?> · ⬇️ <?= $doc['download_count'] ?>
                        <?php if ($doc['file_size']): ?>
                        · 📦 <?= h($doc['file_size']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="actions">
                        <button class="btn-download" onclick="downloadDocument(<?= $doc['id'] ?>, '<?= addslashes($doc['pan_url']) ?>', '<?= addslashes($doc['extract_code']) ?>')">
                            ⬇️ 下载
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php else: ?>
        <!-- ============================================================
        列表模式
        ============================================================ -->
        <div class="doc-list" id="docContainer">
            <?php foreach ($documents as $doc): 
                $icon = $formatIcons[$doc['format']] ?? '📁';
                $isFeatured = $doc['is_featured'] == 1;
                $formatColor = $formatColors[$doc['format']] ?? '#6b7280';
            ?>
            <div class="doc-list-item">
                <div class="doc-icon">
    <img src="<?= $icon ?>" alt="<?= strtoupper(h($doc['format'])) ?>" style="width:36px;height:36px;object-fit:contain;">
</div>
                <div class="doc-info">
                    <div class="doc-title">
                        <a href="?route=doc_detail&id=<?= $doc['id'] ?>"><?= h($doc['title']) ?></a>
                        <?php if ($isFeatured): ?>
                        <span class="featured-badge-list">⭐ 推荐</span>
                        <?php endif; ?>
                    </div>
                    <div class="doc-desc"><?= h($doc['description'] ?: '暂无描述') ?></div>
                    <div class="doc-meta">
                        <span class="tag type"><?= h($doc['file_type']) ?></span>
                        <span class="tag format" style="background:<?= $formatColor ?>20;color:<?= $formatColor ?>;"><?= strtoupper(h($doc['format'])) ?></span>
                        <?php if ($doc['category']): ?>
                        <span class="tag category"><?= h($doc['category']) ?></span>
                        <?php endif; ?>
                        <?php if ($doc['grade']): ?>
                        <span class="tag grade"><?= h($doc['grade']) ?></span>
                        <?php endif; ?>
                        <?php if ($doc['file_size']): ?>
                        <span>📦 <?= h($doc['file_size']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="doc-stats">
                    👁️ <?= $doc['view_count'] ?> · ⬇️ <?= $doc['download_count'] ?>
                </div>
                <div class="doc-actions">
                    <button class="btn-download" onclick="downloadDocument(<?= $doc['id'] ?>, '<?= addslashes($doc['pan_url']) ?>', '<?= addslashes($doc['extract_code']) ?>')">
                        ⬇️ 下载
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- 分页 -->
        <?php 
        $totalPages = ceil($total / $perPage);
        if ($totalPages > 1):
        ?>
        <div class="pagination">
            <button class="page-btn" onclick="goToPage(1)" <?= $page <= 1 ? 'disabled' : '' ?>>首页</button>
            <button class="page-btn" onclick="goToPage(<?= $page - 1 ?>)" <?= $page <= 1 ? 'disabled' : '' ?>>上一页</button>
            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            if ($start > 1) echo '<span style="padding:6px 8px;color:#6b7280;">...</span>';
            for ($i = $start; $i <= $end; $i++):
            ?>
            <button class="page-btn <?= $i === $page ? 'active' : '' ?>" onclick="goToPage(<?= $i ?>)"><?= $i ?></button>
            <?php endfor;
            if ($end < $totalPages) echo '<span style="padding:6px 8px;color:#6b7280;">...</span>';
            ?>
            <button class="page-btn" onclick="goToPage(<?= $page + 1 ?>)" <?= $page >= $totalPages ? 'disabled' : '' ?>>下一页</button>
            <button class="page-btn" onclick="goToPage(<?= $totalPages ?>)" <?= $page >= $totalPages ? 'disabled' : '' ?>>尾页</button>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
    // ============================================================
    // 筛选
    // ============================================================
    function applyFilter() {
        var type = document.getElementById('filterType').value;
        var format = document.getElementById('filterFormat').value;
        var category = document.getElementById('filterCategory').value;
        var grade = document.getElementById('filterGrade').value;
        var keyword = document.getElementById('filterKeyword').value;
        var sort = document.getElementById('sortOrder').value;
        
        var params = new URLSearchParams();
        params.set('route', 'documents');
        // 保留视图模式
        var currentView = '<?= $viewMode ?>';
        params.set('view', currentView);
        if (type) params.set('type', type);
        if (format) params.set('format', format);
        if (category) params.set('category', category);
        if (grade) params.set('grade', grade);
        if (keyword) params.set('keyword', keyword);
        if (sort && sort !== 'newest') params.set('sort', sort);
        params.set('page', 1);
        
        window.location.href = '?' + params.toString();
    }

    function resetFilter() {
        var url = new URL(window.location.href);
        url.searchParams.delete('type');
        url.searchParams.delete('format');
        url.searchParams.delete('category');
        url.searchParams.delete('grade');
        url.searchParams.delete('keyword');
        url.searchParams.delete('sort');
        url.searchParams.set('page', 1);
        // 保留视图模式
        var currentView = '<?= $viewMode ?>';
        url.searchParams.set('view', currentView);
        window.location.href = url.toString();
    }

    function goToPage(page) {
        var url = new URL(window.location.href);
        url.searchParams.set('page', page);
        window.location.href = url.toString();
    }

    // ============================================================
    // 【修复】下载文档 - 在新窗口打开链接
    // ============================================================
    function downloadDocument(id, panUrl, extractCode) {
    // 检查今天是否已经显示过提示
    var today = new Date().toDateString();
    var lastShown = localStorage.getItem('doc_download_tip_date');
    
    if (lastShown !== today) {
        // 显示自定义弹窗
        showDownloadTip(id, panUrl, extractCode);
    } else {
        // 今天已显示过，直接打开链接
        openDownloadLink(id, panUrl, extractCode);
    }
}

// ============================================================
// 显示下载提示弹窗
// ============================================================
function showDownloadTip(id, panUrl, extractCode) {
    // 移除已存在的弹窗
    var existing = document.getElementById('downloadTipModal');
    if (existing) {
        existing.remove();
    }
    
    // 创建弹窗
    var modal = document.createElement('div');
    modal.id = 'downloadTipModal';
    modal.style.cssText = 'position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px);animation:fadeIn 0.3s ease;';
    
    modal.innerHTML = `
        <div style="background:#fff;border-radius:16px;max-width:460px;width:100%;padding:32px 28px;box-shadow:0 20px 60px rgba(0,0,0,0.3);text-align:center;position:relative;animation:slideUp 0.3s ease;">
            <div style="font-size:48px;margin-bottom:12px;">📚</div>
            <h3 style="margin:0 0 8px 0;color:#1f2937;font-size:18px;">温馨提示</h3>
            <p style="color:#6b7280;font-size:14px;line-height:1.8;margin:0 0 20px 0;">
                本平台的文档资源为<strong style="color:#dc2626;">内部资料</strong>，<br>
                收集不易，免费仅提供给本站用户学习使用，<strong style="color:#dc2626;">请勿对外传播</strong>。<br>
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
    
    // 添加动画样式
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
    
    // 点击外部关闭
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeDownloadTip();
        }
    });
    
    // ESC 关闭
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDownloadTip();
        }
    });
}

// ============================================================
// 确认下载 - 记录今天已显示，然后打开链接
// ============================================================
function confirmDownload(id, panUrl, extractCode) {
    // 记录今天已显示
    var today = new Date().toDateString();
    localStorage.setItem('doc_download_tip_date', today);
    
    // 关闭弹窗
    closeDownloadTip();
    
    // 打开下载链接
    openDownloadLink(id, panUrl, extractCode);
}

// ============================================================
// 关闭下载提示弹窗
// ============================================================
function closeDownloadTip() {
    var modal = document.getElementById('downloadTipModal');
    if (modal) {
        modal.remove();
    }
    var style = document.getElementById('downloadTipStyle');
    if (style) {
        style.remove();
    }
}

// ============================================================
// 打开下载链接
// ============================================================
function openDownloadLink(id, panUrl, extractCode) {
    // 记录下载次数
    fetch('api/documents.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ action: 'record_download', document_id: id })
    }).catch(function() {});
    
    // 直接打开链接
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
    // 页面加载完成
    // ============================================================
    document.addEventListener('DOMContentLoaded', function() {
        console.log('📌 文档页面加载完成，视图模式: <?= $viewMode ?>');
    });
    </script>
</div>