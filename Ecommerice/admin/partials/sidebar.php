<?php
/* Shared Admin Sidebar Partial
 * Usage: set $activePage = 'overview'|'products'|'categories'|'orders'|'coupons'|'reviews'|'shipping'
 * before require_once-ing this file.
 */
$activePage = $activePage ?? '';
$adminName  = htmlspecialchars($_SESSION['user_name'] ?? 'Administrator');

$navItems = [
    ['id' => 'overview',    'label' => 'Overview',    'icon' => 'layout-dashboard', 'href' => 'index.php'],
    ['id' => 'products',    'label' => 'Products',    'icon' => 'shopping-bag',     'href' => 'products.php'],
    ['id' => 'categories',  'label' => 'Categories',  'icon' => 'tag',              'href' => 'categories.php'],
    ['id' => 'orders',      'label' => 'Orders',      'icon' => 'package',          'href' => 'orders.php'],
    ['id' => 'shipping',    'label' => 'Shipping',    'icon' => 'truck',            'href' => 'shipping.php'],
    ['id' => 'coupons',     'label' => 'Coupons',     'icon' => 'ticket',           'href' => 'coupons.php'],
    ['id' => 'reviews',     'label' => 'Reviews',     'icon' => 'message-square',   'href' => 'reviews.php'],
    ['id' => 'media',       'label' => 'Media Gallery', 'icon' => 'image',          'href' => 'media.php'],
    ['id' => 'visitors',    'label' => 'Visitors',    'icon' => 'users-round',      'href' => 'visitors.php'],
    ['id' => 'messages',    'label' => 'Messages',    'icon' => 'mail',             'href' => 'messages.php'],
];
?>

<!-- Admin Theme Initializer (prevent flash of unstyled content) -->
<script>
  (function() {
    var t = localStorage.getItem('luxury_theme') || 'dark';
    document.documentElement.className = '';
    if (t === 'dark')  document.documentElement.classList.add('dark');
    if (t === 'blue')  document.documentElement.classList.add('blue');
  })();
</script>

<aside class="w-64 bg-stone-900 text-white flex flex-col justify-between flex-shrink-0">

  <!-- Brand & Navigation -->
  <div class="p-6">
    <div class="mb-8">
      <h2 class="font-serif tracking-widest text-lg font-bold uppercase text-gold-gradient">Aurelia Panel</h2>
      <p class="text-[9px] text-amber-500 uppercase tracking-widest mt-0.5 font-bold">Admin Control Centre</p>
    </div>

    <nav class="space-y-1 text-xs uppercase tracking-wider font-bold">
      <?php foreach ($navItems as $item):
          $isActive = ($activePage === $item['id']);
          $cls = $isActive
              ? 'flex items-center space-x-3 px-4 py-3 bg-amber-500 text-white rounded transition-colors'
              : 'flex items-center space-x-3 px-4 py-3 hover:bg-stone-800 hover:text-amber-400 rounded transition-colors text-stone-400';
      ?>
        <a href="<?= $item['href'] ?>" class="<?= $cls ?>">
          <i data-lucide="<?= $item['icon'] ?>" class="w-4 h-4 flex-shrink-0"></i>
          <span><?= $item['label'] ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <!-- Admin user info + Theme Switcher + Logout -->
  <div class="p-6 border-t border-stone-800">
    <div class="flex items-center space-x-3 mb-4">
      <div class="w-8 h-8 bg-amber-500 rounded-full flex items-center justify-center flex-shrink-0">
        <i data-lucide="user" class="w-4 h-4 text-white"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-bold text-white truncate"><?= $adminName ?></p>
        <p class="text-[9px] text-amber-500 uppercase tracking-widest">Administrator</p>
      </div>
    </div>

    <!-- Theme Switcher -->
    <div class="mb-3">
      <label class="block text-[8px] uppercase tracking-widest text-stone-500 font-bold mb-1.5">
        <i data-lucide="palette" class="w-3 h-3 inline mr-1"></i> Panel Theme
      </label>
      <select id="admin-theme-select" onchange="adminChangeTheme(this.value)"
        class="w-full text-xs bg-stone-800 border border-stone-700 rounded px-2.5 py-1.5 font-bold uppercase tracking-wider text-amber-500 outline-none cursor-pointer">
        <option value="light">&#9728; Light</option>
        <option value="dark">&#9790; Dark</option>
        <option value="blue">&#9642; Blue</option>
      </select>
    </div>

    <a href="login.php?logout=1"
       class="flex items-center space-x-3 px-4 py-2.5 text-red-400 hover:text-red-300 hover:bg-red-950 rounded transition-colors text-xs font-bold uppercase tracking-wider">
      <i data-lucide="log-out" class="w-4 h-4"></i>
      <span>Sign Out</span>
    </a>
  </div>

</aside>

<script>
  // Admin theme management (shared key with frontend)
  function adminChangeTheme(theme) {
    localStorage.setItem('luxury_theme', theme);
    document.documentElement.className = '';
    if (theme === 'dark') document.documentElement.classList.add('dark');
    if (theme === 'blue') document.documentElement.classList.add('blue');
    var sel = document.getElementById('admin-theme-select');
    if (sel) sel.value = theme;
  }

  // Sync dropdown to current stored theme on load
  (function() {
    var t = localStorage.getItem('luxury_theme') || 'dark';
    var sel = document.getElementById('admin-theme-select');
    if (sel) sel.value = t;
    document.documentElement.className = '';
    if (t === 'dark')  document.documentElement.classList.add('dark');
    if (t === 'blue')  document.documentElement.classList.add('blue');
  })();
</script>
