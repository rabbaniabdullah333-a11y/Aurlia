<?php
/* Customer Auth & Account Dashboard Page */
require_once 'includes/db.php';
require_once 'includes/auth.php';

$action = $_GET['action'] ?? '';
$activeTab = $_GET['tab'] ?? 'profile';

// Handle Logout
if ($action === 'logout') {
    logoutUser();
    header("Location: index.php");
    exit;
}

$errorMsg = '';
$successMsg = '';

// Handle Login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "CSRF verification failed. Security alert.";
    } else {
        $res = loginUser($pdo, $_POST['email'], $_POST['password']);
        if ($res['success']) {
            header("Location: dashboard.php");
            exit;
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Handle Register POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "CSRF verification failed. Security alert.";
    } else {
        $res = registerUser($pdo, $_POST['name'], $_POST['email'], $_POST['password']);
        if ($res['success']) {
            header("Location: dashboard.php");
            exit;
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Handle Profile Updates POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile']) && isLoggedIn()) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "CSRF verification failed. Security alert.";
    } else {
        $res = updateProfile(
            $pdo, 
            $_SESSION['user_id'], 
            $_POST['name'], 
            $_POST['email'], 
            $_POST['current_password'] ?? '', 
            $_POST['new_password'] ?? ''
        );
        if ($res['success']) {
            $successMsg = $res['message'];
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Handle Add Address POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_address']) && isLoggedIn()) {
    if (validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $country = trim(strip_tags($_POST['country'] ?? ''));
        $province_state = trim(strip_tags($_POST['province_state'] ?? ''));
        $city = trim(strip_tags($_POST['city'] ?? ''));
        $area = trim(strip_tags($_POST['area'] ?? ''));
        $house_number = trim(strip_tags($_POST['house_number'] ?? ''));
        $street_number = trim(strip_tags($_POST['street_number'] ?? ''));
        $postal_code = trim(strip_tags($_POST['postal_code'] ?? ''));
        $complete_address = trim(strip_tags($_POST['complete_address'] ?? ''));

        if (!empty($country) && !empty($province_state) && !empty($city) && !empty($area) && !empty($house_number) && !empty($street_number) && !empty($postal_code) && !empty($complete_address)) {
            $userId = $_SESSION['user_id'];
            $stmtInsert = $pdo->prepare("
                INSERT INTO address_information (user_id, country, province_state, city, area, house_number, street_number, postal_code, complete_address)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtInsert->execute([
                $userId, $country, $province_state, $city, $area, $house_number, $street_number, $postal_code, $complete_address
            ]);
            logActivity($pdo, 'Address', "User {$_SESSION['user_name']} added address: {$complete_address}");
            $successMsg = "Address registered successfully.";
        } else {
            $errorMsg = "Please complete all address fields.";
        }
    }
}

// Handle Delete Address GET
if (isset($_GET['delete_address']) && isLoggedIn()) {
    $addressId = (int)$_GET['delete_address'];
    $userId = $_SESSION['user_id'];
    
    // Check ownership before deleting
    $stmtCheck = $pdo->prepare("SELECT complete_address FROM address_information WHERE id = ? AND user_id = ?");
    $stmtCheck->execute([$addressId, $userId]);
    $addrText = $stmtCheck->fetchColumn();
    
    if ($addrText) {
        $stmtDelete = $pdo->prepare("DELETE FROM address_information WHERE id = ? AND user_id = ?");
        $stmtDelete->execute([$addressId, $userId]);
        logActivity($pdo, 'Address', "User {$_SESSION['user_name']} deleted address: {$addrText}");
        $successMsg = "Address deleted successfully.";
    }
}

$pageTitle = isLoggedIn() ? "My Account" : "Access Portal";
require_once 'includes/header.php';

// Mark Notifications as Read on page load
if (isLoggedIn()) {
    $stmtRead = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmtRead->execute([$_SESSION['user_id']]);
}
?>

<!-- Content wrapper -->
<main class="max-w-7xl mx-auto px-6 py-12">
  
  <!-- Errors / Success Feedback -->
  <?php if (!empty($errorMsg)): ?>
    <div class="bg-red-950 border border-red-500 text-red-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
      <?php echo $errorMsg; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($successMsg)): ?>
    <div class="bg-emerald-950 border border-emerald-500 text-emerald-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
      <?php echo $successMsg; ?>
    </div>
  <?php endif; ?>

  <?php if (!isLoggedIn()): ?>
    
    <!-- Auth Gateway Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-10 max-w-4xl mx-auto">
      
      <!-- Login Frame -->
      <div class="glass-morphism rounded-2xl p-6 md:p-8 border border-opacity-10">
        <span class="text-amber-500 text-[10px] uppercase tracking-widest font-bold">Welcome Back</span>
        <h2 class="text-2xl font-serif uppercase tracking-wider mt-1 mb-6">Customer Login</h2>
        
        <form method="POST" action="dashboard.php" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Email Address</label>
            <input type="email" name="email" required placeholder="user@luxury.com" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Password</label>
            <input type="password" name="password" required placeholder="••••••••" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <button type="submit" name="login" class="w-full py-3 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-colors shine-hover shadow-lg">Authenticate</button>
        </form>

      </div>

      <!-- Register Frame -->
      <div class="glass-morphism rounded-2xl p-6 md:p-8 border border-opacity-10">
        <span class="text-amber-500 text-[10px] uppercase tracking-widest font-bold">New Client</span>
        <h2 class="text-2xl font-serif uppercase tracking-wider mt-1 mb-6">Create Account</h2>
        
        <form method="POST" action="dashboard.php" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Full Name</label>
            <input type="text" name="name" required placeholder="John Doe" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Email Address</label>
            <input type="email" name="email" required placeholder="newuser@luxury.com" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Secure Password</label>
            <input type="password" name="password" required placeholder="••••••••" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <button type="submit" name="register" class="w-full py-3 bg-stone-900 dark:bg-stone-100 hover:bg-amber-500 dark:hover:bg-amber-500 text-white dark:text-black hover:text-white dark:hover:text-white rounded uppercase tracking-wider text-xs font-bold transition-colors shine-hover">Register Member</button>
        </form>
      </div>

    </div>

  <?php else: 
      // Fetch User's DB Info
      $userId = $_SESSION['user_id'];
      
      $stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
      $stmtUser->execute([$userId]);
      $userDb = $stmtUser->fetch();
      
      // Fetch User's Structured Addresses
      $stmtAddrs = $pdo->prepare("SELECT * FROM address_information WHERE user_id = ? ORDER BY id DESC");
      $stmtAddrs->execute([$userId]);
      $addresses = $stmtAddrs->fetchAll();

      // Fetch User's Orders
      $stmtOrders = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
      $stmtOrders->execute([$userId]);
      $userOrders = $stmtOrders->fetchAll();

      // Fetch Wishlist Items
      $stmtWish = $pdo->prepare("
          SELECT p.*, c.name as category, 
                 (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image 
          FROM wishlist w
          JOIN products p ON w.product_id = p.id
          JOIN categories c ON p.category_id = c.id
          WHERE w.user_id = ?
      ");
      $stmtWish->execute([$userId]);
      $wishlistItems = $stmtWish->fetchAll();

      // Fetch Notifications
      $stmtNotify = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC");
      $stmtNotify->execute([$userId]);
      $notifications = $stmtNotify->fetchAll();
  ?>
    <!-- Dashboard Core Panel -->
    <div class="flex flex-col md:flex-row gap-10">
      
      <!-- Left sidebar tabs -->
      <aside class="w-full md:w-60 flex-shrink-0">
        <div class="glass-morphism rounded-xl border border-opacity-10 p-4 sticky top-28 space-y-1">
          <div class="px-4 py-3 border-b border-gray-400 border-opacity-10 mb-2">
            <h4 class="font-serif uppercase font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($userDb['name']); ?></h4>
            <p class="text-[9px] uppercase font-bold text-amber-500 mt-0.5 tracking-wider"><?php echo htmlspecialchars($userDb['role']); ?> CLIENT</p>
          </div>
          
          <a href="dashboard.php?tab=profile" class="flex items-center space-x-3 px-4 py-2.5 rounded text-xs uppercase tracking-wider font-bold transition-all <?php echo ($activeTab === 'profile') ? 'bg-amber-500 text-white shadow' : 'hover:bg-amber-500 hover:text-white text-gray-500'; ?>">
            <i data-lucide="user" class="w-4 h-4"></i>
            <span>Edit Profile</span>
          </a>
          <a href="dashboard.php?tab=orders" class="flex items-center space-x-3 px-4 py-2.5 rounded text-xs uppercase tracking-wider font-bold transition-all <?php echo ($activeTab === 'orders') ? 'bg-amber-500 text-white shadow' : 'hover:bg-amber-500 hover:text-white text-gray-500'; ?>">
            <i data-lucide="package" class="w-4 h-4"></i>
            <span>Order History</span>
          </a>
          <a href="dashboard.php?tab=wishlist" class="flex items-center space-x-3 px-4 py-2.5 rounded text-xs uppercase tracking-wider font-bold transition-all <?php echo ($activeTab === 'wishlist') ? 'bg-amber-500 text-white shadow' : 'hover:bg-amber-500 hover:text-white text-gray-500'; ?>">
            <i data-lucide="heart" class="w-4 h-4"></i>
            <span>Saved Wishlist</span>
          </a>
          <a href="dashboard.php?tab=addresses" class="flex items-center space-x-3 px-4 py-2.5 rounded text-xs uppercase tracking-wider font-bold transition-all <?php echo ($activeTab === 'addresses') ? 'bg-amber-500 text-white shadow' : 'hover:bg-amber-500 hover:text-white text-gray-500'; ?>">
            <i data-lucide="map-pin" class="w-4 h-4"></i>
            <span>Addresses</span>
          </a>
          <a href="dashboard.php?tab=notifications" class="flex items-center space-x-3 px-4 py-2.5 rounded text-xs uppercase tracking-wider font-bold transition-all <?php echo ($activeTab === 'notifications') ? 'bg-amber-500 text-white shadow' : 'hover:bg-amber-500 hover:text-white text-gray-500'; ?>">
            <i data-lucide="bell" class="w-4 h-4"></i>
            <span>Notifications</span>
          </a>
          <hr class="my-2 border-opacity-10 border-gray-400">
          <a href="dashboard.php?action=logout" class="flex items-center space-x-3 px-4 py-2.5 rounded text-xs uppercase tracking-wider font-bold text-red-500 hover:bg-red-500 hover:text-white transition-all">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span>Sign Out</span>
          </a>
        </div>
      </aside>

      <!-- Right Panel Area -->
      <section class="flex-grow">
        <div class="glass-morphism rounded-xl border border-opacity-10 p-6 md:p-8 min-h-[50vh]">
          
          <!-- Tab Profile -->
          <?php if ($activeTab === 'profile'): ?>
            <h3 class="text-xl font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Account Profile</h3>
            
            <form method="POST" action="dashboard.php?tab=profile" class="space-y-6 max-w-xl">
              <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Full Name</label>
                  <input type="text" name="name" required value="<?php echo htmlspecialchars($userDb['name']); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>
                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Email Address</label>
                  <input type="email" name="email" required value="<?php echo htmlspecialchars($userDb['email']); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>
              </div>
              
              <hr class="border-opacity-10 border-gray-400">
              
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Current Password (to change)</label>
                  <input type="password" name="current_password" placeholder="••••••••" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>
                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">New Password</label>
                  <input type="password" name="new_password" placeholder="••••••••" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>
              </div>
              <button type="submit" name="update_profile" class="px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs uppercase tracking-wider font-bold transition-all shine-hover shadow-lg">Save Profile Changes</button>
            </form>
          <?php endif; ?>

          <!-- Tab Orders -->
          <?php if ($activeTab === 'orders'): ?>
            <h3 class="text-xl font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Order History</h3>
            
            <?php if (empty($userOrders)): ?>
              <div class="text-center py-12 text-gray-500 text-xs font-semibold">
                <i data-lucide="package-search" class="w-12 h-12 mx-auto text-gray-300 mb-2"></i>
                You haven't placed any luxury orders yet.
              </div>
            <?php else: ?>
              <div class="space-y-6">
                <?php foreach ($userOrders as $ord): 
                    // Query items for invoice detail dropdowns
                    $stmtItems = $pdo->prepare("
                        SELECT oi.*, p.title as product_title 
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.id
                        WHERE oi.order_id = ?
                    ");
                    $stmtItems->execute([$ord['id']]);
                    $ordItems = $stmtItems->fetchAll();

                    // Status style mapping
                    $statusColor = 'bg-stone-500 text-white';
                    if ($ord['status'] === 'Paid' || $ord['status'] === 'Delivered') $statusColor = 'bg-emerald-500 text-white';
                    if ($ord['status'] === 'Cancelled') $statusColor = 'bg-red-500 text-white';
                ?>
                  <div class="border border-gray-400 border-opacity-10 rounded-xl p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center text-xs font-bold pb-3 border-b border-gray-400 border-opacity-10">
                      <div>
                        <span>ORDER ID: <span class="text-amber-500"><?php echo $ord['id']; ?></span></span>
                        <p class="text-[9px] text-gray-400 font-normal uppercase tracking-wider mt-0.5"><?php echo date('Y-m-d H:i', strtotime($ord['created_at'])); ?></p>
                      </div>
                      <span class="px-2.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold <?php echo $statusColor; ?>"><?php echo $ord['status']; ?></span>
                    </div>

                    <!-- Tracking Timeline progress bar -->
                    <div>
                      <p class="text-[9px] text-gray-400 uppercase tracking-widest font-bold mb-3">Order Status Tracking</p>
                      <div class="grid grid-cols-4 text-center text-[9px] tracking-wider font-bold text-gray-400 relative">
                        <!-- Connecting lines -->
                        <div class="absolute top-2 left-0 w-full h-0.5 bg-gray-300 dark:bg-stone-800 -z-10"></div>
                        
                        <?php 
                        $steps = ['Pending', 'Paid', 'Shipped', 'Delivered'];
                        $activeIdx = array_search($ord['status'], $steps);
                        if ($activeIdx === false) $activeIdx = 0; // fallback
                        
                        foreach ($steps as $idx => $st):
                          $circleColor = ($idx <= $activeIdx) ? 'bg-amber-500' : 'bg-gray-300 dark:bg-stone-800';
                          $textColor = ($idx <= $activeIdx) ? 'text-amber-500' : 'text-gray-400';
                        ?>
                          <div class="flex flex-col items-center">
                            <span class="w-4.5 h-4.5 rounded-full <?php echo $circleColor; ?> flex items-center justify-center text-white text-[8px] mb-1 ring-4 ring-white dark:ring-stone-950"><?php echo $idx+1; ?></span>
                            <span class="<?php echo $textColor; ?>"><?php echo $st; ?></span>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>

                    <!-- Collapsible Invoice details -->
                    <details class="text-xs group border-t border-gray-400 border-opacity-10 pt-4">
                      <summary class="cursor-pointer text-amber-500 uppercase tracking-widest font-bold list-none flex items-center justify-between select-none">
                        <span>Invoice Items Details</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform group-open:rotate-180"></i>
                      </summary>
                      <div class="mt-4 space-y-2 bg-stone-50 dark:bg-stone-900 bg-opacity-50 p-4 rounded-lg border border-opacity-5 font-light">
                        <?php foreach ($ordItems as $itm): ?>
                          <div class="flex justify-between">
                             <span><?php echo htmlspecialchars($itm['product_title']); ?> <span class="font-bold text-[10px]"> (Qty: <?php echo $itm['quantity']; ?>, Size: <?php echo htmlspecialchars($itm['size']); ?>, Color: <?php echo htmlspecialchars($itm['color']); ?>)</span></span>
                             <span class="font-bold text-gray-800 dark:text-gray-200"><?php echo formatPrice($itm['price'] * $itm['quantity']); ?></span>
                          </div>
                        <?php endforeach; ?>
                        
                        <div class="border-t border-gray-400 border-opacity-10 pt-3 mt-3 flex justify-between font-bold text-gray-800 dark:text-gray-200">
                           <span>Final Amount Paid (<?php echo $ord['payment_method']; ?>)</span>
                           <span class="text-amber-500 text-sm"><?php echo formatPrice($ord['total']); ?></span>
                        </div>
                      </div>
                    </details>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <!-- Tab Wishlist -->
          <?php if ($activeTab === 'wishlist'): ?>
            <h3 class="text-xl font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">My Wishlist</h3>
            
            <?php if (empty($wishlistItems)): ?>
              <div class="text-center py-12 text-gray-500 text-xs font-semibold">
                <i data-lucide="heart" class="w-12 h-12 mx-auto text-gray-300 mb-2"></i>
                Your wishlist is empty.
              </div>
            <?php else: ?>
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                <?php foreach ($wishlistItems as $p):                     $priceHtml = $p['flash_sale']
                       ? '<span class="font-bold text-amber-500">' . formatPrice($p['discount_price']) . '</span> <span class="text-[10px] line-through text-gray-500 ml-2">' . formatPrice($p['price']) . '</span>'
                       : '<span class="font-bold text-gray-700 dark:text-gray-300">' . formatPrice($p['price']) . '</span>';
                ?>
                  <div class="glass-morphism rounded-xl overflow-hidden border border-opacity-5 hover:border-amber-500 transition-all flex flex-col justify-between group">
                    <div class="relative h-48 overflow-hidden zoom-image-container">
                      <a href="product.php?id=<?php echo $p['id']; ?>">
                        <img src="<?php echo $p['image']; ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="w-full h-full object-cover">
                      </a>
                      <button onclick="toggleWishlistAjax(<?php echo $p['id']; ?>, this); this.closest('.group').remove();" class="absolute top-3 right-3 bg-white dark:bg-stone-900 bg-opacity-80 p-2 rounded-full shadow hover:scale-110 transition-all z-10 text-red-500">
                        <i data-lucide="heart" class="w-4 h-4 fill-current"></i>
                      </button>
                    </div>
                    <div class="p-4 flex flex-col justify-between flex-grow">
                      <div>
                        <span class="text-[10px] text-amber-500 uppercase tracking-widest font-bold"><?php echo htmlspecialchars($p['category']); ?></span>
                        <h3 class="text-sm font-serif uppercase mt-1 mb-2 font-medium text-gray-800 dark:text-gray-200">
                          <a href="product.php?id=<?php echo $p['id']; ?>" class="hover:text-amber-500 transition-colors"><?php echo htmlspecialchars($p['title']); ?></a>
                        </h3>
                      </div>
                      <div class="flex items-center justify-between mt-auto border-t border-gray-400 border-opacity-10 pt-3">
                        <div><?php echo $priceHtml; ?></div>
                        <button onclick="updateCartAjax(<?php echo $p['id']; ?>, 1)" class="text-gray-700 dark:text-gray-300 hover:text-amber-500 transition-colors"><i data-lucide="shopping-bag" class="w-4 h-4"></i></button>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <!-- Tab Addresses -->
          <?php if ($activeTab === 'addresses'): ?>
            <h3 class="text-xl font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Saved Addresses</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
              <?php if (empty($addresses)): ?>
                <div class="col-span-2 text-xs text-gray-500 font-semibold">No shipping addresses registered.</div>
              <?php else: ?>
                <?php foreach ($addresses as $idx => $addr): ?>
                  <div class="glass-morphism rounded-xl p-4 border border-opacity-10 flex justify-between items-center">
                    <div>
                      <p class="text-[10px] text-amber-500 font-bold uppercase tracking-wider mb-1">Address #<?php echo $idx+1; ?></p>
                      <p class="text-xs font-light text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($addr['complete_address']); ?></p>
                    </div>
                    <a href="dashboard.php?tab=addresses&delete_address=<?php echo $addr['id']; ?>" class="text-red-500 hover:text-red-600 transition-colors" title="Delete Address">
                      <i data-lucide="trash-2" class="w-4.5 h-4.5"></i>
                    </a>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <div class="glass-morphism rounded-xl border border-opacity-10 p-6">
              <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-4">Add Shipping Location</h4>
              <form method="POST" action="dashboard.php?tab=addresses" id="add-address-form" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">House Number</label>
                    <input type="text" name="house_number" required placeholder="e.g. Apartment 4B" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Street Name / Number</label>
                    <input type="text" name="street_number" required placeholder="e.g. 5th Ave" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Area / Sector</label>
                    <input type="text" name="area" required placeholder="e.g. Beverly Hills" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">City</label>
                    <input type="text" name="city" required placeholder="e.g. Los Angeles" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Province / State</label>
                    <input type="text" name="province_state" required placeholder="e.g. CA" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Country</label>
                    <input type="text" name="country" required placeholder="e.g. United States" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                  <div>
                    <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Postal / Zip Code</label>
                    <input type="text" name="postal_code" required placeholder="e.g. 90210" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                  </div>
                </div>

                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1">Complete Address</label>
                  <input type="text" name="complete_address" required placeholder="Automatically combines fields above..." class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>

                <button type="submit" name="add_address" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs uppercase tracking-wider font-bold transition-all shadow-lg">Save Address</button>
              </form>
            </div>
            
            <script>
              document.addEventListener("DOMContentLoaded", function() {
                const fields = ['house_number', 'street_number', 'area', 'city', 'province_state', 'country', 'postal_code'];
                const compInput = document.querySelector('#add-address-form input[name="complete_address"]');
                const form = document.getElementById('add-address-form');
                
                if (form && compInput) {
                  function updateCompleteAddress() {
                    const parts = [];
                    fields.forEach(f => {
                      const val = form.querySelector(`input[name="${f}"]`)?.value.trim();
                      if (val) parts.push(val);
                    });
                    compInput.value = parts.join(', ');
                  }
                  
                  fields.forEach(f => {
                    form.querySelector(`input[name="${f}"]`)?.addEventListener('input', updateCompleteAddress);
                  });
                }
              });
            </script>
          <?php endif; ?>

          <!-- Tab Notifications -->
          <?php if ($activeTab === 'notifications'): ?>
            <h3 class="text-xl font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Customer Inbox</h3>
            
            <?php if (empty($notifications)): ?>
              <div class="text-center py-12 text-gray-500 text-xs font-semibold">Your inbox is currently empty.</div>
            <?php else: ?>
              <div class="space-y-4">
                <?php foreach ($notifications as $nt): ?>
                  <div class="p-4 rounded-xl border border-opacity-10 glass-morphism flex items-start space-x-4 <?php echo ($nt['is_read'] === 0) ? 'border-amber-500 bg-amber-500 bg-opacity-5' : ''; ?>">
                    <span class="p-2 bg-amber-500 bg-opacity-10 rounded text-amber-500 mt-1"><i data-lucide="bell" class="w-4 h-4"></i></span>
                    <div>
                      <div class="flex items-center space-x-3 mb-1">
                        <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($nt['title']); ?></h4>
                        <span class="text-[9px] text-gray-400 font-semibold"><?php echo date('Y-m-d', strtotime($nt['created_at'])); ?></span>
                      </div>
                      <p class="text-xs font-light text-gray-500 dark:text-gray-400 leading-relaxed"><?php echo htmlspecialchars($nt['message']); ?></p>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

        </div>
      </aside>

    </div>
  <?php endif; ?>

</main>

<?php require_once 'includes/footer.php'; ?>
