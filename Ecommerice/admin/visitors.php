<?php
/* Admin Visitors Tracking Portal */
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Auto-login as admin - no password required
if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Admin';
    $_SESSION['user_email'] = 'admin@aurelia.com';
    $_SESSION['user_role'] = 'admin';
}

$errorMsg = '';
$successMsg = '';

// Pagination details
$limit = 25;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

try {
    // Count total records
    $stmtCount = $pdo->query("SELECT COUNT(*) FROM visitors");
    $totalRecords = (int)$stmtCount->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    // Fetch paginated visitors
    $stmt = $pdo->prepare("SELECT * FROM visitors ORDER BY visit_date DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $visitors = $stmt->fetchAll();
} catch (\PDOException $e) {
    $visitors = [];
    $totalRecords = 0;
    $totalPages = 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Website Visitors Tracker | Aurelia Admin</title>
  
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

  <?php $activePage = 'visitors'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Visitors Tracking</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Active session logs</p>
      </div>
      
      <div class="text-xs uppercase tracking-widest font-bold text-gray-400">
        Total Logged IP Keys: <span class="text-amber-500 font-extrabold text-sm ml-1"><?php echo $totalRecords; ?></span>
      </div>
    </header>

    <!-- Table content view -->
    <section class="glass-morphism rounded-xl border border-opacity-10 p-6">
      <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Website Visitor Activity Logs</h3>
      
      <?php if (empty($visitors)): ?>
        <div class="text-center py-16 text-gray-500 text-xs">No visitor session records found in database.</div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                <th class="py-3.5">IP Address</th>
                <th>Country</th>
                <th>City</th>
                <th>Device</th>
                <th>Browser</th>
                <th>Last Visit Time</th>
                <th class="text-right">Total Visits</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($visitors as $v): 
                  $deviceIcon = 'monitor';
                  if ($v['device_type'] === 'Mobile') $deviceIcon = 'smartphone';
                  if ($v['device_type'] === 'Tablet') $deviceIcon = 'tablet';
              ?>
                <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                  <td class="py-4 font-bold text-amber-500 font-mono"><?php echo htmlspecialchars($v['ip_address']); ?></td>
                  <td class="font-semibold"><?php echo htmlspecialchars($v['country']); ?></td>
                  <td class="font-light"><?php echo htmlspecialchars($v['city']); ?></td>
                  <td>
                    <span class="flex items-center space-x-1 font-semibold text-gray-600 dark:text-gray-400">
                      <i data-lucide="<?php echo $deviceIcon; ?>" class="w-3.5 h-3.5"></i>
                      <span><?php echo $v['device_type']; ?></span>
                    </span>
                  </td>
                  <td class="font-semibold text-gray-500"><?php echo htmlspecialchars($v['browser']); ?></td>
                  <td class="text-gray-400 font-light"><?php echo date('Y-m-d H:i:s', strtotime($v['visit_date'])); ?></td>
                  <td class="text-right font-extrabold text-amber-500 pr-4"><?php echo $v['total_visits']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination Footer -->
        <?php if ($totalPages > 1): ?>
          <div class="flex justify-between items-center mt-6 pt-6 border-t border-gray-400 border-opacity-10">
            <span class="text-[10px] uppercase tracking-wider text-gray-500 font-bold">Showing Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
            
            <div class="flex space-x-2">
              <?php if ($page > 1): ?>
                <a href="visitors.php?page=<?php echo $page - 1; ?>" class="px-3 py-1.5 border border-amber-500 text-amber-500 text-[10px] uppercase font-bold rounded hover:bg-amber-500 hover:text-white transition-colors">Prev</a>
              <?php endif; ?>
              
              <?php if ($page < $totalPages): ?>
                <a href="visitors.php?page=<?php echo $page + 1; ?>" class="px-3 py-1.5 border border-amber-500 text-amber-500 text-[10px] uppercase font-bold rounded hover:bg-amber-500 hover:text-white transition-colors">Next</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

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
