<?php
/* Admin Shipping Management Portal */
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Auto-login as admin - no password required
if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Admin';
    $_SESSION['user_email'] = 'admin@aurelia.com';
    $_SESSION['user_role'] = 'admin';
}

$errorMsg   = '';
$successMsg = '';
$action     = $_GET['action'] ?? 'list';

// 1. Handle Delete shipping record
if ($action === 'delete' && isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    try {
        $pdo->prepare("DELETE FROM shipping WHERE id = ?")->execute([$deleteId]);
        header("Location: shipping.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $errorMsg = "Deletion failed. The record may be in use.";
    }
}

// 2. Handle Save shipping record POST (Add or Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shipping'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $orderId         = trim(strip_tags($_POST['order_id']));
        $carrier         = trim(strip_tags($_POST['carrier']));
        $trackingNumber  = trim(strip_tags($_POST['tracking_number']));
        $estimatedDate   = !empty($_POST['estimated_delivery']) ? trim($_POST['estimated_delivery']) : null;
        $currentStatus   = trim(strip_tags($_POST['current_status']));
        $notes           = trim(strip_tags($_POST['notes'] ?? ''));
        $editShipId      = (int)($_POST['edit_ship_id'] ?? 0);

        $validStatuses = ['Label Created', 'In Transit', 'Out for Delivery', 'Delivered', 'Exception'];

        if (empty($orderId) || empty($carrier) || empty($trackingNumber) || !in_array($currentStatus, $validStatuses)) {
            $errorMsg = "Order, carrier, tracking number, and a valid status are required.";
        } else {
            try {
                // Verify order exists
                $stmtOrd = $pdo->prepare("SELECT id FROM orders WHERE id = ?");
                $stmtOrd->execute([$orderId]);
                if (!$stmtOrd->fetch()) {
                    $errorMsg = "Order ID '{$orderId}' was not found in the system.";
                } else {
                    if ($editShipId > 0) {
                        // UPDATE existing shipping record
                        $stmtSave = $pdo->prepare("
                            UPDATE shipping 
                            SET order_id = ?, carrier = ?, tracking_number = ?, estimated_delivery = ?, current_status = ?, notes = ?
                            WHERE id = ?
                        ");
                        $stmtSave->execute([$orderId, $carrier, $trackingNumber, $estimatedDate, $currentStatus, $notes, $editShipId]);
                        $successMsg = "Shipping record updated successfully.";
                    } else {
                        // INSERT new shipping record
                        $stmtSave = $pdo->prepare("
                            INSERT INTO shipping (order_id, carrier, tracking_number, estimated_delivery, current_status, notes)
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmtSave->execute([$orderId, $carrier, $trackingNumber, $estimatedDate, $currentStatus, $notes]);
                        $successMsg = "Shipping record added successfully.";
                    }

                    // Auto-sync order status based on shipping status
                    $orderStatusMap = [
                        'Label Created'     => 'Paid',
                        'In Transit'        => 'Shipped',
                        'Out for Delivery'  => 'Shipped',
                        'Delivered'         => 'Delivered',
                        'Exception'         => 'Shipped',
                    ];
                    $newOrderStatus = $orderStatusMap[$currentStatus] ?? null;
                    if ($newOrderStatus) {
                        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newOrderStatus, $orderId]);
                    }

                    header("Location: shipping.php?success=1");
                    exit;
                }
            } catch (\PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Load record for editing (pre-fill form)
$editRecord = null;
$editShipId = (int)($_GET['edit_id'] ?? 0);
if ($editShipId > 0) {
    $stmtEdit = $pdo->prepare("SELECT * FROM shipping WHERE id = ?");
    $stmtEdit->execute([$editShipId]);
    $editRecord = $stmtEdit->fetch();
}

// Alert params
if (isset($_GET['success']))  $successMsg = "Shipping record saved successfully.";
if (isset($_GET['deleted']))  $successMsg = "Shipping record deleted successfully.";

// Fetch all orders for the dropdown
try {
    $ordersList = $pdo->query("SELECT id, customer_name, status FROM orders ORDER BY created_at DESC")->fetchAll();
} catch (\PDOException $e) {
    $ordersList = [];
}

// Fetch all shipping records with order join
try {
    $shippingList = $pdo->query("
        SELECT s.*, o.customer_name, o.customer_email, o.status as order_status
        FROM shipping s
        JOIN orders o ON s.order_id = o.id
        ORDER BY s.updated_at DESC
    ")->fetchAll();
} catch (\PDOException $e) {
    $shippingList = [];
}

$statusColors = [
    'Label Created'    => 'bg-stone-500 text-white',
    'In Transit'       => 'bg-blue-500 text-white',
    'Out for Delivery' => 'bg-amber-500 text-white',
    'Delivered'        => 'bg-emerald-500 text-white',
    'Exception'        => 'bg-red-500 text-white',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shipping Management | Aurelia Admin</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: { gold: { light: '#F3E5AB', DEFAULT: '#D4AF37', dark: '#AA7C11' } }
        }
      }
    }
  </script>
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

  <?php $activePage = 'shipping'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">

    <!-- Page Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Shipping Management</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Carrier Tracking & Dispatch Control</p>
      </div>
    </header>

    <!-- Alerts -->
    <?php if (!empty($successMsg)): ?>
      <div class="bg-emerald-950 border border-emerald-500 text-emerald-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold flex items-center space-x-2">
        <i data-lucide="check-circle" class="w-4 h-4"></i><span><?= htmlspecialchars($successMsg) ?></span>
      </div>
    <?php endif; ?>
    <?php if (!empty($errorMsg)): ?>
      <div class="bg-red-950 border border-red-500 text-red-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold flex items-center space-x-2">
        <i data-lucide="alert-triangle" class="w-4 h-4"></i><span><?= htmlspecialchars($errorMsg) ?></span>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">

      <!-- Shipping Records Table -->
      <div class="lg:col-span-2 glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6 flex items-center space-x-2">
          <i data-lucide="truck" class="w-4 h-4"></i>
          <span>Active Shipments (<?= count($shippingList) ?>)</span>
        </h3>

        <?php if (empty($shippingList)): ?>
          <div class="text-center py-16 text-gray-400">
            <i data-lucide="package-open" class="w-12 h-12 mx-auto mb-3 opacity-30"></i>
            <p class="text-xs uppercase tracking-widest font-semibold">No shipping records yet.</p>
            <p class="text-[10px] mt-1 font-light">Use the form to add tracking for an order.</p>
          </div>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
              <thead>
                <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                  <th class="py-3.5">Order</th>
                  <th>Customer</th>
                  <th>Carrier</th>
                  <th>Tracking #</th>
                  <th>ETA</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($shippingList as $ship): ?>
                  <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                    <td class="py-3.5 font-bold text-amber-500">
                      <a href="orders.php?action=view&order_id=<?= htmlspecialchars($ship['order_id']) ?>" class="hover:underline">
                        <?= htmlspecialchars($ship['order_id']) ?>
                      </a>
                    </td>
                    <td class="font-semibold text-gray-700 dark:text-gray-300"><?= htmlspecialchars($ship['customer_name']) ?></td>
                    <td class="font-semibold text-gray-500"><?= htmlspecialchars($ship['carrier']) ?></td>
                    <td class="font-mono text-gray-600 dark:text-gray-400 text-[10px]"><?= htmlspecialchars($ship['tracking_number']) ?></td>
                    <td class="font-light text-gray-500"><?= $ship['estimated_delivery'] ? date('M d, Y', strtotime($ship['estimated_delivery'])) : '—' ?></td>
                    <td>
                      <span class="px-2.5 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold <?= $statusColors[$ship['current_status']] ?? 'bg-stone-400 text-white' ?>">
                        <?= htmlspecialchars($ship['current_status']) ?>
                      </span>
                    </td>
                    <td class="text-right space-x-1">
                      <a href="shipping.php?edit_id=<?= $ship['id'] ?>"
                         class="inline-block p-2 text-amber-500 hover:bg-amber-500 hover:text-white rounded transition-colors"
                         title="Edit">
                        <i data-lucide="edit" class="w-4 h-4"></i>
                      </a>
                      <a href="shipping.php?action=delete&delete_id=<?= $ship['id'] ?>"
                         onclick="return confirm('Delete this shipping record?')"
                         class="inline-block p-2 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors"
                         title="Delete">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Add / Edit Shipping Form -->
      <div>
        <div class="glass-morphism rounded-xl border border-opacity-10 p-6 sticky top-8">
          <h3 class="text-lg font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200 font-bold">
            <?= $editRecord ? 'Edit Shipment' : 'Add Shipment' ?>
          </h3>

          <form method="POST" action="shipping.php" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            <input type="hidden" name="edit_ship_id" value="<?= $editRecord ? $editRecord['id'] : 0 ?>">

            <!-- Order Selection -->
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Order ID</label>
              <select name="order_id" required
                class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-semibold">
                <option value="">— Select Order —</option>
                <?php foreach ($ordersList as $ord):
                    $sel = ($editRecord && $editRecord['order_id'] === $ord['id']) ? 'selected' : '';
                ?>
                  <option value="<?= htmlspecialchars($ord['id']) ?>" <?= $sel ?>>
                    <?= htmlspecialchars($ord['id']) ?> — <?= htmlspecialchars($ord['customer_name']) ?> (<?= $ord['status'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Carrier -->
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Carrier / Courier</label>
              <input type="text" name="carrier" required
                placeholder="e.g. DHL Express, FedEx, TCS"
                value="<?= $editRecord ? htmlspecialchars($editRecord['carrier']) : '' ?>"
                class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>

            <!-- Tracking Number -->
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Tracking Number</label>
              <input type="text" name="tracking_number" required
                placeholder="e.g. 1Z999AA10123456784"
                value="<?= $editRecord ? htmlspecialchars($editRecord['tracking_number']) : '' ?>"
                class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 font-mono text-gray-700 dark:text-gray-300">
            </div>

            <!-- Estimated Delivery -->
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Estimated Delivery Date</label>
              <input type="date" name="estimated_delivery"
                value="<?= $editRecord ? htmlspecialchars($editRecord['estimated_delivery'] ?? '') : '' ?>"
                class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-semibold">
            </div>

            <!-- Status -->
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Shipping Status</label>
              <select name="current_status" required
                class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-bold">
                <?php foreach (array_keys($statusColors) as $st):
                    $sel = ($editRecord && $editRecord['current_status'] === $st) ? 'selected' : '';
                ?>
                  <option value="<?= $st ?>" <?= $sel ?>><?= $st ?></option>
                <?php endforeach; ?>
              </select>
              <p class="text-[9px] text-gray-400 mt-1.5 font-light">Changing status auto-syncs the order status.</p>
            </div>

            <!-- Notes -->
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Internal Notes (optional)</label>
              <textarea name="notes" rows="3"
                placeholder="e.g. Fragile — handle with care. Customs cleared."
                class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 resize-none"><?= $editRecord ? htmlspecialchars($editRecord['notes'] ?? '') : '' ?></textarea>
            </div>

            <button type="submit" name="save_shipping"
              class="w-full py-3 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shadow-lg flex items-center justify-center space-x-2">
              <i data-lucide="save" class="w-4 h-4"></i>
              <span><?= $editRecord ? 'Update Shipment' : 'Save Shipment' ?></span>
            </button>

            <?php if ($editRecord): ?>
              <a href="shipping.php"
                class="block w-full py-2.5 text-center border border-gray-400 border-opacity-20 text-gray-500 hover:border-amber-500 hover:text-amber-500 rounded text-xs uppercase tracking-wider font-bold transition-all">
                Cancel Edit
              </a>
            <?php endif; ?>
          </form>
        </div>
      </div>

    </div>
  </main>

  <script>
    if (window.lucide) { window.lucide.createIcons(); }
  </script>
</body>
</html>
