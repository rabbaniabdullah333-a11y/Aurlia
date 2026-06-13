<?php
/* Admin Contact Messages Inbox Portal */
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Auto-login as admin - no password required
if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Admin';
    $_SESSION['user_email'] = 'admin@aurelia.com';
    $_SESSION['user_role'] = 'admin';
}

$action = $_GET['action'] ?? 'list';
$messageId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$errorMsg = '';
$successMsg = '';

// 1. Process Actions (Toggle Read Status or Delete)
if ($action === 'toggle_read' && $messageId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT status FROM contact_messages WHERE id = ?");
        $stmt->execute([$messageId]);
        $currentStatus = $stmt->fetchColumn();

        if ($currentStatus) {
            $newStatus = ($currentStatus === 'Read') ? 'Unread' : 'Read';
            $stmtUpdate = $pdo->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
            $stmtUpdate->execute([$newStatus, $messageId]);
            
            logActivity($pdo, 'Contact', "Marked contact message ID {$messageId} as {$newStatus}");
            $successMsg = "Message marked as {$newStatus} successfully.";
        }
    } catch (\PDOException $e) {
        $errorMsg = "Failed to toggle read status.";
    }
    $action = 'list';
}

if ($action === 'delete' && $messageId > 0) {
    try {
        // Fetch to log detail
        $stmtDetails = $pdo->prepare("SELECT name, email FROM contact_messages WHERE id = ?");
        $stmtDetails->execute([$messageId]);
        $msgRow = $stmtDetails->fetch();
        
        if ($msgRow) {
            $stmtDelete = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmtDelete->execute([$messageId]);
            
            logActivity($pdo, 'Contact', "Deleted contact message ID {$messageId} from {$msgRow['name']} ({$msgRow['email']})");
            $successMsg = "Message deleted successfully.";
        }
    } catch (\PDOException $e) {
        $errorMsg = "Deletion failed.";
    }
    $action = 'list';
}

// 2. Fetch Messages
try {
    $stmtMsgs = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
    $messagesList = $stmtMsgs->fetchAll();
} catch (\PDOException $e) {
    $messagesList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Message Inbox | Aurelia Admin</title>
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            gold: {
              light: '#F3E5AB',
              DEFAULT: '#D4AF37',
              dark: '#AA7C11',
            }
          }
        }
      }
    }
  </script>

  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="../assets/css/style.css">

  <!-- Inline theme initializer — prevents FOUC -->
  <script>
    (function() {
      var t = localStorage.getItem('luxury_theme') || 'dark';
      document.documentElement.className = '';
      if (t === 'dark') document.documentElement.classList.add('dark');
      if (t === 'blue') document.documentElement.classList.add('blue');
    })();
  </script>
</head>
<body class="bg-stone-50 dark:bg-stone-950 min-h-screen flex text-gray-800 dark:text-gray-200">

  <?php $activePage = 'messages'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top toolbar -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Atelier Message Inbox</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Customer Assistance Inbox</p>
      </div>
      
      <div class="text-xs uppercase tracking-widest font-bold text-gray-400">
        Inbox Submissions: <span class="text-amber-500 font-extrabold text-sm ml-1"><?php echo count($messagesList); ?></span>
      </div>
    </header>

    <!-- Feedback messages -->
    <?php if (!empty($successMsg)): ?>
      <div class="bg-emerald-950 border border-emerald-500 text-emerald-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
        <?php echo $successMsg; ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($errorMsg)): ?>
      <div class="bg-red-950 border border-red-500 text-red-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
        <?php echo $errorMsg; ?>
      </div>
    <?php endif; ?>

    <!-- Inbox List -->
    <section class="space-y-6">
      <?php if (empty($messagesList)): ?>
        <div class="glass-morphism rounded-xl border border-opacity-10 p-12 text-center text-gray-500 text-xs font-semibold">
          <i data-lucide="mail-open" class="w-12 h-12 mx-auto text-gray-300 mb-4"></i>
          Your concierge inbox is completely empty.
        </div>
      <?php else: ?>
        <?php foreach ($messagesList as $msg): 
            $isUnread = ($msg['status'] === 'Unread');
            $cardClass = $isUnread 
                ? 'border-amber-500 border bg-amber-500 bg-opacity-5' 
                : 'border-gray-400 border-opacity-10 border';
        ?>
          <div class="glass-morphism rounded-xl p-6 transition-all hover:scale-[1.005] <?php echo $cardClass; ?>">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-gray-400 border-opacity-10 pb-3 mb-4 text-xs font-bold">
              <div>
                <span class="text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($msg['name']); ?></span>
                <span class="text-gray-400 font-light ml-1">&lt;<?php echo htmlspecialchars($msg['email']); ?>&gt;</span>
                <?php if (!empty($msg['phone'])): ?>
                  <span class="text-gray-500 font-light ml-2">Phone: <?php echo htmlspecialchars($msg['phone']); ?></span>
                <?php endif; ?>
              </div>
              <div class="flex items-center space-x-3 mt-2 sm:mt-0">
                <span class="text-gray-400 font-light"><?php echo date('Y-m-d H:i', strtotime($msg['created_at'])); ?></span>
                <span class="px-2 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold <?php echo $isUnread ? 'bg-amber-500 text-white animate-pulse' : 'bg-stone-500 text-white'; ?>">
                  <?php echo $msg['status']; ?>
                </span>
              </div>
            </div>

            <!-- Subject & Content -->
            <div class="space-y-3 mb-4">
              <h4 class="text-sm font-serif uppercase tracking-wider text-amber-500 font-bold"><?php echo htmlspecialchars($msg['subject'] ?: '(No Subject)'); ?></h4>
              <p class="text-xs leading-relaxed font-light text-gray-600 dark:text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($msg['message']); ?></p>
            </div>

            <!-- Actions Buttons -->
            <div class="flex justify-end space-x-4 border-t border-gray-400 border-opacity-10 pt-3 text-[10px] uppercase font-bold tracking-wider">
              <a href="messages.php?action=toggle_read&id=<?php echo $msg['id']; ?>" class="flex items-center space-x-1.5 text-amber-500 hover:underline">
                <i data-lucide="<?php echo $isUnread ? 'eye' : 'eye-off'; ?>" class="w-3.5 h-3.5"></i>
                <span>Mark as <?php echo $isUnread ? 'Read' : 'Unread'; ?></span>
              </a>
              <a href="messages.php?action=delete&id=<?php echo $msg['id']; ?>" onclick="return confirm('DANGER: Delete this message submission permanently. Proceed?')" class="flex items-center space-x-1.5 text-red-500 hover:underline">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                <span>Delete message</span>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
