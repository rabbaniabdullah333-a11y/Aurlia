<?php
/* Luxury eCommerce Shop Catalog Page */
$pageTitle = "Aurelia Catalog | Luxury Selection";
require_once 'includes/header.php';

// Breadcrumb Schema Markup
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [{
    "@type": "ListItem",
    "position": 1,
    "name": "Home",
    "item": "index.php"
  },{
    "@type": "ListItem",
    "position": 2,
    "name": "Shop",
    "item": "shop.php"
  }]
}
</script>
<?php

// Parse query parameters
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$selectedCats = isset($_GET['categories']) && is_array($_GET['categories']) ? $_GET['categories'] : [];
if (!empty($selectedCategory) && !in_array($selectedCategory, $selectedCats)) {
    $selectedCats[] = $selectedCategory;
}

$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 5000;
$showFlash = isset($_GET['flash_sale']) && $_GET['flash_sale'] == 1;
$showNew = isset($_GET['new_arrival']) && $_GET['new_arrival'] == 1;
$sortBy = $_GET['sort'] ?? 'popularity';

// Compile dynamic SQL statement using prepared statements
$where = [];
$params = [];

if ($searchQuery !== '') {
    $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

if (!empty($selectedCats)) {
    $placeholders = implode(',', array_fill(0, count($selectedCats), '?'));
    $where[] = "c.slug IN ($placeholders)";
    foreach ($selectedCats as $slug) {
        $params[] = $slug;
    }
}

$where[] = "(CASE WHEN p.flash_sale = 1 THEN p.discount_price ELSE p.price END) <= ?";
$params[] = $maxPrice;

if ($showFlash) {
    $where[] = "p.flash_sale = 1";
}
if ($showNew) {
    $where[] = "p.new_arrival = 1";
}

$sql = "SELECT p.*, c.name as category, c.slug as category_slug,
        (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image 
        FROM products p
        JOIN categories c ON p.category_id = c.id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

// Sorting logic
if ($sortBy === 'price-low') {
    $sql .= " ORDER BY (CASE WHEN p.flash_sale = 1 THEN p.discount_price ELSE p.price END) ASC";
} elseif ($sortBy === 'price-high') {
    $sql .= " ORDER BY (CASE WHEN p.flash_sale = 1 THEN p.discount_price ELSE p.price END) DESC";
} elseif ($sortBy === 'rating') {
    $sql .= " ORDER BY p.rating DESC";
} else {
    // default: popularity / best_seller first
    $sql .= " ORDER BY p.best_seller DESC, p.id DESC";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (\PDOException $e) {
    $products = [];
}
?>

<!-- Shop Page Header -->
<header class="py-12 bg-stone-100 dark:bg-stone-900 border-b border-gray-400 border-opacity-10 text-center">
  <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Collections</span>
  <h1 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mt-2 mb-3">Atelier Catalog</h1>
  <p class="text-[10px] uppercase tracking-widest text-gray-500 dark:text-gray-400">Refine your standard of living</p>
</header>

<!-- Catalog Layout -->
<main class="max-w-7xl mx-auto px-6 py-12">
  <div class="flex flex-col md:flex-row gap-10">
    
    <!-- Sidebar Filter Form -->
    <aside class="w-full md:w-64 flex-shrink-0">
      <form method="GET" action="shop.php" id="filter-form" class="glass-morphism rounded-xl p-6 border border-opacity-10 sticky top-28">
        
        <!-- Search Keyword -->
        <div class="mb-8">
          <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-3">Search Catalog</h4>
          <div class="relative">
            <input type="text" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search..." class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            <button type="submit" class="absolute right-3 top-3"><i data-lucide="search" class="w-4 h-4 text-gray-400"></i></button>
          </div>
        </div>

        <!-- Categories Checkboxes -->
        <div class="mb-8">
          <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-4">Categories</h4>
          <div class="space-y-3">
            <?php 
            try {
                $categoriesList = $pdo->query("SELECT name, slug FROM categories ORDER BY name ASC")->fetchAll();
            } catch (\PDOException $e) {
                $categoriesList = [];
            }
            foreach ($categoriesList as $cat):
              $name = $cat['name'];
              $slug = $cat['slug'];
              $checked = in_array($slug, $selectedCats) ? 'checked' : '';
            ?>
              <label class="flex items-center space-x-3 cursor-pointer text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-amber-500">
                <input type="checkbox" name="categories[]" value="<?php echo htmlspecialchars($slug); ?>" <?php echo $checked; ?> onchange="this.form.submit()" class="custom-checkbox">
                <span><?php echo htmlspecialchars($name); ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Max Price Slider -->
        <div class="mb-8">
          <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-3">Max Price</h4>
          <div class="flex items-center justify-between text-xs font-bold mb-2">
            <span>Rs 0</span>
            <span id="price-val" class="text-amber-500"><?php echo formatPrice($maxPrice); ?></span>
          </div>
          <input type="range" name="max_price" min="100" max="5000" step="50" value="<?php echo $maxPrice; ?>" oninput="document.getElementById('price-val').innerText = 'Rs ' + parseInt(this.value).toLocaleString()" onchange="this.form.submit()" class="w-full accent-amber-500 cursor-pointer">
        </div>

        <!-- Promotions -->
        <div class="mb-8">
          <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-4">Promotions</h4>
          <div class="space-y-3">
            <label class="flex items-center space-x-3 cursor-pointer text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-amber-500">
              <input type="checkbox" name="flash_sale" value="1" <?php echo $showFlash ? 'checked' : ''; ?> onchange="this.form.submit()" class="custom-checkbox">
              <span>Flash Sale Offers</span>
            </label>
            <label class="flex items-center space-x-3 cursor-pointer text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-amber-500">
              <input type="checkbox" name="new_arrival" value="1" <?php echo $showNew ? 'checked' : ''; ?> onchange="this.form.submit()" class="custom-checkbox">
              <span>New Arrivals</span>
            </label>
          </div>
        </div>

        <!-- Reset Button -->
        <a href="shop.php" class="block text-center w-full py-2.5 bg-stone-900 dark:bg-stone-100 hover:bg-amber-500 dark:hover:bg-amber-500 text-white dark:text-black hover:text-white dark:hover:text-white rounded text-[10px] uppercase tracking-widest font-bold transition-colors">Clear Filters</a>

      </form>
    </aside>

    <!-- Product Showcase -->
    <section class="flex-grow">
      
      <!-- Catalog Toolbar -->
      <div class="flex flex-col sm:flex-row justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4 text-xs">
        <div class="text-gray-500 mb-4 sm:mb-0">
          Showing <span class="font-bold text-gray-800 dark:text-gray-200"><?php echo count($products); ?></span> unique luxury products
        </div>
        
        <!-- Sorting -->
        <div class="flex items-center space-x-3">
          <span class="text-gray-500 font-semibold uppercase">Sort By:</span>
          <!-- Access Form submit via JS on selection change -->
          <select name="sort" form="filter-form" onchange="this.form.submit()" class="bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 font-semibold text-gray-700 dark:text-gray-300">
            <option value="popularity" <?php echo ($sortBy === 'popularity') ? 'selected' : ''; ?>>Popularity</option>
            <option value="price-low" <?php echo ($sortBy === 'price-low') ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price-high" <?php echo ($sortBy === 'price-high') ? 'selected' : ''; ?>>Price: High to Low</option>
            <option value="rating" <?php echo ($sortBy === 'rating') ? 'selected' : ''; ?>>Rating</option>
          </select>
        </div>
      </div>

      <!-- Catalog Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php if (empty($products)): ?>
          <div class="col-span-3 text-center py-20">
            <i data-lucide="package-open" class="w-16 h-16 text-gray-400 mx-auto mb-4"></i>
            <h3 class="font-serif text-xl uppercase tracking-wider mb-2 text-gray-800 dark:text-gray-200">No Items Found</h3>
            <p class="text-xs text-gray-500">Try adjusting your filters or search keywords.</p>
          </div>
        <?php else: ?>
          <?php foreach ($products as $p): 
              // Wishlist check
              $isInWishlist = false;
              if (isLoggedIn()) {
                  $stmtCheck = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
                  $stmtCheck->execute([$_SESSION['user_id'], $p['id']]);
                  $isInWishlist = (bool)$stmtCheck->fetch();
              } else {
                  $isInWishlist = in_array($p['id'], $_SESSION['wishlist']);
              }
              $wishClass = $isInWishlist ? 'fill-current text-red-500' : 'text-gray-400 group-hover:text-amber-500';
              $imgUrl = $p['image'] ?? 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80';
              
              $priceHtml = $p['flash_sale']
                ? '<span class="font-bold text-amber-500">' . formatPrice($p['discount_price']) . '</span> <span class="text-[10px] line-through text-gray-500 ml-2">' . formatPrice($p['price']) . '</span>'
                : '<span class="font-bold text-gray-700 dark:text-gray-300">' . formatPrice($p['price']) . '</span>';
          ?>
            <div class="glass-morphism rounded-xl overflow-hidden border border-opacity-5 hover:border-amber-500 transition-all flex flex-col justify-between group">
              <div class="relative h-64 overflow-hidden zoom-image-container">
                <a href="product.php?id=<?php echo $p['id']; ?>">
                  <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="w-full h-full object-cover">
                </a>
                <!-- Labels -->
                <div class="absolute top-3 left-3 flex flex-col space-y-1 z-10">
                  <?php if ($p['flash_sale']): ?><span class="bg-amber-500 text-white text-[8px] uppercase tracking-wider font-bold px-2 py-0.5 rounded">Sale</span><?php endif; ?>
                  <?php if ($p['new_arrival']): ?><span class="bg-stone-900 text-white border border-gray-700 text-[8px] uppercase tracking-wider font-bold px-2 py-0.5 rounded">New</span><?php endif; ?>
                  <?php if ($p['stock'] <= 0): ?><span class="bg-red-500 text-white text-[8px] uppercase tracking-wider font-bold px-2 py-0.5 rounded">Sold Out</span><?php endif; ?>
                </div>
                <!-- Wishlist Toggle -->
                <button onclick="toggleWishlistAjax(<?php echo $p['id']; ?>, this)" class="absolute top-3 right-3 bg-white dark:bg-stone-900 bg-opacity-80 dark:bg-opacity-80 p-2 rounded-full shadow hover:scale-110 transition-transform z-10">
                  <i data-lucide="heart" class="w-4 h-4 <?php echo $wishClass; ?>"></i>
                </button>
                <!-- Quick View Modal Trigger -->
                <div class="absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black opacity-0 group-hover:opacity-100 transition-opacity flex justify-center z-10">
                  <button onclick="openQuickView(<?php echo $p['id']; ?>)" class="px-4 py-2 bg-white text-black hover:bg-amber-500 hover:text-white rounded uppercase tracking-wider text-[9px] font-bold transition-colors shadow">Quick View</button>
                </div>
              </div>
              <div class="p-4 flex flex-col justify-between flex-grow">
                <div>
                  <span class="text-[10px] text-amber-500 uppercase tracking-widest font-bold"><?php echo htmlspecialchars($p['category']); ?></span>
                  <h3 class="text-sm font-serif uppercase tracking-wider mt-1 mb-2 font-medium text-gray-800 dark:text-gray-200">
                    <a href="product.php?id=<?php echo $p['id']; ?>" class="hover:text-amber-500 transition-colors"><?php echo htmlspecialchars($p['title']); ?></a>
                  </h3>
                  <div class="flex items-center space-x-1 text-amber-500 text-xs mb-3">
                    <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i>
                    <span class="font-bold"><?php echo number_format($p['rating'], 1); ?></span>
                  </div>
                </div>
                <div class="flex items-center justify-between mt-auto border-t border-gray-400 border-opacity-10 pt-3">
                  <div><?php echo $priceHtml; ?></div>
                  <?php if ($p['stock'] > 0): ?>
                    <button onclick="updateCartAjax(<?php echo $p['id']; ?>, 1)" class="text-gray-700 dark:text-gray-300 hover:text-amber-500 transition-colors" title="Add to Cart">
                      <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    </button>
                  <?php else: ?>
                    <span class="text-[9px] text-red-500 font-bold uppercase">Sold Out</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </section>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>
