<?php
require_once '../config.php';
requireRole('admin');

// Get all users for messaging
$users = [];
try {
    $stmt = $pdo->query("SELECT id, name, role FROM users ORDER BY name");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error
}

// Handle CRUD operations
$message = '';
$error = '';

// Send Message
if (isset($_POST['send_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $subject = sanitize($_POST['subject']);
    $message_text = sanitize($_POST['message']);
    $reply_to = intval($_POST['reply_to'] ?? 0);
    
    // Handle file attachment
    $attachment_path = '';
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
        $file_extension = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            $filename = 'msg_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/messages/' . $filename;
            
            // Create messages directory if it doesn't exist
            if (!file_exists('../uploads/messages/')) {
                mkdir('../uploads/messages/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path)) {
                $attachment_path = $filename;
            }
        }
    }
    
    // Validation
    if (empty($receiver_id) || empty($subject) || empty($message_text)) {
        $error = 'Recipient, subject, and message are required';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, subject, message, attachment_path, reply_to) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([getUserId(), $receiver_id, $subject, $message_text, $attachment_path, $reply_to]);
            
            $message = 'Message sent successfully';
            logActivity('message_sent', "Sent message to user ID: $receiver_id");
            
            // Send notification to receiver
            sendNotification(
                $receiver_id,
                'New Message',
                $subject,
                'info',
                'admin/messages.php'
            );
            
        } catch(PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

// Delete Message
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $message_id = intval($_GET['delete']);
    try {
        // Get message info for logging
        $stmt = $pdo->prepare("SELECT subject FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $msg = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete attachment file if exists
        $stmt = $pdo->prepare("SELECT attachment_path FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($message && $message['attachment_path']) {
            $file_path = '../uploads/messages/' . $message['attachment_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $message = 'Message deleted successfully';
        logActivity('message_deleted', "Deleted message: " . ($msg['subject'] ?? 'Unknown'));
    } catch(PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get all conversations
$conversations = [];
try {
    $stmt = $pdo->query("
        SELECT DISTINCT 
            CASE 
                WHEN sender_id = ? THEN receiver_id 
                ELSE sender_id 
            END as other_user_id,
            MAX(created_at) as last_message_time,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND sender_id = other_user_id AND status = 'unread') as unread_count
        FROM messages 
        WHERE sender_id = ? OR receiver_id = ?
        GROUP BY other_user_id
        ORDER BY last_message_time DESC
    ");
    $stmt->execute([getUserId(), getUserId(), getUserId(), getUserId()]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user details for each conversation
    foreach ($conversations as &$conv) {
        $stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ?");
        $stmt->execute([$conv['other_user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $conv['user_name'] = $user['name'];
        $conv['user_role'] = $user['role'];
        $conv['last_message_time_formatted'] = date('M j, Y g:i A', strtotime($conv['last_message_time']));
    }
    
} catch(PDOException $e) {
    $error = 'Error fetching conversations: ' . $e->getMessage();
}

// Get messages for a specific conversation
$messages = [];
$conversation_with = intval($_GET['conversation'] ?? 0);
if ($conversation_with > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   sender.name as sender_name,
                   receiver.name as receiver_name,
                   sender.role as sender_role,
                   receiver.role as receiver_role
            FROM messages m
            JOIN users sender ON m.sender_id = sender.id
            JOIN users receiver ON m.receiver_id = receiver.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) 
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at DESC
            LIMIT 50
        ");
        $stmt->execute([getUserId(), $conversation_with, $conversation_with, getUserId()]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format messages
        foreach ($messages as &$msg) {
            $msg['created_at_formatted'] = date('M j, Y g:i A', strtotime($msg['created_at']));
            $msg['is_sent'] = $msg['sender_id'] == getUserId();
            $msg['attachment_url'] = $msg['attachment_path'] ? '../uploads/messages/' . $msg['attachment_path'] : null;
        }
        
        // Mark messages as read
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET status = 'read' 
            WHERE receiver_id = ? AND sender_id = ? AND status = 'unread'
        ");
        $stmt->execute([getUserId(), $conversation_with]);
        
    } catch(PDOException $e) {
        $error = 'Error fetching messages: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-0">Admin Panel</h4>
            <small><?php echo $_SESSION['user_name']; ?></small>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-link">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="students.php" class="sidebar-nav-link">
                <i class="fas fa-user-graduate"></i>
                Students
            </a>
            <a href="teachers.php" class="sidebar-nav-link">
                <i class="fas fa-chalkboard-teacher"></i>
                Teachers
            </a>
            <a href="classes.php" class="sidebar-nav-link">
                <i class="fas fa-school"></i>
                Classes
            </a>
            <a href="attendance.php" class="sidebar-nav-link">
                <i class="fas fa-calendar-check"></i>
                Attendance
            </a>
            <a href="homework.php" class="sidebar-nav-link">
                <i class="fas fa-book"></i>
                Homework
            </a>
            <a href="fees.php" class="sidebar-nav-link">
                <i class="fas fa-money-bill-wave"></i>
                Fees
            </a>
            <a href="notices.php" class="sidebar-nav-link">
                <i class="fas fa-bullhorn"></i>
                Notices
            </a>
            <a href="activities.php" class="sidebar-nav-link">
                <i class="fas fa-camera"></i>
                Activities
            </a>
            <a href="messages.php" class="sidebar-nav-link active">
                <i class="fas fa-envelope"></i>
                Messages
            </a>
            <a href="reports.php" class="sidebar-nav-link">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>
            <a href="profile.php" class="sidebar-nav-link">
                <i class="fas fa-user"></i>
                My Profile
            </a>
            <a href="../logout.php" class="sidebar-nav-link">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Navigation -->
        <nav class="navbar">
            <div class="navbar-container">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="navbar-brand">
                    <i class="fas fa-envelope me-2"></i>
                    Messages
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="position-relative">
                        <button class="btn btn-outline-secondary" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                                <?php echo getUnreadNotificationsCount(); ?>
                            </span>
                        </button>
                    </div>
                    
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-2"></i>
                            <?php echo $_SESSION['user_name']; ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user-cog me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Messages</h1>
                    <p class="text-muted">Communicate with teachers, students, and parents</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#messageModal">
                        <i class="fas fa-plus me-2"></i>
                        Compose Message
                    </button>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($conversation_with > 0): ?>
                <!-- Conversation View -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <?php 
                            $conv_user = array_filter($conversations, function($conv) use ($conversation_with) {
                                return $conv['other_user_id'] == $conversation_with;
                            });
                            $conv_user = reset($conv_user);
                            echo 'Conversation with ' . htmlspecialchars($conv_user['user_name']);
                            ?>
                        </h5>
                        <a href="messages.php" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Conversations
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="chat-container" style="max-height: 500px; overflow-y: auto;">
                            <?php if (empty($messages)): ?>
                                <p class="text-muted text-center">No messages in this conversation</p>
                            <?php else: ?>
                                <?php foreach (array_reverse($messages) as $msg): ?>
                                    <div class="message mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center mb-1">
                                                    <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                                    <span class="badge bg-<?php echo $msg['is_sent'] ? 'primary' : 'secondary'; ?> ms-2">
                                                        <?php echo $msg['is_sent'] ? 'Sent' : 'Received'; ?>
                                                    </span>
                                                    <small class="text-muted ms-2">
                                                        <?php echo $msg['created_at_formatted']; ?>
                                                    </small>
                                                </div>
                                                <div class="mb-2">
                                                    <strong><?php echo htmlspecialchars($msg['subject']); ?></strong>
                                                </div>
                                                <div class="message-content">
                                                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                                </div>
                                                <?php if ($msg['attachment_path']): ?>
                                                    <div class="mt-2">
                                                        <a href="<?php echo $msg['attachment_url']; ?>" 
                                                           target="_blank" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-download me-1"></i>
                                                            Download Attachment
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ms-3 text-end">
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="deleteMessage(<?php echo $msg['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Conversations List -->
                <div class="row">
                    <?php if (empty($conversations)): ?>
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No conversations found. Start a new conversation to get started!
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <div class="col-lg-6 col-md-12 mb-3">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">
                                                    <?php echo htmlspecialchars($conv['user_name']); ?>
                                                    <span class="badge bg-<?php echo $conv['user_role'] === 'admin' ? 'danger' : ($conv['user_role'] === 'teacher' ? 'success' : 'info'); ?> ms-2">
                                                        <?php echo ucfirst($conv['user_role']); ?>
                                                    </span>
                                                </h6>
                                                <div class="text-muted small mb-2">
                                                    Last message: <?php echo $conv['last_message_time_formatted']; ?>
                                                </div>
                                                <div class="text-muted small">
                                                    <?php if ($conv['unread_count'] > 0): ?>
                                                        <span class="badge bg-danger">
                                                            <?php echo $conv['unread_count']; ?> unread
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">No unread messages</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <a href="?conversation=<?php echo $conv['other_user_id']; ?>" 
                                                   class="btn btn-primary">
                                                    <i class="fas fa-comments me-2"></i>
                                                    View
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Message Modal -->
    <div class="modal fade" id="messageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Compose New Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="receiver_id" class="form-label">Recipient *</label>
                            <select class="form-select" id="receiver_id" name="receiver_id" required>
                                <option value="">Select Recipient</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name'] . ' (' . ucfirst($user['role']) . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="subject" class="form-label">Subject *</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>

                        <div class="form-group">
                            <label for="message" class="form-label">Message *</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="attachment" class="form-label">Attachment (Optional)</label>
                            <input type="file" class="form-control" id="attachment" name="attachment" 
                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
                            <small class="form-text">PDF, DOC, DOCX, JPG, PNG, GIF (Max 5MB)</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="send_message" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>
                            Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Mobile menu toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.getElementById('sidebar');
        
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });
        }

        // Delete message
        function deleteMessage(id) {
            if (confirm('Are you sure you want to delete this message?')) {
                window.location.href = '?delete=' + id;
            }
        }
    </script>
</body>
</html>
