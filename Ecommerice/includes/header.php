<?php
/* Reusable Premium Header Layout */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

// Track visitor logs
trackVisitor($pdo);

// Initialize guest cart and wishlist in session if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Get dynamic counts
$cartCount = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartCount += $item['quantity'];
}

$wishlistCount = 0;
if (isLoggedIn()) {
    $stmtWish = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmtWish->execute([$_SESSION['user_id']]);
    $wishlistCount = $stmtWish->fetchColumn();
} else {
    $wishlistCount = count($_SESSION['wishlist']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . " | Aurelia Store" : "Aurelia | Premium Luxury Fashion & Lifestyle Store"; ?></title>
  <meta name="description" content="Aurelia Atelier - Premium Shopify Plus-style online store. Browse our silk apparel, luxury timepieces, and exquisite fragrances.">
  
  <!-- Open Graph -->
  <meta property="og:title" content="Aurelia Store">
  <meta property="og:description" content="Shop Aurelia Luxury Collections.">
  <meta property="og:image" content="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=1200&q=80">
  <meta property="og:type" content="website">

  <!-- Tailwind CSS Play CDN -->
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

  <!-- Premium Stylesheet link -->
  <link rel="stylesheet" href="assets/css/style.css">

  <!-- Google Tag Manager -->
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
  new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
  j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
  'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
  })(window,document,'script','dataLayer','GTM-N68W2T9Z');</script>
  <!-- End Google Tag Manager -->

  <!-- Inline theme initializer to prevent flash of light theme -->
  <script>
    (function() {
      const theme = localStorage.getItem('luxury_theme') || 'light';
      document.documentElement.className = ''; // Reset
      if (theme === 'dark') {
        document.documentElement.classList.add('dark');
      } else if (theme === 'blue') {
        document.documentElement.classList.add('blue');
      }
    })();
  </script>
</head>
<body class="pt-20">
  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-N68W2T9Z"
  height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <!-- End Google Tag Manager (noscript) -->

  <!-- Sticky Luxury Navbar -->
  <nav class="fixed top-0 left-0 w-full z-40 glass-navbar px-6 py-4 flex items-center justify-between">
    <!-- Logo -->
    <a href="index.php" class="font-serif tracking-widest text-lg font-bold uppercase text-gold-gradient">
      A U R E L I A
    </a>

    <!-- Desktop Navigation Links -->
    <div class="hidden md:flex items-center space-x-8">
      <a href="index.php" class="hover:text-amber-500 transition-colors uppercase tracking-wider text-xs font-semibold">Home</a>
      <a href="shop.php" class="hover:text-amber-500 transition-colors uppercase tracking-wider text-xs font-semibold">Shop</a>
      <a href="about.php" class="hover:text-amber-500 transition-colors uppercase tracking-wider text-xs font-semibold">About Us</a>
      <a href="contact.php" class="hover:text-amber-500 transition-colors uppercase tracking-wider text-xs font-semibold">Contact Us</a>
    </div>

    <!-- Right-side Action Icons -->
    <div class="flex items-center space-x-6">
      
      <!-- Theme Switcher Dropdown -->
      <div class="relative group">
        <button class="hover:text-amber-500 transition-colors flex items-center space-x-1 py-2 text-stone-600 dark:text-gray-300" title="Select Theme">
          <i data-lucide="palette" class="w-5 h-5"></i>
          <i data-lucide="chevron-down" class="w-3 h-3"></i>
        </button>
        <div class="absolute right-0 w-36 mt-1 py-1 glass-morphism rounded shadow-lg border border-opacity-10 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50">
          <button onclick="changeTheme('light')" class="w-full text-left px-4 py-2 text-xs uppercase tracking-wider hover:bg-amber-500 hover:text-white transition-all flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full bg-white border border-gray-400"></span>
            <span>Light</span>
          </button>
          <button onclick="changeTheme('dark')" class="w-full text-left px-4 py-2 text-xs uppercase tracking-wider hover:bg-amber-500 hover:text-white transition-all flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full bg-black border border-gray-600"></span>
            <span>Dark</span>
          </button>
          <button onclick="changeTheme('blue')" class="w-full text-left px-4 py-2 text-xs uppercase tracking-wider hover:bg-amber-500 hover:text-white transition-all flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full bg-blue-900 border border-blue-400"></span>
            <span>Blue</span>
          </button>
        </div>
      </div>

      <!-- Search Overlay Trigger -->
      <button onclick="openSearchOverlay()" class="hover:text-amber-500 transition-colors">
        <i data-lucide="search" class="w-5 h-5"></i>
      </button>

      <!-- Wishlist Link & Badge -->
      <a href="dashboard.php?tab=wishlist" class="relative hover:text-amber-500 transition-colors">
        <i data-lucide="heart" class="w-5 h-5"></i>
        <span id="header-wishlist-badge" class="absolute -top-2 -right-2 bg-amber-500 text-white rounded-full text-[9px] w-4.5 h-4.5 flex items-center justify-center font-bold border border-white dark:border-black <?php echo ($wishlistCount > 0) ? 'opacity-100' : 'opacity-0'; ?> transition-all">
          <?php echo $wishlistCount; ?>
        </span>
      </a>

      <!-- Cart Link & Badge -->
      <a href="cart.php" class="relative hover:text-amber-500 transition-colors">
        <i data-lucide="shopping-bag" class="w-5 h-5"></i>
        <span id="header-cart-badge" class="absolute -top-2 -right-2 bg-amber-500 text-white rounded-full text-[9px] w-4.5 h-4.5 flex items-center justify-center font-bold border border-white dark:border-black <?php echo ($cartCount > 0) ? 'opacity-100' : 'opacity-0'; ?> transition-all">
          <?php echo $cartCount; ?>
        </span>
      </a>

      <!-- Account Dropdown / Login -->
      <?php if (isLoggedIn()): ?>
        <div class="relative group">
          <button class="flex items-center space-x-1 hover:text-amber-500 transition-colors py-2">
            <i data-lucide="user" class="w-5 h-5"></i>
            <span class="text-xs uppercase tracking-wider font-semibold hidden md:inline"><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
            <i data-lucide="chevron-down" class="w-3 h-3"></i>
          </button>
          <div class="absolute right-0 w-48 mt-1 py-2 glass-morphism rounded shadow-lg border border-opacity-10 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50">
            <a href="dashboard.php" class="block px-4 py-2 text-xs uppercase tracking-wider hover:bg-amber-500 hover:text-white transition-all"><i data-lucide="layout-dashboard" class="w-3.5 h-3.5 inline mr-2"></i>Dashboard</a>
            <hr class="my-1 border-opacity-10 border-gray-400">
            <a href="dashboard.php?action=logout" class="block px-4 py-2 text-xs uppercase tracking-wider hover:bg-red-500 hover:text-white transition-all"><i data-lucide="log-out" class="w-3.5 h-3.5 inline mr-2"></i>Logout</a>
          </div>
        </div>
      <?php else: ?>
        <a href="dashboard.php?action=login" class="hover:text-amber-500 transition-colors" title="Login / Register">
          <i data-lucide="user" class="w-5 h-5"></i>
        </a>
      <?php endif; ?>

      <!-- Mobile Hamburger Drawer -->
      <button onclick="toggleMobileMenu()" class="md:hidden hover:text-amber-500 transition-colors">
        <i data-lucide="menu" id="hamburger-icon" class="w-6 h-6"></i>
      </button>
    </div>
  </nav>

  <!-- Mobile Drawer Menu -->
  <div id="mobile-menu" class="fixed inset-0 top-[60px] z-30 glass-morphism w-full h-[calc(100vh-60px)] px-8 py-10 flex flex-col space-y-6 md:hidden transform translate-x-full transition-transform duration-300 ease-in-out">
    <a href="index.php" class="text-lg uppercase tracking-widest hover:text-amber-500 font-semibold border-b border-gray-400 border-opacity-10 pb-4">Home</a>
    <a href="shop.php" class="text-lg uppercase tracking-widest hover:text-amber-500 font-semibold border-b border-gray-400 border-opacity-10 pb-4">Shop</a>
    <a href="about.php" class="text-lg uppercase tracking-widest hover:text-amber-500 font-semibold border-b border-gray-400 border-opacity-10 pb-4">About Us</a>
    <a href="contact.php" class="text-lg uppercase tracking-widest hover:text-amber-500 font-semibold border-b border-gray-400 border-opacity-10 pb-4">Contact Us</a>
    <a href="dashboard.php" class="text-lg uppercase tracking-widest hover:text-amber-500 font-semibold border-b border-gray-400 border-opacity-10 pb-4">My Account</a>
    
    <!-- Mobile Theme Switcher Row -->
    <div class="flex items-center justify-between border-b border-gray-400 border-opacity-10 pb-4 pt-2">
      <span class="text-lg uppercase tracking-widest hover:text-amber-500 font-semibold">Theme</span>
      <select onchange="changeTheme(this.value)" class="text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-2.5 py-1.5 font-bold uppercase tracking-wider text-amber-500 outline-none">
        <option value="light">Light</option>
        <option value="dark">Dark</option>
        <option value="blue">Blue</option>
      </select>
    </div>
  </div>

  <!-- Global Fullscreen Search Overlay -->
  <div id="search-overlay" class="fixed inset-0 bg-black bg-opacity-90 z-50 flex flex-col justify-start items-center pt-32 px-6 transition-all duration-300 opacity-0 pointer-events-none">
    <button onclick="closeSearchOverlay()" class="absolute top-8 right-8 text-white hover:text-amber-500 transition-colors">
      <i data-lucide="x" class="w-8 h-8"></i>
    </button>
    <div class="w-full max-w-2xl text-center">
      <h2 class="text-white text-3xl font-serif tracking-widest mb-8 uppercase">Search Our Collection</h2>
      <div class="relative mb-6">
        <input type="text" id="search-input" onkeyup="handleSearchSuggestions(event)" placeholder="Search silk dress, gold chronograph, oud..." class="w-full bg-transparent text-white border-b-2 border-gray-600 focus:border-amber-500 py-3 text-xl outline-none transition-all placeholder-gray-500 font-light text-center">
      </div>
      <div id="search-suggestions" class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-[50vh] overflow-y-auto mt-4 text-left"></div>
    </div>
  </div>

  <!-- Quick View Modal container -->
  <div id="quickview-modal" class="fixed inset-0 bg-black bg-opacity-70 z-50 flex items-center justify-center p-4 opacity-0 pointer-events-none transition-all duration-300">
    <div class="glass-morphism rounded-xl max-w-4xl w-full p-6 md:p-8 relative max-h-[90vh] overflow-y-auto border border-opacity-20">
      <button onclick="closeQuickView()" class="absolute top-4 right-4 hover:text-amber-500 transition-colors">
        <i data-lucide="x" class="w-6 h-6"></i>
      </button>
      <div id="quickview-content" class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <!-- Content Injected via AJAX -->
      </div>
    </div>
  </div>

  <!-- Toast Message Box -->
  <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col space-y-3"></div>
