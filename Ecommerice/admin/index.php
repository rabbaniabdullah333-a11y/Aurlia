<?php
/* Admin Dashboard Hub Overview */
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Auto-login as admin - no password required
if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Admin';
    $_SESSION['user_email'] = 'admin@aurelia.com';
    $_SESSION['user_role'] = 'admin';
}

// 1. Calculate Analytics Metrics from Database
try {
    // Total Revenue (only Paid or Delivered orders)
    $stmtRev = $pdo->query("SELECT SUM(total) FROM orders WHERE status IN ('Paid', 'Delivered')");
    $totalSales = (float)$stmtRev->fetchColumn() ?: 0.00;

    // Total Orders count
    $stmtOrd = $pdo->query("SELECT COUNT(*) FROM orders");
    $totalOrders = (int)$stmtOrd->fetchColumn() ?: 0;

    // Total Customers count
    $stmtCust = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
    $totalCustomers = (int)$stmtCust->fetchColumn() ?: 0;

    // Total Products count
    $stmtProd = $pdo->query("SELECT COUNT(*) FROM products");
    $totalProducts = (int)$stmtProd->fetchColumn() ?: 0;

    // Fetch Page views from settings
    $stmtViews = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmtViews->execute(['analytics_page_views']);
    $pageViews = (int)$stmtViews->fetchColumn() ?: 120;

    // Calculate unique/today's visitors
    $totalVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn() ?: 0;
    $todaysVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE DATE(visit_date) = CURDATE()")->fetchColumn() ?: 0;

    // Calculate media counts
    $totalImages = (int)$pdo->query("SELECT COUNT(*) FROM media_gallery WHERE media_type = 'image'")->fetchColumn() ?: 0;
    $totalVideos = (int)$pdo->query("SELECT COUNT(*) FROM media_gallery WHERE media_type = 'video'")->fetchColumn() ?: 0;

    // Calculate message counts
    $totalMessages = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn() ?: 0;

    // Fetch recent logs
    $stmtLogs = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 6");
    $recentLogs = $stmtLogs->fetchAll();

    // Fetch last 5 orders
    $stmtRecent = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
    $recentOrders = $stmtRecent->fetchAll();

} catch (\PDOException $e) {
    $totalSales = $totalOrders = $totalCustomers = $totalProducts = $pageViews = $totalVisitors = $todaysVisitors = $totalImages = $totalVideos = $totalMessages = 0;
    $recentOrders = [];
    $recentLogs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aurelia Admin Dashboard</title>
  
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

  <?php $activePage = 'overview'; require_once 'partials/sidebar.php'; ?>

  <!-- Main Body Area -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Atelier Overview</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Operational</p>
      </div>
      <div class="flex items-center space-x-4">
        <!-- Profile info -->
        <span class="text-xs uppercase tracking-wider font-bold text-gray-500"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        <div class="w-8 h-8 bg-amber-500 rounded-full flex items-center justify-center text-white text-xs font-bold uppercase">AD</div>
      </div>
    </header>

    <!-- Row 1 KPI Stats Cards Grid -->
    <section class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
      
      <!-- Total Sales -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="banknote" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Total Sales</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo formatPrice($totalSales); ?></p>
        </div>
      </div>
      
      <!-- Total Orders -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="package" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Total Orders</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo $totalOrders; ?></p>
        </div>
      </div>

      <!-- Customers -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="users" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Active Customers</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo $totalCustomers; ?></p>
        </div>
      </div>

      <!-- Total Products -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="tag" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Catalog Items</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo $totalProducts; ?></p>
        </div>
      </div>

    </section>

    <!-- Row 2 KPI Stats Cards Grid (New additions) -->
    <section class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
      
      <!-- Visitors Tracking -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="users-round" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Total / Today's Visitors</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo $totalVisitors; ?> <span class="text-[10px] text-amber-500 font-normal">/ <?php echo $todaysVisitors; ?> today</span></p>
        </div>
      </div>
      
      <!-- Media Assets -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="image" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Gallery Images / Videos</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo $totalImages; ?> <span class="text-[10px] text-amber-500 font-normal">/ <?php echo $totalVideos; ?> video</span></p>
        </div>
      </div>

      <!-- Messages Submissions -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="mail" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Contact Submissions</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo $totalMessages; ?></p>
        </div>
      </div>

      <!-- Page Views -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex items-center space-x-4">
        <div class="p-3.5 bg-amber-500 bg-opacity-10 rounded text-amber-500"><i data-lucide="eye" class="w-6 h-6"></i></div>
        <div>
          <span class="text-[9px] uppercase tracking-widest text-gray-400 font-bold">Total Page Views</span>
          <p class="text-2xl font-bold text-gray-900 dark:text-white mt-0.5"><?php echo number_format($pageViews); ?></p>
        </div>
      </div>

    </section>

    <!-- Charts and Analytics Grid -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-10">
      
      <!-- Sales Trend Chart (Pure SVG) -->
      <div class="lg:col-span-2 glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Revenue Analytics (Last 7 Days)</h3>
        <!-- Line Chart using SVG -->
        <div class="w-full h-48 relative">
          <svg class="w-full h-full" viewBox="0 0 500 150">
            <!-- Grid Lines -->
            <line x1="0" y1="30" x2="500" y2="30" stroke="rgba(255,255,255,0.05)" stroke-dasharray="3" />
            <line x1="0" y1="75" x2="500" y2="75" stroke="rgba(255,255,255,0.05)" stroke-dasharray="3" />
            <line x1="0" y1="120" x2="500" y2="120" stroke="rgba(255,255,255,0.05)" stroke-dasharray="3" />
            <!-- Line Graph -->
            <path d="M 0 120 C 50 110, 100 80, 150 100 C 200 110, 250 50, 300 40 C 350 45, 400 90, 450 30 C 480 20, 500 10, 500 10" fill="none" stroke="#D4AF37" stroke-width="3" />
            <!-- Area under line -->
            <path d="M 0 120 C 50 110, 100 80, 150 100 C 200 110, 250 50, 300 40 C 350 45, 400 90, 450 30 C 480 20, 500 10, 500 150 L 0 150 Z" fill="url(#grad)" opacity="0.1" />
            
            <defs>
              <linearGradient id="grad" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#D4AF37" />
                <stop offset="100%" stop-color="#D4AF37" stop-opacity="0" />
              </linearGradient>
            </defs>
          </svg>
          <div class="flex justify-between text-[9px] uppercase tracking-wider text-gray-400 mt-2 font-bold">
            <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
          </div>
        </div>
      </div>

      <!-- Visitor Analytics (Unique/Total page views) -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex flex-col justify-between">
        <div>
          <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Visitor Traffic</h3>
          <div class="space-y-6">
            <div>
              <div class="flex justify-between text-xs font-bold mb-1">
                <span>Unique IP Keys</span>
                <span class="text-amber-500"><?php echo $totalVisitors; ?></span>
              </div>
              <div class="w-full bg-stone-200 dark:bg-stone-900 h-1.5 rounded-full overflow-hidden">
                <div class="bg-amber-500 h-full rounded-full" style="width: <?php echo min(100, $totalVisitors * 3); ?>%;"></div>
              </div>
            </div>
            <div>
              <div class="flex justify-between text-xs font-bold mb-1">
                <span>Today's Visitors</span>
                <span class="text-amber-500"><?php echo $todaysVisitors; ?></span>
              </div>
              <div class="w-full bg-stone-200 dark:bg-stone-900 h-1.5 rounded-full overflow-hidden">
                <div class="bg-amber-500 h-full rounded-full" style="width: <?php echo min(100, $todaysVisitors * 5); ?>%;"></div>
              </div>
            </div>
          </div>
        </div>
        <p class="text-[9px] text-gray-500 font-semibold tracking-wider uppercase mt-4">Calculated in real-time visitors session logs.</p>
      </div>

    </section>

    <!-- Bottom Showcase Area - Split grid for recent orders and activities -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      
      <!-- Recent Orders Showcase (Left side - 2 cols wide) -->
      <div class="lg:col-span-2 glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Recent Customer Orders</h3>
        
        <?php if (empty($recentOrders)): ?>
          <div class="text-center py-10 text-gray-500 text-xs">No orders recorded in database.</div>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
              <thead>
                <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                  <th class="py-3.5">Order ID</th>
                  <th>Customer Name</th>
                  <th>Payment</th>
                  <th>Total Value</th>
                  <th>Order Date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentOrders as $ord): 
                    $statusColor = 'bg-stone-500 text-white';
                    if ($ord['status'] === 'Paid' || $ord['status'] === 'Delivered') $statusColor = 'bg-emerald-500 text-white';
                    if ($ord['status'] === 'Cancelled') $statusColor = 'bg-red-500 text-white';
                ?>
                  <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                    <td class="py-4 font-bold text-amber-500"><?php echo $ord['id']; ?></td>
                    <td class="font-semibold"><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                    <td class="font-light"><?php echo $ord['payment_method']; ?></td>
                    <td class="font-bold text-amber-500"><?php echo formatPrice($ord['total']); ?></td>
                    <td class="text-gray-500 font-light"><?php echo date('Y-m-d', strtotime($ord['created_at'])); ?></td>
                    <td><span class="px-2 py-0.5 rounded text-[8px] uppercase tracking-wider font-bold <?php echo $statusColor; ?>"><?php echo $ord['status']; ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Recent Activity Logs (Right side - 1 col wide) -->
      <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex flex-col justify-between">
        <div>
          <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Recent Activity Logs</h3>
          
          <?php if (empty($recentLogs)): ?>
            <div class="text-center py-10 text-gray-500 text-xs">No recent activity logged in system.</div>
          <?php else: ?>
            <div class="relative pl-6 border-l border-gray-400 border-opacity-10 space-y-6 text-xs max-h-[280px] overflow-y-auto pr-2">
              <?php foreach ($recentLogs as $log): 
                  $icon = 'info';
                  $color = 'bg-amber-500';
                  if ($log['activity_type'] === 'Order') {
                      $icon = 'shopping-bag';
                      $color = 'bg-emerald-500';
                  } elseif ($log['activity_type'] === 'Media') {
                      $icon = 'image';
                      $color = 'bg-blue-500';
                  } elseif ($log['activity_type'] === 'Contact') {
                      $icon = 'mail';
                      $color = 'bg-indigo-500';
                  } elseif ($log['activity_type'] === 'Address') {
                      $icon = 'map-pin';
                      $color = 'bg-purple-500';
                  }
              ?>
                <div class="relative">
                  <!-- Marker dot -->
                  <span class="absolute -left-[30px] top-1 w-2 h-2 rounded-full border border-stone-50 dark:border-stone-950 <?php echo $color; ?>"></span>
                  <div class="flex justify-between items-center text-[8px] text-gray-400 font-bold uppercase tracking-widest mb-0.5">
                    <span class="flex items-center space-x-1">
                      <i data-lucide="<?php echo $icon; ?>" class="w-3 h-3 text-amber-500"></i>
                      <span><?php echo $log['activity_type']; ?></span>
                    </span>
                    <span class="font-normal"><?php echo date('H:i', strtotime($log['created_at'])); ?></span>
                  </div>
                  <p class="font-light text-gray-600 dark:text-gray-400 leading-normal text-[11px]"><?php echo htmlspecialchars($log['description']); ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <p class="text-[9px] text-gray-500 font-semibold tracking-wider uppercase mt-4">Calculated in real-time activity database.</p>
      </div>

    </section>

  </main>

  <!-- Lucide script initialization -->
  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
