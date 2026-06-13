<?php
/* Admin Coupons Management Portal */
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

$errorMsg = '';
$successMsg = '';

// 1. Process Coupon Form POST (Add)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_coupon'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $code = trim(strtoupper(strip_tags($_POST['code'])));
        $discountType = trim(strip_tags($_POST['discount_type']));
        $discountValue = (float)$_POST['discount_value'];
        $minSpend = (float)$_POST['min_spend'];
        $expiryDate = trim(strip_tags($_POST['expiry_date']));

        if (empty($code) || $discountValue <= 0 || empty($expiryDate)) {
            $errorMsg = "Coupon Code, value, and expiry date are required.";
        } else {
            try {
                // Check duplicate
                $stmtCheck = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
                $stmtCheck->execute([$code]);
                if ($stmtCheck->fetch()) {
                    $errorMsg = "Coupon code already exists in catalog.";
                } else {
                    $stmtInsert = $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_spend, expiry_date, status) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmtInsert->execute([$code, $discountType, $discountValue, $minSpend, $expiryDate]);
                    header("Location: coupons.php?success=1");
                    exit;
                }
            } catch (\PDOException $e) {
                $errorMsg = "Database write error.";
            }
        }
    }
}

// 2. Handle Toggle Coupon status GET (activate / deactivate)
if ($action === 'toggle' && isset($_GET['toggle_id'])) {
    $toggleId = (int)$_GET['toggle_id'];
    try {
        $pdo->prepare("UPDATE coupons SET status = 1 - status WHERE id = ?")->execute([$toggleId]);
        header("Location: coupons.php?toggled=1");
        exit;
    } catch (\PDOException $e) {
        $errorMsg = "Failed to toggle coupon status.";
    }
}

// 3. Handle Delete Coupon GET
if ($action === 'delete' && isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    try {
        $stmtDelete = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $stmtDelete->execute([$deleteId]);
        header("Location: coupons.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $errorMsg = "Failed to delete coupon.";
    }
}

// Alerts
if (isset($_GET['success']))  $successMsg = "Promo coupon generated successfully.";
if (isset($_GET['deleted']))  $successMsg = "Promo coupon deleted successfully.";
if (isset($_GET['toggled']))  $successMsg = "Coupon status toggled successfully.";

// 3. Fetch all coupons
try {
    $couponsList = $pdo->query("SELECT * FROM coupons ORDER BY expiry_date DESC")->fetchAll();
} catch (\PDOException $e) {
    $couponsList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Coupons Management | Aurelia Admin</title>
  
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

  <?php $activePage = 'coupons'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top toolbar -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Coupon Settings</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Promotions discount manager</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
      
      <!-- List Column -->
      <div class="lg:col-span-2 glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Active Coupons List</h3>
        
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                <th class="py-3.5">Promo Code</th>
                <th>Discount Type</th>
                <th>Discount Value</th>
                <th>Min Spend</th>
                <th>Expiry Date</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($couponsList as $cp): ?>
                <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                  <td class="py-4 font-bold text-amber-500 uppercase"><?php echo htmlspecialchars($cp['code']); ?></td>
                  <td class="font-semibold text-gray-500 uppercase"><?php echo $cp['discount_type']; ?></td>
                  <td class="font-bold text-gray-800 dark:text-gray-200"><?php echo ($cp['discount_type'] === 'percent') ? (int)$cp['discount_value'] . '%' : formatPrice($cp['discount_value']); ?></td>
                  <td class="font-semibold text-gray-500"><?php echo formatPrice($cp['min_spend']); ?> min</td>
                  <td class="font-light text-gray-500"><?php echo $cp['expiry_date']; ?></td>
                  <td>
                    <?php if ($cp['status']): ?>
                      <span class="px-2.5 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold bg-emerald-500 text-white">Active</span>
                    <?php else: ?>
                      <span class="px-2.5 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold bg-stone-500 text-white">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-right space-x-1">
                    <a href="coupons.php?action=toggle&toggle_id=<?php echo $cp['id']; ?>" 
                       class="inline-block p-2 <?php echo $cp['status'] ? 'text-stone-500 hover:bg-stone-500' : 'text-emerald-500 hover:bg-emerald-500'; ?> hover:text-white rounded transition-colors" 
                       title="<?php echo $cp['status'] ? 'Deactivate' : 'Activate'; ?>">
                      <i data-lucide="<?php echo $cp['status'] ? 'toggle-right' : 'toggle-left'; ?>" class="w-4 h-4"></i>
                    </a>
                    <a href="coupons.php?action=delete&delete_id=<?php echo $cp['id']; ?>" onclick="return confirm('Delete this coupon?')" class="inline-block p-2 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add Coupon Form Column -->
      <div>
        <div class="glass-morphism rounded-xl border border-opacity-10 p-6 sticky top-28">
          <h3 class="text-lg font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200 font-bold">Generate Coupon</h3>
          
          <form method="POST" action="coupons.php?action=list" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Promo Code (uppercase)</label>
              <input type="text" name="code" required placeholder="e.g. Bespoke30" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 uppercase">
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Discount Type</label>
                <select name="discount_type" required class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-bold">
                  <option value="percent">Percent (%)</option>
                  <option value="flat">Flat (PKR)</option>
                </select>
              </div>
              <div>
                <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Discount Value</label>
                <input type="number" step="0.01" name="discount_value" required placeholder="30 or 150" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
              </div>
            </div>

            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Min Spend (PKR)</label>
              <input type="number" step="0.01" name="min_spend" required value="0" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-bold">
            </div>

            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Expiry Date</label>
              <input type="date" name="expiry_date" required class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-bold">
            </div>

            <button type="submit" name="save_coupon" class="w-full py-3 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shine-hover shadow-lg">Save Coupon</button>
          </form>
        </div>
      </div>

    </div>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
