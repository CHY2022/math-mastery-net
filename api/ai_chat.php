<?php
// api/ai_chat.php - AI聊天API（V3）
// 支持系统模型和用户自定义模型 + 模型参数转发

require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// 获取当前用户
$user = getCurrentUser();
if (!$user) {
    echo json_encode(['success' => false, 'error' => '请先登录']);
    exit;
}

$pdo = getDB();
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => '无效的请求数据']);
    exit;
}

$action = $input['action'] ?? '';

if ($action === 'chat') {
    $modelId = (int)($input['model_id'] ?? 0);
    $modelType = $input['model_type'] ?? 'system';
    $messages = $input['messages'] ?? [];
    $modelParams = $input['model_params'] ?? [];
    
    if (empty($messages)) {
        echo json_encode(['success' => false, 'error' => '消息不能为空']);
        exit;
    }
    
    // 获取模型配置
    if ($modelType === 'system') {
        $stmt = $pdo->prepare("SELECT * FROM ai_system_models WHERE id = ? AND is_active = 1");
        $stmt->execute([$modelId]);
        $model = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM ai_user_models WHERE id = ? AND user_id = ? AND is_active = 1");
        $stmt->execute([$modelId, $user['id']]);
        $model = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!$model) {
        echo json_encode(['success' => false, 'error' => '模型不存在或已禁用']);
        exit;
    }
    
    // 构建API请求参数
    $apiParams = [
        'model' => $model['model'],
        'messages' => $messages
    ];
    
    // ============================================================
    // 合并模型参数到API请求中
    // ============================================================
    if (!empty($modelParams)) {
        $modelName = strtolower($model['model']);
        
        // ---- Agnes Video 2.5 Flash 处理 ----
        if (strpos($modelName, 'agnes-video-2.5-flash') !== false) {
            // 确保 mode 参数存在
            if (isset($modelParams['mode'])) {
                $apiParams['mode'] = $modelParams['mode'];
            }
            // 复制其他参数
            foreach (['seconds', 'size', 'aspect_ratio', 'seed', 'n'] as $key) {
                if (isset($modelParams[$key])) {
                    $apiParams[$key] = $modelParams[$key];
                }
            }
            // 处理 reference 模式的媒体数组
            if (isset($modelParams['mode']) && $modelParams['mode'] === 'reference') {
                if (isset($modelParams['images'])) {
                    $images = $modelParams['images'];
                    if (is_string($images)) {
                        $images = [$images];
                    }
                    if (is_array($images) && count($images) > 0) {
                        $apiParams['images'] = $images;
                    }
                }
                if (isset($modelParams['audios'])) {
                    $audios = $modelParams['audios'];
                    if (is_string($audios)) {
                        $audios = [$audios];
                    }
                    if (is_array($audios) && count($audios) > 0) {
                        $apiParams['audios'] = $audios;
                    }
                }
            }
            // 处理 keyframe 模式
            if (isset($modelParams['mode']) && $modelParams['mode'] === 'keyframe') {
                if (isset($modelParams['first_frame'])) {
                    $apiParams['first_frame'] = $modelParams['first_frame'];
                }
                if (isset($modelParams['last_frame'])) {
                    $apiParams['last_frame'] = $modelParams['last_frame'];
                }
            }
        }
        
        // ---- Agnes Video V2.0 处理 ----
        if (strpos($modelName, 'agnes-video-v2.0') !== false || strpos($modelName, 'agnes-video-2.0') !== false) {
            foreach (['mode', 'height', 'width', 'num_frames', 'frame_rate', 'seconds'] as $key) {
                if (isset($modelParams[$key])) {
                    $apiParams[$key] = $modelParams[$key];
                }
            }
            if (isset($modelParams['image'])) {
                $apiParams['image'] = $modelParams['image'];
            }
        }
        
        // ---- Agnes Image 2.5 Flash 处理 ----
        if (strpos($modelName, 'agnes-image-2.5-flash') !== false) {
            // 处理 mode（文生图/图生图/多图合成）
            if (isset($modelParams['mode'])) {
                $mode = $modelParams['mode'];
                // 如果是图生图或多图合成，处理 image 参数
                if (($mode === 'image' || $mode === 'multi') && isset($modelParams['image'])) {
                    $images = $modelParams['image'];
                    if (is_string($images)) {
                        $images = [$images];
                    }
                    if (is_array($images) && count($images) > 0) {
                        if (!isset($apiParams['extra_body'])) {
                            $apiParams['extra_body'] = [];
                        }
                        $apiParams['extra_body']['image'] = $images;
                    }
                }
            }
            
            // 处理 size 和 ratio
            foreach (['size', 'ratio'] as $key) {
                if (isset($modelParams[$key])) {
                    $apiParams[$key] = $modelParams[$key];
                }
            }
            
            // 处理 extra_body
            if (isset($modelParams['extra_body']) && is_array($modelParams['extra_body'])) {
                foreach ($modelParams['extra_body'] as $key => $value) {
                    $apiParams[$key] = $value;
                }
            }
            
            // 确保 response_format 在 extra_body 中
            if (isset($apiParams['response_format'])) {
                if (!isset($apiParams['extra_body'])) {
                    $apiParams['extra_body'] = [];
                }
                $apiParams['extra_body']['response_format'] = $apiParams['response_format'];
                unset($apiParams['response_format']);
            }
        }
    }
    
    // 发送请求到AI API
    $ch = curl_init($model['api_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $model['api_key']
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($apiParams));
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    
    // 如果是视频生成，需要更长的超时时间
    $isVideoModel = strpos(strtolower($model['model']), 'video') !== false;
    if ($isVideoModel) {
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log('AI API CURL错误: ' . $curlError);
        echo json_encode(['success' => false, 'error' => '网络请求失败: ' . $curlError]);
        exit;
    }
    
    if ($httpCode >= 400) {
        error_log('AI API HTTP错误: ' . $httpCode . ' - ' . $response);
        echo json_encode(['success' => false, 'error' => 'API请求失败 (HTTP ' . $httpCode . ')']);
        exit;
    }
    
    $data = json_decode($response, true);
    
    if (!$data) {
        error_log('AI API 响应解析失败: ' . $response);
        echo json_encode(['success' => false, 'error' => 'API响应格式错误']);
        exit;
    }
    
    // 提取响应内容（兼容不同API格式）
    $reply = '';
    if (isset($data['choices'][0]['message']['content'])) {
        $reply = $data['choices'][0]['message']['content'];
    } elseif (isset($data['data'][0]['url'])) {
        // 图像/视频生成API返回URL
        $reply = "✅ 生成成功！\n\n";
        if (isset($data['data'][0]['url'])) {
            $reply .= "📎 文件链接: " . $data['data'][0]['url'] . "\n";
        }
        if (isset($data['data'][0]['b64_json'])) {
            $reply .= "📎 Base64 数据已生成\n";
        }
        $reply .= "\n💡 请复制链接到浏览器查看";
    } elseif (isset($data['data'][0]['b64_json'])) {
        $reply = "✅ 生成成功！\n\n📎 Base64 图像数据已生成\n\n💡 提示: 可通过 data:image/png;base64, 前缀在浏览器中查看";
    } elseif (isset($data['error'])) {
        $reply = "❌ API错误: " . ($data['error']['message'] ?? $data['error']);
    } else {
        $reply = "⚠️ 收到API响应，但无法解析内容，请检查模型配置。";
    }
    
    // 记录对话
    if (!empty($reply)) {
        $lastUserMsg = end($messages);
        if ($lastUserMsg && $lastUserMsg['role'] === 'user') {
            logLearning($user['id'], $model['model'], 'chat', 0, 0);
        }
    }
    
    echo json_encode(['success' => true, 'response' => $reply]);
    exit;
}

echo json_encode(['success' => false, 'error' => '未知操作']);