<?php
// Notices Widget - Display notices on all panels
// This file can be included in any dashboard to show relevant notices

// Get notices for current user's role
$current_role = getUserRole();
$notices = [];

try {
    if ($current_role) {
        // Get notices targeted to user's role or all
        $stmt = $pdo->prepare("
            SELECT n.*, u.name as posted_by_name 
            FROM notices n 
            JOIN users u ON n.posted_by = u.id 
            WHERE (n.target_audience = 'all' OR n.target_audience = ? OR n.target_audience = ?)
            AND (n.expires_at IS NULL OR n.expires_at >= CURDATE())
            ORDER BY n.priority DESC, n.created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$current_role, $current_role]);
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(PDOException $e) {
    // Handle error silently
}

// Function to get priority badge color
function getPriorityBadge($priority) {
    switch($priority) {
        case 'high':
            return 'danger';
        case 'medium':
            return 'warning';
        case 'low':
            return 'info';
        default:
            return 'secondary';
    }
}

// Function to format date
function formatDate($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M j, Y', $timestamp);
    }
}
?>

<?php if (!empty($notices)): ?>
    <!-- Notices Widget -->
    <div class="card mb-4 notices-widget">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-bullhorn me-2"></i>
                Latest Notices
            </h5>
            <span class="badge bg-primary">
                <?php echo count($notices); ?> New
            </span>
        </div>
        <div class="card-body p-0">
            <div class="notices-list">
                <?php foreach ($notices as $notice): ?>
                    <div class="notice-item p-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-2">
                                    <h6 class="mb-0 me-2">
                                        <?php echo htmlspecialchars($notice['title']); ?>
                                    </h6>
                                    <span class="badge bg-<?php echo getPriorityBadge($notice['priority']); ?> me-2">
                                        <?php echo ucfirst($notice['priority']); ?>
                                    </span>
                                    <?php if ($notice['target_audience'] === 'all'): ?>
                                        <span class="badge bg-info">
                                            <i class="fas fa-users me-1"></i>All
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="notice-content text-muted small mb-2">
                                    <?php echo htmlspecialchars(substr($notice['content'], 0, 150)) . '...'; ?>
                                </div>
                                
                                <div class="notice-meta d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($notice['posted_by_name']); ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo formatDate($notice['created_at']); ?>
                                    </small>
                                </div>
                                
                                <?php if ($notice['attachment_path']): ?>
                                    <div class="notice-attachment mt-2">
                                        <a href="../uploads/notices/<?php echo htmlspecialchars($notice['attachment_path']); ?>" 
                                           class="btn btn-sm btn-outline-primary" 
                                           target="_blank">
                                            <i class="fas fa-paperclip me-1"></i>
                                            View Attachment
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="notice-actions">
                                <button class="btn btn-sm btn-outline-secondary" 
                                        onclick="toggleNoticeDetail(<?php echo $notice['id']; ?>)">
                                    <i class="fas fa-expand"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Hidden full content -->
                        <div id="notice-detail-<?php echo $notice['id']; ?>" class="notice-detail" style="display: none;">
                            <div class="p-3 bg-light">
                                <h6 class="mb-3">Full Notice</h6>
                                <div class="notice-full-content mb-3">
                                    <?php echo nl2br(htmlspecialchars($notice['content'])); ?>
                                </div>
                                
                                <?php if ($notice['expires_at']): ?>
                                    <div class="alert alert-warning alert-sm mb-0">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Expires:</strong> <?php echo date('F j, Y', strtotime($notice['expires_at'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="card-footer text-center">
            <a href="../admin/notices.php" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-list me-2"></i>
                View All Notices
            </a>
        </div>
    </div>
    
    <!-- CSS for Notices Widget -->
    <style>
    .notices-widget .notice-item {
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .notices-widget .notice-item:hover {
        background-color: #f8f9fa;
    }
    
    .notices-widget .notice-content {
        line-height: 1.4;
    }
    
    .notices-widget .notice-meta {
        font-size: 0.8rem;
    }
    
    .notices-widget .notice-detail {
        border-top: 1px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    .notice-full-content {
        white-space: pre-wrap;
        word-wrap: break-word;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            max-height: 0;
        }
        to {
            opacity: 1;
            max-height: 500px;
        }
    }
    
    .notice-detail[style*="block"] {
        animation: slideDown 0.3s ease-out;
    }
    </style>
    
    <!-- JavaScript for Notices Widget -->
    <script>
    function toggleNoticeDetail(noticeId) {
        const detail = document.getElementById('notice-detail-' + noticeId);
        const allDetails = document.querySelectorAll('.notice-detail');
        
        // Close all other details
        allDetails.forEach(d => {
            if (d.id !== 'notice-detail-' + noticeId) {
                d.style.display = 'none';
            }
        });
        
        // Toggle current detail
        if (detail.style.display === 'none') {
            detail.style.display = 'block';
        } else {
            detail.style.display = 'none';
        }
    }
    
    // Auto-refresh notices every 30 seconds
    setInterval(function() {
        location.reload();
    }, 30000);
    </script>
<?php else: ?>
    <!-- No Notices Widget -->
    <div class="card mb-4">
        <div class="card-body text-center py-4">
            <i class="fas fa-bullhorn fa-2x text-muted mb-3"></i>
            <h6 class="text-muted">No notices available</h6>
            <p class="text-muted small">Check back later for new announcements</p>
        </div>
    </div>
<?php endif; ?>
