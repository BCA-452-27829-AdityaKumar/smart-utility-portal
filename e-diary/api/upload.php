<?php
require_once '../config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $type = sanitize($_POST['type'] ?? 'general');
    $allowed_types = [
        'image' => ['jpg', 'jpeg', 'png', 'gif'],
        'video' => ['mp4', 'avi', 'mov', 'wmv'],
        'document' => ['pdf', 'doc', 'docx', 'txt']
    ];
    
    // Determine upload directory based on type
    $upload_dir = '../uploads/' . $type . '/';
    
    // Validate file
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check if file type is allowed
    $is_allowed = false;
    foreach ($allowed_types as $category => $extensions) {
        if (in_array($file_extension, $extensions)) {
            $is_allowed = true;
            break;
        }
    }
    
    if (!$is_allowed) {
        echo json_encode(['error' => 'File type not allowed']);
        exit();
    }
    
    // Check file size (5MB limit)
    if ($file['size'] > MAX_FILE_SIZE) {
        echo json_encode(['error' => 'File size exceeds limit']);
        exit();
    }
    
    // Create unique filename
    $filename = time() . '_' . uniqid() . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        echo json_encode([
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'url' => APP_URL . 'uploads/' . $type . '/' . $filename
        ]);
    } else {
        echo json_encode(['error' => 'Failed to upload file']);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}
?>
