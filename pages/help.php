<?php
// pages/help.php - 用户帮助中心（包含完整技巧列表，针对普通用户）
$adminEmail = getSetting('admin_email') ?: ADMIN_EMAIL;
$icpNumber = getSetting('icp_number') ?: ICP_NUMBER;
$siteName = getSetting('site_name') ?: SITE_NAME;
$currentUser = getCurrentUser();
$isLoggedIn = $currentUser !== null;
$userRole = $isLoggedIn ? $currentUser['role'] : '';
?>
<div>
    <style>
        .help-container { max-width: 960px; margin: 0 auto; }
        .help-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 18px 22px;
            margin-bottom: 14px;
            box-shadow: 0 1px 3px rgba(0,0,0,.06);
            transition: 0.2s;
        }
        .help-section:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
        }
        .help-section h3 {
            font-size: 16px;
            color: #1f2937;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .help-section h4 {
            font-size: 14px;
            color: #1f2937;
            margin: 8px 0 4px 0;
        }
        .help-section ul, .help-section ol {
            margin: 6px 0;
            padding-left: 20px;
        }
        .help-section li {
            margin-bottom: 5px;
            line-height: 1.7;
            font-size: 14px;
            color: #374151;
        }
        .help-section p {
            font-size: 14px;
            line-height: 1.7;
            color: #374151;
            margin: 4px 0;
        }
        .help-section a {
            color: #2f6fed;
            text-decoration: none;
        }
        .help-section a:hover {
            text-decoration: underline;
        }
        .help-section .tag {
            display: inline-block;
            font-size: 12px;
            padding: 1px 10px;
            border-radius: 12px;
            margin-right: 4px;
        }
        .help-section .tag.primary { background: #eef3ff; color: #2f6fed; }
        .help-section .tag.success { background: #e7f6ee; color: #16a34a; }
        .help-section .tag.warning { background: #fef3c7; color: #d97706; }
        .help-section .tag.purple { background: #ede9fe; color: #7c3aed; }
        .help-section .tag.red { background: #fdeaea; color: #dc2626; }
        
        .help-section .highlight-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 12px 16px;
            margin: 8px 0;
            border-left: 3px solid #2f6fed;
        }
        .help-section .highlight-box.orange { border-left-color: #d97706; }
        .help-section .highlight-box.green { border-left-color: #16a34a; }
        .help-section .highlight-box.purple { border-left-color: #7c3aed; }
        .help-section .highlight-box.red { border-left-color: #dc2626; }
        
        .help-section .step-list {
            counter-reset: step;
            list-style: none;
            padding: 0;
        }
        .help-section .step-list li {
            position: relative;
            padding: 6px 0 6px 36px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 14px;
        }
        .help-section .step-list li:last-child {
            border-bottom: none;
        }
        .help-section .step-list li::before {
            counter-increment: step;
            content: counter(step);
            position: absolute;
            left: 0;
            top: 6px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #eef3ff;
            color: #2f6fed;
            font-weight: 700;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .help-section .tech-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 6px;
            margin: 6px 0;
        }
        .help-section .tech-grid .tech-tag {
            display: inline-block;
            padding: 3px 12px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            font-size: 12px;
            color: #374151;
            text-align: center;
            transition: 0.2s;
        }
        .help-section .tech-grid .tech-tag:hover {
            border-color: #2f6fed;
            background: #eef3ff;
        }
        .help-section .tech-grid .tech-tag.primary { border-color: #2f6fed; background: #eef3ff; }
        .help-section .tech-grid .tech-tag.success { border-color: #16a34a; background: #e7f6ee; }
        .help-section .tech-grid .tech-tag.warning { border-color: #d97706; background: #fef3c7; }
        .help-section .tech-grid .tech-tag.purple { border-color: #7c3aed; background: #ede9fe; }
        .help-section .tech-grid .tech-tag.red { border-color: #dc2626; background: #fdeaea; }
        
        .help-section .eco-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin: 8px 0;
        }
        .help-section .eco-grid .eco-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            transition: 0.2s;
            text-decoration: none;
            color: #1f2937;
        }
        .help-section .eco-grid .eco-item:hover {
            border-color: #2f6fed;
            background: #eef3ff;
            transform: translateY(-2px);
        }
        .help-section .eco-grid .eco-item .icon { font-size: 24px; }
        .help-section .eco-grid .eco-item .info { flex: 1; }
        .help-section .eco-grid .eco-item .info .name { font-weight: 600; font-size: 13px; }
        .help-section .eco-grid .eco-item .info .desc { font-size: 11px; color: #6b7280; }
        
        .help-section .role-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .help-section .role-grid .role-item {
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .help-section .role-grid .role-item .role-name { font-weight: 700; }
        .help-section .role-grid .role-item .role-desc { font-size: 13px; color: #6b7280; }
        
        body.dark-mode .help-section {
            background: #1e293b;
            border-color: #334155;
        }
        body.dark-mode .help-section h3,
        body.dark-mode .help-section h4 {
            color: #e2e8f0;
        }
        body.dark-mode .help-section p,
        body.dark-mode .help-section li {
            color: #c8c0d8;
        }
        body.dark-mode .help-section a {
            color: #60a5fa;
        }
        body.dark-mode .help-section .highlight-box {
            background: #1a2332;
        }
        body.dark-mode .help-section .step-list li {
            border-color: #334155;
        }
        body.dark-mode .help-section .step-list li::before {
            background: #1a2332;
            color: #60a5fa;
        }
        body.dark-mode .help-section .tech-grid .tech-tag {
            background: #1a2332;
            border-color: #334155;
            color: #c8c0d8;
        }
        body.dark-mode .help-section .tech-grid .tech-tag:hover {
            border-color: #2f6fed;
            background: #1a2332;
        }
        body.dark-mode .help-section .eco-grid .eco-item {
            background: #1a2332;
            border-color: #334155;
            color: #e2e8f0;
        }
        body.dark-mode .help-section .eco-grid .eco-item:hover {
            border-color: #2f6fed;
            background: #1a2332;
        }
        body.dark-mode .help-section .eco-grid .eco-item .info .desc {
            color: #94a3b8;
        }
        body.dark-mode .help-section .role-grid .role-item {
            background: #1a2332;
            border-color: #334155;
        }
        body.dark-mode .help-section .role-grid .role-item .role-desc {
            color: #94a3b8;
        }
        body.dark-mode .help-section .tag.primary { background: #1a2332; color: #60a5fa; }
        body.dark-mode .help-section .tag.success { background: #1a2332; color: #4ade80; }
        body.dark-mode .help-section .tag.warning { background: #1a2332; color: #fbbf24; }
        body.dark-mode .help-section .tag.purple { background: #1a2332; color: #a78bfa; }
        body.dark-mode .help-section .tag.red { background: #1a2332; color: #f87171; }

        @media (max-width: 640px) {
            .help-section {
                padding: 14px 16px;
            }
            .help-section h3 {
                font-size: 15px;
            }
            .help-section li, .help-section p {
                font-size: 13px;
            }
            .help-section .role-grid {
                grid-template-columns: 1fr;
            }
            .help-section .eco-grid {
                grid-template-columns: 1fr;
            }
            .help-section .tech-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }
        }
    </style>

    <div class="help-container">
        <h2 class="section">📖 帮助中心</h2>

        <!-- ============================================================
        项目简介
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #2f6fed;">
            <h3>📖 关于「<?= h($siteName) ?>」</h3>
            <p>「<?= h($siteName) ?>」是一个<b>基于 <a href="https://github.com/kenowong/math-mastery" target="_blank">math-mastery</a> 开源项目</b>二次开发的中小学数学方法学习与练习平台。覆盖小学到高中核心解题技巧，<b>每轮练习随机出题、永不重样</b>，让每个学生都能充分掌握学习技巧。</p>
            <div class="highlight-box">
                <strong>📌 核心特点：</strong>
                <span class="tag primary">🔄 参数化随机出题</span>
                <span class="tag success">📚 学习路径追踪</span>
                <span class="tag warning">📌 薄弱点自动记录</span>
                <span class="tag purple">🤖 AI智慧学习</span>
                <span class="tag red">🎬 教学视频</span>
            </div>
        </div>

        <!-- ============================================================
        快速开始（根据角色显示不同内容）
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #16a34a;">
            <h3>🚀 快速开始</h3>
            
            <?php if (!$isLoggedIn): ?>
            <!-- 未登录用户 -->
            <div class="highlight-box orange">
                <strong>📌 新用户？</strong> 点击 <a href="?route=register">立即注册</a> 创建账号，或使用测试账号体验。
            </div>
            <ol class="step-list">
                <li><strong>注册账号</strong> - 填写信息并验证邮箱</li>
                <li><strong>登录系统</strong> - 使用用户名或邮箱登录</li>
                <li><strong>选择角色</strong> - 学生/家长/学校/培训机构</li>
                <li><strong>开始学习</strong> - 进入学习路径开启数学之旅</li>
            </ol>
            <?php elseif ($userRole === 'student'): ?>
            <!-- 学生用户 -->
            <ol class="step-list">
                <li><strong>📚 学习路径</strong> - 按小学→中学→高中顺序学习技巧</li>
                <li><strong>📝 自由练习</strong> - 随机出题，做错自动记入薄弱点</li>
                <li><strong>🏆 通关测试</strong> - 需 ≥80% 正确率且薄弱点清零</li>
                <li><strong>🔍 薄弱点复习</strong> - 集中攻克做错的题目</li>
                <li><strong>📈 我的进度</strong> - 查看学习统计和掌握情况</li>
            </ol>
            <?php elseif ($userRole === 'parent'): ?>
            <!-- 家长用户 -->
            <ol class="step-list">
                <li><strong>👶 绑定孩子</strong> - 输入孩子的用户名进行绑定</li>
                <li><strong>📚 孩子学习路径</strong> - 查看孩子的学习进度</li>
                <li><strong>🔍 孩子薄弱点</strong> - 了解孩子需要加强的地方</li>
                <li><strong>📈 孩子进度</strong> - 查看孩子的学习统计</li>
                <li><strong>🔗 解除绑定</strong> - 可随时解除与孩子的绑定</li>
            </ol>
            <?php elseif ($userRole === 'school' || $userRole === 'training'): ?>
            <!-- 学校/培训机构用户 -->
            <ol class="step-list">
                <li><strong>📚 学生列表</strong> - 查看下属所有学生</li>
                <li><strong>📊 学习概况</strong> - 按年级查看学生整体情况</li>
                <li><strong>🔍 薄弱点追踪</strong> - 了解学生的薄弱环节</li>
                <li><strong>📈 进度监控</strong> - 查看各学生的学习进度</li>
            </ol>
            <?php endif; ?>
        </div>

        <!-- ============================================================
        核心方法 - 小学
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #2f6fed;">
            <h3>🧩 小学核心方法（10个）</h3>
            <p>覆盖小学1-6年级的核心解题技巧，包括奥数启蒙内容。</p>
            <div class="tech-grid">
                <span class="tech-tag primary">鸡兔同笼</span>
                <span class="tech-tag primary">植树问题</span>
                <span class="tech-tag primary">和差倍</span>
                <span class="tech-tag primary">盈亏</span>
                <span class="tech-tag primary">平均数</span>
                <span class="tech-tag primary">周期</span>
                <span class="tech-tag primary">归一</span>
                <span class="tech-tag primary">工程</span>
                <span class="tech-tag primary">相遇</span>
                <span class="tech-tag primary">追及</span>
            </div>
            <div style="margin-top:6px;font-size:13px;color:#6b7280;">
                每个方法配有 <span class="tag primary">名师口诀</span> + <span class="tag success">解题步骤</span> + <span class="tag warning">分层题库</span>
            </div>
        </div>

        <!-- ============================================================
        核心方法 - 初中
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #d97706;">
            <h3>📐 初中核心方法（15个）</h3>
            <p>覆盖初中代数、几何、函数等核心知识点。</p>
            <div class="tech-grid">
                <span class="tech-tag warning">有理数</span>
                <span class="tech-tag warning">整式</span>
                <span class="tech-tag warning">一元一次方程</span>
                <span class="tech-tag warning">不等式</span>
                <span class="tech-tag warning">方程组</span>
                <span class="tech-tag warning">线段角</span>
                <span class="tech-tag warning">三角形</span>
                <span class="tech-tag warning">全等</span>
                <span class="tech-tag warning">相似</span>
                <span class="tech-tag warning">勾股定理</span>
                <span class="tech-tag warning">四边形</span>
                <span class="tech-tag warning">圆</span>
                <span class="tech-tag warning">一次函数</span>
                <span class="tech-tag warning">反比例</span>
                <span class="tech-tag warning">二次函数</span>
            </div>
            <div style="margin-top:6px;font-size:13px;color:#6b7280;">
                💡 初中各年级内技巧按顺序解锁，掌握前置技巧才能继续。
            </div>
        </div>

        <!-- ============================================================
        核心方法 - 高中
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #7c3aed;">
            <h3>📊 高中核心方法（24个）</h3>
            <p>覆盖高中数学核心专题与拓展内容。</p>
            <div class="tech-grid">
                <span class="tech-tag purple">集合</span>
                <span class="tech-tag purple">函数概念</span>
                <span class="tech-tag purple">指数对数</span>
                <span class="tech-tag purple">三角函数</span>
                <span class="tech-tag purple">三角恒等变换</span>
                <span class="tech-tag purple">数列</span>
                <span class="tech-tag purple">数列求和</span>
                <span class="tech-tag purple">向量</span>
                <span class="tech-tag purple">立体几何</span>
                <span class="tech-tag purple">空间向量建系</span>
                <span class="tech-tag purple">空间角与距离</span>
                <span class="tech-tag purple">导数与单调性</span>
                <span class="tech-tag purple">导数与极值</span>
                <span class="tech-tag purple">导数与不等式</span>
                <span class="tech-tag purple">函数零点</span>
                <span class="tech-tag purple">圆锥曲线初步</span>
                <span class="tech-tag purple">联立与韦达定理</span>
                <span class="tech-tag purple">弦长与定点</span>
                <span class="tech-tag purple">圆锥曲线性质</span>
                <span class="tech-tag purple">参数方程</span>
                <span class="tech-tag purple">复数</span>
                <span class="tech-tag purple">分布列与期望</span>
                <span class="tech-tag purple">二项与正态分布</span>
                <span class="tech-tag purple">统计案例</span>
            </div>
            <div style="margin-top:6px;font-size:13px;color:#6b7280;">
                💡 高中所有技巧均可直接进入，按需选择学习。
            </div>
        </div>

        <!-- ============================================================
        拓展专题
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #dc2626;">
            <h3>🚀 拓展专题</h3>
            <p>面向高中及大学先修的拓展内容，帮助深入理解数学思想。</p>
            <div class="tech-grid">
                <span class="tech-tag red">欧拉公式</span>
                <span class="tech-tag red">泰勒级数</span>
                <span class="tech-tag red">数形结合</span>
                <span class="tech-tag red">数学归纳法</span>
                <span class="tech-tag red">均值不等式</span>
                <span class="tech-tag red">二项式定理</span>
                <span class="tech-tag red">容斥原理</span>
                <span class="tech-tag red">递推数列</span>
                <span class="tech-tag red">树状图法</span>
                <span class="tech-tag red">排列组合</span>
                <span class="tech-tag red">柯西不等式</span>
                <span class="tech-tag red">线性规划</span>
                <span class="tech-tag red">矩阵与行列式</span>
                <span class="tech-tag red">洛必达法则</span>
                <span class="tech-tag red">中值定理</span>
                <span class="tech-tag red">贝叶斯与全概率</span>
                <span class="tech-tag red">正态分布应用</span>
                <span class="tech-tag red">定积分</span>
                <span class="tech-tag red">微分方程</span>
                <span class="tech-tag red">复数几何</span>
                <span class="tech-tag red">数项级数</span>
                <span class="tech-tag red">解析几何综合</span>
                <span class="tech-tag red">琴生不等式</span>
                <span class="tech-tag red">重要极限</span>
                <span class="tech-tag red">棣莫弗定理</span>
                <span class="tech-tag red">傅里叶级数</span>
                <span class="tech-tag red">定积分应用</span>
                <span class="tech-tag red">图像变换</span>
                <span class="tech-tag red">不等式放缩</span>
                <span class="tech-tag red">数列不等式</span>
            </div>
            <div style="font-size:12px;color:#6b7280;margin-top:4px;">
                💡 更多专题持续扩展中
            </div>
        </div>

        <!-- ============================================================
        学习路径与薄弱点追踪
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #2f6fed;">
            <h3>🗺️ 学习路径与薄弱点追踪</h3>
            <ul>
                <li><strong>按阶段编排</strong>：小学 → 中学 → 高中，每个年级内的技巧按顺序解锁</li>
                <li><strong>依赖关系</strong>：掌握前置技巧后，后续技巧自动解锁，形成递进式学习</li>
                <li><strong>薄弱点自动记录</strong>：练习中的错题自动归入薄弱点，支持集中复习与清除</li>
                <li><strong>通关测试</strong>：每个技巧有通关测试，需 ≥80% 正确率且薄弱点清零才算掌握</li>
            </ul>
            <div class="highlight-box green">
                <strong>🎯 学习建议：</strong> 先学习技巧内容，然后做练习，最后进行通关测试。遇到错题及时复习，确保薄弱点清零。
            </div>
        </div>

        <!-- ============================================================
        核心功能 - 学习路径
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #2f6fed;">
            <h3>📚 学习路径</h3>
            <p>学习路径按 <strong>小学 → 中学 → 高中</strong> 排列，细分到年级。</p>
            <ul>
                <li><strong>小学各年级、中学各年级</strong>：年级内顺序解锁，掌握当前技巧后才会解锁下一个</li>
                <li><strong>初三及高中</strong>：所有技巧均可直接进入，按需选择</li>
                <li>每个技巧包含：<span class="tag primary">名师口诀</span> + <span class="tag success">解题步骤</span> + <span class="tag warning">分层题库</span></li>
            </ul>
            <div class="highlight-box">
                <strong>📌 小技巧：</strong> 点击路径中的「去学习」查看方法详解，「练习」开始做题，「通关测试」检验掌握程度。
            </div>
        </div>

        <!-- ============================================================
        核心功能 - 练习与通关
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #d97706;">
            <h3>📝 练习与通关</h3>
            <ul>
                <li><strong>自由练习</strong>：每轮随机出题，做错的题自动记入薄弱点，可反复练习</li>
                <li><strong>通关测试</strong>：需达到 <strong>≥80% 正确率</strong> 且 <strong>薄弱点清零</strong> 才算通关</li>
                <li><strong>薄弱点复习</strong>：集中攻克做错的题目，做对后自动从薄弱点中清除</li>
                <li>每道题都配有 <span class="tag purple">分步解析</span> ，部分有 <span class="tag primary">SVG配图</span></li>
            </ul>
            <div class="highlight-box orange">
                <strong>💡 提示：</strong> 薄弱点是通关的关键！建议先复习薄弱点，再进行通关测试。
            </div>
        </div>

        <!-- ============================================================
        核心功能 - 进度追踪
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #7c3aed;">
            <h3>📈 进度追踪</h3>
            <ul>
                <li><strong>我的进度</strong>：查看学习次数、练习次数、通关数、薄弱点数量</li>
                <li><strong>按阶段/年级筛选</strong>：查看特定阶段或年级的掌握情况</li>
                <li><strong>进度百分比</strong>：实时显示各年级的通关进度</li>
            </ul>
            <?php if ($isLoggedIn && $userRole === 'student'): ?>
            <div class="highlight-box purple">
                <strong>🎯 建议：</strong> 定期查看进度，优先攻克薄弱点，逐步完成所有技巧的通关。
            </div>
            <?php endif; ?>
        </div>

        <!-- ============================================================
        AI 智慧学习
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #8b5cf6;">
            <h3>🤖 AI 智慧学习</h3>
            <p>系统内置 <strong>AI 智慧学习</strong> 功能，支持多模型连续对话。</p>
            <ul>
                <li><strong>数学题解答</strong>：输入数学题，AI 提供分步解析</li>
                <li><strong>概念讲解</strong>：用通俗语言解释复杂的数学概念</li>
                <li><strong>编程帮助</strong>：代码生成、调试、算法讲解</li>
                <li><strong>写作辅助</strong>：作文润色、文案创作、内容总结</li>
            </ul>
            <div class="highlight-box purple">
                <strong>💡 提示：</strong> AI 的回答仅供参考，建议结合教材和练习进行学习。
            </div>
        </div>

        <!-- ============================================================
        教学视频
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #dc2626;">
            <h3>🎬 教学视频</h3>
            <p>部分技巧配有 <strong>教学视频</strong>，帮助更直观地理解解题方法。</p>
            <ol class="step-list">
                <li>进入「学习路径」，点击任意技巧的「去学习」</li>
                <li>在解题步骤下方，会显示「🎬 教学视频」区域</li>
                <li>点击视频标题可展开观看，或点击外链在新窗口打开</li>
                <li>部分技巧支持多个视频，可切换观看不同讲解</li>
            </ol>
            <div style="font-size:12px;color:#6b7280;margin-top:6px;">
                💡 视频内容来自第三方平台，版权归原作者所有。<br>
                视频反馈请联系：📧 c@2li.xyz 或 📞 19228663320
            </div>
        </div>

        <!-- ============================================================
        文档资源
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #2f6fed;">
            <h3>📚 文档资源</h3>
            <p>平台提供丰富的学习文档资源，包括课件、试题、教辅、笔记等。</p>
            <ul>
                <li><strong>浏览文档</strong>：按类型、格式、学科、年级筛选</li>
                <li><strong>下载文档</strong>：点击下载按钮，在新窗口打开网盘链接</li>
                <li><strong>分享文档</strong>：登录后点击「分享文档」提交优质资源</li>
                <li><strong>举报文档</strong>：发现违规内容可提交举报</li>
            </ul>
            <div class="highlight-box">
                <strong>📌 提示：</strong> 提交的文档需要管理员审核通过后才会展示。
            </div>
        </div>

        <!-- ============================================================
        站内信
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #8b5cf6;">
            <h3>📬 站内信</h3>
            <p>用于接收系统通知和管理员消息。</p>
            <ul>
                <li><strong>📢 系统消息</strong>：系统自动发送的通知</li>
                <li><strong>👋 欢迎消息</strong>：新用户注册时发送</li>
                <li><strong>🏆 成就祝贺</strong>：通关完成时发送</li>
                <li><strong>🎉 节日祝福</strong>：节假日自动发送</li>
            </ul>
            <div class="highlight-box purple">
                <strong>💡 提示：</strong> 侧边栏会显示未读消息数量，点击可查看详情。
            </div>
        </div>

        <!-- ============================================================
        用户角色说明
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #d97706;">
            <h3>👤 用户角色</h3>
            <div class="role-grid">
                <div class="role-item">
                    <div class="role-name" style="color:#2f6fed;">🎓 学生</div>
                    <div class="role-desc">学习技巧、练习、通关测试、查看进度</div>
                </div>
                <div class="role-item">
                    <div class="role-name" style="color:#16a34a;">👨‍👩‍👦 家长</div>
                    <div class="role-desc">绑定孩子、查看孩子的学习情况</div>
                </div>
                <div class="role-item">
                    <div class="role-name" style="color:#d97706;">🏫 学校</div>
                    <div class="role-desc">查看下属学生的学习情况</div>
                </div>
                <div class="role-item">
                    <div class="role-name" style="color:#7c3aed;">📚 培训机构</div>
                    <div class="role-desc">查看下属学生的学习情况</div>
                </div>
            </div>
        </div>

        <!-- ============================================================
        常见问题
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #16a34a;">
            <h3>❓ 常见问题</h3>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：如何解锁下一个技巧？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：完成当前技巧的「通关测试」即可解锁下一个技巧（小学各年级、初中各年级适用）。
                </p>
            </div>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：薄弱点如何清除？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：在「薄弱点复习」中把题目做对即可清除。做错会继续保留，直到做对为止。
                </p>
            </div>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：通关测试需要多少分？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：需要达到 <strong>≥80% 正确率</strong> 且 <strong>薄弱点清零</strong> 才能通关。
                </p>
            </div>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：家长如何绑定孩子？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：在「控制台」点击「绑定孩子」按钮，输入孩子的用户名即可。
                </p>
            </div>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：如何修改个人信息？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：点击侧边栏「个人信息」即可修改姓名、邮箱、密码等信息。
                </p>
            </div>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：忘记密码怎么办？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：在登录页面点击「忘记密码」，输入注册邮箱获取验证码重置。
                </p>
            </div>
            
            <div style="margin-bottom:10px;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;">Q：什么是参数化随机出题？</div>
                <p style="font-size:13px;color:#6b7280;margin:2px 0 0 0;">
                    A：每次练习的题目都是通过算法动态生成的，而不是从固定题库抽取。这意味着每次练习的题目都不同，永不重样。
                </p>
            </div>
        </div>

        <!-- ============================================================
        技术支持与旗下作品
        ============================================================ -->
        <div class="help-section" style="border-left:4px solid #6b7280;">
            <h3>📧 技术支持</h3>
            <p>
                💡 如有问题或建议，欢迎联系我们：<br>
                📧 邮箱：<a href="mailto:c@2li.xyz">c@2li.xyz</a><br>
                📞 电话：<a href="tel:19228663320">19228663320</a><br>
                💬 QQ：<a href="tencent://message/?uin=94754106">94754106</a>
            </p>
            
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;">
                <div style="font-weight:600;font-size:14px;color:#1f2937;margin-bottom:8px;">🏢 旗下作品</div>
                <div class="eco-grid">
                    <a href="https://app.2li.xyz/" target="_blank" class="eco-item">
                        <span class="icon">🔬</span>
                        <div class="info">
                            <div class="name">检验检测机构管理系统(暂时关闭)</div>
                            <div class="desc">app.2li.xyz</div>
                        </div>
                    </a>
                    <a href="https://ai.2li.xyz/" target="_blank" class="eco-item">
                        <span class="icon">🤖</span>
                        <div class="info">
                            <div class="name">而立居AI聚合创作工坊(自开发)</div>
                            <div class="desc">ai.2li.xyz</div>
                        </div>
                    </a>
                    <a href="https://pan.2li.xyz/" target="_blank" class="eco-item">
                        <span class="icon">☁️</span>
                        <div class="info">
                            <div class="name">而立云共享(暂时关闭)</div>
                            <div class="desc">pan.2li.xyz</div>
                        </div>
                    </a>
                    <a href="https://123.2li.xyz/" target="_blank" class="eco-item">
                        <span class="icon">🧭</span>
                        <div class="info">
                            <div class="name">而立导航</div>
                            <div class="desc">123.2li.xyz</div>
                        </div>
                    </a>
                    <a href="https://hellochen87.free.je/" target="_blank" class="eco-item">
                        <span class="icon">🧭</span>
                        <div class="info">
                            <div class="name">而立导航(自开发)</div>
                            <div class="desc">https://hellochen87.free.je/?i=1</div>
                        </div>
                    </a>
                    <a href="https://edu.2li.xyz/" target="_blank" class="eco-item" style="border-color:#2f6fed;background:#eef3ff;">
                        <span class="icon">📚</span>
                        <div class="info">
                            <div class="name">融会贯通互联版</div>
                            <div class="desc" style="color:#2f6fed;">edu.2li.xyz</div>
                        </div>
                    </a>
                    <a href="https://www.2li.xyz/" target="_blank" class="eco-item">
                        <span class="icon">🏠</span>
                        <div class="info">
                            <div class="name">而立居官网</div>
                            <div class="desc">www.2li.xyz</div>
                        </div>
                    </a>
                </div>
            </div>
            
            <?php if ($icpNumber): ?>
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;">
                ICP备案号：<?= h($icpNumber) ?>
            </div>
            <?php endif; ?>
            
            <div style="margin-top:8px;font-size:12px;color:#6b7280;">
                本程序基于 <strong>math-mastery</strong> 开源项目二次开发 · 融会贯通互联版
            </div>
            <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                💡 项目扩展边界由生成器决定：新增知识点需单独实现生成逻辑，而非向题库追加题目。
            </div>
        </div>
    </div>
</div>