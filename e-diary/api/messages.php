<?php
require_once '../config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'send_message':
        sendMessage();
        break;
    case 'get_messages':
        getMessages();
        break;
    case 'get_conversations':
        getConversations();
        break;
    case 'mark_as_read':
        markAsRead();
        break;
    case 'delete_message':
        deleteMessage();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function sendMessage() {
    global $pdo;
    
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $reply_to = intval($_POST['reply_to'] ?? 0);
    
    if (empty($receiver_id) || empty($subject) || empty($message)) {
        echo json_encode(['error' => 'Receiver, subject, and message are required']);
        return;
    }
    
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
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, message, attachment_path, reply_to) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([getUserId(), $receiver_id, $subject, $message, $attachment_path, $reply_to]);
        
        // Send notification to receiver
        sendNotification(
            $receiver_id,
            'New Message',
            $subject,
            'info',
            '../' . getUserRole() . '/messages.php'
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Message sent successfully',
            'message_id' => $pdo->lastInsertId()
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getMessages() {
    global $pdo;
    
    $conversation_with = intval($_GET['conversation_with'] ?? 0);
    $limit = intval($_GET['limit'] ?? 50);
    $user_id = getUserId();
    
    if (empty($conversation_with)) {
        echo json_encode(['error' => 'Conversation partner ID is required']);
        return;
    }
    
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
            LIMIT ?
        ");
        $stmt->execute([$user_id, $conversation_with, $conversation_with, $user_id, $limit]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Mark messages as read
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET status = 'read' 
            WHERE receiver_id = ? AND sender_id = ? AND status = 'unread'
        ");
        $stmt->execute([$user_id, $conversation_with]);
        
        // Format messages
        foreach ($messages as &$msg) {
            $msg['created_at_formatted'] = date('M j, Y g:i A', strtotime($msg['created_at']));
            $msg['is_sent'] = $msg['sender_id'] == $user_id;
            $msg['attachment_url'] = $msg['attachment_path'] ? '../uploads/messages/' . $msg['attachment_path'] : null;
        }
        
        echo json_encode(['success' => true, 'messages' => array_reverse($messages)]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getConversations() {
    global $pdo;
    
    $user_id = getUserId();
    $user_role = getUserRole();
    
    try {
        // Get unique conversation partners
        $stmt = $pdo->prepare("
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
        $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user details for each conversation
        foreach ($conversations as &$conv) {
            $stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ?");
            $stmt->execute([$conv['other_user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $conv['user_name'] = $user['name'];
            $conv['user_role'] = $user['role'];
            $conv['last_message_time_formatted'] = date('M j, Y g:i A', strtotime($conv['last_message_time']));
            
            // Get last message preview
            $stmt = $pdo->prepare("
                SELECT subject, message FROM messages 
                WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$user_id, $conv['other_user_id'], $conv['other_user_id'], $user_id]);
            $last_msg = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $conv['last_subject'] = $last_msg['subject'];
            $conv['last_message_preview'] = substr($last_msg['message'], 0, 50) . '...';
        }
        
        echo json_encode(['success' => true, 'conversations' => $conversations]);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function markAsRead() {
    global $pdo;
    
    $message_id = intval($_POST['message_id'] ?? 0);
    $user_id = getUserId();
    
    if (empty($message_id)) {
        echo json_encode(['error' => 'Message ID is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET status = 'read' 
            WHERE id = ? AND receiver_id = ?
        ");
        $stmt->execute([$message_id, $user_id]);
        
        echo json_encode(['success' => true, 'message' => 'Message marked as read']);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function deleteMessage() {
    global $pdo;
    
    $message_id = intval($_GET['message_id'] ?? 0);
    $user_id = getUserId();
    
    if (empty($message_id)) {
        echo json_encode(['error' => 'Message ID is required']);
        return;
    }
    
    try {
        // Check if user owns this message (sender or receiver)
        $stmt = $pdo->prepare("
            SELECT attachment_path FROM messages 
            WHERE id = ? AND (sender_id = ? OR receiver_id = ?)
        ");
        $stmt->execute([$message_id, $user_id, $user_id]);
        $message = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$message) {
            echo json_encode(['error' => 'Message not found or you do not have permission to delete it']);
            return;
        }
        
        // Delete attachment file if exists
        if ($message['attachment_path']) {
            $file_path = '../uploads/messages/' . $message['attachment_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete message record
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        
        echo json_encode(['success' => true, 'message' => 'Message deleted successfully']);
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
