<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';
require_once __DIR__ . '/../includes/Database.php';

Session::start();
if (!Session::isLoggedIn() || !Session::isCustomer()) {
    header('Location: ../auth/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = Session::getUserId();

$stmt = $db->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $db->prepare("SELECT COUNT(*) as count FROM assessments WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$assessmentCount = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

$stmt = $db->prepare("SELECT AVG(customer_satisfaction) as avg_satisfaction, AVG(recommendation_score) as avg_recommendation FROM assessments WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$avgScores = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $db->prepare("SELECT id, intended_usage, brand, processor, ram_gb, customer_satisfaction, recommendation_score, created_at FROM assessments WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $userId);
$stmt->execute();
$recentAssessments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f5f7fa; }
        .stat-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-align: center; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 4px 16px rgba(0,0,0,0.12); }
        .stat-card h4 { margin: 0.5rem 0; font-size: 1.8rem; font-weight: 800; color: #333; }
        .stat-card p { margin: 0; color: #6c757d; font-size: 0.9rem; }
        .dashboard-card { background: white; border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); border: none; }
        .quick-action { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-decoration: none; display: block; transition: all 0.3s; border: 2px solid #e0e0e0; }
        .quick-action:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); border-color: #0d6efd; }
    </style>
</head>
<body>
    <?php include '_nav.php'; ?>

    <div class="container-fluid py-4">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="fw-bold mb-1"><i class="bi bi-speedometer2 text-primary"></i> Welcome Back, <?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="text-muted mb-0">Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="text-primary fs-3"><i class="bi bi-clipboard-check"></i></div>
                        <h4><?php echo $assessmentCount; ?></h4>
                        <p>Total Assessments</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="text-success fs-3"><i class="bi bi-star"></i></div>
                        <h4><?php echo $avgScores['avg_satisfaction'] ? number_format($avgScores['avg_satisfaction'], 2) : 'N/A'; ?></h4>
                        <p>Avg Satisfaction</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="text-info fs-3"><i class="bi bi-trophy"></i></div>
                        <h4><?php echo $avgScores['avg_recommendation'] ? number_format($avgScores['avg_recommendation'], 2) : 'N/A'; ?></h4>
                        <p>Avg Recommendation</p>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card dashboard-card">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Assessments</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recentAssessments)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-inbox display-3 text-muted d-block mb-3"></i>
                                    <h5 class="text-muted">No assessments yet</h5>
                                    <p class="text-muted">Start your first laptop assessment to get ML-powered recommendations.</p>
                                    <a href="assessment.php" class="btn btn-primary mt-3"><i class="bi bi-plus-circle"></i> Take Assessment</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="bg-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Usage</th>
                                                <th>Laptop</th>
                                                <th>Satisfaction</th>
                                                <th>Recommendation</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentAssessments as $assessment): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($assessment['created_at'])); ?></td>
                                                    <td><?php echo htmlspecialchars($assessment['intended_usage']); ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($assessment['brand']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($assessment['processor']); ?> | <?php echo $assessment['ram_gb']; ?>GB</small>
                                                    </td>
                                                    <td><span class="badge bg-success"><?php echo number_format($assessment['customer_satisfaction'], 2); ?>/5</span></td>
                                                    <td><span class="badge bg-info"><?php echo number_format($assessment['recommendation_score'], 2); ?>/5</span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-3">
                                <a href="assessment.php" class="quick-action">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3 fs-3 text-primary"><i class="bi bi-clipboard-plus"></i></div>
                                        <div class="flex-grow-1">
                                            <strong class="d-block">New Assessment</strong>
                                            <small class="text-muted">Get ML-powered recommendations</small>
                                        </div>
                                    </div>
                                </a>
                                <a href="support.php" class="quick-action">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3 fs-3 text-success"><i class="bi bi-headset"></i></div>
                                        <div class="flex-grow-1">
                                            <strong class="d-block">Get Support</strong>
                                            <small class="text-muted">Contact customer service</small>
                                        </div>
                                    </div>
                                </a>
                                <a href="profile.php" class="quick-action">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3 fs-3 text-info"><i class="bi bi-person-gear"></i></div>
                                        <div class="flex-grow-1">
                                            <strong class="d-block">Manage Profile</strong>
                                            <small class="text-muted">Update your information</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard-card p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary"></i> About Our ML System</h6>
                        <p class="small text-muted mb-2">Our ML models are trained with:</p>
                        <ul class="small text-muted mb-0">
                            <li>88.8% satisfaction accuracy</li>
                            <li>80.0% recommendation accuracy</li>
                            <li>31 intelligent features</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="aiAssistant">
    <button id="aiToggleBtn" class="ai-toggle-btn" aria-label="Toggle AI Assistant">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
    </button>
    
    <div id="aiChatPanel" class="ai-chat-panel">
        <div class="ai-chat-header">
            <div class="ai-header-content">
                <div class="ai-status"></div>
                <span class="ai-title">LapMart AI Assistant</span>
            </div>
            <button id="aiCloseBtn" class="ai-close-btn" aria-label="Close">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        
        <div id="aiChatMessages" class="ai-chat-messages">
            <div class="ai-msg-wrapper ai-msg-assistant">
                <div class="ai-msg-avatar">AI</div>
                <div class="ai-msg-content">
                    Hello. I am your LapMart AI assistant. I can help you find laptops from our inventory based on your requirements. Ask me about specifications, prices, or recommendations.
                </div>
            </div>
        </div>
        
        <form id="aiChatForm" class="ai-chat-input-form">
            <input 
                type="text" 
                id="aiChatInput" 
                class="ai-chat-input" 
                placeholder="Ask about laptops..." 
                maxlength="500"
                autocomplete="off"
                required
            >
            <button type="submit" class="ai-send-btn" aria-label="Send message">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
            </button>
        </form>
    </div>
</div>

<style>
.ai-toggle-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #000;
    color: #fff;
    border: none;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.ai-toggle-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 30px rgba(0,0,0,0.4);
}

.ai-toggle-btn:active {
    transform: scale(0.95);
}

.ai-chat-panel {
    position: fixed;
    bottom: 100px;
    right: 30px;
    width: 400px;
    height: 600px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    z-index: 999;
    animation: slideUp 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.ai-chat-panel.open {
    display: flex;
}

.ai-chat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #000;
    color: #fff;
    border-radius: 16px 16px 0 0;
}

.ai-header-content {
    display: flex;
    align-items: center;
    gap: 12px;
}

.ai-status {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #4ade80;
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}

.ai-title {
    font-weight: 600;
    font-size: 16px;
}

.ai-close-btn {
    background: none;
    border: none;
    color: #fff;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.2s;
}

.ai-close-btn:hover {
    opacity: 0.7;
}

.ai-chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: #fafafa;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.ai-chat-messages::-webkit-scrollbar {
    width: 6px;
}

.ai-chat-messages::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.ai-msg-wrapper {
    display: flex;
    gap: 12px;
    animation: fadeInUp 0.3s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.ai-msg-wrapper.ai-msg-user {
    flex-direction: row-reverse;
}

.ai-msg-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
    flex-shrink: 0;
}

.ai-msg-assistant .ai-msg-avatar {
    background: #000;
    color: #fff;
}

.ai-msg-user .ai-msg-avatar {
    background: #e5e7eb;
    color: #374151;
}

.ai-msg-content {
    max-width: 75%;
    padding: 12px 16px;
    border-radius: 16px;
    font-size: 14px;
    line-height: 1.6;
    word-wrap: break-word;
}

.ai-msg-assistant .ai-msg-content {
    background: #fff;
    color: #1f2937;
    border: 1px solid #e5e7eb;
}

.ai-msg-user .ai-msg-content {
    background: #000;
    color: #fff;
}

.ai-typing-indicator {
    display: flex;
    gap: 6px;
    padding: 12px 16px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    width: fit-content;
}

.ai-typing-indicator span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #9ca3af;
    animation: typing 1.4s ease-in-out infinite;
}

.ai-typing-indicator span:nth-child(2) {
    animation-delay: 0.2s;
}

.ai-typing-indicator span:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing {
    0%, 60%, 100% {
        transform: translateY(0);
    }
    30% {
        transform: translateY(-10px);
    }
}

.ai-chat-input-form {
    padding: 16px 20px;
    border-top: 1px solid #e5e7eb;
    background: #fff;
    display: flex;
    gap: 12px;
    border-radius: 0 0 16px 16px;
}

.ai-chat-input {
    flex: 1;
    padding: 12px 16px;
    border: 1px solid #e5e7eb;
    border-radius: 24px;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s;
}

.ai-chat-input:focus {
    border-color: #000;
}

.ai-send-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #000;
    color: #fff;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}

.ai-send-btn:hover {
    transform: scale(1.05);
}

.ai-send-btn:active {
    transform: scale(0.95);
}

.ai-send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

@media (max-width: 768px) {
    .ai-chat-panel {
        width: calc(100vw - 40px);
        height: calc(100vh - 140px);
        right: 20px;
        bottom: 90px;
    }
    
    .ai-toggle-btn {
        right: 20px;
        bottom: 20px;
    }
}
</style>

<script>
(function() {
    'use strict';
    
    const toggleBtn = document.getElementById('aiToggleBtn');
    const chatPanel = document.getElementById('aiChatPanel');
    const closeBtn = document.getElementById('aiCloseBtn');
    const chatForm = document.getElementById('aiChatForm');
    const chatInput = document.getElementById('aiChatInput');
    const chatMessages = document.getElementById('aiChatMessages');
    
    let isProcessing = false;
    
    function togglePanel() {
        chatPanel.classList.toggle('open');
        if (chatPanel.classList.contains('open')) {
            chatInput.focus();
        }
    }
    
    function closePanel() {
        chatPanel.classList.remove('open');
    }
    
    function addMessage(content, type) {
        const wrapper = document.createElement('div');
        wrapper.className = `ai-msg-wrapper ai-msg-${type}`;
        
        const avatar = document.createElement('div');
        avatar.className = 'ai-msg-avatar';
        avatar.textContent = type === 'user' ? 'You' : 'AI';
        
        const contentDiv = document.createElement('div');
        contentDiv.className = 'ai-msg-content';
        contentDiv.textContent = content;
        
        wrapper.appendChild(avatar);
        wrapper.appendChild(contentDiv);
        chatMessages.appendChild(wrapper);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    function showTyping() {
        const wrapper = document.createElement('div');
        wrapper.className = 'ai-msg-wrapper ai-msg-assistant';
        wrapper.id = 'typingIndicator';
        
        const avatar = document.createElement('div');
        avatar.className = 'ai-msg-avatar';
        avatar.textContent = 'AI';
        
        const typing = document.createElement('div');
        typing.className = 'ai-typing-indicator';
        typing.innerHTML = '<span></span><span></span><span></span>';
        
        wrapper.appendChild(avatar);
        wrapper.appendChild(typing);
        chatMessages.appendChild(wrapper);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    function removeTyping() {
        const typing = document.getElementById('typingIndicator');
        if (typing) {
            typing.remove();
        }
    }
    
    async function sendMessage(message) {
        if (isProcessing || !message.trim()) return;
        
        isProcessing = true;
        addMessage(message, 'user');
        chatInput.value = '';
        showTyping();
        
        try {
            const response = await fetch('api_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ message: message })
            });
            
            const data = await response.json();
            removeTyping();
            
            if (data.success) {
                addMessage(data.response, 'assistant');
            } else {
                addMessage(data.message || 'An error occurred. Please try again.', 'assistant');
            }
        } catch (error) {
            removeTyping();
            addMessage('Connection error. Please check if the server is running and Ollama is available.', 'assistant');
        } finally {
            isProcessing = false;
        }
    }
    
    toggleBtn.addEventListener('click', togglePanel);
    closeBtn.addEventListener('click', closePanel);
    
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const message = chatInput.value.trim();
        if (message) {
            sendMessage(message);
        }
    });
})();
</script>


    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p class="mb-0">&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
