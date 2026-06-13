<?php
/* Admin Orders Management Portal */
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
$orderId = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';

$errorMsg = '';
$successMsg = '';

// 1. Handle Status Change POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && !empty($orderId)) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $status = trim(strip_tags($_POST['order_status']));
        $validStatuses = ['Pending', 'Paid', 'Shipped', 'Delivered', 'Cancelled'];

        if (in_array($status, $validStatuses)) {
            try {
                // Update Order Status
                $stmtUpdate = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmtUpdate->execute([$status, $orderId]);
                
                // Fetch customer email
                $stmtCust = $pdo->prepare("SELECT user_id, customer_name FROM orders WHERE id = ?");
                $stmtCust->execute([$orderId]);
                $ordRow = $stmtCust->fetch();

                if ($ordRow && $ordRow['user_id']) {
                    // Send User System Notification alert
                    $notifyTitle = "Order Status Update: {$status}";
                    $notifyMsg = "Dear {$ordRow['customer_name']}, your order {$orderId} has been updated to {$status}.";
                    $stmtNotify = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
                    $stmtNotify->execute([$ordRow['user_id'], $notifyTitle, $notifyMsg]);
                }

                $successMsg = "Order status updated to '{$status}' successfully.";
            } catch (\PDOException $e) {
                $errorMsg = "Failed to update order status.";
            }
        }
    }
}

// 2. Fetch Single Order Details (for invoice view modal or sub-panel)
$activeOrder = null;
$activeItems = [];
if (!empty($orderId)) {
    $stmtGet = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmtGet->execute([$orderId]);
    $activeOrder = $stmtGet->fetch();

    if ($activeOrder) {
        $stmtItems = $pdo->prepare("
            SELECT oi.*, p.title as product_title 
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $stmtItems->execute([$orderId]);
        $activeItems = $stmtItems->fetchAll();
    }
}

// 3. Fetch all orders for list table view
try {
    $ordersList = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
} catch (\PDOException $e) {
    $ordersList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orders Management | Aurelia Admin</title>
  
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

  <?php $activePage = 'orders'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top toolbar -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Order Management</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Customer Orders Processing</p>
      </div>
      
      <?php if ($action === 'view'): ?>
        <a href="orders.php" class="px-6 py-2.5 border border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white rounded text-xs uppercase tracking-widest font-bold transition-all shadow-lg flex items-center space-x-2">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Back to List</span>
        </a>
      <?php endif; ?>
    </header>

    <!-- Feedback alerts -->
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

    <!-- Action views routing -->
    <?php if ($action === 'list'): ?>
      
      <!-- Orders List Table View -->
      <section class="glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Customer Purchases</h3>
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                <th class="py-3.5">Order ID</th>
                <th>Name</th>
                <th>Payment</th>
                <th>Address</th>
                <th>Phone</th>
                <th>Total Value</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ordersList as $ord): 
                  $statusColor = 'bg-stone-500 text-white';
                  if ($ord['status'] === 'Paid' || $ord['status'] === 'Delivered') $statusColor = 'bg-emerald-500 text-white';
                  if ($ord['status'] === 'Cancelled') $statusColor = 'bg-red-500 text-white';
              ?>
                <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                  <td class="py-4 font-bold text-amber-500"><?php echo $ord['id']; ?></td>
                  <td class="font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                  <td class="font-semibold text-gray-400"><?php echo $ord['payment_method']; ?></td>
                  <td class="font-light text-gray-500"><?php echo htmlspecialchars(substr($ord['shipping_address'], 0, 30)); ?>...</td>
                  <td class="font-light text-gray-500"><?php echo htmlspecialchars($ord['phone']); ?></td>
                  <td class="font-bold text-amber-500"><?php echo formatPrice($ord['total']); ?></td>
                  <td><span class="px-2.5 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold <?php echo $statusColor; ?>"><?php echo $ord['status']; ?></span></td>
                  <td class="text-right">
                    <a href="orders.php?action=view&order_id=<?php echo $ord['id']; ?>" class="px-3 py-1.5 bg-stone-100 hover:bg-amber-500 dark:bg-stone-900 dark:hover:bg-amber-500 hover:text-white rounded transition-colors text-[9px] uppercase tracking-wider font-bold">Process</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($action === 'view' && $activeOrder): ?>
      
      <!-- Order processing & Invoice Details View -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
        
        <!-- Details Column -->
        <div class="lg:col-span-2 glass-morphism rounded-xl border border-opacity-10 p-6 md:p-8">
          <h3 class="text-xl font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Bespoke Invoice Items</h3>
          
          <div class="space-y-4">
            <?php foreach ($activeItems as $item): ?>
              <div class="flex justify-between items-center text-xs border-b border-gray-400 border-opacity-5 pb-3">
                <div>
                  <h4 class="font-bold text-gray-800 dark:text-gray-200 text-sm"><?php echo htmlspecialchars($item['product_title']); ?></h4>
                  <p class="text-[9px] text-gray-400 uppercase tracking-widest mt-0.5">Color: <?php echo htmlspecialchars($item['color']); ?> &nbsp;|&nbsp; Size: <?php echo htmlspecialchars($item['size']); ?></p>
                </div>
                <div class="text-right">
                  <span class="font-bold text-gray-900 dark:text-white"><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
                  <p class="text-[9px] text-gray-400 mt-0.5"><?php echo formatPrice($item['price']); ?> x <?php echo $item['quantity']; ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="space-y-3 text-xs font-semibold text-gray-600 dark:text-gray-400 pb-6 border-b border-gray-400 border-opacity-10 pt-6">
            <div class="flex justify-between">
              <span>Subtotal</span>
              <span class="text-gray-950 dark:text-white font-bold"><?php echo formatPrice($activeOrder['subtotal']); ?></span>
            </div>
            <?php if ($activeOrder['discount'] > 0): ?>
              <div class="flex justify-between text-emerald-500">
                <span>Discount Applied</span>
                <span class="font-bold">- <?php echo formatPrice($activeOrder['discount']); ?></span>
              </div>
            <?php endif; ?>
            <div class="flex justify-between">
              <span>Shipping & Handling</span>
              <span class="text-gray-950 dark:text-white font-bold"><?php echo formatPrice($activeOrder['shipping']); ?></span>
            </div>
          </div>

          <div class="flex justify-between items-center py-6 text-gray-950 dark:text-white">
            <span class="text-sm font-serif uppercase tracking-wider">Total Value</span>
            <span class="text-2xl font-bold text-amber-500"><?php echo formatPrice($activeOrder['total']); ?></span>
          </div>
        </div>

        <!-- Processing controls Column -->
        <div>
          <div class="glass-morphism rounded-xl border border-opacity-10 p-6 sticky top-28 space-y-6">
            <h3 class="text-lg font-serif uppercase tracking-wider border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200 font-bold">Process order</h3>
            
            <div>
              <p class="text-[9px] text-gray-400 uppercase tracking-wider font-bold mb-1">Customer Info:</p>
              <p class="text-xs font-bold"><?php echo htmlspecialchars($activeOrder['customer_name']); ?></p>
              <p class="text-xs text-gray-500 mt-1 font-light"><?php echo htmlspecialchars($activeOrder['shipping_address']); ?></p>
              <p class="text-xs text-gray-500 mt-1 font-light">Phone: <?php echo htmlspecialchars($activeOrder['phone']); ?></p>
              <p class="text-xs text-gray-500 mt-1 font-light">Email: <?php echo htmlspecialchars($activeOrder['customer_email']); ?></p>
            </div>

            <hr class="border-opacity-10 border-gray-400">

            <form method="POST" action="orders.php?action=view&order_id=<?php echo $activeOrder['id']; ?>" class="space-y-4">
              <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
              
              <div>
                <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Order Status Track</label>
                <select name="order_status" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-bold">
                  <option value="Pending" <?php echo ($activeOrder['status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                  <option value="Paid" <?php echo ($activeOrder['status'] === 'Paid') ? 'selected' : ''; ?>>Paid</option>
                  <option value="Shipped" <?php echo ($activeOrder['status'] === 'Shipped') ? 'selected' : ''; ?>>Shipped</option>
                  <option value="Delivered" <?php echo ($activeOrder['status'] === 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
                  <option value="Cancelled" <?php echo ($activeOrder['status'] === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
              </div>

              <button type="submit" name="update_status" class="w-full py-3 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shadow-lg shine-hover">Update Status</button>
            </form>
          </div>
        </div>

      </div>

    <?php endif; ?>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
