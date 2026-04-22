<?php
// Notification System - Real-time notifications for all panels
// This handles pop-up notifications for new notices

// Get recent notifications for popup display
function getRecentNotifications() {
    global $pdo;
    
    if (!isset($_SESSION['user_id'])) {
        return [];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? AND is_read = FALSE 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Mark notification as read
function markNotificationAsRead($notification_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Mark all notifications as read
function markAllNotificationsAsRead() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Initialize notification system for current page
$current_user_id = $_SESSION['user_id'] ?? null;
$recent_notifications = [];

if ($current_user_id) {
    $recent_notifications = getRecentNotifications();
    $unread_count = getUnreadNotificationsCount();
}
?>

<!-- Notification Popup System -->
<div id="notification-popup" class="notification-popup" style="display: none;">
    <div class="notification-popup-content">
        <div class="notification-popup-header">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    <i class="fas fa-bell me-2"></i>
                    Notifications
                </h6>
                <button class="btn-close" onclick="closeNotificationPopup()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="notification-popup-body">
            <?php if (!empty($recent_notifications)): ?>
                <?php foreach ($recent_notifications as $notification): ?>
                    <div class="notification-item" onclick="markAsRead(<?php echo $notification['id']; ?>)">
                        <div class="notification-type">
                            <span class="badge bg-<?php echo $notification['type']; ?> me-2">
                                <i class="fas fa-<?php echo $notification['type']; ?>"></i>
                            </span>
                        </div>
                        
                        <div class="notification-content">
                            <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                            <p class="mb-2 text-muted small">
                                <?php echo htmlspecialchars($notification['message']); ?>
                            </p>
                            
                            <div class="notification-meta">
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php echo timeAgo($notification['created_at']); ?>
                                </small>
                                
                                <?php if ($notification['action_url']): ?>
                                    <a href="<?php echo htmlspecialchars($notification['action_url']); ?>" 
                                       class="btn btn-sm btn-outline-primary ms-2">
                                        <i class="fas fa-arrow-right me-1"></i>
                                        View
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-bell-slash fa-2x text-muted mb-3"></i>
                    <p class="text-muted">No new notifications</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="notification-popup-footer">
            <div class="d-flex justify-content-between">
                <button class="btn btn-sm btn-outline-secondary" onclick="markAllAsRead()">
                    <i class="fas fa-check-double me-1"></i>
                    Mark All as Read
                </button>
                <a href="../notifications.php" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-list me-1"></i>
                    View All
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Notification Bell Icon with Badge -->
<div class="notification-bell-container">
    <button class="notification-bell" onclick="toggleNotificationPopup()">
        <i class="fas fa-bell"></i>
        <?php if ($unread_count > 0): ?>
            <span class="notification-badge" id="notification-count">
                <?php echo $unread_count > 99 ? '99+' : $unread_count; ?>
            </span>
        <?php endif; ?>
    </button>
</div>

<!-- CSS for Notification System -->
<style>
.notification-popup {
    position: fixed;
    top: 70px;
    right: 20px;
    width: 350px;
    max-height: 500px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    z-index: 9999;
    overflow: hidden;
}

.notification-popup-content {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.notification-popup-header {
    padding: 15px;
    border-bottom: 1px solid #eee;
    background: #f8f9fa;
}

.notification-popup-body {
    flex: 1;
    overflow-y: auto;
    padding: 15px;
}

.notification-item {
    padding: 10px;
    border: 1px solid #eee;
    border-radius: 5px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.notification-item:hover {
    background: #f8f9fa;
    border-color: #007bff;
}

.notification-type {
    margin-bottom: 10px;
}

.notification-content h6 {
    color: #333;
    font-weight: 600;
}

.notification-popup-footer {
    padding: 15px;
    border-top: 1px solid #eee;
    background: #f8f9fa;
}

.notification-bell-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1000;
}

.notification-bell {
    position: relative;
    background: #007bff;
    color: white;
    border: none;
    padding: 10px 12px;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
}

.notification-bell:hover {
    background: #0056b3;
    transform: scale(1.1);
}

.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #dc3545;
    color: white;
    font-size: 10px;
    padding: 2px 5px;
    border-radius: 10px;
    font-weight: bold;
    min-width: 18px;
    text-align: center;
}

.btn-close {
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    padding: 5px;
}

.btn-close:hover {
    color: #333;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .notification-popup {
        width: 90%;
        right: 5%;
        left: 5%;
    }
    
    .notification-bell-container {
        top: 15px;
        right: 15px;
    }
}
</style>

<!-- JavaScript for Notification System -->
<script>
// Check for new notifications every 30 seconds
let notificationCount = <?php echo $unread_count; ?>;

function toggleNotificationPopup() {
    const popup = document.getElementById('notification-popup');
    if (popup.style.display === 'none') {
        popup.style.display = 'block';
        // Mark notifications as seen when popup opens
        markAllAsRead();
    } else {
        popup.style.display = 'none';
    }
}

function closeNotificationPopup() {
    document.getElementById('notification-popup').style.display = 'none';
}

function markAsRead(notificationId) {
    // Send AJAX request to mark as read
    fetch('../includes/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notification_id=' + notificationId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateNotificationCount();
        }
    })
    .catch(error => console.error('Error:', error));
}

function markAllAsRead() {
    // Send AJAX request to mark all as read
    fetch('../includes/mark_all_notifications_read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateNotificationCount();
        }
    })
    .catch(error => console.error('Error:', error));
}

function updateNotificationCount() {
    // Update the notification badge
    const badge = document.getElementById('notification-count');
    if (badge) {
        const currentCount = parseInt(badge.textContent) || 0;
        if (currentCount > 0) {
            badge.textContent = Math.max(0, currentCount - 1);
            if (badge.textContent === '0') {
                badge.style.display = 'none';
            }
        }
    }
}

// Auto-refresh notification count every 30 seconds
setInterval(function() {
    fetch('../includes/get_notification_count.php')
    .then(response => response.json())
    .then(data => {
        const badge = document.getElementById('notification-count');
        if (badge && data.count !== notificationCount) {
            notificationCount = data.count;
            if (data.count > 0) {
                badge.textContent = data.count > 99 ? '99+' : data.count;
                badge.style.display = 'block';
            } else {
                badge.style.display = 'none';
            }
        }
    })
    .catch(error => console.error('Error:', error));
}, 30000);

// Close popup when clicking outside
document.addEventListener('click', function(event) {
    const popup = document.getElementById('notification-popup');
    const bell = document.querySelector('.notification-bell');
    
    if (popup && popup.style.display === 'block' && 
        !popup.contains(event.target) && 
        !bell.contains(event.target)) {
        popup.style.display = 'none';
    }
});
</script>
