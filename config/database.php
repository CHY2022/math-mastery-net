<?php
// config/database.php - 数据库配置与初始化
// 融会贯通 · 互联版

// ============================================================
// 数据库配置
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'edu_2li_xyz');
define('DB_USER', 'edu_2li_xyz');
define('DB_PASS', 'FdTbdkSwsS4j5YX8');

// ============================================================
// 站点配置
// ============================================================
define('SITE_NAME', '「融会贯通」互联版');
define('SITE_URL', 'http://localhost/math-mastery/');
define('ADMIN_EMAIL', 'admin@example.com');
define('ICP_NUMBER', '京ICP备2023000000号');

// ============================================================
// 会话配置
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// 数据库连接函数
// ============================================================
function getDB() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch(PDOException $e) {
        die('数据库连接失败: ' . $e->getMessage());
    }
}

// ============================================================
// 初始化数据库表（完整版）
// ============================================================
function initDatabase() {
    $pdo = getDB();
    
    // ============================================================
    // 1. 用户表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        role ENUM('admin','parent','student','school','training') NOT NULL DEFAULT 'student',
        name VARCHAR(50),
        gender ENUM('男','女','保密') DEFAULT '保密',
        status ENUM('active','inactive','pending') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        settings JSON,
        -- 登录统计
        last_login_at TIMESTAMP NULL COMMENT '最后登录时间',
        last_login_ip VARCHAR(45) COMMENT '最后登录IP',
        login_count INT DEFAULT 0 COMMENT '累计登录次数',
        -- 家长字段
        child_school VARCHAR(100),
        child_training VARCHAR(100),
        child_grade VARCHAR(20),
        phone VARCHAR(20),
        -- 学生字段
        school VARCHAR(100),
        training VARCHAR(100),
        grade VARCHAR(20),
        parent_phone VARCHAR(20),
        -- 学校/培训机构字段
        org_name VARCHAR(100),
        org_levels JSON,
        admin_phone VARCHAR(20),
        -- 绑定关系
        children TEXT,
        school_id INT,
        training_id INT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);

    // ============================================================
    // 2. 学习记录表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS learning_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        technique_id VARCHAR(50) NOT NULL,
        action ENUM('learn','practice','gate','mastered') NOT NULL,
        score INT DEFAULT 0,
        duration INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_technique_id (technique_id),
        INDEX idx_user_technique (user_id, technique_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);

    // ============================================================
    // 3. 薄弱点表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS weak_points (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        technique_id VARCHAR(50) NOT NULL,
        question_idx VARCHAR(20),
        fail_count INT DEFAULT 0,
        cleared BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_technique_id (technique_id),
        INDEX idx_user_cleared (user_id, cleared)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);

    // ============================================================
    // 4. 网站设置表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS site_settings (
        key_name VARCHAR(50) PRIMARY KEY,
        value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);

    // ============================================================
    // 5. 邮件日志表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS email_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        to_email VARCHAR(100) NOT NULL,
        subject VARCHAR(200),
        content TEXT,
        type ENUM('verify','reset','notice','test') DEFAULT 'notice',
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('sent','failed') DEFAULT 'sent',
        INDEX idx_to_email (to_email),
        INDEX idx_sent_at (sent_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);

    // ============================================================
    // 6. 验证码表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS verification_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) NOT NULL,
        code VARCHAR(10) NOT NULL,
        type ENUM('register','reset','login') DEFAULT 'register',
        used BOOLEAN DEFAULT FALSE,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_email_code (email, code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);

    // ============================================================
    // 7. AI 系统模型表（管理员配置，所有用户共享）
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS ai_system_models (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL COMMENT '模型显示名称',
        api_url VARCHAR(255) NOT NULL COMMENT 'API地址',
        model VARCHAR(100) NOT NULL COMMENT '模型名称',
        api_key VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'API密钥',
        is_default TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否默认 1=是 0=否',
        is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否启用 1=启用 0=禁用',
        sort_order INT NOT NULL DEFAULT 0 COMMENT '排序顺序',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_is_default (is_default),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统AI模型配置表（管理员配置，所有用户共享）';
    ";
    $pdo->exec($sql);

    // ============================================================
    // 8. AI 用户自定义模型表（用户自己添加，算力不共享）
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS ai_user_models (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL COMMENT '用户ID',
        name VARCHAR(100) NOT NULL COMMENT '模型显示名称',
        api_url VARCHAR(255) NOT NULL COMMENT 'API地址',
        model VARCHAR(100) NOT NULL COMMENT '模型名称',
        api_key VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'API密钥',
        is_default TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否默认 1=是 0=否',
        is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否启用 1=启用 0=禁用',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_is_default (is_default)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户自定义AI模型配置表（仅自己可用）';
    ";
    $pdo->exec($sql);

    // ============================================================
    // 9. 站内信表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT DEFAULT 0,
        sender_type ENUM('admin','system','user') DEFAULT 'system',
        receiver_id INT NOT NULL,
        receiver_role VARCHAR(20),
        subject VARCHAR(200) NOT NULL,
        content TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'custom',
        is_read TINYINT(1) DEFAULT 0,
        read_at TIMESTAMP NULL,
        is_deleted TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_receiver (receiver_id, is_read, is_deleted),
        INDEX idx_sender (sender_id),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='站内信表';
    ";
    $pdo->exec($sql);

    // ============================================================
    // 10. 文档资源表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL COMMENT '文档标题',
        description TEXT COMMENT '文档描述',
        file_type ENUM('课件','试题','教辅','笔记','教案','试卷','其他') NOT NULL DEFAULT '其他' COMMENT '文件类型',
        format ENUM('ppt','pptx','pdf','doc','docx','xls','xlsx','epub','txt','other') NOT NULL DEFAULT 'pdf' COMMENT '文件格式',
        category VARCHAR(50) COMMENT '学科分类(数学/语文/英语等)',
        grade VARCHAR(20) COMMENT '适用年级',
        pan_url VARCHAR(500) NOT NULL COMMENT '网盘链接',
        extract_code VARCHAR(20) COMMENT '提取码',
        file_size VARCHAR(20) COMMENT '文件大小',
        cover_image VARCHAR(255) COMMENT '封面图',
        download_count INT DEFAULT 0 COMMENT '下载次数',
        view_count INT DEFAULT 0 COMMENT '浏览次数',
        status ENUM('pending','approved','rejected','hidden') DEFAULT 'pending' COMMENT '状态',
        is_featured TINYINT(1) DEFAULT 0 COMMENT '是否推荐',
        sort_order INT DEFAULT 0 COMMENT '排序',
        submitted_by INT COMMENT '提交用户ID',
        submitted_name VARCHAR(100) COMMENT '提交者姓名(匿名)',
        submitted_email VARCHAR(100) COMMENT '提交者邮箱',
        reviewer_id INT COMMENT '审核管理员ID',
        review_comment TEXT COMMENT '审核备注',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_file_type (file_type),
        INDEX idx_format (format),
        INDEX idx_category (category),
        INDEX idx_grade (grade),
        INDEX idx_featured (is_featured),
        INDEX idx_user (submitted_by),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='文档资源表';
    ";
    $pdo->exec($sql);

    // ============================================================
    // 11. 文档举报表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS document_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        document_id INT NOT NULL COMMENT '文档ID',
        user_id INT COMMENT '举报用户ID',
        reporter_name VARCHAR(100) COMMENT '举报人姓名(匿名)',
        reporter_email VARCHAR(100) COMMENT '举报人邮箱',
        reason ENUM('侵权','低质量','内容错误','链接失效','色情','暴力','其他') NOT NULL COMMENT '举报原因',
        description TEXT COMMENT '详细描述',
        status ENUM('pending','resolved','dismissed') DEFAULT 'pending' COMMENT '处理状态',
        admin_comment TEXT COMMENT '管理员处理备注',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        resolved_at TIMESTAMP NULL,
        INDEX idx_document (document_id),
        INDEX idx_status (status),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='文档举报表';
    ";
    $pdo->exec($sql);

    // ============================================================
    // 12. 文档收藏表
    // ============================================================
    $sql = "
    CREATE TABLE IF NOT EXISTS document_favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        document_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_favorite (user_id, document_id),
        INDEX idx_user (user_id),
        INDEX idx_document (document_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='文档收藏表';
    ";
    $pdo->exec($sql);

    // ============================================================
    // 13. 创建默认管理员账号
    // ============================================================
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'");
    if ($stmt->fetchColumn() == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, password, email, role, name, status) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute(['admin', $password, 'admin@example.com', 'admin', '系统管理员', 'active']);
    }

    // ============================================================
    // 14. 初始化系统默认AI模型
    // ============================================================
    initSystemAIModels($pdo);

    // ============================================================
    // 15. 初始化默认站点设置
    // ============================================================
    initSiteSettings($pdo);
}

// ============================================================
// 初始化系统默认AI模型（管理员配置，所有用户共享）
// ============================================================
function initSystemAIModels($pdo) {
    // 检查表是否存在
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'ai_system_models'");
        if ($stmt->rowCount() == 0) {
            return;
        }
    } catch (PDOException $e) {
        return;
    }

    // 检查是否已有数据
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM ai_system_models");
        if ($stmt->fetchColumn() > 0) {
            return;
        }
    } catch (PDOException $e) {
        return;
    }

    // 默认模型
    $defaultModels = [
        [
            'name' => 'Agnes Video 2.5 Flash',
            'api_url' => 'https://api.agnes-ai.cn/v1/videos',
            'model' => 'agnes-video-2.5-flash',
            'is_default' => 0,
            'sort_order' => 1
        ],
        [
            'name' => 'Agnes Video V2.0',
            'api_url' => 'https://api.agnes-ai.cn/v1/videos',
            'model' => 'agnes-video-v2.0',
            'is_default' => 0,
            'sort_order' => 2
        ],
        [
            'name' => 'Agnes Image 2.5 Flash',
            'api_url' => 'https://api.agnes-ai.cn/v1/images/generations',
            'model' => 'agnes-image-2.5-flash',
            'is_default' => 0,
            'sort_order' => 3
        ],
        [
            'name' => 'Agnes 2.5 Flash',
            'api_url' => 'https://api.agnes-ai.cn/v1/chat/completions',
            'model' => 'agnes-2.5-flash',
            'is_default' => 1,
            'sort_order' => 4
        ],
    ];

    $insertSql = "INSERT INTO ai_system_models (name, api_url, model, api_key, is_default, is_active, sort_order) 
                   VALUES (?, ?, ?, '', ?, 1, ?)";
    $insertStmt = $pdo->prepare($insertSql);

    foreach ($defaultModels as $dm) {
        try {
            $insertStmt->execute([
                $dm['name'],
                $dm['api_url'],
                $dm['model'],
                $dm['is_default'],
                $dm['sort_order']
            ]);
        } catch (PDOException $e) {
            // 忽略插入错误
        }
    }
}

// ============================================================
// 初始化默认站点设置
// ============================================================
function initSiteSettings($pdo) {
    $defaultSettings = [
        'site_name' => SITE_NAME,
        'site_url' => SITE_URL,
        'admin_email' => ADMIN_EMAIL,
        'icp_number' => ICP_NUMBER,
        'logo' => '',
        'logo_large' => '',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => '587',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_from' => '',
        'smtp_secure' => 'tls'
    ];

    foreach ($defaultSettings as $key => $value) {
        try {
            $stmt = $pdo->prepare("INSERT IGNORE INTO site_settings (key_name, value) VALUES (?, ?)");
            $stmt->execute([$key, $value]);
        } catch (PDOException $e) {
            // 忽略插入错误
        }
    }
}

// ============================================================
// 执行数据库初始化
// ============================================================
// 当文件被直接访问或包含时执行
// 注意：如果是在升级脚本中调用，不要重复执行
if (!defined('SKIP_DB_INIT')) {
    initDatabase();
}
?>