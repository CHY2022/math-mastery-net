<?php
// pages/ai_models.php - AI 模型设置页面（V2）
$user = getCurrentUser();
if (!$user) {
    header('Location: ?route=login');
    exit;
}

$pdo = getDB();
$error = '';
$success = '';
$isAdmin = ($user['role'] === 'admin');

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // ============================================================
    // 系统模型管理（仅管理员）
    // ============================================================
    if ($isAdmin) {
        if ($action === 'save_system') {
    $name = trim($_POST['name'] ?? '');
    $apiUrl = trim($_POST['api_url'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $apiKey = trim($_POST['api_key'] ?? '');
    $isDefault = isset($_POST['is_default']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $modelId = (int)($_POST['model_id'] ?? 0);
    
    if (empty($name) || empty($apiUrl) || empty($model)) {
        $error = '请填写完整信息（名称、API地址、模型名称）';
    } else {
        try {
            if ($isDefault) {
                $pdo->prepare("UPDATE ai_system_models SET is_default = 0")->execute();
            }
            
            if ($modelId > 0) {
                // 【修复】编辑时，如果 API Key 为空，保留原值
                // 如果 API Key 有值，更新
                if (empty($apiKey)) {
                    $sql = "UPDATE ai_system_models SET name = ?, api_url = ?, model = ?, is_default = ?, is_active = ?, sort_order = ? WHERE id = ?";
                    $params = [$name, $apiUrl, $model, $isDefault, $isActive, $sortOrder, $modelId];
                } else {
                    $sql = "UPDATE ai_system_models SET name = ?, api_url = ?, model = ?, api_key = ?, is_default = ?, is_active = ?, sort_order = ? WHERE id = ?";
                    $params = [$name, $apiUrl, $model, $apiKey, $isDefault, $isActive, $sortOrder, $modelId];
                }
            } else {
                $sql = "INSERT INTO ai_system_models (name, api_url, model, api_key, is_default, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $params = [$name, $apiUrl, $model, $apiKey, $isDefault, $isActive, $sortOrder];
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $success = '✅ 系统模型已保存';
        } catch (PDOException $e) {
            $error = '保存失败: ' . $e->getMessage();
        }
    }
}
        
        if ($action === 'delete_system') {
            $modelId = (int)($_POST['model_id'] ?? 0);
            if ($modelId > 0) {
                $pdo->prepare("DELETE FROM ai_system_models WHERE id = ?")->execute([$modelId]);
                $success = '✅ 已删除';
            }
        }
        
        if ($action === 'toggle_system') {
            $modelId = (int)($_POST['model_id'] ?? 0);
            if ($modelId > 0) {
                $stmt = $pdo->prepare("SELECT is_active FROM ai_system_models WHERE id = ?");
                $stmt->execute([$modelId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $newStatus = $row['is_active'] ? 0 : 1;
                    $pdo->prepare("UPDATE ai_system_models SET is_active = ? WHERE id = ?")->execute([$newStatus, $modelId]);
                    $success = '✅ 状态已更新';
                }
            }
        }
    }
    
    // ============================================================
    // 用户自定义模型管理（所有用户）
    // ============================================================
    if ($action === 'save_user') {
        $name = trim($_POST['name'] ?? '');
        $apiUrl = trim($_POST['api_url'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $apiKey = trim($_POST['api_key'] ?? '');
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        $modelId = (int)($_POST['model_id'] ?? 0);
        
        if (empty($name) || empty($apiUrl) || empty($model)) {
            $error = '请填写完整信息（名称、API地址、模型名称）';
        } else {
            try {
                if ($isDefault) {
                    $pdo->prepare("UPDATE ai_user_models SET is_default = 0 WHERE user_id = ?")->execute([$user['id']]);
                }
                
                if ($modelId > 0) {
                    // 编辑时，如果 API Key 为空，保留原值
                    if (empty($apiKey)) {
                        $sql = "UPDATE ai_user_models SET name = ?, api_url = ?, model = ?, is_default = ? WHERE id = ? AND user_id = ?";
                        $params = [$name, $apiUrl, $model, $isDefault, $modelId, $user['id']];
                    } else {
                        $sql = "UPDATE ai_user_models SET name = ?, api_url = ?, model = ?, api_key = ?, is_default = ? WHERE id = ? AND user_id = ?";
                        $params = [$name, $apiUrl, $model, $apiKey, $isDefault, $modelId, $user['id']];
                    }
                } else {
                    $sql = "INSERT INTO ai_user_models (user_id, name, api_url, model, api_key, is_default, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)";
                    $params = [$user['id'], $name, $apiUrl, $model, $apiKey, $isDefault];
                }
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $success = '✅ 自定义模型已保存';
            } catch (PDOException $e) {
                $error = '保存失败: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'delete_user') {
        $modelId = (int)($_POST['model_id'] ?? 0);
        if ($modelId > 0) {
            $pdo->prepare("DELETE FROM ai_user_models WHERE id = ? AND user_id = ?")->execute([$modelId, $user['id']]);
            $success = '✅ 已删除';
        }
    }
}

// 获取系统模型
$systemModels = [];
if ($isAdmin) {
    $stmt = $pdo->query("SELECT * FROM ai_system_models ORDER BY is_default DESC, sort_order ASC");
    $systemModels = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 获取用户自定义模型
$stmt = $pdo->prepare("SELECT * FROM ai_user_models WHERE user_id = ? ORDER BY is_default DESC, id ASC");
$stmt->execute([$user['id']]);
$userModels = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div>
    <h2 class="section">⚙️ 模型设置</h2>
    
    <?php if ($success): ?>
    <div style="color:#16a34a;padding:10px 14px;background:#e7f6ee;border-radius:8px;margin-bottom:14px;border:1px solid #bfe6cc;"><?= h($success) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div style="color:#dc2626;padding:10px 14px;background:#fdeaea;border-radius:8px;margin-bottom:14px;border:1px solid #fcd4d4;"><?= h($error) ?></div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
    <!-- ============================================================
    系统模型管理（仅管理员）
    ============================================================ -->
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;">📦 系统模型（所有用户共享）</h3>
            <button class="btn" onclick="showSystemModelForm()">➕ 添加系统模型</button>
        </div>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">💡 系统模型由管理员配置，所有用户可直接使用</div>
        
        <?php if (empty($systemModels)): ?>
        <div style="text-align:center;padding:20px;color:#6b7280;">暂无系统模型</div>
        <?php else: ?>
        <div style="overflow-x:auto;margin-top:12px;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:2px solid #e5e7eb;">
                        <th style="text-align:left;padding:8px 10px;">名称</th>
                        <th style="text-align:left;padding:8px 10px;">模型</th>
                        <th style="text-align:center;padding:8px 10px;">默认</th>
                        <th style="text-align:center;padding:8px 10px;">状态</th>
                        <th style="text-align:center;padding:8px 10px;">排序</th>
                        <th style="text-align:center;padding:8px 10px;">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($systemModels as $m): ?>
                    <tr style="border-bottom:1px solid #f1f3f5;">
                        <td style="padding:8px 10px;font-weight:600;"><?= h($m['name']) ?></td>
                        <td style="padding:8px 10px;font-size:12px;color:#6b7280;"><?= h($m['model']) ?></td>
                        <td style="text-align:center;padding:8px 10px;">
                            <?php if ($m['is_default']): ?>
                            <span style="color:#16a34a;">⭐</span>
                            <?php else: ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="save_system">
                                <input type="hidden" name="model_id" value="<?= $m['id'] ?>">
                                <input type="hidden" name="is_default" value="1">
                                <input type="hidden" name="name" value="<?= h($m['name']) ?>">
                                <input type="hidden" name="api_url" value="<?= h($m['api_url']) ?>">
                                <input type="hidden" name="model" value="<?= h($m['model']) ?>">
                                <input type="hidden" name="is_active" value="<?= $m['is_active'] ?>">
                                <input type="hidden" name="sort_order" value="<?= $m['sort_order'] ?>">
                                <button type="submit" class="btn sm ghost" style="font-size:11px;">设为默认</button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;padding:8px 10px;">
                            <span style="color:<?= $m['is_active'] ? '#16a34a' : '#dc2626' ?>;">
                                <?= $m['is_active'] ? '✅ 启用' : '❌ 禁用' ?>
                            </span>
                        </td>
                        <td style="text-align:center;padding:8px 10px;color:#6b7280;"><?= $m['sort_order'] ?></td>
                        <td style="text-align:center;padding:8px 10px;">
                            <button class="btn sm ghost" onclick="editSystemModel(<?= $m['id'] ?>)">✏️</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('确定要切换该模型状态吗？')">
                                <input type="hidden" name="action" value="toggle_system">
                                <input type="hidden" name="model_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn sm ghost" style="font-size:11px;"><?= $m['is_active'] ? '禁用' : '启用' ?></button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('确定要删除该模型吗？')">
                                <input type="hidden" name="action" value="delete_system">
                                <input type="hidden" name="model_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn sm" style="background:#dc2626;color:#fff;">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ============================================================
    用户自定义模型管理（所有用户）
    ============================================================ -->
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;">👤 我的自定义模型（仅自己可用）</h3>
            <button class="btn" onclick="showUserModelForm()">➕ 添加自定义模型</button>
        </div>
        <div style="font-size:12px;color:#6b7280;margin-top:4px;">💡 自定义模型仅自己可用，API Key 和算力不共享</div>
        
        <?php if (empty($userModels)): ?>
        <div style="text-align:center;padding:20px;color:#6b7280;">暂无自定义模型</div>
        <?php else: ?>
        <div style="overflow-x:auto;margin-top:12px;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:2px solid #e5e7eb;">
                        <th style="text-align:left;padding:8px 10px;">名称</th>
                        <th style="text-align:left;padding:8px 10px;">模型</th>
                        <th style="text-align:center;padding:8px 10px;">默认</th>
                        <th style="text-align:center;padding:8px 10px;">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($userModels as $m): ?>
                    <tr style="border-bottom:1px solid #f1f3f5;">
                        <td style="padding:8px 10px;font-weight:600;"><?= h($m['name']) ?></td>
                        <td style="padding:8px 10px;font-size:12px;color:#6b7280;"><?= h($m['model']) ?></td>
                        <td style="text-align:center;padding:8px 10px;">
                            <?php if ($m['is_default']): ?>
                            <span style="color:#16a34a;">⭐</span>
                            <?php else: ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="save_user">
                                <input type="hidden" name="model_id" value="<?= $m['id'] ?>">
                                <input type="hidden" name="is_default" value="1">
                                <input type="hidden" name="name" value="<?= h($m['name']) ?>">
                                <input type="hidden" name="api_url" value="<?= h($m['api_url']) ?>">
                                <input type="hidden" name="model" value="<?= h($m['model']) ?>">
                                <button type="submit" class="btn sm ghost" style="font-size:11px;">设为默认</button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;padding:8px 10px;">
                            <button class="btn sm ghost" onclick="editUserModel(<?= $m['id'] ?>)">✏️</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('确定要删除该模型吗？')">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="model_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn sm" style="background:#dc2626;color:#fff;">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
弹窗：系统模型表单（仅管理员）
============================================================ -->
<div id="systemModelModal" style="display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:16px;">
    <div style="background:#fff;border-radius:12px;padding:28px 32px;max-width:520px;width:100%;max-height:90vh;overflow-y:auto;position:relative;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="margin:0;" id="systemModalTitle">📦 添加系统模型</h3>
            <button type="button" onclick="closeSystemModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#9ca3af;padding:4px 8px;">&times;</button>
        </div>
        <form method="POST" id="systemModelForm">
            <input type="hidden" name="action" value="save_system">
            <input type="hidden" name="model_id" id="systemEditId" value="0">
            
            <div class="form-group">
                <label>模型名称 *</label>
                <input type="text" name="name" id="systemEditName" required placeholder="如：Agnes 2.5 Flash">
            </div>
            <div class="form-group">
                <label>API 地址 *</label>
                <input type="url" name="api_url" id="systemEditApiUrl" required placeholder="https://api.example.com/v1/chat/completions">
            </div>
            <div class="form-group">
                <label>模型名称 *</label>
                <input type="text" name="model" id="systemEditModel" required placeholder="如：agnes-2.5-flash">
            </div>
            <div class="form-group">
                <label>API Key</label>
                <div style="display:flex;align-items:center;gap:6px;position:relative;">
                    <input type="password" name="api_key" id="systemEditApiKey" placeholder="输入 API Key" style="flex:1;padding-right:40px;">
                    <button type="button" class="toggle-password-btn" onclick="togglePasswordVisibility('systemEditApiKey', this)" style="position:absolute;right:8px;background:none;border:none;cursor:pointer;font-size:16px;color:#6b7280;padding:4px 6px;">👁️</button>
                </div>
                <div style="font-size:11px;color:#6b7280;margin-top:2px;">留空则保持原有值（编辑时）或留空（新增时）</div>
            </div>
            <div class="form-group">
                <label>排序顺序</label>
                <input type="number" name="sort_order" id="systemEditSortOrder" value="0" placeholder="数字越小越靠前">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_default" id="systemEditIsDefault" value="1"> 设为默认模型
                </label>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_active" id="systemEditIsActive" value="1" checked> 启用
                </label>
            </div>
            <div class="form-actions" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;">
                <button type="submit" class="btn" onclick="return confirmSave('system')">💾 保存</button>
                <button type="button" class="btn ghost" onclick="closeSystemModal()">取消</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================
弹窗：用户自定义模型表单
============================================================ -->
<div id="userModelModal" style="display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center;padding:16px;">
    <div style="background:#fff;border-radius:12px;padding:28px 32px;max-width:520px;width:100%;max-height:90vh;overflow-y:auto;position:relative;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="margin:0;" id="userModalTitle">👤 添加自定义模型</h3>
            <button type="button" onclick="closeUserModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#9ca3af;padding:4px 8px;">&times;</button>
        </div>
        <form method="POST" id="userModelForm">
            <input type="hidden" name="action" value="save_user">
            <input type="hidden" name="model_id" id="userEditId" value="0">
            
            <div class="form-group">
                <label>模型名称 *</label>
                <input type="text" name="name" id="userEditName" required placeholder="如：我的自定义模型">
            </div>
            <div class="form-group">
                <label>API 地址 *</label>
                <input type="url" name="api_url" id="userEditApiUrl" required placeholder="https://api.example.com/v1/chat/completions">
            </div>
            <div class="form-group">
                <label>模型名称 *</label>
                <input type="text" name="model" id="userEditModel" required placeholder="如：my-custom-model">
            </div>
            <div class="form-group">
                <label>API Key *</label>
                <div style="display:flex;align-items:center;gap:6px;position:relative;">
                    <input type="password" name="api_key" id="userEditApiKey" required placeholder="输入你的 API Key" style="flex:1;padding-right:40px;">
                    <button type="button" class="toggle-password-btn" onclick="togglePasswordVisibility('userEditApiKey', this)" style="position:absolute;right:8px;background:none;border:none;cursor:pointer;font-size:16px;color:#6b7280;padding:4px 6px;">👁️</button>
                </div>
                <div style="font-size:11px;color:#6b7280;margin-top:2px;">请妥善保管，仅自己可用。编辑时留空则保持原值。</div>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_default" id="userEditIsDefault" value="1"> 设为默认模型
                </label>
            </div>
            <div class="form-actions" style="margin-top:16px;padding-top:16px;border-top:1px solid #e5e7eb;">
                <button type="submit" class="btn" onclick="return confirmSave('user')">💾 保存</button>
                <button type="button" class="btn ghost" onclick="closeUserModal()">取消</button>
            </div>
        </form>
    </div>
</div>

<script>
// ============================================================
// 密码可见性切换函数
// ============================================================
function togglePasswordVisibility(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    
    if (input.type === 'password') {
        // 切换到明文
        input.type = 'text';
        btn.textContent = '🙈';
        btn.title = '隐藏密码';
    } else {
        // 切换到密码模式
        input.type = 'password';
        btn.textContent = '👁️';
        btn.title = '显示密码';
    }
}

// ============================================================
// 系统模型弹窗（仅管理员）
// ============================================================
function showSystemModelForm() {
    document.getElementById('systemModalTitle').textContent = '📦 添加系统模型';
    document.getElementById('systemEditId').value = '0';
    document.getElementById('systemEditName').value = '';
    document.getElementById('systemEditApiUrl').value = '';
    document.getElementById('systemEditModel').value = '';
    document.getElementById('systemEditApiKey').value = '';
    document.getElementById('systemEditApiKey').type = 'password';
    document.getElementById('systemEditSortOrder').value = '0';
    document.getElementById('systemEditIsDefault').checked = false;
    document.getElementById('systemEditIsActive').checked = true;
    // 重置密码可见性按钮
    var btn = document.querySelector('#systemModelModal .toggle-password-btn');
    if (btn) {
        btn.textContent = '👁️';
        btn.title = '显示密码';
    }
    document.getElementById('systemModelModal').style.display = 'flex';
}

// pages/ai_models.php - 修改编辑函数

function editSystemModel(id) {
    fetch('api/ai_models.php?action=get_system&id=' + id)
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                document.getElementById('systemModalTitle').textContent = '✏️ 编辑系统模型';
                document.getElementById('systemEditId').value = data.model.id;
                document.getElementById('systemEditName').value = data.model.name;
                document.getElementById('systemEditApiUrl').value = data.model.api_url;
                document.getElementById('systemEditModel').value = data.model.model;
                
                // 【修复】直接显示真实的 API Key
                var apiKey = data.model.api_key || '';
                var apiKeyInput = document.getElementById('systemEditApiKey');
                apiKeyInput.value = apiKey;
                apiKeyInput.type = 'password'; // 默认显示为密码模式
                apiKeyInput.dataset.hasKey = apiKey ? 'true' : 'false';
                apiKeyInput.placeholder = apiKey ? '留空则保持原有值' : '输入 API Key';
                
                document.getElementById('systemEditSortOrder').value = data.model.sort_order || 0;
                document.getElementById('systemEditIsDefault').checked = data.model.is_default == 1;
                document.getElementById('systemEditIsActive').checked = data.model.is_active == 1;
                
                // 重置密码可见性按钮
                var btn = document.querySelector('#systemModelModal .toggle-password-btn');
                if (btn) {
                    btn.textContent = '👁️';
                    btn.title = '显示密码';
                }
                document.getElementById('systemModelModal').style.display = 'flex';
            } else {
                alert('❌ ' + (data.error || '获取模型信息失败'));
            }
        })
        .catch(function() {
            alert('❌ 网络错误');
        });
}

function editUserModel(id) {
    fetch('api/ai_models.php?action=get_user&id=' + id)
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                document.getElementById('userModalTitle').textContent = '✏️ 编辑自定义模型';
                document.getElementById('userEditId').value = data.model.id;
                document.getElementById('userEditName').value = data.model.name;
                document.getElementById('userEditApiUrl').value = data.model.api_url;
                document.getElementById('userEditModel').value = data.model.model;
                
                // 【修复】直接显示真实的 API Key
                var apiKey = data.model.api_key || '';
                var apiKeyInput = document.getElementById('userEditApiKey');
                apiKeyInput.value = apiKey;
                apiKeyInput.type = 'password'; // 默认显示为密码模式
                apiKeyInput.dataset.hasKey = apiKey ? 'true' : 'false';
                apiKeyInput.required = apiKey ? false : true;
                apiKeyInput.placeholder = apiKey ? '留空则保持原有值' : '输入你的 API Key';
                
                document.getElementById('userEditIsDefault').checked = data.model.is_default == 1;
                
                // 重置密码可见性按钮
                var btn = document.querySelector('#userModelModal .toggle-password-btn');
                if (btn) {
                    btn.textContent = '👁️';
                    btn.title = '显示密码';
                }
                document.getElementById('userModelModal').style.display = 'flex';
            } else {
                alert('❌ ' + (data.error || '获取模型信息失败'));
            }
        })
        .catch(function() {
            alert('❌ 网络错误');
        });
}

function closeSystemModal() {
    document.getElementById('systemModelModal').style.display = 'none';
}

// ============================================================
// 用户自定义模型弹窗
// ============================================================
function showUserModelForm() {
    document.getElementById('userModalTitle').textContent = '👤 添加自定义模型';
    document.getElementById('userEditId').value = '0';
    document.getElementById('userEditName').value = '';
    document.getElementById('userEditApiUrl').value = '';
    document.getElementById('userEditModel').value = '';
    document.getElementById('userEditApiKey').value = '';
    document.getElementById('userEditApiKey').type = 'password';
    document.getElementById('userEditApiKey').required = true;
    document.getElementById('userEditIsDefault').checked = false;
    // 重置密码可见性按钮
    var btn = document.querySelector('#userModelModal .toggle-password-btn');
    if (btn) {
        btn.textContent = '👁️';
        btn.title = '显示密码';
    }
    document.getElementById('userModelModal').style.display = 'flex';
}

function editUserModel(id) {
    fetch('api/ai_models.php?action=get_user&id=' + id)
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                document.getElementById('userModalTitle').textContent = '✏️ 编辑自定义模型';
                document.getElementById('userEditId').value = data.model.id;
                document.getElementById('userEditName').value = data.model.name;
                document.getElementById('userEditApiUrl').value = data.model.api_url;
                document.getElementById('userEditModel').value = data.model.model;
                // API Key 不显示明文，保持密码框
                document.getElementById('userEditApiKey').value = '';
                document.getElementById('userEditApiKey').type = 'password';
                document.getElementById('userEditApiKey').required = false;
                document.getElementById('userEditApiKey').placeholder = '留空则保持原有值';
                document.getElementById('userEditIsDefault').checked = data.model.is_default == 1;
                // 重置密码可见性按钮
                var btn = document.querySelector('#userModelModal .toggle-password-btn');
                if (btn) {
                    btn.textContent = '👁️';
                    btn.title = '显示密码';
                }
                document.getElementById('userModelModal').style.display = 'flex';
            } else {
                alert('❌ ' + (data.error || '获取模型信息失败'));
            }
        })
        .catch(function() {
            alert('❌ 网络错误');
        });
}

function closeUserModal() {
    document.getElementById('userModelModal').style.display = 'none';
}

// ============================================================
// 保存确认（防止意外提交）
// ============================================================
// pages/ai_models.php - 在 confirmSave 函数中处理

function confirmSave(type) {
    var formId = type === 'system' ? 'systemModelForm' : 'userModelForm';
    var form = document.getElementById(formId);
    var apiKeyInput = type === 'system' ? document.getElementById('systemEditApiKey') : document.getElementById('userEditApiKey');
    
    // 检查必填字段
    var nameField = type === 'system' ? document.getElementById('systemEditName') : document.getElementById('userEditName');
    var apiUrlField = type === 'system' ? document.getElementById('systemEditApiUrl') : document.getElementById('userEditApiUrl');
    var modelField = type === 'system' ? document.getElementById('systemEditModel') : document.getElementById('userEditModel');
    var editId = type === 'system' ? document.getElementById('systemEditId') : document.getElementById('userEditId');
    
    if (!nameField.value.trim()) {
        alert('❌ 请输入模型名称');
        nameField.focus();
        return false;
    }
    if (!apiUrlField.value.trim()) {
        alert('❌ 请输入 API 地址');
        apiUrlField.focus();
        return false;
    }
    if (!modelField.value.trim()) {
        alert('❌ 请输入模型名称');
        modelField.focus();
        return false;
    }
    
    if (editId && editId.value === '0' && apiKeyInput && !apiKeyInput.value.trim()) {
        alert('❌ 请输入 API Key');
        apiKeyInput.focus();
        return false;
    }
    
    return true;
}

// ============================================================
// ESC 键关闭弹窗
// ============================================================
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeSystemModal();
        closeUserModal();
    }
});
</script>

<!-- 暗色模式适配 -->
<style>
body.dark-mode #systemModelModal > div,
body.dark-mode #userModelModal > div {
    background: #1e293b;
    color: #e2e8f0;
}
body.dark-mode #systemModelModal .form-group label,
body.dark-mode #userModelModal .form-group label {
    color: #c8c0d8;
}
body.dark-mode #systemModelModal .form-group input,
body.dark-mode #userModelModal .form-group input {
    background: #0f172a;
    border-color: #334155;
    color: #e2e8f0;
}
body.dark-mode #systemModelModal .form-group input:focus,
body.dark-mode #userModelModal .form-group input:focus {
    border-color: #2f6fed;
}
body.dark-mode #systemModelModal .toggle-password-btn,
body.dark-mode #userModelModal .toggle-password-btn {
    color: #94a3b8 !important;
}
body.dark-mode #systemModelModal .toggle-password-btn:hover,
body.dark-mode #userModelModal .toggle-password-btn:hover {
    color: #e2e8f0 !important;
}
</style>