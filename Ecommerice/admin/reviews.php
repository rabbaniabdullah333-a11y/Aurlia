<?php
/* Admin Reviews Management Portal */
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
$revId = isset($_GET['review_id']) ? (int)$_GET['review_id'] : 0;

$errorMsg = '';
$successMsg = '';

// 1. Toggle Review Status GET
if ($action === 'toggle' && $revId > 0) {
    try {
        // Fetch current status
        $stmtStatus = $pdo->prepare("SELECT status, product_id FROM reviews WHERE id = ?");
        $stmtStatus->execute([$revId]);
        $revRow = $stmtStatus->fetch();

        if ($revRow) {
            $newStatus = ($revRow['status'] === 'Approved') ? 'Pending' : 'Approved';
            $stmtUpdate = $pdo->prepare("UPDATE reviews SET status = ? WHERE id = ?");
            $stmtUpdate->execute([$newStatus, $revId]);

            // Re-calculate average product rating
            $productId = $revRow['product_id'];
            $stmtAvg = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE product_id = ? AND status = 'Approved'");
            $stmtAvg->execute([$productId]);
            $avgRating = (float)$stmtAvg->fetchColumn() ?: 5.0;

            $stmtUpdateProd = $pdo->prepare("UPDATE products SET rating = ? WHERE id = ?");
            $stmtUpdateProd->execute([$avgRating, $productId]);

            header("Location: reviews.php?success=1");
            exit;
        }
    } catch (\PDOException $e) {
        $errorMsg = "Failed to toggle review status.";
    }
}

// 2. Handle Delete Review GET
if ($action === 'delete' && $revId > 0) {
    try {
        $stmtStatus = $pdo->prepare("SELECT product_id FROM reviews WHERE id = ?");
        $stmtStatus->execute([$revId]);
        $productId = $stmtStatus->fetchColumn();

        $stmtDelete = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmtDelete->execute([$revId]);

        // Re-calculate average product rating
        if ($productId) {
            $stmtAvg = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE product_id = ? AND status = 'Approved'");
            $stmtAvg->execute([$productId]);
            $avgRating = (float)$stmtAvg->fetchColumn() ?: 5.0;

            $stmtUpdateProd = $pdo->prepare("UPDATE products SET rating = ? WHERE id = ?");
            $stmtUpdateProd->execute([$avgRating, $productId]);
        }

        header("Location: reviews.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $errorMsg = "Failed to delete review.";
    }
}

// Alerts
if (isset($_GET['success'])) $successMsg = "Review status toggled successfully.";
if (isset($_GET['deleted'])) $successMsg = "Review deleted successfully.";

// 3. Fetch all reviews joining with products
try {
    $reviewsList = $pdo->query("
        SELECT r.*, p.title as product_title 
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        ORDER BY r.created_at DESC
    ")->fetchAll();
} catch (\PDOException $e) {
    $reviewsList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reviews Management | Aurelia Admin</title>
  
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
  <script>(function(){var t=localStorage.getItem('luxury_theme')||'dark';document.documentElement.className='';if(t==='dark')document.documentElement.classList.add('dark');if(t==='blue')document.documentElement.classList.add('blue');})();</script>
</head>
<body class="bg-stone-50 dark:bg-stone-950 min-h-screen flex text-gray-800 dark:text-gray-200">

  <?php $activePage = 'reviews'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top toolbar -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Review Moderation</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Moderate Product Feedbacks</p>
      </div>
    </header>

    <!-- Alerts -->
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

    <!-- Table List -->
    <section class="glass-morphism rounded-xl border border-opacity-10 p-6">
      <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Customer Reviews Feed</h3>
      
      <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
          <thead>
            <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
              <th class="py-3.5">Product</th>
              <th>Customer Name</th>
              <th>Rating</th>
              <th class="w-1/3">Comment</th>
              <th>Date</th>
              <th>Status</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reviewsList as $rev): 
                $statusColor = ($rev['status'] === 'Approved') ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white';
            ?>
              <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                <td class="py-4 font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($rev['product_title']); ?></td>
                <td class="font-semibold text-gray-500"><?php echo htmlspecialchars($rev['name']); ?></td>
                <td class="text-amber-500 font-bold">
                  <?php for($i=0;$i<$rev['rating'];$i++): ?><i data-lucide="star" class="w-3.5 h-3.5 fill-current inline"></i><?php endfor; ?>
                </td>
                <td class="font-light text-gray-500 leading-relaxed"><?php echo htmlspecialchars($rev['comment']); ?></td>
                <td class="text-gray-400 font-light"><?php echo date('Y-m-d', strtotime($rev['created_at'])); ?></td>
                <td><span class="px-2.5 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold <?php echo $statusColor; ?>"><?php echo $rev['status']; ?></span></td>
                <td class="text-right space-x-2">
                  <a href="reviews.php?action=toggle&review_id=<?php echo $rev['id']; ?>" class="inline-block px-3 py-1.5 bg-stone-100 hover:bg-amber-500 dark:bg-stone-900 dark:hover:bg-amber-500 hover:text-white rounded transition-colors text-[9px] uppercase tracking-wider font-bold"><?php echo ($rev['status'] === 'Approved') ? 'Block' : 'Approve'; ?></a>
                  <a href="reviews.php?action=delete&review_id=<?php echo $rev['id']; ?>" onclick="return confirm('Delete this review permanently?')" class="inline-block p-2 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors" title="Delete Review"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
