<?php
// pages/ai_chat.php - AI智慧学习页面（V3）
// 支持系统模型（管理员配置，所有用户共享）和用户自定义模型
// 支持模型参数配置（Agnes Video/Image 系列）

// 获取当前用户
$user = getCurrentUser();
if (!$user) {
    header('Location: ?route=login');
    exit;
}

$pdo = getDB();

// 获取模型列表：系统模型 + 用户自定义模型
$models = [];

// 1. 获取系统模型（管理员配置，所有用户共享）
$stmt = $pdo->prepare("SELECT id, name, api_url, model, 'system' as type, is_default 
                        FROM ai_system_models 
                        WHERE is_active = 1 
                        ORDER BY is_default DESC, sort_order ASC");
$stmt->execute();
$systemModels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. 获取用户自定义模型（仅当前用户可用）
$stmt = $pdo->prepare("SELECT id, name, api_url, model, 'user' as type, is_default 
                        FROM ai_user_models 
                        WHERE user_id = ? AND is_active = 1 
                        ORDER BY is_default DESC, id ASC");
$stmt->execute([$user['id']]);
$userModels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 合并模型列表，系统模型在前
$models = array_merge($systemModels, $userModels);

// 如果没有可用模型，提示错误
if (empty($models)) {
    $errorMsg = '暂无可用模型，请联系管理员配置系统模型，或添加自定义模型。';
}
?>
<div>
    <style>
        .ai-chat-container {
            display: flex;
            flex-direction: column;
            height: calc(100vh - 180px);
            min-height: 500px;
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        .ai-chat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            border-bottom: 1px solid #e5e7eb;
            background: #f8fafc;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ai-chat-header .left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .ai-chat-header .left .title {
            font-weight: 700;
            font-size: 16px;
            color: #1f2937;
        }
        .ai-chat-header .left .model-select {
            padding: 4px 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 13px;
            background: #fff;
            max-width: 220px;
        }
        .ai-chat-header .left .model-select optgroup {
            font-weight: 600;
            color: #1f2937;
        }
        .ai-chat-header .left .model-select option {
            font-weight: 400;
            padding: 2px 4px;
        }
        .ai-chat-header .actions {
            display: flex;
            gap: 8px;
        }
        .ai-chat-header .actions button {
            padding: 4px 12px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-new-chat { background: #2f6fed; color: #fff; }
        .btn-new-chat:hover { background: #1e4fb0; }
        .btn-clear-chat { background: #f1f3f5; color: #6b7280; }
        .btn-clear-chat:hover { background: #e5e7eb; }

        .ai-chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 16px 20px;
            background: #fafbfc;
        }
        .ai-chat-messages .message {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
            animation: fadeIn 0.3s ease;
        }
        .ai-chat-messages .message .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .ai-chat-messages .message .avatar.user {
            background: #2f6fed;
            color: #fff;
        }
        .ai-chat-messages .message .avatar.assistant {
            background: #eef3ff;
            color: #2f6fed;
        }
        .ai-chat-messages .message .content-wrapper {
            flex: 1;
            max-width: 80%;
            min-width: 60%;
        }
        .ai-chat-messages .message .content {
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.7;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .ai-chat-messages .message.user .content-wrapper {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }
        .ai-chat-messages .message.user .content {
            background: #2f6fed;
            color: #fff;
            border-bottom-right-radius: 4px;
            max-width: 100%;
            width: 100%;
        }
        .ai-chat-messages .message.assistant .content-wrapper {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .ai-chat-messages .message.assistant .content {
            background: #fff;
            color: #1f2937;
            border: 1px solid #e5e7eb;
            border-bottom-left-radius: 4px;
            max-width: 100%;
            width: 100%;
        }
        .ai-chat-messages .message .time {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 4px;
            padding: 0 4px;
        }
        .ai-chat-messages .message.assistant .time { text-align: left; }
        .ai-chat-messages .message.user .time { text-align: right; }
        .ai-chat-messages .typing {
            display: flex;
            gap: 4px;
            padding: 10px 14px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            border-bottom-left-radius: 4px;
            width: fit-content;
        }
        .ai-chat-messages .typing span {
            width: 8px;
            height: 8px;
            background: #9ca3af;
            border-radius: 50%;
            animation: typing 1.2s infinite ease-in-out;
        }
        .ai-chat-messages .typing span:nth-child(2) { animation-delay: 0.2s; }
        .ai-chat-messages .typing span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes typing {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
            30% { transform: translateY(-8px); opacity: 1; }
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* 模型设置框样式 */
        .model-settings {
            display: none;
            padding: 12px 20px;
            background: #f8fafc;
            border-top: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
        }
        .model-settings .settings-title {
            font-size: 13px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
        }
        .model-settings .settings-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 16px;
        }
        .model-settings .setting-group {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #374151;
        }
        .model-settings .setting-group label {
            white-space: nowrap;
            font-weight: 500;
        }
        .model-settings .setting-group input,
        .model-settings .setting-group select {
            padding: 3px 8px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-size: 12px;
            background: #fff;
            min-width: 80px;
            max-width: 180px;
            height: 28px;
        }
        .model-settings .setting-group input[type="number"] {
            min-width: 60px;
            max-width: 100px;
        }
        .model-settings .setting-group input[type="text"] {
            min-width: 120px;
            max-width: 240px;
        }
        .model-settings .setting-group .hint-text {
            font-size: 11px;
            color: #6b7280;
            font-style: italic;
        }

        .ai-chat-input {
            display: flex;
            gap: 10px;
            padding: 12px 20px;
            border-top: 1px solid #e5e7eb;
            background: #fff;
            align-items: flex-end;
        }
        .ai-chat-input textarea {
            flex: 1;
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            resize: none;
            min-height: 44px;
            max-height: 120px;
            font-family: inherit;
            transition: 0.2s;
            background: #fafbfc;
        }
        .ai-chat-input textarea:focus {
            border-color: #2f6fed;
            outline: none;
            box-shadow: 0 0 0 3px rgba(47,111,237,0.1);
            background: #fff;
        }
        .ai-chat-input .btn-send {
            padding: 10px 24px;
            border: none;
            border-radius: 10px;
            background: #2f6fed;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            white-space: nowrap;
            height: 44px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .ai-chat-input .btn-send:hover { background: #1e4fb0; }
        .ai-chat-input .btn-send:disabled { opacity: 0.5; cursor: not-allowed; }

        .ai-chat-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #6b7280;
            text-align: center;
        }
        .ai-chat-empty .icon { font-size: 64px; margin-bottom: 12px; }
        .ai-chat-empty h3 { margin: 0 0 4px 0; color: #1f2937; }
        .ai-chat-empty p { margin: 0; font-size: 14px; }

        body.dark-mode .ai-chat-container {
            background: #1e293b;
            border-color: #334155;
        }
        body.dark-mode .ai-chat-header {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .ai-chat-header .left .title { color: #e2e8f0; }
        body.dark-mode .ai-chat-header .left .model-select {
            background: #1a2332;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .ai-chat-header .left .model-select optgroup { color: #e2e8f0; }
        body.dark-mode .ai-chat-messages { background: #0f172a; }
        body.dark-mode .ai-chat-messages .message.assistant .content {
            background: #1e293b;
            color: #e2e8f0;
            border-color: #334155;
        }
        body.dark-mode .ai-chat-messages .message.user .content { background: #2f6fed; }
        body.dark-mode .ai-chat-messages .typing { background: #1e293b; border-color: #334155; }
        body.dark-mode .ai-chat-messages .typing span { background: #6b7280; }
        body.dark-mode .model-settings {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .model-settings .settings-title { color: #e2e8f0; }
        body.dark-mode .model-settings .setting-group { color: #c8c0d8; }
        body.dark-mode .model-settings .setting-group input,
        body.dark-mode .model-settings .setting-group select {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .ai-chat-input {
            background: #1e293b;
            border-color: #334155;
        }
        body.dark-mode .ai-chat-input textarea {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .ai-chat-input textarea:focus {
            border-color: #2f6fed;
            background: #1a2332;
        }
        body.dark-mode .btn-clear-chat {
            background: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .btn-clear-chat:hover { background: #475569; }
        body.dark-mode .ai-chat-empty { color: #94a3b8; }
        body.dark-mode .ai-chat-empty h3 { color: #e2e8f0; }

        @media (max-width: 640px) {
            .ai-chat-container { height: calc(100vh - 140px); min-height: 400px; }
            .ai-chat-header { padding: 10px 14px; }
            .ai-chat-header .left .model-select { max-width: 150px; font-size: 12px; }
            .ai-chat-messages { padding: 12px 14px; }
            .ai-chat-messages .message .content-wrapper { max-width: 90%; min-width: 70%; }
            .ai-chat-messages .message .content { font-size: 13px; }
            .model-settings { padding: 8px 14px; }
            .model-settings .settings-row { gap: 6px 10px; }
            .model-settings .setting-group { font-size: 11px; flex-wrap: wrap; }
            .model-settings .setting-group input,
            .model-settings .setting-group select { min-width: 60px; max-width: 120px; height: 24px; font-size: 11px; }
            .ai-chat-input { padding: 10px 14px; flex-wrap: wrap; }
            .ai-chat-input textarea { min-height: 36px; font-size: 13px; }
            .ai-chat-input .btn-send { padding: 8px 16px; height: 38px; font-size: 13px; }
        }
    </style>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <h2 class="section" style="margin:0;">🤖 智慧学习</h2>
        <a href="?route=ai_models" class="btn ghost sm">⚙️ 模型设置</a>
    </div>

    <div class="ai-chat-container">
        <!-- 头部 -->
        <div class="ai-chat-header">
            <div class="left">
                <span class="title">💬 连续对话</span>
                <?php if (!empty($models)): ?>
                <select id="modelSelect" class="model-select">
                    <?php 
                    $currentGroup = '';
                    foreach ($models as $m):
                        $groupLabel = $m['type'] === 'system' ? '📦 系统模型' : '👤 我的模型';
                        if ($groupLabel !== $currentGroup):
                            if ($currentGroup !== '') echo '</optgroup>';
                            $currentGroup = $groupLabel;
                            echo '<optgroup label="' . h($groupLabel) . '">';
                        endif;
                    ?>
                    <option value="<?= $m['id'] ?>" data-type="<?= $m['type'] ?>" data-model-name="<?= h($m['model']) ?>" <?= $m['is_default'] ? 'selected' : '' ?>>
                        <?= h($m['name']) ?> <?= $m['is_default'] ? '⭐' : '' ?>
                    </option>
                    <?php endforeach; ?>
                    <?php if ($currentGroup !== ''): echo '</optgroup>'; endif; ?>
                </select>
                <?php endif; ?>
            </div>
            <div class="actions">
                <button class="btn-new-chat" onclick="newChat()">➕ 新对话</button>
                <button class="btn-clear-chat" onclick="clearChat()">🗑️ 清空</button>
            </div>
        </div>

        <!-- 消息区域 -->
        <div class="ai-chat-messages" id="chatMessages">
            <?php if (empty($models)): ?>
            <div class="ai-chat-empty">
                <div class="icon">⚠️</div>
                <h3>暂无可用模型</h3>
                <p><?= h($errorMsg ?? '请联系管理员配置系统模型，或添加自定义模型。') ?></p>
                <a href="?route=ai_models" class="btn" style="margin-top:12px;">⚙️ 前往模型设置</a>
            </div>
            <?php else: ?>
            <div class="ai-chat-empty" id="emptyState">
                <div class="icon">🤖</div>
                <h3>开始智慧学习</h3>
                <p>选择上方模型，输入你的问题开始对话<br>支持数学题、编程、写作、知识问答等</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- 模型设置框 -->
        <div class="model-settings" id="modelSettings">
            <div class="settings-title">⚙️ 模型参数设置</div>
            <div class="settings-row" id="settingsRow">
                <!-- 动态生成 -->
            </div>
        </div>

        <!-- 输入区域 -->
        <?php if (!empty($models)): ?>
        <div class="ai-chat-input">
            <textarea id="chatInput" rows="1" placeholder="输入你的问题..." onkeydown="handleKeyDown(event)"></textarea>
            <button class="btn-send" id="sendBtn" onclick="sendMessage()">
                <span>📤</span> 发送
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// ============================================================
// AI 智慧学习 - 前端逻辑（V3）
// 支持系统模型和用户自定义模型 + 模型参数配置
// ============================================================

// ============================================================
// 【模型配置定义】
// ============================================================
const MODEL_CONFIGS = {
    'agnes-video-2.5-flash': {
        name: 'Agnes Video 2.5 Flash',
        params: [
            {
                key: 'mode',
                label: '🎬 生成模式',
                type: 'select',
                options: [
                    { value: 'text', label: '📝 文生视频' },
                    { value: 'keyframe', label: '🎞️ 首尾帧控制' },
                    { value: 'reference', label: '🖼️ 图片/音频参考' }
                ],
                default: 'text'
            },
            {
                key: 'seconds',
                label: '⏱️ 视频时长 (秒)',
                type: 'number',
                min: 4,
                max: 12,
                default: 5
            },
            {
                key: 'size',
                label: '📐 分辨率',
                type: 'select',
                options: ['720P'],
                default: '720P'
            },
            {
                key: 'aspect_ratio',
                label: '📏 画幅比例',
                type: 'select',
                options: ['21:9', '16:9', '4:3', '1:1', '3:4', '9:16'],
                default: '16:9'
            },
            {
                key: 'first_frame',
                label: '📎 首帧图片 URL',
                type: 'text',
                placeholder: 'https://example.com/first.png',
                dependsOn: { mode: 'keyframe' }
            },
            {
                key: 'last_frame',
                label: '📎 尾帧图片 URL',
                type: 'text',
                placeholder: 'https://example.com/last.png',
                dependsOn: { mode: 'keyframe' }
            },
            {
                key: 'images',
                label: '📎 参考图片 URL (最多5张, 逗号分隔)',
                type: 'text',
                placeholder: 'https://example.com/img1.png, https://example.com/img2.png',
                dependsOn: { mode: 'reference' }
            },
            {
                key: 'audios',
                label: '🎵 参考音频 URL (最多3段, 逗号分隔)',
                type: 'text',
                placeholder: 'https://example.com/audio1.mp3, https://example.com/audio2.mp3',
                dependsOn: { mode: 'reference' }
            }
        ]
    },
    'agnes-video-v2.0': {
        name: 'Agnes Video V2.0',
        params: [
            {
                key: 'mode',
                label: '🎬 生成模式',
                type: 'select',
                options: [
                    { value: 'text', label: '📝 文生视频' },
                    { value: 'image', label: '🖼️ 图生视频' },
                    { value: 'keyframe', label: '🎞️ 关键帧动画' }
                ],
                default: 'text'
            },
            {
                key: 'height',
                label: '📐 高度 (height)',
                type: 'number',
                default: 480,
                placeholder: '例如: 480'
            },
            {
                key: 'width',
                label: '📐 宽度 (width)',
                type: 'number',
                default: 640,
                placeholder: '例如: 640'
            },
            {
                key: 'num_frames',
                label: '🎞️ 总帧数 (num_frames)',
                type: 'number',
                default: 24,
                placeholder: '例如: 24'
            },
            {
                key: 'frame_rate',
                label: '⚡ 帧率 (frame_rate)',
                type: 'number',
                default: 8,
                placeholder: '例如: 8'
            },
            {
                key: 'seconds',
                label: '⏱️ 视频时长 (秒)',
                type: 'number',
                default: 3,
                placeholder: '例如: 3'
            },
            {
                key: 'image',
                label: '📎 输入图片 URL (图生视频/关键帧动画)',
                type: 'text',
                placeholder: 'https://example.com/image.png',
                dependsOn: { mode: ['image', 'keyframe'] }
            }
        ]
    },
    'agnes-image-2.5-flash': {
        name: 'Agnes Image 2.5 Flash',
        params: [
            {
                key: 'mode',
                label: '🎨 生成模式',
                type: 'select',
                options: [
                    { value: 'text', label: '📝 文生图' },
                    { value: 'image', label: '🖼️ 图生图' },
                    { value: 'multi', label: '🔄 多图合成' }
                ],
                default: 'text'
            },
            {
                key: 'size',
                label: '📐 尺寸档位 (size)',
                type: 'select',
                options: ['1K', '2K', '3K', '4K'],
                default: '1K'
            },
            {
                key: 'ratio',
                label: '📏 宽高比 (ratio)',
                type: 'select',
                options: ['1:1', '3:4', '4:3', '16:9', '9:16', '2:3', '3:2', '21:9'],
                default: '1:1'
            },
            {
                key: 'image',
                label: '📎 输入图片 URL (图生图/多图合成)',
                type: 'text',
                placeholder: 'https://example.com/img1.png, https://example.com/img2.png',
                dependsOn: { mode: ['image', 'multi'] }
            },
            {
                key: 'multi_hint',
                label: '💡 合成说明 (多图模式)',
                type: 'text',
                placeholder: '描述如何组合参考图，如：角色1为主角，角色2为反派，生成对战场景',
                dependsOn: { mode: ['multi'] },
                isHint: true
            }
        ]
    }
};

// ============================================================
// 状态变量
// ============================================================
var chatHistory = [];
var isProcessing = false;
var currentConversationId = null;
var currentModelConfig = null;

// ============================================================
// 从 localStorage 恢复对话
// ============================================================
function loadChatHistory() {
    try {
        var saved = localStorage.getItem('ai_chat_history_v3');
        if (saved) {
            var data = JSON.parse(saved);
            chatHistory = data.history || [];
            currentConversationId = data.conversationId || null;
            renderMessages();
        }
    } catch(e) {}
}

// 保存对话到 localStorage
function saveChatHistory() {
    try {
        localStorage.setItem('ai_chat_history_v3', JSON.stringify({
            history: chatHistory,
            conversationId: currentConversationId
        }));
    } catch(e) {}
}

// ============================================================
// 渲染消息
// ============================================================
function renderMessages() {
    var container = document.getElementById('chatMessages');
    var emptyState = document.getElementById('emptyState');
    
    if (chatHistory.length === 0) {
        if (!document.getElementById('emptyState')) {
            container.innerHTML = `
                <div class="ai-chat-empty" id="emptyState">
                    <div class="icon">🤖</div>
                    <h3>开始智慧学习</h3>
                    <p>选择上方模型，输入你的问题开始对话<br>支持数学题、编程、写作、知识问答等</p>
                </div>
            `;
        }
        return;
    }
    
    var empty = document.getElementById('emptyState');
    if (empty) empty.remove();
    
    var html = '';
    chatHistory.forEach(function(msg, index) {
        var isUser = msg.role === 'user';
        var avatar = isUser ? '👤' : '🤖';
        var avatarClass = isUser ? 'user' : 'assistant';
        var time = msg.time || '';
        var content = msg.content || '';
        
        html += `
            <div class="message ${isUser ? 'user' : 'assistant'}">
                <div class="avatar ${avatarClass}">${avatar}</div>
                <div class="content-wrapper">
                    <div class="content">${escapeHtml(content)}</div>
                    ${time ? '<div class="time">' + time + '</div>' : ''}
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    container.scrollTop = container.scrollHeight;
}

function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// 添加消息
function addMessage(role, content) {
    var now = new Date();
    var timeStr = now.getHours().toString().padStart(2, '0') + ':' + 
                  now.getMinutes().toString().padStart(2, '0');
    
    chatHistory.push({
        role: role,
        content: content,
        time: timeStr
    });
    
    var empty = document.getElementById('emptyState');
    if (empty) empty.remove();
    
    renderMessages();
    saveChatHistory();
}

// ============================================================
// 显示/移除打字动画
// ============================================================
function showTyping() {
    var container = document.getElementById('chatMessages');
    var typingEl = document.createElement('div');
    typingEl.className = 'message assistant';
    typingEl.id = 'typingIndicator';
    typingEl.innerHTML = `
        <div class="avatar assistant">🤖</div>
        <div class="content-wrapper">
            <div class="typing">
                <span></span><span></span><span></span>
            </div>
        </div>
    `;
    container.appendChild(typingEl);
    container.scrollTop = container.scrollHeight;
}

function removeTyping() {
    var el = document.getElementById('typingIndicator');
    if (el) el.remove();
}

// ============================================================
// 渲染模型设置框
// ============================================================
function renderModelSettings(modelName) {
    var settingsContainer = document.getElementById('modelSettings');
    var settingsRow = document.getElementById('settingsRow');
    if (!settingsContainer || !settingsRow) return;

    // 清空现有设置
    settingsRow.innerHTML = '';
    currentModelConfig = null;

    // 查找匹配的配置
    var config = null;
    for (var key in MODEL_CONFIGS) {
        if (modelName && modelName.toLowerCase().indexOf(key.toLowerCase().replace('agnes-', '')) > -1) {
            config = MODEL_CONFIGS[key];
            break;
        }
        if (modelName && modelName.toLowerCase().indexOf(key.toLowerCase()) > -1) {
            config = MODEL_CONFIGS[key];
            break;
        }
    }

    if (!config) {
        settingsContainer.style.display = 'none';
        return;
    }

    currentModelConfig = config;
    settingsContainer.style.display = 'block';

    // 生成参数输入
    config.params.forEach(function(param) {
        var group = document.createElement('div');
        group.className = 'setting-group';
        group.dataset.paramKey = param.key;
        
        var label = document.createElement('label');
        label.textContent = param.label;
        label.htmlFor = 'param_' + param.key;
        
        var input;
        if (param.type === 'select') {
            input = document.createElement('select');
            input.id = 'param_' + param.key;
            param.options.forEach(function(opt) {
                var option = document.createElement('option');
                if (typeof opt === 'object') {
                    option.value = opt.value;
                    option.textContent = opt.label;
                } else {
                    option.value = opt;
                    option.textContent = opt;
                }
                if (opt.value === param.default || opt === param.default) {
                    option.selected = true;
                }
                input.appendChild(option);
            });
        } else if (param.isHint) {
            // 提示文本，使用普通文本而不是输入框
            var hintSpan = document.createElement('span');
            hintSpan.className = 'hint-text';
            hintSpan.textContent = param.placeholder || '';
            group.appendChild(label);
            group.appendChild(hintSpan);
            settingsRow.appendChild(group);
            return;
        } else {
            input = document.createElement('input');
            input.type = param.type;
            input.id = 'param_' + param.key;
            if (param.default !== undefined) input.value = param.default;
            if (param.placeholder) input.placeholder = param.placeholder;
            if (param.min !== undefined) input.min = param.min;
            if (param.max !== undefined) input.max = param.max;
        }
        
        group.appendChild(label);
        group.appendChild(input);
        settingsRow.appendChild(group);
    });

    // 处理依赖显示逻辑
    var modeSelect = document.getElementById('param_mode');
    if (modeSelect) {
        // 移除旧的事件监听器
        var newModeSelect = modeSelect.cloneNode(true);
        modeSelect.parentNode.replaceChild(newModeSelect, modeSelect);
        newModeSelect.addEventListener('change', function() {
            updateDependentParams(config);
        });
        // 初始化显示状态
        updateDependentParams(config);
    }
}

function updateDependentParams(config) {
    var modeSelect = document.getElementById('param_mode');
    if (!modeSelect) return;
    var selectedMode = modeSelect.value;
    
    var allGroups = document.querySelectorAll('.setting-group');
    allGroups.forEach(function(group) {
        var paramKey = group.dataset.paramKey;
        var paramDef = null;
        for (var i = 0; i < config.params.length; i++) {
            if (config.params[i].key === paramKey) {
                paramDef = config.params[i];
                break;
            }
        }
        if (paramDef && paramDef.dependsOn) {
            var depMode = paramDef.dependsOn.mode;
            if (Array.isArray(depMode)) {
                group.style.display = depMode.indexOf(selectedMode) > -1 ? 'flex' : 'none';
            } else {
                group.style.display = selectedMode === depMode ? 'flex' : 'none';
            }
        }
    });
}

// ============================================================
// 收集模型参数
// ============================================================
function collectModelParams() {
    var params = {};
    var inputs = document.querySelectorAll('#settingsRow input, #settingsRow select');
    inputs.forEach(function(el) {
        var key = el.id.replace('param_', '');
        var value = el.value;
        
        if (value === '' || value === undefined) return;
        
        // 数字类型转换
        if (el.type === 'number') {
            value = parseFloat(value);
            if (isNaN(value)) return;
        }
        
        // 处理逗号分隔的字符串转为数组
        if (key === 'images' || key === 'audios' || key === 'image') {
            if (value) {
                value = value.split(',').map(function(s) { return s.trim(); }).filter(function(s) { return s; });
                if (value.length === 1) {
                    value = value[0];
                }
                if (value.length === 0) return;
            } else {
                return;
            }
        }
        
        // 处理 extra_body: 尝试解析 JSON
        if (key === 'extra_body') {
            try {
                if (value) value = JSON.parse(value);
                else return;
            } catch (e) {
                return;
            }
        }
        
        params[key] = value;
    });
    
    // 如果当前是 Video 2.5 Flash 且 mode 是 text，清除 media 参数
    if (currentModelConfig && currentModelConfig.name === 'Agnes Video 2.5 Flash') {
        var mode = document.getElementById('param_mode');
        if (mode && mode.value === 'text') {
            delete params.first_frame;
            delete params.last_frame;
            delete params.images;
            delete params.audios;
        }
    }
    
    return params;
}

// ============================================================
// 发送消息
// ============================================================
function sendMessage() {
    var input = document.getElementById('chatInput');
    var text = input.value.trim();
    if (!text || isProcessing) return;
    
    input.value = '';
    input.style.height = 'auto';
    
    addMessage('user', text);
    
    var modelSelect = document.getElementById('modelSelect');
    if (!modelSelect) {
        alert('❌ 没有可用的模型');
        return;
    }
    
    var modelId = modelSelect.value;
    var selectedOption = modelSelect.options[modelSelect.selectedIndex];
    var modelType = selectedOption.dataset.type || 'system';
    var modelName = selectedOption.dataset.modelName || '';
    
    // 收集模型参数
    var modelParams = collectModelParams();
    
    showTyping();
    isProcessing = true;
    document.getElementById('sendBtn').disabled = true;
    
    var messages = [];
    var startIdx = Math.max(0, chatHistory.length - 20);
    for (var i = startIdx; i < chatHistory.length; i++) {
        messages.push({
            role: chatHistory[i].role,
            content: chatHistory[i].content
        });
    }
    
    fetch('api/ai_chat.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            action: 'chat',
            model_id: modelId,
            model_type: modelType,
            messages: messages,
            model_params: modelParams
        })
    })
    .then(function(res) { return res.json(); })
    .then(function(result) {
        removeTyping();
        isProcessing = false;
        document.getElementById('sendBtn').disabled = false;
        
        if (result.success) {
            addMessage('assistant', result.response);
        } else {
            addMessage('assistant', '❌ ' + (result.error || '请求失败，请检查模型配置'));
        }
    })
    .catch(function(err) {
        removeTyping();
        isProcessing = false;
        document.getElementById('sendBtn').disabled = false;
        addMessage('assistant', '❌ 网络错误: ' + err.message);
    });
}

// ============================================================
// 键盘事件
// ============================================================
function handleKeyDown(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
    var el = event.target;
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

// ============================================================
// 新对话 / 清空
// ============================================================
function newChat() {
    if (chatHistory.length > 0 && !confirm('确定要开始新对话吗？当前对话将被清除。')) return;
    chatHistory = [];
    currentConversationId = null;
    renderMessages();
    saveChatHistory();
    var input = document.getElementById('chatInput');
    if (input) input.focus();
}

function clearChat() {
    if (chatHistory.length === 0) return;
    if (!confirm('确定要清空所有对话吗？')) return;
    chatHistory = [];
    currentConversationId = null;
    renderMessages();
    saveChatHistory();
    var input = document.getElementById('chatInput');
    if (input) input.focus();
}

// ============================================================
// 页面加载初始化
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    loadChatHistory();
    var input = document.getElementById('chatInput');
    if (input) input.focus();
    
    // 监听模型切换
    var modelSelect = document.getElementById('modelSelect');
    if (modelSelect) {
        modelSelect.addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            var modelName = selectedOption.dataset.modelName || '';
            renderModelSettings(modelName);
        });
        
        // 初始渲染
        var initialOption = modelSelect.options[modelSelect.selectedIndex];
        if (initialOption) {
            var initialModelName = initialOption.dataset.modelName || '';
            renderModelSettings(initialModelName);
        }
    }
});

// 自动调整输入框高度
var chatInput = document.getElementById('chatInput');
if (chatInput) {
    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
}
</script>