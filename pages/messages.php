<?php
// pages/messages.php - 站内信页面（完整修复版）
// 注意：此文件通过 index.php 加载，index.php 已包含 includes/functions.php
// 但为了安全，我们在此处也确保函数可用

// 如果 getMessageTypeLabel 函数未定义，则在此定义
if (!function_exists('getMessageTypeLabel')) {
    function getMessageTypeLabel($type) {
        $labels = [
            'system' => '📢 系统',
            'welcome' => '👋 欢迎',
            'password_reset' => '🔑 密码找回',
            'achievement' => '🏆 成就',
            'holiday' => '🎉 节日',
            'announcement' => '📢 公告',
            'custom' => '✉️ 自定义'
        ];
        return $labels[$type] ?? $type;
    }
}

$user = getCurrentUser();
if (!$user) {
    header('Location: ?route=login');
    exit;
}

$pdo = getDB();

// 获取未读数量
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND is_deleted = 0");
$stmt->execute([$user['id']]);
$unreadCount = (int)$stmt->fetchColumn();

// 获取消息类型列表
$stmt = $pdo->prepare("SELECT DISTINCT type FROM messages WHERE receiver_id = ? AND is_deleted = 0");
$stmt->execute([$user['id']]);
$types = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<div>
    <style>
        .messages-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .message-item {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f3f5;
            cursor: pointer;
            transition: background 0.2s;
            position: relative;
        }
        .message-item:hover {
            background: #f8fafc;
        }
        .message-item.unread {
            background: #f0f4ff;
            border-left: 3px solid #2f6fed;
        }
        .message-item.unread:hover {
            background: #e8eef8;
        }
        .message-item .subject {
            font-weight: 600;
            font-size: 14px;
            color: #1f2937;
        }
        .message-item .preview {
            font-size: 13px;
            color: #6b7280;
            margin-top: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .message-item .meta {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 12px;
            color: #9ca3af;
            margin-top: 6px;
            flex-wrap: wrap;
        }
        .message-item .meta .type-badge {
            padding: 1px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        .message-item .meta .type-badge.system { background: #eef3ff; color: #2f6fed; }
        .message-item .meta .type-badge.welcome { background: #e7f6ee; color: #16a34a; }
        .message-item .meta .type-badge.achievement { background: #fef3c7; color: #d97706; }
        .message-item .meta .type-badge.holiday { background: #ede9fe; color: #7c3aed; }
        .message-item .meta .type-badge.announcement { background: #fdeaea; color: #dc2626; }
        .message-item .meta .type-badge.password_reset { background: #fce4ec; color: #e91e63; }
        .message-item .meta .type-badge.custom { background: #f1f3f5; color: #6b7280; }
        
        .message-item .unread-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #2f6fed;
            display: inline-block;
            flex-shrink: 0;
        }
        
        .message-detail {
            padding: 20px 24px;
            background: #fff;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .message-detail .subject {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
        }
        .message-detail .content {
            font-size: 15px;
            line-height: 1.8;
            color: #1f2937;
            padding: 16px 0;
            border-top: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
        }
        .message-detail .content a {
            color: #2f6fed;
            text-decoration: underline;
        }
        .message-detail .content img.emoji {
            height: 1.2em;
            vertical-align: middle;
        }
        .message-detail .meta {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #6b7280;
            padding-top: 12px;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .message-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 16px;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .message-toolbar .select-all {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #1f2937;
        }
        .message-toolbar .filter-group {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
            align-items: center;
        }
        .message-toolbar .filter-group .filter-btn {
            padding: 3px 12px;
            border-radius: 14px;
            border: 1px solid #d1d5db;
            background: #fff;
            font-size: 12px;
            cursor: pointer;
            transition: 0.2s;
            color: #1f2937;
        }
        .message-toolbar .filter-group .filter-btn.active {
            background: #2f6fed;
            color: #fff;
            border-color: #2f6fed;
        }
        .message-toolbar .filter-group .filter-btn:hover:not(.active) {
            border-color: #2f6fed;
        }
        
        .pagination {
            display: flex;
            gap: 4px;
            justify-content: center;
            margin-top: 16px;
            flex-wrap: wrap;
        }
        .pagination .page-btn {
            padding: 4px 12px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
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
        .pagination .page-btn:hover:not(.active) {
            border-color: #2f6fed;
        }
        .pagination .page-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 16px;
            display: block;
        }
        .empty-state h3 {
            color: #1f2937;
            margin: 0 0 8px 0;
        }
        
        body.dark-mode .message-item:hover {
            background: #1a2332;
        }
        body.dark-mode .message-item.unread {
            background: #1a2332;
            border-left-color: #4facfe;
        }
        body.dark-mode .message-item.unread:hover {
            background: #1e2a3a;
        }
        body.dark-mode .message-detail {
            background: #1e293b;
            border-color: #334155;
        }
        body.dark-mode .message-detail .subject {
            color: #e2e8f0;
        }
        body.dark-mode .message-detail .content {
            color: #e2e8f0;
            border-color: #334155;
        }
        body.dark-mode .message-toolbar {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .message-toolbar .filter-group .filter-btn {
            background: #1a2332;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .message-toolbar .filter-group .filter-btn.active {
            background: #2f6fed;
            border-color: #2f6fed;
            color: #fff;
        }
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
        body.dark-mode .message-item .meta .type-badge.welcome {
            background: rgba(22, 163, 74, 0.2);
            color: #4ade80;
        }
        
        @media (max-width: 640px) {
            .message-item {
                padding: 10px 14px;
            }
            .message-item .meta {
                font-size: 11px;
                gap: 8px;
            }
            .message-toolbar {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .message-toolbar .filter-group {
                justify-content: center;
            }
            .message-detail {
                padding: 14px 16px;
            }
            .message-detail .subject {
                font-size: 16px;
            }
            .message-detail .content {
                font-size: 14px;
            }
        }
    </style>

    <div class="messages-container">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:16px;">
            <h2 class="section" style="margin:0;">📬 站内信</h2>
            <?php if ($unreadCount > 0): ?>
            <span style="background:#dc2626;color:#fff;padding:2px 12px;border-radius:12px;font-size:13px;">
                <?= $unreadCount ?> 条未读
            </span>
            <?php endif; ?>
        </div>

        <!-- 工具栏 -->
        <div class="message-toolbar">
            <div class="select-all">
                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                <label for="selectAll">全选</label>
            </div>
            
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button class="btn sm ghost" onclick="batchDelete()">🗑️ 删除选中</button>
                <button class="btn sm ghost" onclick="markAsRead()">📖 标记已读</button>
                <button class="btn sm ghost" onclick="markAsUnread()">📩 标记未读</button>
            </div>
            
            <div style="flex:1;min-width:100px;"></div>
            
            <div class="filter-group">
                <button class="filter-btn active" data-status="all" onclick="setFilter('status', 'all', this)">全部</button>
                <button class="filter-btn" data-status="unread" onclick="setFilter('status', 'unread', this)">未读</button>
                <button class="filter-btn" data-status="read" onclick="setFilter('status', 'read', this)">已读</button>
            </div>
            
            <div class="filter-group">
                <button class="filter-btn active" data-type="all" onclick="setFilter('type', 'all', this)">全部类型</button>
                <?php foreach ($types as $type): ?>
                <button class="filter-btn" data-type="<?= $type ?>" onclick="setFilter('type', '<?= $type ?>', this)">
                    <?= getMessageTypeLabel($type) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 消息列表 -->
        <div id="messageList" style="background:#fff;border-radius:8px;border:1px solid #e5e7eb;overflow:hidden;">
            <div style="text-align:center;padding:40px;color:#6b7280;">加载中...</div>
        </div>

        <!-- 分页 -->
        <div id="paginationContainer" class="pagination"></div>
    </div>

    <!-- 消息详情弹窗 -->
    <div id="messageDetailModal" style="display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px);">
        <div style="background:#fff;border-radius:12px;max-width:680px;width:100%;max-height:90vh;overflow-y:auto;position:relative;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <div style="padding:20px 24px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
                <span style="font-weight:600;font-size:16px;">📄 消息详情</span>
                <button onclick="closeDetail()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#9ca3af;padding:0 4px;">&times;</button>
            </div>
            <div id="detailContent" style="padding:20px 24px;"></div>
        </div>
    </div>

    <script>
    // ============================================================
    // 消息类型标签函数（前端备用）
    // ============================================================
    function getMessageTypeLabel(type) {
        var labels = {
            'system': '📢 系统',
            'welcome': '👋 欢迎',
            'password_reset': '🔑 密码找回',
            'achievement': '🏆 成就',
            'holiday': '🎉 节日',
            'announcement': '📢 公告',
            'custom': '✉️ 自定义'
        };
        return labels[type] || type;
    }

    // ============================================================
    // 状态管理
    // ============================================================
    var currentPage = 1;
    var currentFilter = { status: 'all', type: 'all' };
    var totalPages = 1;
    var selectedIds = new Set();

    // ============================================================
    // 加载消息列表
    // ============================================================
    function loadMessages() {
        var url = 'api/messages.php?action=list&page=' + currentPage + '&per_page=20';
        url += '&status=' + currentFilter.status;
        url += '&type=' + currentFilter.type;
        
        fetch(url)
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (!data.success) {
                    document.getElementById('messageList').innerHTML = 
                        '<div class="empty-state"><span class="icon">❌</span><h3>加载失败</h3><p>' + (data.error || '未知错误') + '</p></div>';
                    return;
                }
                
                renderMessages(data.data);
                renderPagination(data.pagination);
            })
            .catch(function(err) {
                document.getElementById('messageList').innerHTML = 
                    '<div class="empty-state"><span class="icon">❌</span><h3>加载失败</h3><p>' + err.message + '</p></div>';
            });
    }

    // ============================================================
    // 渲染消息列表
    // ============================================================
    function renderMessages(messages) {
        var container = document.getElementById('messageList');
        selectedIds.clear();
        document.getElementById('selectAll').checked = false;
        
        if (!messages || messages.length === 0) {
            container.innerHTML = 
                '<div class="empty-state"><span class="icon">📭</span><h3>收件箱为空</h3><p>还没有收到任何消息</p></div>';
            return;
        }
        
        var html = '';
        messages.forEach(function(msg) {
            var isUnread = !msg.is_read;
            var typeBadgeClass = msg.type;
            
            html += '<div class="message-item ' + (isUnread ? 'unread' : '') + '" data-id="' + msg.id + '" onclick="toggleSelect(' + msg.id + ', event)">';
            html += '<div style="display:flex;align-items:flex-start;gap:10px;">';
            html += '<div style="padding-top:2px;">';
            html += '<input type="checkbox" class="msg-checkbox" data-id="' + msg.id + '" style="width:16px;height:16px;cursor:pointer;" onclick="event.stopPropagation(); toggleSelect(' + msg.id + ', event)">';
            html += '</div>';
            html += '<div style="flex:1;min-width:0;" onclick="viewDetail(' + msg.id + ')">';
            html += '<div class="subject">';
            if (isUnread) {
                html += '<span class="unread-dot"></span> ';
            }
            html += msg.subject;
            html += '</div>';
            html += '<div class="preview">' + (msg.content_preview || '') + '</div>';
            html += '<div class="meta">';
            html += '<span class="type-badge ' + typeBadgeClass + '">' + (msg.type_label || msg.type) + '</span>';
            html += '<span>📤 ' + (msg.sender_name || '系统') + '</span>';
            html += '<span>🕐 ' + (msg.time_ago || '') + '</span>';
            if (msg.is_read) {
                html += '<span style="color:#16a34a;">✅ 已读</span>';
            } else {
                html += '<span style="color:#d97706;">📩 未读</span>';
            }
            html += '</div>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
        });
        
        container.innerHTML = html;
    }

    // ============================================================
    // 渲染分页
    // ============================================================
    function renderPagination(pagination) {
        var container = document.getElementById('paginationContainer');
        if (!pagination || pagination.total_pages <= 1) {
            container.innerHTML = '';
            return;
        }
        
        totalPages = pagination.total_pages;
        var current = pagination.page;
        
        var html = '';
        html += '<button class="page-btn" onclick="goToPage(1)" ' + (current <= 1 ? 'disabled' : '') + '>首页</button>';
        html += '<button class="page-btn" onclick="goToPage(' + (current - 1) + ')" ' + (current <= 1 ? 'disabled' : '') + '>上一页</button>';
        
        var start = Math.max(1, current - 2);
        var end = Math.min(totalPages, current + 2);
        if (start > 1) {
            html += '<span style="padding:4px 8px;color:#6b7280;">...</span>';
        }
        for (var i = start; i <= end; i++) {
            html += '<button class="page-btn ' + (i === current ? 'active' : '') + '" onclick="goToPage(' + i + ')">' + i + '</button>';
        }
        if (end < totalPages) {
            html += '<span style="padding:4px 8px;color:#6b7280;">...</span>';
        }
        
        html += '<button class="page-btn" onclick="goToPage(' + (current + 1) + ')" ' + (current >= totalPages ? 'disabled' : '') + '>下一页</button>';
        html += '<button class="page-btn" onclick="goToPage(' + totalPages + ')" ' + (current >= totalPages ? 'disabled' : '') + '>尾页</button>';
        
        html += '<span style="padding:4px 12px;color:#6b7280;font-size:13px;">共 ' + pagination.total + ' 条</span>';
        
        container.innerHTML = html;
    }

    // ============================================================
    // 页面操作
    // ============================================================
    function goToPage(page) {
        if (page < 1 || page > totalPages || page === currentPage) return;
        currentPage = page;
        loadMessages();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function setFilter(key, value, btn) {
        currentFilter[key] = value;
        currentPage = 1;
        
        var group = btn.closest('.filter-group');
        group.querySelectorAll('.filter-btn').forEach(function(b) {
            b.classList.remove('active');
        });
        btn.classList.add('active');
        
        loadMessages();
    }

    function toggleSelect(id, event) {
        var checkbox = document.querySelector('.msg-checkbox[data-id="' + id + '"]');
        if (checkbox) {
            checkbox.checked = !checkbox.checked;
            if (checkbox.checked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }
        }
        updateSelectAll();
    }

    function toggleSelectAll() {
        var checked = document.getElementById('selectAll').checked;
        document.querySelectorAll('.msg-checkbox').forEach(function(cb) {
            cb.checked = checked;
            var id = parseInt(cb.dataset.id);
            if (checked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }
        });
    }

    function updateSelectAll() {
        var checkboxes = document.querySelectorAll('.msg-checkbox');
        var checked = document.querySelectorAll('.msg-checkbox:checked');
        document.getElementById('selectAll').checked = checkboxes.length === checked.length;
    }

    // ============================================================
    // 批量操作
    // ============================================================
    function batchDelete() {
        var ids = getSelectedIds();
        if (ids.length === 0) {
            alert('请至少选择一条消息');
            return;
        }
        if (!confirm('确定要删除选中的 ' + ids.length + ' 条消息吗？')) return;
        
        fetch('api/messages.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids: ids })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                alert('✅ 已删除 ' + data.affected + ' 条消息');
                loadMessages();
            } else {
                alert('❌ ' + (data.error || '删除失败'));
            }
        });
    }

    function markAsRead() {
        var ids = getSelectedIds();
        if (ids.length === 0) {
            alert('请至少选择一条消息');
            return;
        }
        
        fetch('api/messages.php?action=mark_read', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids: ids, read: 1 })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                loadMessages();
                updateUnreadCount();
            }
        });
    }

    function markAsUnread() {
        var ids = getSelectedIds();
        if (ids.length === 0) {
            alert('请至少选择一条消息');
            return;
        }
        
        fetch('api/messages.php?action=mark_read', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids: ids, read: 0 })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                loadMessages();
                updateUnreadCount();
            }
        });
    }

    function getSelectedIds() {
        var ids = [];
        document.querySelectorAll('.msg-checkbox:checked').forEach(function(cb) {
            ids.push(parseInt(cb.dataset.id));
        });
        return ids;
    }

    // ============================================================
    // 查看详情
    // ============================================================
    function viewDetail(id) {
        fetch('api/messages.php?action=detail&id=' + id)
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (!data.success) {
                    alert('❌ ' + (data.error || '加载失败'));
                    return;
                }
                showDetail(data.data);
                // 更新未读数量
                updateUnreadCount();
            })
            .catch(function(err) {
                alert('❌ 加载失败: ' + err.message);
            });
    }

    function showDetail(msg) {
        var modal = document.getElementById('messageDetailModal');
        var content = document.getElementById('detailContent');
        
        var typeLabel = msg.type_label || msg.type;
        
        content.innerHTML = 
            '<div class="subject">' + msg.subject + '</div>' +
            '<div style="font-size:13px;color:#6b7280;margin-bottom:12px;">' +
            '📤 ' + (msg.sender_name || '系统') + ' · ' + typeLabel + ' · 🕐 ' + (msg.time_ago || '') +
            (msg.is_read ? ' · ✅ 已读' : ' · 📩 未读') +
            '</div>' +
            '<div class="content">' + msg.content + '</div>' +
            '<div class="meta">' +
            '<span>📅 ' + msg.created_at + '</span>' +
            (msg.read_at ? '<span>✅ 已读于 ' + msg.read_at + '</span>' : '') +
            '</div>';
        
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeDetail() {
        document.getElementById('messageDetailModal').style.display = 'none';
        document.body.style.overflow = '';
    }

    // 点击弹窗外部关闭
    document.getElementById('messageDetailModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDetail();
        }
    });

    // ESC 键关闭
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDetail();
        }
    });

    // ============================================================
    // 更新未读数量
    // ============================================================
    function updateUnreadCount() {
        fetch('api/messages.php?action=unread_count')
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.success) {
                    var badge = document.querySelector('.nav-link .badge');
                    if (badge) {
                        if (data.count > 0) {
                            badge.textContent = data.count;
                            badge.classList.add('show');
                        } else {
                            badge.classList.remove('show');
                        }
                    }
                }
            });
    }

    // ============================================================
    // 初始化
    // ============================================================
    document.addEventListener('DOMContentLoaded', function() {
        loadMessages();
        updateUnreadCount();
        
        // 每30秒刷新未读数量
        setInterval(updateUnreadCount, 30000);
    });
    </script>

    <style>
    body.dark-mode #messageDetailModal > div {
        background: #1e293b;
        color: #e2e8f0;
        border-color: #334155;
    }
    body.dark-mode #messageDetailModal .content {
        border-color: #334155;
    }
    body.dark-mode #messageList {
        background: #1e293b;
        border-color: #334155;
    }
    body.dark-mode .message-item .meta .type-badge.welcome {
        background: rgba(22, 163, 74, 0.2);
        color: #4ade80;
    }
    </style>
</div>