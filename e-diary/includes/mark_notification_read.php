<?php
require_once 'config.php';

// Mark single notification as read
if (isset($_POST['notification_id']) && is_numeric($_POST['notification_id'])) {
    $notification_id = intval($_POST['notification_id']);
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>
