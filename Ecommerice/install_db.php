<?php
/* Database Migration & Table Setup Script */
header('Content-Type: text/plain');

require_once 'includes/db.php';

echo "Starting database setup...\n";

try {
    // 1. Create Visitors Table
    $sqlVisitors = "CREATE TABLE IF NOT EXISTS `visitors` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ip_address` VARCHAR(45) NOT NULL UNIQUE,
        `country` VARCHAR(100) DEFAULT 'Unknown',
        `city` VARCHAR(100) DEFAULT 'Unknown',
        `device_type` VARCHAR(50) DEFAULT 'Unknown',
        `browser` VARCHAR(100) DEFAULT 'Unknown',
        `visit_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `total_visits` INT DEFAULT 1
    ) ENGINE=InnoDB;";
    $pdo->exec($sqlVisitors);
    echo "✓ Visitors table is ready.\n";

    // 2. Create Media Gallery Table
    $sqlMedia = "CREATE TABLE IF NOT EXISTS `media_gallery` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `media_type` ENUM('image', 'video') NOT NULL,
        `file_path` VARCHAR(255) NOT NULL,
        `title` VARCHAR(150) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;";
    $pdo->exec($sqlMedia);
    echo "✓ Media Gallery table is ready.\n";

    // 3. Create Contact Messages Table
    $sqlContact = "CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL,
        `phone` VARCHAR(30) DEFAULT NULL,
        `subject` VARCHAR(255) DEFAULT NULL,
        `message` TEXT NOT NULL,
        `status` ENUM('Unread', 'Read', 'Replied') DEFAULT 'Unread',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;";
    $pdo->exec($sqlContact);
    echo "✓ Contact Messages table is ready.\n";

    // 4. Create Address Information Table
    $sqlAddress = "CREATE TABLE IF NOT EXISTS `address_information` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT DEFAULT NULL,
        `country` VARCHAR(100) NOT NULL,
        `province_state` VARCHAR(100) NOT NULL,
        `city` VARCHAR(100) NOT NULL,
        `area` VARCHAR(100) NOT NULL,
        `house_number` VARCHAR(50) NOT NULL,
        `street_number` VARCHAR(50) NOT NULL,
        `postal_code` VARCHAR(20) NOT NULL,
        `complete_address` TEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;";
    $pdo->exec($sqlAddress);
    echo "✓ Address Information table is ready.\n";

    // 5. Create Activity Logs Table
    $sqlLogs = "CREATE TABLE IF NOT EXISTS `activity_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `activity_type` VARCHAR(100) NOT NULL,
        `description` TEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;";
    $pdo->exec($sqlLogs);
    echo "✓ Activity Logs table is ready.\n";

    // Ensure uploads/gallery directory exists
    $uploadDir = __DIR__ . '/uploads/gallery';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        echo "✓ Created gallery uploads directory: uploads/gallery\n";
    } else {
        echo "✓ Gallery uploads directory already exists.\n";
    }

    // Seed initial activity log
    $stmtCheckLogs = $pdo->query("SELECT COUNT(*) FROM activity_logs");
    if ((int)$stmtCheckLogs->fetchColumn() === 0) {
        $stmtSeedLog = $pdo->prepare("INSERT INTO activity_logs (activity_type, description) VALUES (?, ?)");
        $stmtSeedLog->execute(['System', 'Database installation completed successfully and tables initialized.']);
        echo "✓ Seeded initial activity log.\n";
    }

    echo "Database setup completed successfully!\n";

} catch (\PDOException $e) {
    echo "Error setting up database: " . $e->getMessage() . "\n";
}
?>
