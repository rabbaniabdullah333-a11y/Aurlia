<?php
/* Authentication & Security Management Engine */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate a secure CSRF token
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF token
function validateCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// User Registration Handler
function registerUser($pdo, $name, $email, $password) {
    $name = trim(strip_tags($name));
    $email = trim(filter_var($email, FILTER_VALIDATE_EMAIL));
    
    if (!$email || empty($password)) {
        return ['success' => false, 'message' => 'Invalid email or password inputs.'];
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'This email address is already registered.'];
    }

    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, addresses) VALUES (?, ?, ?, 'customer', '[]')");
    $stmt->execute([$name, $email, $passwordHash]);
    $userId = $pdo->lastInsertId();

    // Add welcome notification
    $welcomeTitle = "Welcome to Aurelia Store";
    $welcomeMsg = "Thank you for registering. Use discount coupon WELCOME10 for 10% off your first purchase.";
    $stmtNotify = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $stmtNotify->execute([$userId, $welcomeTitle, $welcomeMsg]);

    // Log user in
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role'] = 'customer';

    return ['success' => true, 'message' => 'Registration successful.'];
}

// User Login Handler
function loginUser($pdo, $email, $password) {
    $email = trim(filter_var($email, FILTER_VALIDATE_EMAIL));
    if (!$email) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        return ['success' => true, 'message' => 'Login successful.'];
    }

    return ['success' => false, 'message' => 'Invalid email or password combination.'];
}

// User Profile Update
function updateProfile($pdo, $userId, $name, $email, $currentPassword = '', $newPassword = '') {
    $name = trim(strip_tags($name));
    $email = trim(filter_var($email, FILTER_VALIDATE_EMAIL));

    if (!$email || empty($name)) {
        return ['success' => false, 'message' => 'Name and email are required.'];
    }

    // Check email availability
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'This email address is already taken by another account.'];
    }

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    $updatePass = false;
    if (!empty($newPassword)) {
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Verification of your current password failed.'];
        }
        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updatePass = true;
    }

    if ($updatePass) {
        $stmtUpdate = $pdo->prepare("UPDATE users SET name = ?, email = ?, password_hash = ? WHERE id = ?");
        $stmtUpdate->execute([$name, $email, $newPasswordHash, $userId]);
    } else {
        $stmtUpdate = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmtUpdate->execute([$name, $email, $userId]);
    }

    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    return ['success' => true, 'message' => 'Profile updated successfully.'];
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Route Guards
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: dashboard.php?action=login");
        exit;
    }
}

// Route Guard Admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: ../index.php");
        exit;
    }
}

// Page Visitor Tracker Analytics & Activity Logging Helpers

// Log activity to activity_logs table
function logActivity($pdo, $type, $description) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (activity_type, description) VALUES (?, ?)");
        $stmt->execute([$type, $description]);
    } catch (\PDOException $e) {
        // Fail silently
    }
}

// Helper to get visitor IP address
function getVisitorIp() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    return $ip;
}

// Helper to determine Device Type from User Agent
function getDeviceType($userAgent) {
    if (empty($userAgent)) return 'Desktop';
    if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent)) {
        return 'Tablet';
    }
    if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile|iphone|ipad|ipod)/i', $userAgent)) {
        return 'Mobile';
    }
    return 'Desktop';
}

// Helper to determine Browser Name from User Agent
function getBrowserName($userAgent) {
    if (empty($userAgent)) return 'Unknown';
    $browser = "Unknown";
    $browser_array = array(
        '/msie/i'      => 'Internet Explorer',
        '/firefox/i'   => 'Firefox',
        '/safari/i'    => 'Safari',
        '/chrome/i'    => 'Chrome',
        '/edge/i'      => 'Edge',
        '/opera/i'     => 'Opera',
        '/netscape/i'  => 'Netscape',
        '/maxthon/i'   => 'Maxthon',
        '/konqueror/i' => 'Konqueror',
        '/mobile/i'    => 'Handheld Browser'
    );
    foreach ($browser_array as $regex => $value) {
        if (preg_match($regex, $userAgent)) {
            $browser = $value;
        }
    }
    if (preg_match('/chrome/i', $userAgent) && preg_match('/safari/i', $userAgent)) {
        if (preg_match('/edge/i', $userAgent)) {
            $browser = 'Edge';
        } else {
            $browser = 'Chrome';
        }
    } elseif (preg_match('/safari/i', $userAgent) && !preg_match('/chrome/i', $userAgent)) {
        $browser = 'Safari';
    }
    return $browser;
}

// Helper to fetch IP location information
function getIpLocation($ip) {
    $info = ['country' => 'Unknown', 'city' => 'Unknown'];
    if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0 || strpos($ip, '172.16.') === 0) {
        $info['country'] = 'Localhost';
        $info['city'] = 'Local Network';
        return $info;
    }
    
    $url = "http://ip-api.com/json/" . urlencode($ip);
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 2, // 2 seconds timeout
            'header' => "User-Agent: AureliaStore-Analytics/1.0\r\n"
        ]
    ]);
    
    $json = @file_get_contents($url, false, $ctx);
    if ($json) {
        $data = json_decode($json, true);
        if (isset($data['status']) && $data['status'] === 'success') {
            $info['country'] = $data['country'] ?? 'Unknown';
            $info['city'] = $data['city'] ?? 'Unknown';
        }
    }
    return $info;
}

// Page Visitor Tracker Analytics
function trackVisitor($pdo) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Setup helper setting keys if missing
    try {
        $stmtCheck = $pdo->prepare("SELECT id FROM settings WHERE setting_key = ?");
        
        $stmtCheck->execute(['analytics_page_views']);
        if (!$stmtCheck->fetch()) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('analytics_page_views', '0')")->execute();
        }
        
        $stmtCheck->execute(['analytics_total_visitors']);
        if (!$stmtCheck->fetch()) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('analytics_total_visitors', '0')")->execute();
        }
        
        $stmtCheck->execute(['analytics_unique_visitors']);
        if (!$stmtCheck->fetch()) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('analytics_unique_visitors', '0')")->execute();
        }
    } catch (\PDOException $e) {
        // Table settings might not exist or be connected
    }

    // Increment page views on every request
    try {
        $pdo->prepare("UPDATE settings SET setting_value = setting_value + 1 WHERE setting_key = 'analytics_page_views'")->execute();
    } catch (\PDOException $e) {
        // Skip setting update error
    }

    // Check if new visitor session
    if (empty($_SESSION['tracked_visit'])) {
        $_SESSION['tracked_visit'] = true;
        
        $ip = getVisitorIp();
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $device = getDeviceType($ua);
        $browser = getBrowserName($ua);
        $loc = getIpLocation($ip);
        $country = $loc['country'];
        $city = $loc['city'];

        try {
            // Update or insert visitor record in visitors table
            $stmt = $pdo->prepare("SELECT id, total_visits FROM visitors WHERE ip_address = ?");
            $stmt->execute([$ip]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmtUpdate = $pdo->prepare("
                    UPDATE visitors 
                    SET total_visits = total_visits + 1, 
                        visit_date = CURRENT_TIMESTAMP,
                        country = ?,
                        city = ?,
                        device_type = ?,
                        browser = ?
                    WHERE ip_address = ?
                ");
                $stmtUpdate->execute([$country, $city, $device, $browser, $ip]);
                logActivity($pdo, 'Visitor', "Returning visitor from {$country}, {$city} (IP: {$ip}) logged session.");
            } else {
                $stmtInsert = $pdo->prepare("
                    INSERT INTO visitors (ip_address, country, city, device_type, browser, total_visits) 
                    VALUES (?, ?, ?, ?, ?, 1)
                ");
                $stmtInsert->execute([$ip, $country, $city, $device, $browser]);
                logActivity($pdo, 'Visitor', "New visitor from {$country}, {$city} (IP: {$ip}) using {$browser} on {$device}.");
            }

            // Also update settings table analytics counters
            $pdo->prepare("UPDATE settings SET setting_value = setting_value + 1 WHERE setting_key = 'analytics_total_visitors'")->execute();
            
            if (!isset($_COOKIE['aurelia_unique_visitor'])) {
                setcookie('aurelia_unique_visitor', 'active', time() + (86400 * 365), "/"); // 1 year cookie
                $pdo->prepare("UPDATE settings SET setting_value = setting_value + 1 WHERE setting_key = 'analytics_unique_visitors'")->execute();
            }
        } catch (\PDOException $e) {
            // Database visitors table missing or not ready
        }
    }
}
?>
