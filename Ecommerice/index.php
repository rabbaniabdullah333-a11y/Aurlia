<?php
/* Luxury eCommerce Home Page */
$pageTitle = "Aurelia | Premium Luxury Fashion & Lifestyle Store";
require_once 'includes/header.php';

// Organization Schema Markup
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Aurelia Store",
  "url": "index.php",
  "logo": "https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=1200&q=80",
  "contactPoint": {
    "@type": "ContactPoint",
    "telephone": "+923477128889",
    "contactType": "customer service"
  }
}
</script>
<?php
// Fetch best sellers from database with their primary image
try {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category, 
               (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.best_seller = 1
        LIMIT 4
    ");
    $bestSellers = $stmt->fetchAll();
} catch (\PDOException $e) {
    $bestSellers = [];
}
?>

<!-- Hero Slider Section -->
<section class="relative w-full h-[85vh] overflow-hidden">
  <div id="hero-slider" class="w-full h-full relative">
    <!-- Slide 1 -->
    <div class="slide absolute inset-0 opacity-100 transition-opacity duration-1000 ease-in-out">
      <div class="absolute inset-0 bg-black bg-opacity-40 z-10"></div>
      <img src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=1920&q=80" alt="Luxury Gown" class="w-full h-full object-cover">
      <div class="absolute inset-0 flex flex-col justify-center items-start px-8 md:px-24 z-20 text-white">
        <span class="text-amber-500 uppercase tracking-widest text-xs font-bold mb-4 animate-fade-in-up">Haute Couture Collection</span>
        <h1 class="text-4xl md:text-7xl font-serif tracking-wide mb-6 leading-tight max-w-2xl animate-fade-in-up">The Essence of Pure Silk</h1>
        <p class="text-xs md:text-sm tracking-wider max-w-md mb-8 font-light leading-relaxed animate-fade-in-up">Elevate your evening wardrobe with Mulberry silk gowns tailored to perfection in Florence.</p>
        <a href="shop.php?category=Apparel" class="px-8 py-3.5 bg-amber-500 hover:bg-amber-600 transition-all text-white text-xs uppercase tracking-widest font-bold rounded shine-hover pulse-gold">Discover Gowns</a>
      </div>
    </div>
    <!-- Slide 2 -->
    <div class="slide absolute inset-0 opacity-0 transition-opacity duration-1000 ease-in-out">
      <div class="absolute inset-0 bg-black bg-opacity-40 z-10"></div>
      <img src="https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?auto=format&fit=crop&w=1920&q=80" alt="Chronograph Watch" class="w-full h-full object-cover">
      <div class="absolute inset-0 flex flex-col justify-center items-start px-8 md:px-24 z-20 text-white">
        <span class="text-amber-500 uppercase tracking-widest text-xs font-bold mb-4">Precision Craftsmanship</span>
        <h1 class="text-4xl md:text-7xl font-serif tracking-wide mb-6 leading-tight max-w-2xl">Swiss Sovereignty</h1>
        <p class="text-xs md:text-sm tracking-wider max-w-md mb-8 font-light leading-relaxed">Handmade luxury timepieces engineered with 18k solid gold chronographs.</p>
        <a href="shop.php?category=Timepieces" class="px-8 py-3.5 bg-amber-500 hover:bg-amber-600 transition-all text-white text-xs uppercase tracking-widest font-bold rounded shine-hover">Explore Watches</a>
      </div>
    </div>
  </div>
  <!-- Slider Navigation Buttons -->
  <button onclick="prevSlide()" class="absolute left-6 top-1/2 -translate-y-1/2 z-30 text-white hover:text-amber-500 transition-colors bg-black bg-opacity-20 hover:bg-opacity-40 p-2 rounded-full">
    <i data-lucide="chevron-left" class="w-6 h-6"></i>
  </button>
  <button onclick="nextSlide()" class="absolute right-6 top-1/2 -translate-y-1/2 z-30 text-white hover:text-amber-500 transition-colors bg-black bg-opacity-20 hover:bg-opacity-40 p-2 rounded-full">
    <i data-lucide="chevron-right" class="w-6 h-6"></i>
  </button>
</section>

<!-- Luxury Brand Marquee -->
<section class="border-t border-b border-gray-400 border-opacity-10 py-6 overflow-hidden glass-morphism">
  <div class="animate-marquee whitespace-nowrap flex space-x-16 text-sm tracking-widest font-light text-gray-500 dark:text-gray-400">
    <span>DIOR • PARIS</span>
    <span>TESLA • ELECTRIC LUXURY</span>
    <span>APPLE • DESIGN ETHOS</span>
    <span>NIKE • LIMITLESS SPORT</span>
    <span>ZARA • EDITORIAL ATELIER</span>
    <span>AUDEMARS PIGUET • SWISS</span>
    <!-- Duplicate for infinite marquee scrolling -->
    <span>DIOR • PARIS</span>
    <span>TESLA • ELECTRIC LUXURY</span>
    <span>APPLE • DESIGN ETHOS</span>
    <span>NIKE • LIMITLESS SPORT</span>
    <span>ZARA • EDITORIAL ATELIER</span>
    <span>AUDEMARS PIGUET • SWISS</span>
  </div>
</section>

<!-- Categories Grid -->
<section class="max-w-7xl mx-auto px-6 py-20">
  <div class="text-center mb-16">
    <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Exquisite Selection</span>
    <h2 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mt-2 mb-4">Shop By Category</h2>
    <div class="w-12 h-0.5 bg-amber-500 mx-auto"></div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    <!-- Apparel -->
    <a href="shop.php?category=Apparel" class="group relative block h-[450px] zoom-image-container rounded-lg border border-opacity-10">
      <img src="https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80" alt="Apparel" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-80 z-10"></div>
      <div class="absolute bottom-8 left-8 z-20 text-white">
        <h3 class="text-xl uppercase tracking-widest font-serif mb-1 group-hover:text-amber-400 transition-colors">Apparel</h3>
        <p class="text-[10px] uppercase tracking-wider font-semibold opacity-60">Silk, Cashmere & Linen</p>
      </div>
    </a>
    <!-- Timepieces -->
    <a href="shop.php?category=Timepieces" class="group relative block h-[450px] zoom-image-container rounded-lg border border-opacity-10">
      <img src="https://images.unsplash.com/photo-1524592094714-0f0654e20314?auto=format&fit=crop&w=800&q=80" alt="Timepieces" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-80 z-10"></div>
      <div class="absolute bottom-8 left-8 z-20 text-white">
        <h3 class="text-xl uppercase tracking-widest font-serif mb-1 group-hover:text-amber-400 transition-colors">Timepieces</h3>
        <p class="text-[10px] uppercase tracking-wider font-semibold opacity-60">Swiss Automatic movements</p>
      </div>
    </a>
    <!-- Fragrances -->
    <a href="shop.php?category=Fragrance" class="group relative block h-[450px] zoom-image-container rounded-lg border border-opacity-10">
      <img src="https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=800&q=80" alt="Fragrance" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-80 z-10"></div>
      <div class="absolute bottom-8 left-8 z-20 text-white">
        <h3 class="text-xl uppercase tracking-widest font-serif mb-1 group-hover:text-amber-400 transition-colors">Fragrances</h3>
        <p class="text-[10px] uppercase tracking-wider font-semibold opacity-60">Oud, Saffron & Damask Rose</p>
      </div>
    </a>
    <!-- Accessories -->
    <a href="shop.php?category=Accessories" class="group relative block h-[450px] zoom-image-container rounded-lg border border-opacity-10">
      <img src="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=800&q=80" alt="Accessories" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-80 z-10"></div>
      <div class="absolute bottom-8 left-8 z-20 text-white">
        <h3 class="text-xl uppercase tracking-widest font-serif mb-1 group-hover:text-amber-400 transition-colors">Accessories</h3>
        <p class="text-[10px] uppercase tracking-wider font-semibold opacity-60">Full-grain leather & gold signets</p>
      </div>
    </a>
  </div>
</section>

<!-- Daily Flash Sale Banner -->
<section class="max-w-7xl mx-auto px-6 py-10">
  <div class="bg-stone-950 text-white rounded-2xl overflow-hidden shadow-2xl border border-amber-500 border-opacity-25 grid grid-cols-1 md:grid-cols-2">
    <div class="p-8 md:p-16 flex flex-col justify-center">
      <span class="text-amber-500 text-xs uppercase tracking-widest font-bold mb-2">Limited Time Exclusive</span>
      <h2 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mb-6">Imperial Flash Sale</h2>
      
      <!-- JavaScript Countdown timer -->
      <div class="grid grid-cols-4 gap-4 mb-8 max-w-xs text-center">
        <div class="glass-morphism border-amber-500 border-opacity-20 p-3 rounded">
          <span id="timer-hours" class="text-xl md:text-2xl font-bold font-serif text-amber-500">23</span>
          <p class="text-[9px] uppercase tracking-widest opacity-60">Hrs</p>
        </div>
        <div class="glass-morphism border-amber-500 border-opacity-20 p-3 rounded">
          <span id="timer-minutes" class="text-xl md:text-2xl font-bold font-serif text-amber-500">59</span>
          <p class="text-[9px] uppercase tracking-widest opacity-60">Mins</p>
        </div>
        <div class="glass-morphism border-amber-500 border-opacity-20 p-3 rounded">
          <span id="timer-seconds" class="text-xl md:text-2xl font-bold font-serif text-amber-500">59</span>
          <p class="text-[9px] uppercase tracking-widest opacity-60">Secs</p>
        </div>
        <div class="glass-morphism border-amber-500 border-opacity-20 p-3 rounded animate-pulse">
          <span class="text-xl md:text-2xl font-bold font-serif text-amber-500">-20%</span>
          <p class="text-[9px] uppercase tracking-widest opacity-60">Sale</p>
        </div>
      </div>
      
      <p class="text-xs text-gray-400 mb-8 leading-relaxed font-light">Acquire our signature Aurelia Silk Gown and D'Or Imperial Oud Fragrances at special pricing. Offers reset dynamically every day.</p>
      <a href="shop.php?filter=flashSale" class="px-8 py-3.5 bg-amber-500 hover:bg-amber-600 transition-all text-white text-xs uppercase tracking-widest font-bold rounded self-start shine-hover">Enter Flash Room</a>
    </div>
    <div class="h-64 md:h-full min-h-[350px] relative">
      <img src="https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=80" alt="Flash Sale Parfum" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-black bg-opacity-20"></div>
    </div>
  </div>
</section>

<!-- Featured Best Sellers -->
<section class="max-w-7xl mx-auto px-6 py-20">
  <div class="text-center mb-16">
    <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Curated Atelier</span>
    <h2 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mt-2 mb-4">Best Sellers</h2>
    <div class="w-12 h-0.5 bg-amber-500 mx-auto"></div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8">
    <?php if (empty($bestSellers)): ?>
      <div class="col-span-4 text-center text-gray-500 py-10 text-xs font-semibold">No best-selling items in database catalog.</div>
    <?php else: ?>
      <?php foreach ($bestSellers as $p): 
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
            : '<span class="font-bold text-gray-750 dark:text-gray-300">' . formatPrice($p['price']) . '</span>';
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
            <!-- Wishlist Button -->
            <button onclick="toggleWishlistAjax(<?php echo $p['id']; ?>, this)" class="absolute top-3 right-3 bg-white dark:bg-stone-900 bg-opacity-80 dark:bg-opacity-80 p-2 rounded-full shadow hover:scale-110 transition-transform z-10">
              <i data-lucide="heart" class="w-4 h-4 <?php echo $wishClass; ?>"></i>
            </button>
            <!-- Hover Quick View -->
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

<!-- Customer Reviews Slider -->
<section class="glass-morphism py-20 px-6 my-20">
  <div class="max-w-4xl mx-auto text-center relative">
    <div class="text-amber-500 text-5xl font-serif opacity-30 absolute -top-8 left-1/2 -translate-x-1/2">“</div>
    <div id="reviews-slider" class="min-h-[150px] flex items-center justify-center">
      <!-- Loaded dynamically via slider scripts -->
    </div>
    <!-- Carousel Dots -->
    <div id="reviews-dots" class="flex justify-center space-x-2 mt-8"></div>
  </div>
</section>

<!-- FAQ Section -->
<section class="max-w-4xl mx-auto px-6 py-20">
  <div class="text-center mb-16">
    <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Need Help?</span>
    <h2 class="text-3xl font-serif uppercase tracking-wider mt-2 mb-4">Frequently Asked Questions</h2>
    <div class="w-12 h-0.5 bg-amber-500 mx-auto"></div>
  </div>

  <div class="space-y-4">
    <!-- FAQ 1 -->
    <div class="glass-morphism rounded-lg border border-opacity-10">
      <button onclick="toggleFaq(this)" class="w-full text-left px-6 py-4 flex justify-between items-center outline-none">
        <span class="text-xs uppercase tracking-wider font-bold">What materials are used in your apparel?</span>
        <i data-lucide="plus" class="w-4 h-4 text-amber-500 transition-transform"></i>
      </button>
      <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-out px-6">
        <p class="text-xs text-gray-500 dark:text-gray-400 pb-4 leading-relaxed font-light">We source only the finest fabrics from global mills, specializing in 100% natural Mulberry silk from Florence, Italy and pure organic Mongolian cashmere. Spec sheets are listed on each product's page.</p>
      </div>
    </div>
    <!-- FAQ 2 -->
    <div class="glass-morphism rounded-lg border border-opacity-10">
      <button onclick="toggleFaq(this)" class="w-full text-left px-6 py-4 flex justify-between items-center outline-none">
        <span class="text-xs uppercase tracking-wider font-bold">Do you support international shipping and customs?</span>
        <i data-lucide="plus" class="w-4 h-4 text-amber-500 transition-transform"></i>
      </button>
      <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-out px-6">
        <p class="text-xs text-gray-500 dark:text-gray-400 pb-4 leading-relaxed font-light">Yes, we deliver worldwide via express luxury couriers (DHL Express and FedEx). Custom fees and duties are pre-calculated at checkout, ensuring no unexpected charges upon delivery.</p>
      </div>
    </div>
    <!-- FAQ 3 -->
    <div class="glass-morphism rounded-lg border border-opacity-10">
      <button onclick="toggleFaq(this)" class="w-full text-left px-6 py-4 flex justify-between items-center outline-none">
        <span class="text-xs uppercase tracking-wider font-bold">How does direct WhatsApp ordering work?</span>
        <i data-lucide="plus" class="w-4 h-4 text-amber-500 transition-transform"></i>
      </button>
      <div class="faq-content max-h-0 overflow-hidden transition-all duration-300 ease-out px-6">
        <p class="text-xs text-gray-500 dark:text-gray-400 pb-4 leading-relaxed font-light">Clicking the "Order on WhatsApp" button on a product page builds a pre-filled, customized purchase request. This directly links you to our concierge at +923477128889 to complete checkout instantly via chat.</p>
      </div>
    </div>
  </div>
</section>

<!-- Luxury Media Gallery -->
<?php
try {
    $stmtImages = $pdo->query("SELECT * FROM media_gallery WHERE media_type = 'image' ORDER BY id ASC LIMIT 4");
    $galleryImages = $stmtImages->fetchAll();
    
    $stmtVideo = $pdo->query("SELECT * FROM media_gallery WHERE media_type = 'video' ORDER BY id ASC LIMIT 1");
    $galleryVideo = $stmtVideo->fetch();
} catch (\PDOException $e) {
    $galleryImages = [];
    $galleryVideo = null;
}

$defaultImages = [
    ['file_path' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80', 'title' => 'Aurelia Silk Evening Gown'],
    ['file_path' => 'https://images.unsplash.com/photo-1524592094714-0f0654e20314?auto=format&fit=crop&w=800&q=80', 'title' => 'Chrono Gold Sovereign Watch'],
    ['file_path' => 'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=800&q=80', 'title' => 'D\'Or Imperial Oud Perfume'],
    ['file_path' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?auto=format&fit=crop&w=800&q=80', 'title' => 'Couture Cashmere Overcoat']
];
$displayImages = !empty($galleryImages) ? $galleryImages : $defaultImages;

$defaultVideo = 'https://assets.mixkit.co/videos/preview/mixkit-fashion-woman-with-silver-glitter-makeup-40112-large.mp4';
$displayVideoPath = $galleryVideo ? $galleryVideo['file_path'] : $defaultVideo;
$displayVideoTitle = $galleryVideo ? $galleryVideo['title'] : 'Atelier Runway Preview';
?>
<section class="max-w-7xl mx-auto px-6 py-20 border-t border-gray-400 border-opacity-10 mt-10">
  <div class="text-center mb-16">
    <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Atelier Showcase</span>
    <h2 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mt-2 mb-4">Luxury Gallery</h2>
    <div class="w-12 h-0.5 bg-amber-500 mx-auto"></div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch animate-fade-in-up">
    <!-- Image Gallery (Left side - 4 images in grid) -->
    <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?php foreach ($displayImages as $idx => $img): ?>
        <div class="relative h-64 overflow-hidden rounded-xl border border-gray-400 border-opacity-10 zoom-image-container group">
          <img src="<?php echo htmlspecialchars($img['file_path']); ?>" alt="<?php echo htmlspecialchars($img['title'] ?? 'Luxury Gallery Item'); ?>" class="w-full h-full object-cover">
          <div class="absolute inset-0 bg-black bg-opacity-40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col justify-end p-6 z-10">
            <span class="text-[9px] text-amber-500 uppercase tracking-widest font-bold">Aurelia Media</span>
            <h4 class="text-white text-xs uppercase font-serif tracking-wider mt-1"><?php echo htmlspecialchars($img['title'] ?? 'Luxury Collection'); ?></h4>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Video Spotlight (Right side - 1 large feature video player) -->
    <div class="lg:col-span-5 flex flex-col justify-between glass-morphism rounded-xl border border-opacity-10 p-6">
      <div class="mb-4">
        <span class="text-amber-500 text-[10px] uppercase tracking-widest font-bold">Runway Spotlight</span>
        <h3 class="text-xl font-serif uppercase mt-1 text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($displayVideoTitle); ?></h3>
      </div>
      <div class="relative rounded-lg overflow-hidden border border-gray-400 border-opacity-10 h-72 lg:h-auto lg:flex-grow flex items-center justify-center bg-black">
        <video src="<?php echo htmlspecialchars($displayVideoPath); ?>" controls muted loop class="w-full h-full object-cover rounded-lg"></video>
      </div>
      <p class="text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wider mt-4"><i data-lucide="video" class="w-3 h-3 inline mr-1 text-amber-500"></i> Atelier Runway Presentation Video</p>
    </div>
  </div>
</section>

<!-- Page specific scripts -->
<script>
  // 1. Hero Sliders logic
  let currentSlideIndex = 0;
  const slides = document.querySelectorAll("#hero-slider .slide");
  
  function showSlide(index) {
    slides.forEach((slide, idx) => {
      if (idx === index) {
        slide.classList.remove("opacity-0");
        slide.classList.add("opacity-100");
      } else {
        slide.classList.remove("opacity-100");
        slide.classList.add("opacity-0");
      }
    });
  }

  function nextSlide() {
    currentSlideIndex = (currentSlideIndex + 1) % slides.length;
    showSlide(currentSlideIndex);
  }

  function prevSlide() {
    currentSlideIndex = (currentSlideIndex - 1 + slides.length) % slides.length;
    showSlide(currentSlideIndex);
  }
  
  setInterval(nextSlide, 7500);

  // 2. Countdown Timer
  function runCountdown() {
    function update() {
      const now = new Date();
      const tomorrow = new Date();
      tomorrow.setHours(24, 0, 0, 0);
      
      const diff = tomorrow - now;
      const hours = Math.floor(diff / (1000 * 60 * 60));
      const minutes = Math.floor((diff / (1000 * 60)) % 60);
      const seconds = Math.floor((diff / 1000) % 60);

      document.getElementById("timer-hours").innerText = hours.toString().padStart(2, '0');
      document.getElementById("timer-minutes").innerText = minutes.toString().padStart(2, '0');
      document.getElementById("timer-seconds").innerText = seconds.toString().padStart(2, '0');
    }
    update();
    setInterval(update, 1000);
  }
  runCountdown();

  // 3. Testimonials Carousel
  const reviews = [
    { name: "Alexandra D.", comment: "The cashmere overcoat has unmatched warmth and texture. The drape fits perfectly. The service is bespoke.", rating: 5, vertical: "VOGUE EDITORIAL" },
    { name: "Sir Marcus W.", comment: "Purchased the Chrono Gold watch. Absolutely stunning weight. Hand delivered in an oak box. Flawless.", rating: 5, vertical: "WATCH WEEKLY" },
    { name: "Elena Rostova", comment: "The silk gown flows elegantly. Feels like couture tailored specifically for me. Ordering was simple.", rating: 5, vertical: "LUXURY REPORT" }
  ];
  let currentReviewIdx = 0;

  function renderReview(idx) {
    const slider = document.getElementById("reviews-slider");
    const dots = document.getElementById("reviews-dots");
    if (!slider) return;

    const item = reviews[idx];
    const stars = Array(item.rating).fill('<i data-lucide="star" class="w-4 h-4 fill-current inline text-amber-500"></i>').join('');

    slider.innerHTML = `
      <div class="max-w-xl mx-auto py-2 animate-fade-in-up">
        <div class="mb-4">${stars}</div>
        <p class="text-sm md:text-base italic leading-relaxed text-gray-700 dark:text-gray-300 font-light mb-6">"${item.comment}"</p>
        <h4 class="text-xs uppercase tracking-widest font-bold text-gray-900 dark:text-white">${item.name}</h4>
        <span class="text-[9px] uppercase tracking-widest text-amber-500 font-bold opacity-75">${item.vertical}</span>
      </div>
    `;

    dots.innerHTML = reviews.map((_, i) => `
      <button onclick="setReview(${i})" class="w-2 h-2 rounded-full transition-all ${i === idx ? 'bg-amber-500 w-4' : 'bg-gray-400 opacity-50'}"></button>
    `).join('');

    if (window.lucide) window.lucide.createIcons();
  }

  function setReview(idx) {
    currentReviewIdx = idx;
    renderReview(currentReviewIdx);
  }

  setInterval(() => {
    currentReviewIdx = (currentReviewIdx + 1) % reviews.length;
    renderReview(currentReviewIdx);
  }, 6000);

  // 4. Accordion Toggle
  function toggleFaq(button) {
    const content = button.nextElementSibling;
    const icon = button.querySelector("i");
    
    if (content.style.maxHeight && content.style.maxHeight !== '0px') {
      content.style.maxHeight = '0px';
      icon.style.transform = 'rotate(0deg)';
    } else {
      document.querySelectorAll(".faq-content").forEach(c => c.style.maxHeight = '0px');
      document.querySelectorAll(".faq-content").previousElementSibling?.querySelectorAll("i").forEach(i => i.style.transform = 'rotate(0deg)');
      
      content.style.maxHeight = content.scrollHeight + 'px';
      icon.style.transform = 'rotate(45deg)';
    }
  }

  window.addEventListener("load", () => {
    renderReview(0);
  });
</script>

<?php require_once 'includes/footer.php'; ?>
