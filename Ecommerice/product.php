<?php
/* Luxury eCommerce Product Details Page */
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Get Product ID
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    header("Location: shop.php");
    exit;
}

// Handle review submission POST action
$errorMsg = '';
$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    // Validate CSRF
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'CSRF validation failed. Security alert.';
    } else {
        $name = trim(strip_tags($_POST['review_name']));
        $rating = isset($_POST['review_rating']) ? (int)$_POST['review_rating'] : 5;
        $comment = trim(strip_tags($_POST['review_comment']));
        $userId = isLoggedIn() ? $_SESSION['user_id'] : null;

        if (empty($name) || empty($comment)) {
            $errorMsg = 'Please complete all review fields.';
        } else {
            try {
                // Insert review
                $stmtRev = $pdo->prepare("INSERT INTO reviews (product_id, user_id, name, rating, comment, status) VALUES (?, ?, ?, ?, ?, 'Approved')");
                $stmtRev->execute([$productId, $userId, $name, $rating, $comment]);

                // Update product average rating
                $stmtAvg = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE product_id = ? AND status = 'Approved'");
                $stmtAvg->execute([$productId]);
                $avgRating = (float)$stmtAvg->fetchColumn();

                $stmtUpdate = $pdo->prepare("UPDATE products SET rating = ? WHERE id = ?");
                $stmtUpdate->execute([$avgRating, $productId]);

                $successMsg = 'Thank you for your product review!';
            } catch (\PDOException $e) {
                $errorMsg = 'Failed to submit review. Try again.';
            }
        }
    }
}

// Fetch Product Details
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
} catch (\PDOException $e) {
    $product = null;
}

if (!$product) {
    $pageTitle = "Product Not Found";
    require_once 'includes/header.php';
    echo '
    <main class="max-w-7xl mx-auto px-6 py-20 text-center">
      <i data-lucide="package-search" class="w-16 h-16 text-gray-400 mx-auto mb-4"></i>
      <h3 class="font-serif text-xl uppercase tracking-wider mb-2">Luxury Item Not Found</h3>
      <a href="shop.php" class="px-6 py-2.5 bg-amber-500 text-white rounded text-xs uppercase tracking-wider font-bold">Return to Shop</a>
    </main>';
    require_once 'includes/footer.php';
    exit;
}

$pageTitle = $product['title'];
require_once 'includes/header.php';

// Product Structured Schema Markup
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Product",
  "name": "<?php echo htmlspecialchars($product['title']); ?>",
  "image": "<?php echo htmlspecialchars($images[0]['image_path']); ?>",
  "description": "<?php echo htmlspecialchars($product['description']); ?>",
  "offers": {
    "@type": "Offer",
    "priceCurrency": "PKR",
    "price": "<?php echo $product['flash_sale'] ? $product['discount_price'] : $product['price']; ?>",
    "availability": "https://schema.org/<?php echo ($product['stock'] > 0) ? 'InStock' : 'OutOfStock'; ?>"
  },
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": "<?php echo number_format($product['rating'], 1); ?>",
    "reviewCount": "<?php echo max(1, count($reviews)); ?>"
  }
}
</script>
<?php

// Fetch Product Images
$stmtImg = $pdo->prepare("SELECT image_path, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC");
$stmtImg->execute([$productId]);
$images = $stmtImg->fetchAll();
if (empty($images)) {
    $images = [['image_path' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80', 'is_primary' => 1]];
}

// Fetch Specifications
$specs = json_decode($product['specifications'], true) ?: [];

// Fetch Reviews
$stmtReviews = $pdo->prepare("SELECT * FROM reviews WHERE product_id = ? AND status = 'Approved' ORDER BY id DESC");
$stmtReviews->execute([$productId]);
$reviews = $stmtReviews->fetchAll();

// Fetch Related Products (same category, excluding current product)
$stmtRelated = $pdo->prepare("
    SELECT p.*, c.name as category, 
           (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image 
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = ? AND p.id != ? 
    LIMIT 4
");
$stmtRelated->execute([$product['category_id'], $productId]);
$relatedProducts = $stmtRelated->fetchAll();

// Setup color and size swatch arrays based on vertical
$colorsList = [];
$sizesList = [];
if ($product['category_slug'] === 'apparel') {
    $colorsList = ['Champagne Gold', 'Midnight Black', 'Royal Crimson'];
    $sizesList = ['S', 'M', 'L', 'XL'];
} elseif ($product['category_slug'] === 'timepieces') {
    $colorsList = ['Yellow Gold', 'Stealth Carbon'];
    $sizesList = ['38mm', '40mm', '42mm'];
}
?>

<!-- Breadcrumbs -->
<nav class="max-w-7xl mx-auto px-6 py-6 text-xs text-gray-500 uppercase tracking-widest flex items-center space-x-2">
  <a href="index.php" class="hover:text-amber-500 transition-colors">Home</a>
  <span>/</span>
  <a href="shop.php?category=<?php echo $product['category_slug']; ?>" class="hover:text-amber-500 transition-colors"><?php echo htmlspecialchars($product['category']); ?></a>
  <span>/</span>
  <span class="text-amber-500 font-semibold"><?php echo htmlspecialchars($product['title']); ?></span>
</nav>

<!-- Details Frame -->
<main class="max-w-7xl mx-auto px-6 py-8">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mb-16">
    
    <!-- Gallery Column -->
    <div>
      <div class="relative w-full h-[500px] overflow-hidden rounded-xl border border-opacity-10 bg-stone-50 dark:bg-stone-900 group">
        <img id="main-product-img" src="<?php echo $images[0]['image_path']; ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" class="w-full h-full object-cover transition-transform duration-500 cursor-zoom-in group-hover:scale-110">
      </div>
      <!-- Thumbnails Grid -->
      <div class="grid grid-cols-4 gap-4 mt-4">
        <?php foreach ($images as $idx => $img): ?>
          <div onclick="selectGalleryImg('<?php echo $img['image_path']; ?>', this)" class="h-20 rounded border overflow-hidden cursor-pointer transition-all <?php echo $idx === 0 ? 'border-amber-500 ring-1 ring-amber-500' : 'border-opacity-10'; ?>">
            <img src="<?php echo $img['image_path']; ?>" alt="thumbnail" class="w-full h-full object-cover">
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Info Column -->
    <div class="flex flex-col justify-between">
      <div>
        <!-- Category & Stock -->
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs uppercase tracking-widest text-amber-500 font-bold"><?php echo htmlspecialchars($product['category']); ?></span>
          <?php if ($product['stock'] <= 0): ?>
            <span class="px-2.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300">Sold Out</span>
          <?php elseif ($product['stock'] <= 4): ?>
            <span class="px-2.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-300 animate-pulse">Only <?php echo $product['stock']; ?> Left</span>
          <?php else: ?>
            <span class="px-2.5 py-0.5 rounded text-[9px] uppercase tracking-wider font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">In Stock</span>
          <?php endif; ?>
        </div>

        <h1 class="text-3xl md:text-5xl font-serif uppercase tracking-wider text-gray-900 dark:text-white mb-3 leading-tight"><?php echo htmlspecialchars($product['title']); ?></h1>
        
        <div class="flex items-center space-x-4 mb-6">
          <span class="flex items-center text-amber-500 text-sm">
            <i data-lucide="star" class="w-4 h-4 fill-current"></i>
            <span class="ml-1 font-bold"><?php echo number_format($product['rating'], 1); ?></span>
          </span>
          <span class="text-xs text-gray-400 font-semibold">(<?php echo count($reviews); ?> Verified Reviews)</span>
        </div>

        <div class="mb-6">
          <?php if ($product['flash_sale']): ?>
            <span class="text-3xl font-bold text-amber-500"><?php echo formatPrice($product['discount_price']); ?></span>
            <span class="text-sm line-through text-gray-500 ml-3"><?php echo formatPrice($product['price']); ?></span>
          <?php else: ?>
            <span class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo formatPrice($product['price']); ?></span>
          <?php endif; ?>
        </div>

        <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed mb-8"><?php echo htmlspecialchars($product['description']); ?></p>

        <!-- Dynamic Colors/Sizes Picker -->
        <?php if (!empty($colorsList) || !empty($sizesList)): ?>
          <div class="space-y-6 border-t border-gray-400 border-opacity-10 py-6 mb-6">
            <?php if (!empty($colorsList)): ?>
              <div>
                <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-3">Select Color</h4>
                <div class="flex space-x-3" id="color-selectors">
                  <?php foreach ($colorsList as $idx => $col): 
                      $bgCol = 'bg-stone-900';
                      if ($col === 'Champagne Gold') $bgCol = 'bg-amber-200';
                      if ($col === 'Royal Crimson') $bgCol = 'bg-red-800';
                      if ($col === 'Yellow Gold') $bgCol = 'bg-yellow-600';
                      if ($col === 'Stealth Carbon') $bgCol = 'bg-stone-800';
                  ?>
                    <button onclick="selectColor('<?php echo $col; ?>', this)" class="w-8 h-8 rounded-full <?php echo $bgCol; ?> border-2 <?php echo $idx === 0 ? 'border-amber-500 ring-2 ring-white dark:ring-black' : 'border-transparent'; ?> focus:outline-none hover:border-amber-500" title="<?php echo $col; ?>"></button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if (!empty($sizesList)): ?>
              <div>
                <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-3">Select Size</h4>
                <div class="flex space-x-2" id="size-selectors">
                  <?php foreach ($sizesList as $idx => $sz): ?>
                    <button onclick="selectSize('<?php echo $sz; ?>', this)" class="w-10 h-10 border rounded text-xs font-bold focus:outline-none hover:border-amber-500 transition-all <?php echo $idx === 1 ? 'border-amber-500 bg-amber-500 bg-opacity-10 text-amber-500 font-extrabold' : 'border-opacity-10'; ?>"><?php echo $sz; ?></button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <!-- Quantity Counter -->
        <div class="mb-6">
          <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-3">Quantity</h4>
          <div class="flex items-center space-x-3 w-32 border border-gray-400 border-opacity-10 rounded glass-morphism p-1">
            <button onclick="changeQty(-1)" class="w-8 h-8 flex items-center justify-center text-gray-500 hover:text-amber-500"><i data-lucide="minus" class="w-4 h-4"></i></button>
            <input type="number" id="qty-input" min="1" value="1" readonly class="w-10 bg-transparent text-center text-xs font-bold focus:outline-none">
            <button onclick="changeQty(1)" class="w-8 h-8 flex items-center justify-center text-gray-500 hover:text-amber-500"><i data-lucide="plus" class="w-4 h-4"></i></button>
          </div>
        </div>
      </div>

      <!-- Action Panel -->
      <div class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <button <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?> onclick="addToCartFlow(<?php echo $product['id']; ?>)" class="w-full py-4 border border-amber-500 hover:bg-amber-500 hover:text-white transition-all text-amber-500 rounded uppercase tracking-wider text-xs font-bold shine-hover disabled:opacity-50 disabled:cursor-not-allowed">Add To Cart</button>
          <button <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?> onclick="buyNowFlow(<?php echo $product['id']; ?>)" class="w-full py-4 bg-amber-500 hover:bg-amber-600 transition-all text-white rounded uppercase tracking-wider text-xs font-bold shine-hover disabled:opacity-50 disabled:cursor-not-allowed">Buy Now</button>
        </div>
        
        <button <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?> onclick="orderOnWhatsAppFlow()" class="w-full py-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded uppercase tracking-wider text-xs font-bold transition-colors flex items-center justify-center space-x-2 shine-hover disabled:opacity-50 disabled:cursor-not-allowed">
          <i data-lucide="message-square" class="w-4 h-4"></i>
          <span>Order on WhatsApp</span>
        </button>
      </div>

    </div>
  </div>

  <!-- Tabs Specs & Comments -->
  <section class="grid grid-cols-1 md:grid-cols-2 gap-12 border-t border-gray-400 border-opacity-10 pt-16 mb-20">
    
    <!-- Specifications -->
    <div>
      <h3 class="text-xl font-serif uppercase tracking-wider mb-6 text-gray-900 dark:text-white">Product Specifications</h3>
      <div class="glass-morphism rounded-lg border border-opacity-10 overflow-hidden">
        <table class="w-full text-xs text-left border-collapse">
          <?php if (empty($specs)): ?>
            <tr><td class="px-6 py-4 text-gray-500">No specifications declared.</td></tr>
          <?php else: ?>
            <?php foreach ($specs as $key => $val): ?>
              <tr class="border-b border-gray-400 border-opacity-10">
                <td class="px-6 py-4 font-semibold uppercase text-gray-500 w-1/3"><?php echo htmlspecialchars($key); ?></td>
                <td class="px-6 py-4 text-gray-800 dark:text-gray-200 font-medium"><?php echo htmlspecialchars($val); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <!-- Review System -->
    <div>
      <h3 class="text-xl font-serif uppercase tracking-wider mb-6 text-gray-900 dark:text-white">Customer Reviews</h3>
      
      <!-- Status Feedbacks -->
      <?php if (!empty($successMsg)): ?>
        <div class="bg-emerald-950 border border-emerald-500 text-emerald-300 p-4 rounded mb-6 text-xs uppercase tracking-wider font-semibold">
          <?php echo $successMsg; ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($errorMsg)): ?>
        <div class="bg-red-950 border border-red-500 text-red-300 p-4 rounded mb-6 text-xs uppercase tracking-wider font-semibold">
          <?php echo $errorMsg; ?>
        </div>
      <?php endif; ?>

      <!-- Reviews Feed -->
      <div class="space-y-6 max-h-[350px] overflow-y-auto pr-2 mb-8">
        <?php if (empty($reviews)): ?>
          <div class="text-xs text-gray-500 text-center py-6">Be the first to review this product.</div>
        <?php else: ?>
          <?php foreach ($reviews as $rev): 
              $stars = Array($rev['rating']);
          ?>
            <div class="border-b border-gray-400 border-opacity-10 pb-4">
              <div class="flex items-center justify-between mb-1.5">
                <span class="text-xs uppercase tracking-wider font-bold text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($rev['name']); ?></span>
                <span class="text-[10px] text-gray-400 font-semibold"><?php echo date('Y-m-d', strtotime($rev['created_at'])); ?></span>
              </div>
              <div class="text-amber-500 mb-2">
                <?php for ($i=0; $i<$rev['rating']; $i++): ?><i data-lucide="star" class="w-3.5 h-3.5 fill-current inline"></i><?php endfor; ?>
              </div>
              <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed"><?php echo htmlspecialchars($rev['comment']); ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Add Review Form -->
      <div class="glass-morphism rounded-lg border border-opacity-10 p-6">
        <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-4">Write a Review</h4>
        <form method="POST" action="product.php?id=<?php echo $product['id']; ?>" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
          <div class="grid grid-cols-2 gap-4">
            <input type="text" name="review_name" required placeholder="Your Name" value="<?php echo isLoggedIn() ? htmlspecialchars($_SESSION['user_name']) : ''; ?>" class="text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            
            <select name="review_rating" class="text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
              <option value="5">5 Stars (Excellent)</option>
              <option value="4">4 Stars (Good)</option>
              <option value="3">3 Stars (Average)</option>
              <option value="2">2 Stars (Fair)</option>
              <option value="1">1 Star (Poor)</option>
            </select>
          </div>
          <textarea name="review_comment" required rows="3" placeholder="Describe your experience with this luxury item..." class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300"></textarea>
          <button type="submit" name="submit_review" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-600 transition-colors text-white text-xs uppercase tracking-widest font-bold rounded">Submit Review</button>
        </form>
      </div>
    </div>

  </section>

  <!-- Related Products -->
  <section class="border-t border-gray-400 border-opacity-10 pt-16">
    <div class="text-center mb-12">
      <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Atelier Selection</span>
      <h2 class="text-3xl font-serif uppercase tracking-wider mt-2 mb-4">Related Luxury Items</h2>
      <div class="w-12 h-0.5 bg-amber-500 mx-auto"></div>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8">
      <?php if (empty($relatedProducts)): ?>
        <div class="col-span-4 text-center py-6 text-xs text-gray-500">No related items found in database.</div>
      <?php else: ?>
        <?php foreach ($relatedProducts as $rp): 
            $rpWish = false;
            if (isLoggedIn()) {
                $stmtCheck = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
                $stmtCheck->execute([$_SESSION['user_id'], $rp['id']]);
                $rpWish = (bool)$stmtCheck->fetch();
            } else {
                $rpWish = in_array($rp['id'], $_SESSION['wishlist']);
            }
            $wishIconClass = $rpWish ? "fill-current text-red-500" : "text-gray-400 group-hover:text-amber-500";
            $rpImg = $rp['image'] ?? 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80';
            
            $rpPrice = $rp['flash_sale']
              ? '<span class="font-bold text-amber-500">' . formatPrice($rp['discount_price']) . '</span> <span class="text-[10px] line-through text-gray-500 ml-2">' . formatPrice($rp['price']) . '</span>'
              : '<span class="font-bold text-gray-700 dark:text-gray-300">' . formatPrice($rp['price']) . '</span>';
        ?>
          <div class="glass-morphism rounded-xl overflow-hidden border border-opacity-5 hover:border-amber-500 transition-all flex flex-col justify-between group">
            <div class="relative h-64 overflow-hidden zoom-image-container">
              <a href="product.php?id=<?php echo $rp['id']; ?>">
                <img src="<?php echo $rpImg; ?>" alt="<?php echo htmlspecialchars($rp['title']); ?>" class="w-full h-full object-cover">
              </a>
              <button onclick="toggleWishlistAjax(<?php echo $rp['id']; ?>, this)" class="absolute top-3 right-3 bg-white dark:bg-stone-900 bg-opacity-80 dark:bg-opacity-80 p-2 rounded-full shadow hover:scale-110 transition-transform z-10">
                <i data-lucide="heart" class="w-4 h-4 <?php echo $wishIconClass; ?>"></i>
              </button>
              <div class="absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black opacity-0 group-hover:opacity-100 transition-opacity flex justify-center z-10">
                <button onclick="openQuickView(<?php echo $rp['id']; ?>)" class="px-4 py-2 bg-white text-black hover:bg-amber-500 hover:text-white rounded uppercase tracking-wider text-[9px] font-bold transition-colors shadow">Quick View</button>
              </div>
            </div>
            <div class="p-4 flex flex-col justify-between flex-grow">
              <div>
                <span class="text-[10px] text-amber-500 uppercase tracking-widest font-bold"><?php echo htmlspecialchars($rp['category']); ?></span>
                <h3 class="text-sm font-serif uppercase tracking-wider mt-1 mb-2 font-medium text-gray-800 dark:text-gray-200">
                  <a href="product.php?id=<?php echo $rp['id']; ?>" class="hover:text-amber-500 transition-colors"><?php echo htmlspecialchars($rp['title']); ?></a>
                </h3>
              </div>
              <div class="flex items-center justify-between mt-auto border-t border-gray-400 border-opacity-10 pt-3">
                <div><?php echo $rpPrice; ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>

</main>

<script>
  let selectedColor = '<?php echo isset($colorsList[0]) ? $colorsList[0] : "Default"; ?>';
  let selectedSize = '<?php echo isset($sizesList[1]) ? $sizesList[1] : "OS"; ?>';
  const maxStock = <?php echo $product['stock']; ?>;

  function changeQty(offset) {
    const input = document.getElementById("qty-input");
    let val = parseInt(input.value) + offset;
    if (val < 1) val = 1;
    if (val > maxStock) val = maxStock;
    input.value = val;
  }

  function selectGalleryImg(imgSrc, element) {
    document.getElementById("main-product-img").src = imgSrc;
    document.querySelectorAll(".grid > div[onclick]").forEach(div => {
      div.classList.remove("border-amber-500", "ring-1", "ring-amber-500");
      div.classList.add("border-opacity-10");
    });
    element.classList.add("border-amber-500", "ring-1", "ring-amber-500");
    element.classList.remove("border-opacity-10");
  }

  function selectColor(color, btn) {
    selectedColor = color;
    document.querySelectorAll("#color-selectors > button").forEach(b => {
      b.classList.remove("border-amber-500", "ring-2", "ring-white", "dark:ring-black");
      b.classList.add("border-transparent");
    });
    btn.classList.add("border-amber-500", "ring-2", "ring-white", "dark:ring-black");
    btn.classList.remove("border-transparent");
    showToast(`Selected color: ${color}`);
  }

  function selectSize(size, btn) {
    selectedSize = size;
    document.querySelectorAll("#size-selectors > button").forEach(b => {
      b.classList.remove("border-amber-500", "bg-amber-500", "bg-opacity-10", "text-amber-500", "font-extrabold");
      b.classList.add("border-opacity-10");
    });
    btn.classList.add("border-amber-500", "bg-amber-500", "bg-opacity-10", "text-amber-500", "font-extrabold");
    btn.classList.remove("border-opacity-10");
    showToast(`Selected size: ${size}`);
  }

  function addToCartFlow(productId) {
    const qty = parseInt(document.getElementById("qty-input").value);
    updateCartAjax(productId, qty, selectedColor, selectedSize);
  }

  function buyNowFlow(productId) {
    const qty = parseInt(document.getElementById("qty-input").value);
    updateCartAjax(productId, qty, selectedColor, selectedSize, () => {
        window.location.href = "cart.php";
    });
  }

  // Dynamic order building for WhatsApp API
  function orderOnWhatsAppFlow() {
    const qty = parseInt(document.getElementById("qty-input").value);
    const price = <?php echo $product['flash_sale'] ? $product['discount_price'] : $product['price']; ?>;
    const total = qty * price;
    const title = '<?php echo addslashes($product['title']); ?>';
    
    const text = `Hi Aurelia Luxury Store! I am interested in placing an order:
• Product Name: ${title}
• Selected Color: ${selectedColor}
• Selected Size: ${selectedSize}
• Price per unit: Rs ${price}
• Quantity: ${qty}
• Total Order Value: Rs ${total}

Please verify the item's availability in stock. Thank you!`;

    const encodedText = encodeURIComponent(text);
    const waURL = `https://wa.me/923477128889?text=${encodedText}`;
    window.open(waURL, "_blank");
  }
</script>

<?php require_once 'includes/footer.php'; ?>
