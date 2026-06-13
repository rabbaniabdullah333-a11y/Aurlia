<?php
/* AJAX Newsletter subscription REST Controller */
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';

$email = isset($_POST['email']) ? trim(filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) : '';

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

try {
    // Check if settings table key 'newsletter_emails' exists
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'newsletter_emails'");
    $stmt->execute();
    $row = $stmt->fetch();

    if ($row) {
        $emails = json_decode($row['setting_value'], true);
        if (!is_array($emails)) {
            $emails = [];
        }
    } else {
        $emails = [];
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('newsletter_emails', '[]')")->execute();
    }

    // Check if email already subscribed
    if (in_array($email, $emails)) {
        echo json_encode(['success' => false, 'message' => 'This email is already subscribed to our newsletter.']);
        exit;
    }

    // Append and save
    $emails[] = $email;
    $updatedValue = json_encode($emails);
    
    $stmtUpdate = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'newsletter_emails'");
    $stmtUpdate->execute([$updatedValue]);

    echo json_encode(['success' => true, 'message' => 'Successfully joined our VIP newsletter list!']);
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database update error. Please try again.']);
}
?>
