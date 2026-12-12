<?php
// pages/admin_messages.php - 管理员发送消息（独立事件版）
$user = getCurrentUser();
if (!$user || $user['role'] !== 'admin') {
    header('Location: ?route=dashboard');
    exit;
}

$pdo = getDB();
?>
<div>
    <style>
        .send-message-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .receiver-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            background: #eef3ff;
            border-radius: 14px;
            font-size: 13px;
            color: #2f6fed;
            margin: 2px 4px 2px 0;
        }
        .receiver-tag .remove {
            cursor: pointer;
            color: #9ca3af;
            font-weight: 700;
            margin-left: 4px;
        }
        .receiver-tag .remove:hover {
            color: #dc2626;
        }
        body.dark-mode .receiver-tag {
            background: #1a2332;
            color: #60a5fa;
        }
        
        .search-result-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            border-bottom: 1px solid #f1f3f5;
            transition: background 0.15s;
        }
        .search-result-item:hover {
            background: #f8fafc;
        }
        .search-result-item .user-info {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 12px;
        }
        .search-result-item .user-name {
            font-weight: 600;
            font-size: 14px;
            color: #1f2937;
        }
        .search-result-item .user-tag {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 500;
        }
        .search-result-item .user-tag.student { background: #eef3ff; color: #2f6fed; }
        .search-result-item .user-tag.parent { background: #e7f6ee; color: #16a34a; }
        .search-result-item .user-tag.school { background: #fef3c7; color: #d97706; }
        .search-result-item .user-tag.training { background: #ede9fe; color: #7c3aed; }
        .search-result-item .user-tag.admin { background: #fdeaea; color: #dc2626; }
        .search-result-item .user-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px 8px;
            font-size: 12px;
            color: #6b7280;
        }
        .search-result-item .user-meta .sep {
            color: #d1d5db;
        }
        .search-result-item .user-meta .email {
            color: #9ca3af;
            font-size: 11px;
        }
        .search-result-item .add-btn {
            padding: 4px 14px;
            background: #2f6fed;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.2s;
            flex-shrink: 0;
        }
        .search-result-item .add-btn:hover {
            background: #1e4fb0;
        }
        .search-result-item .add-btn.added {
            background: #16a34a;
            cursor: default;
        }
        .search-result-item .add-btn.added:hover {
            background: #16a34a;
        }
        
        body.dark-mode .search-result-item {
            border-color: #334155;
        }
        body.dark-mode .search-result-item:hover {
            background: #1a2332;
        }
        body.dark-mode .search-result-item .user-name {
            color: #e2e8f0;
        }
        body.dark-mode .search-result-item .user-meta {
            color: #94a3b8;
        }
        
        .selected-users-container {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 8px 0;
            min-height: 36px;
        }
        .selected-users-container .empty-hint {
            font-size: 12px;
            color: #6b7280;
        }
        .search-results-container {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            max-height: 260px;
            overflow-y: auto;
            display: none;
            margin-top: 8px;
        }
        .search-results-container .no-result {
            padding: 16px;
            text-align: center;
            color: #6b7280;
            font-size: 13px;
        }
        body.dark-mode .search-results-container {
            border-color: #334155;
        }
        .search-input-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .search-input-group input {
            flex: 1;
            min-width: 150px;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        .search-input-group input:focus {
            border-color: #2f6fed;
            outline: none;
            box-shadow: 0 0 0 3px rgba(47,111,237,0.12);
        }
        body.dark-mode .search-input-group input {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        .preview-content {
            background: #f8fafc;
            border-radius: 8px;
            padding: 12px 16px;
            border: 1px solid #e5e7eb;
            min-height: 60px;
            font-size: 14px;
            color: #1f2937;
        }
        body.dark-mode .preview-content {
            background: #1a2332;
            border-color: #334155;
            color: #e2e8f0;
        }
        .send-result {
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 8px;
            display: none;
        }
        .send-result.success {
            display: block;
            background: #e7f6ee;
            color: #16a34a;
            border: 1px solid #bfe6cc;
        }
        .send-result.error {
            display: block;
            background: #fdeaea;
            color: #dc2626;
            border: 1px solid #fcd4d4;
        }
        .send-result.loading {
            display: block;
            background: #f8fafc;
            color: #6b7280;
            border: 1px solid #e5e7eb;
        }
        
        @media (max-width: 640px) {
            .search-result-item {
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
            }
            .search-result-item .user-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            .search-result-item .add-btn {
                align-self: flex-start;
            }
        }
    </style>

    <div class="send-message-container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px;">
            <h2 class="section" style="margin:0;">✉️ 发送站内信</h2>
            <a href="?route=messages" class="btn ghost sm">📬 收件箱</a>
        </div>

        <div class="card">
            <form id="sendMessageForm" onsubmit="return submitMessage(event)">
                <!-- 接收者类型 -->
                <div class="form-group">
                    <label>发送给</label>
                    <select id="receiverType" onchange="toggleReceiverType()">
                        <option value="all">👥 所有用户</option>
                        <option value="role">🎯 指定角色</option>
                        <option value="user" selected>👤 指定用户</option>
                    </select>
                </div>

                <!-- 角色选择 -->
                <div id="roleSelector" class="form-group" style="display:none;">
                    <label>选择角色</label>
                    <select id="receiverRole">
                        <option value="student">🎓 学生</option>
                        <option value="parent">👨‍👩‍👦 家长</option>
                        <option value="school">🏫 学校</option>
                        <option value="training">📚 培训机构</option>
                        <option value="admin">👑 管理员</option>
                    </select>
                </div>

                <!-- 用户搜索 -->
                <div id="userSelector" class="form-group">
                    <label>搜索用户</label>
                    <div class="search-input-group">
                        <input type="text" id="userSearchInput" placeholder="输入用户名、姓名或邮箱..." onkeyup="if(event.key === 'Enter') searchUsers()">
                        <button type="button" class="btn" onclick="searchUsers()">🔍 搜索</button>
                    </div>
                    <div id="searchResults" class="search-results-container"></div>
                    <div style="margin-top:8px;">
                        <label style="font-size:13px;font-weight:600;color:#1f2937;">已选用户：</label>
                        <div id="selectedUsers" class="selected-users-container">
                            <span class="empty-hint">还未选择用户</span>
                        </div>
                    </div>
                    <input type="hidden" id="userIds" value="">
                </div>

                <!-- 消息类型 -->
                <div class="form-group">
                    <label>消息类型</label>
                    <select id="msgType">
                        <option value="system">📢 系统消息</option>
                        <option value="welcome">👋 欢迎消息</option>
                        <option value="achievement">🏆 成就祝贺</option>
                        <option value="holiday">🎉 节日祝福</option>
                        <option value="announcement">📢 公告</option>
                        <option value="custom">✉️ 自定义</option>
                    </select>
                </div>

                <!-- 标题 -->
                <div class="form-group">
                    <label>标题 *</label>
                    <input type="text" id="msgSubject" required placeholder="请输入消息标题" maxlength="200">
                </div>

                <!-- 内容 -->
                <div class="form-group">
                    <label>内容 *</label>
                    <div style="font-size:12px;color:#6b7280;margin-bottom:4px;">
                        💡 支持 Emoji（如 😊 🎉 👍）和 HTML 链接
                    </div>
                    <textarea id="msgContent" rows="8" required placeholder="请输入消息内容" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;font-family:inherit;" oninput="updatePreview()"></textarea>
                </div>

                <!-- 预览 -->
                <div style="margin-bottom:16px;">
                    <div style="font-size:13px;font-weight:600;color:#6b7280;margin-bottom:4px;">📄 预览</div>
                    <div id="previewContent" class="preview-content">(输入内容后预览)</div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn" style="min-width:120px;" id="sendBtn">📤 发送消息</button>
                    <button type="button" class="btn ghost" onclick="resetForm()">🔄 重置</button>
                </div>

                <div id="sendResult" class="send-result"></div>
            </form>
        </div>
    </div>

    <script>
    // ============================================================
    // 使用 IIFE 隔离作用域，避免与 admin.js 冲突
    // ============================================================
    (function() {
        'use strict';
        
        console.log('站内信页面脚本已加载');
        
        // 全局变量
        var selectedUserIds = [];
        var selectedUserNames = [];

        // ============================================================
        // 切换接收者类型
        // ============================================================
        window.toggleReceiverType = function() {
            var type = document.getElementById('receiverType').value;
            document.getElementById('roleSelector').style.display = type === 'role' ? 'block' : 'none';
            document.getElementById('userSelector').style.display = type === 'user' ? 'block' : 'none';
        };

        // ============================================================
        // 搜索用户
        // ============================================================
        window.searchUsers = function() {
            var keyword = document.getElementById('userSearchInput').value.trim();
            var container = document.getElementById('searchResults');
            
            if (keyword.length < 2) {
                container.style.display = 'none';
                return;
            }
            
            container.style.display = 'block';
            container.innerHTML = '<div class="no-result">⏳ 搜索中...</div>';
            
            fetch('api/messages.php?action=search_users&keyword=' + encodeURIComponent(keyword))
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (!data.success || !data.data || data.data.length === 0) {
                        container.innerHTML = '<div class="no-result">😕 没有找到匹配的用户</div>';
                        return;
                    }
                    
                    var roleLabels = {
                        'admin': '管理员',
                        'parent': '家长',
                        'student': '学生',
                        'school': '学校',
                        'training': '培训机构'
                    };
                    
                    var html = '';
                    data.data.forEach(function(user) {
                        var name = user.name || user.username || '未知用户';
                        var alreadySelected = selectedUserIds.indexOf(user.id) > -1;
                        var roleLabel = roleLabels[user.role] || user.role;
                        var roleClass = user.role || 'student';
                        
                        html += '<div class="search-result-item" data-user-id="' + user.id + '">';
                        html += '    <div class="user-info">';
                        html += '        <span class="user-name">' + name + '</span>';
                        html += '        <span class="user-tag ' + roleClass + '">' + roleLabel + '</span>';
                        html += '        <div class="user-meta">';
                        html += '            <span>@' + (user.username || '') + '</span>';
                        if (user.grade) {
                            html += '            <span class="sep">|</span>';
                            html += '            <span>' + user.grade + '</span>';
                        }
                        html += '            <span class="sep">|</span>';
                        html += '            <span class="email">' + (user.email || '') + '</span>';
                        html += '        </div>';
                        html += '    </div>';
                        if (alreadySelected) {
                            html += '    <button class="add-btn added" disabled>✅ 已选</button>';
                        } else {
                            // 【关键】使用 data 属性传递参数，而不是在 onclick 中传参
                            html += '    <button class="add-btn" data-user-id="' + user.id + '" data-user-name="' + name.replace(/'/g, "\\'") + '">➕ 选择</button>';
                        }
                        html += '</div>';
                    });
                    container.innerHTML = html;
                    
                    // 【关键】使用事件委托绑定点击事件，避免 admin.js 干扰
                    container.querySelectorAll('.add-btn:not(.added)').forEach(function(btn) {
                        btn.addEventListener('click', function(e) {
                            e.stopPropagation();
                            e.preventDefault();
                            var userId = parseInt(this.dataset.userId);
                            var userName = this.dataset.userName;
                            addUser(userId, userName);
                        });
                    });
                })
                .catch(function(err) {
                    container.innerHTML = '<div class="no-result">❌ 网络错误</div>';
                });
        };

        // ============================================================
        // 添加用户
        // ============================================================
        function addUser(userId, userName) {
            console.log('addUser:', userId, userName);
            
            if (selectedUserIds.indexOf(userId) > -1) {
                return;
            }
            
            selectedUserIds.push(userId);
            selectedUserNames.push(userName);
            updateSelectedUsers();
            
            // 更新按钮状态
            var items = document.querySelectorAll('.search-result-item');
            items.forEach(function(item) {
                if (parseInt(item.dataset.userId) === userId) {
                    var btn = item.querySelector('.add-btn');
                    if (btn) {
                        btn.className = 'add-btn added';
                        btn.textContent = '✅ 已选';
                        btn.disabled = true;
                    }
                }
            });
            
            document.getElementById('userSearchInput').value = '';
            document.getElementById('searchResults').style.display = 'none';
        }

        // ============================================================
        // 移除用户
        // ============================================================
        window.removeUser = function(userId) {
            console.log('removeUser:', userId);
            
            var index = selectedUserIds.indexOf(userId);
            if (index > -1) {
                selectedUserIds.splice(index, 1);
                selectedUserNames.splice(index, 1);
                updateSelectedUsers();
                
                // 恢复按钮状态
                var items = document.querySelectorAll('.search-result-item');
                items.forEach(function(item) {
                    if (parseInt(item.dataset.userId) === userId) {
                        var btn = item.querySelector('.add-btn');
                        if (btn) {
                            btn.className = 'add-btn';
                            btn.textContent = '➕ 选择';
                            btn.disabled = false;
                            // 重新绑定事件
                            btn.removeEventListener('click', handleAddClick);
                            btn.addEventListener('click', function(e) {
                                e.stopPropagation();
                                e.preventDefault();
                                var uid = parseInt(this.dataset.userId);
                                var uname = this.dataset.userName;
                                addUser(uid, uname);
                            });
                        }
                    }
                });
            }
        };

        function handleAddClick(e) {
            e.stopPropagation();
            e.preventDefault();
            var userId = parseInt(this.dataset.userId);
            var userName = this.dataset.userName;
            addUser(userId, userName);
        }

        // ============================================================
        // 更新已选用户列表
        // ============================================================
        function updateSelectedUsers() {
            var container = document.getElementById('selectedUsers');
            var hidden = document.getElementById('userIds');
            hidden.value = selectedUserIds.join(',');
            
            console.log('已选用户:', selectedUserIds, selectedUserNames);
            
            if (selectedUserIds.length === 0) {
                container.innerHTML = '<span class="empty-hint">还未选择用户</span>';
                return;
            }
            
            var html = '';
            for (var i = 0; i < selectedUserNames.length; i++) {
                html += '<span class="receiver-tag">' + selectedUserNames[i] + ' <span class="remove" onclick="window.removeUser(' + selectedUserIds[i] + ')">&times;</span></span>';
            }
            container.innerHTML = html;
        }

        // ============================================================
        // 预览
        // ============================================================
        window.updatePreview = function() {
            var content = document.getElementById('msgContent').value || '(输入内容后预览)';
            document.getElementById('previewContent').innerHTML = content;
        };

        // ============================================================
        // 提交表单
        // ============================================================
        window.submitMessage = function(e) {
            if (e && e.preventDefault) {
                e.preventDefault();
            }
            
            var subject = document.getElementById('msgSubject').value.trim();
            var content = document.getElementById('msgContent').value.trim();
            var type = document.getElementById('msgType').value;
            var receiverType = document.getElementById('receiverType').value;
            var receiverRole = document.getElementById('receiverRole').value;
            
            console.log('提交 - 选中用户:', selectedUserIds);
            
            if (!subject || !content) {
                alert('❌ 标题和内容不能为空');
                return false;
            }
            
            if (receiverType === 'user' && selectedUserIds.length === 0) {
                alert('❌ 请至少选择一个用户');
                return false;
            }
            
            var data = {
                subject: subject,
                content: content,
                type: type,
                receiver_type: receiverType,
                receiver_role: receiverRole
            };
            
            if (receiverType === 'user') {
                data.receiver_ids = selectedUserIds;
            }
            
            var userCount = receiverType === 'user' ? selectedUserIds.length : '所有';
            if (!confirm('确定要发送此消息给 ' + userCount + ' 位用户吗？')) {
                return false;
            }
            
            var resultDiv = document.getElementById('sendResult');
            var sendBtn = document.getElementById('sendBtn');
            resultDiv.className = 'send-result loading';
            resultDiv.textContent = '⏳ 发送中...';
            sendBtn.disabled = true;
            
            fetch('api/messages.php?action=send', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.success) {
                    resultDiv.className = 'send-result success';
                    resultDiv.innerHTML = '✅ ' + data.message + '（共 ' + data.sent_count + ' 条）';
                    setTimeout(function() { 
                        resetForm();
                        resultDiv.className = 'send-result';
                        resultDiv.innerHTML = '';
                        sendBtn.disabled = false;
                    }, 3000);
                } else {
                    resultDiv.className = 'send-result error';
                    resultDiv.textContent = '❌ ' + (data.error || '发送失败');
                    sendBtn.disabled = false;
                }
            })
            .catch(function(err) {
                resultDiv.className = 'send-result error';
                resultDiv.textContent = '❌ 网络错误';
                sendBtn.disabled = false;
            });
            
            return false;
        };

        // ============================================================
        // 重置表单
        // ============================================================
        function resetForm() {
            document.getElementById('msgSubject').value = '';
            document.getElementById('msgContent').value = '';
            selectedUserIds = [];
            selectedUserNames = [];
            updateSelectedUsers();
            document.getElementById('userSearchInput').value = '';
            document.getElementById('searchResults').style.display = 'none';
            document.getElementById('searchResults').innerHTML = '';
            document.getElementById('sendResult').className = 'send-result';
            document.getElementById('sendResult').innerHTML = '';
            document.getElementById('sendBtn').disabled = false;
            document.getElementById('previewContent').innerHTML = '(输入内容后预览)';
            document.getElementById('receiverType').value = 'user';
            window.toggleReceiverType();
        }
        window.resetForm = resetForm;

        // ============================================================
        // 初始化
        // ============================================================
        document.addEventListener('DOMContentLoaded', function() {
            console.log('站内信页面 DOM 加载完成');
            window.toggleReceiverType();
            updateSelectedUsers();
            window.updatePreview();
            
            document.getElementById('userSearchInput').addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    window.searchUsers();
                }
            });
            
            // 暴露变量到全局方便调试
            window.__debug = {
                selectedUserIds: selectedUserIds,
                selectedUserNames: selectedUserNames,
                addUser: addUser,
                removeUser: window.removeUser,
                searchUsers: window.searchUsers
            };
        });
    })();
    </script>
</div>