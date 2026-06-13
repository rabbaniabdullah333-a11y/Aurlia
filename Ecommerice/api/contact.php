<?php
/* Backend API Contact Form Handler */
header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Validate CSRF
if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security token verification failed. Please refresh.']);
    exit;
}

$name = trim(strip_tags($_POST['name'] ?? ''));
$email = trim(filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL));
$phone = trim(strip_tags($_POST['phone'] ?? ''));
$subject = trim(strip_tags($_POST['subject'] ?? ''));
$message = trim(strip_tags($_POST['message'] ?? ''));

if (empty($name) || !$email || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please provide your name, valid email address, and message.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (name, email, phone, subject, message, status) 
        VALUES (?, ?, ?, ?, ?, 'Unread')
    ");
    $stmt->execute([$name, $email, $phone, $subject, $message]);

    // Log this activity
    logActivity($pdo, 'Contact', "Concierge message submitted from {$name} ({$email}) Subject: '{$subject}'");

    echo json_encode(['success' => true, 'message' => 'Thank you. Your message was received and forwarded to our atelier concierge.']);
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Server error. Database transaction failed. Details: ' . $e->getMessage()]);
}
?>
