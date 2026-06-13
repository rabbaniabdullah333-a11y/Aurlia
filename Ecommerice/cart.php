<?php
/* Luxury eCommerce Cart Page */
$pageTitle = "Shopping Bag";
require_once 'includes/header.php';

// Handle coupon application
$couponError = '';
$couponSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    $code = trim(strip_tags($_POST['coupon_code']));
    
    if (empty($code)) {
        $couponError = "Please enter a coupon code.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 1 AND expiry_date >= CURDATE()");
            $stmt->execute([$code]);
            $coupon = $stmt->fetch();

            if ($coupon) {
                // Calculate current subtotal
                $subtotal = 0;
                foreach ($_SESSION['cart'] as $item) {
                    $subtotal += ($item['price'] * $item['quantity']);
                }

                if ($subtotal < $coupon['min_spend']) {
                    $couponError = "Minimum spend of " . formatPrice($coupon['min_spend']) . " required for this code.";
                } else {
                    $_SESSION['coupon'] = [
                        'id' => $coupon['id'],
                        'code' => $coupon['code'],
                        'type' => $coupon['discount_type'],
                        'value' => (float)$coupon['discount_value']
                    ];
                    $couponSuccess = "Promo code applied successfully!";
                }
            } else {
                $couponError = "Invalid or expired promo code.";
                unset($_SESSION['coupon']);
            }
        } catch (\PDOException $e) {
            $couponError = "Database issue verifying coupon.";
        }
    }
}

// Remove Coupon action
if (isset($_GET['remove_coupon']) && $_GET['remove_coupon'] == 1) {
    unset($_SESSION['coupon']);
    header("Location: cart.php");
    exit;
}

// Handle shipping selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['calc_shipping'])) {
    $country = trim(strip_tags($_POST['shipping_country']));
    $rates = [
        'United States' => 15,
        'United Kingdom' => 20,
        'Pakistan' => 5,
        'United Arab Emirates' => 10,
        'Canada' => 18,
        'Germany' => 22
    ];

    if (array_key_exists($country, $rates)) {
        $_SESSION['shipping'] = [
            'country' => $country,
            'cost' => $rates[$country]
        ];
    }
}

// Calculate summary numbers
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += ($item['price'] * $item['quantity']);
}

$discount = 0;
if (isset($_SESSION['coupon'])) {
    $cp = $_SESSION['coupon'];
    if ($cp['type'] === 'percent') {
        $discount = $subtotal * ($cp['value'] / 100);
    } else {
        $discount = $cp['value'];
    }
    // Prevent discount from exceeding subtotal
    if ($discount > $subtotal) $discount = $subtotal;
}

$shippingCost = isset($_SESSION['shipping']) ? $_SESSION['shipping']['cost'] : 15; // default 15
$total = ($subtotal - $discount) + $shippingCost;
?>

<!-- Header -->
<header class="py-12 bg-stone-100 dark:bg-stone-900 border-b border-gray-400 border-opacity-10 text-center">
  <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Your Bag</span>
  <h1 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mt-2 mb-3">Shopping Cart</h1>
  <p class="text-[10px] uppercase tracking-widest text-gray-500 dark:text-gray-400">Review your bespoke orders</p>
</header>

<!-- Main Container -->
<main class="max-w-7xl mx-auto px-6 py-12">
  
  <?php if (empty($_SESSION['cart'])): ?>
    <!-- Empty State -->
    <div class="text-center py-20 glass-morphism rounded-2xl border border-opacity-10 max-w-xl mx-auto">
      <i data-lucide="shopping-bag" class="w-16 h-16 text-gray-400 mx-auto mb-4 animate-bounce"></i>
      <h3 class="font-serif text-2xl uppercase tracking-wider mb-2">Your Bag is Empty</h3>
      <p class="text-xs text-gray-500 mb-8 leading-relaxed font-light">Acquire items from our latest collection to get started.</p>
      <a href="shop.php" class="px-8 py-3.5 bg-amber-500 hover:bg-amber-600 transition-all text-white text-xs uppercase tracking-widest font-bold rounded shine-hover">Go to Shop</a>
    </div>
  <?php else: ?>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
      
      <!-- Cart Table List -->
      <div class="lg:col-span-2 space-y-6">
        <?php foreach ($_SESSION['cart'] as $key => $item): 
            // Query primary image path for product ID
            $stmtImg = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1");
            $stmtImg->execute([$item['product_id']]);
            $itemImg = $stmtImg->fetchColumn() ?: 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80';
        ?>
          <div class="flex items-center justify-between glass-morphism border border-opacity-10 rounded-xl p-4 md:p-6 transition-all hover:border-amber-500" id="cart-item-<?php echo $key; ?>">
            <div class="flex items-center space-x-6 w-3/5">
              <img src="<?php echo $itemImg; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="w-20 h-24 object-cover rounded-lg border border-opacity-10">
              <div>
                <span class="text-[10px] text-amber-500 uppercase tracking-widest font-bold">Atelier Item</span>
                <h3 class="text-sm md:text-base font-serif uppercase tracking-wider text-gray-800 dark:text-gray-200 mt-0.5"><?php echo htmlspecialchars($item['title']); ?></h3>
                <!-- Attribute Specs -->
                <p class="text-[10px] text-gray-400 mt-1 uppercase tracking-wider">
                  Color: <span class="font-bold text-gray-600 dark:text-gray-300"><?php echo htmlspecialchars($item['color']); ?></span> &nbsp;|&nbsp; 
                  Size: <span class="font-bold text-gray-600 dark:text-gray-300"><?php echo htmlspecialchars($item['size']); ?></span>
                </p>
                <p class="text-xs text-amber-500 font-bold mt-2"><?php echo formatPrice($item['price']); ?> each</p>
              </div>
            </div>

            <!-- Increments & Remove -->
            <div class="flex flex-col sm:flex-row items-center space-y-3 sm:space-y-0 sm:space-x-8">
              <!-- AJAX quantity changer -->
              <div class="flex items-center border border-gray-400 border-opacity-10 rounded p-1 glass-morphism">
                <button onclick="changeCartQty('<?php echo $item['product_id']; ?>', '<?php echo $item['color']; ?>', '<?php echo $item['size']; ?>', -1, 'qty-<?php echo $key; ?>')" class="w-7 h-7 flex items-center justify-center text-gray-500 hover:text-amber-500"><i data-lucide="minus" class="w-3.5 h-3.5"></i></button>
                <input type="number" id="qty-<?php echo $key; ?>" min="1" value="<?php echo $item['quantity']; ?>" readonly class="w-8 bg-transparent text-center text-xs font-bold focus:outline-none">
                <button onclick="changeCartQty('<?php echo $item['product_id']; ?>', '<?php echo $item['color']; ?>', '<?php echo $item['size']; ?>', 1, 'qty-<?php echo $key; ?>')" class="w-7 h-7 flex items-center justify-center text-gray-500 hover:text-amber-500"><i data-lucide="plus" class="w-3.5 h-3.5"></i></button>
              </div>
              
              <!-- Remove Trigger -->
              <button onclick="removeCartItem('<?php echo $item['product_id']; ?>', '<?php echo $item['color']; ?>', '<?php echo $item['size']; ?>', 'cart-item-<?php echo $key; ?>')" class="text-red-500 hover:text-red-600 transition-colors" title="Delete Item">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- Coupon system & Shipping calc forms -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4">
          <!-- Coupon input -->
          <div class="glass-morphism rounded-xl p-6 border border-opacity-10">
            <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-4">Promo Coupon</h4>
            <form method="POST" action="cart.php" class="flex space-x-2">
              <input type="text" name="coupon_code" placeholder="Enter code (e.g. LUXURY20)" class="text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 w-full">
              <button type="submit" name="apply_coupon" class="px-5 py-2.5 bg-stone-900 dark:bg-stone-100 hover:bg-amber-500 dark:hover:bg-amber-500 text-white dark:text-black hover:text-white dark:hover:text-white rounded text-xs uppercase tracking-widest font-bold transition-colors">Apply</button>
            </form>
            <?php if (!empty($couponSuccess)): ?>
              <p class="text-emerald-500 text-[10px] mt-2.5 font-bold uppercase tracking-wider"><i data-lucide="check-circle-2" class="w-3 h-3 inline mr-1"></i><?php echo $couponSuccess; ?></p>
            <?php endif; ?>
            <?php if (!empty($couponError)): ?>
              <p class="text-red-500 text-[10px] mt-2.5 font-bold uppercase tracking-wider"><i data-lucide="alert-circle" class="w-3 h-3 inline mr-1"></i><?php echo $couponError; ?></p>
            <?php endif; ?>
          </div>

          <!-- Shipping calc -->
          <div class="glass-morphism rounded-xl p-6 border border-opacity-10">
            <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-3">Estimate Shipping</h4>
            <form method="POST" action="cart.php" class="space-y-3">
              <select name="shipping_country" onchange="this.form.submit()" class="text-xs w-full bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-semibold">
                <option value="" disabled <?php echo !isset($_SESSION['shipping']) ? 'selected' : ''; ?>>Select Country</option>
                <?php 
                $countries = ['United States', 'Canada', 'United Kingdom', 'Germany', 'Pakistan', 'United Arab Emirates'];
                foreach ($countries as $c):
                  $selected = (isset($_SESSION['shipping']) && $_SESSION['shipping']['country'] === $c) ? 'selected' : '';
                ?>
                  <option value="<?php echo $c; ?>" <?php echo $selected; ?>><?php echo $c; ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($_SESSION['shipping'])): ?>
                <p class="text-[10px] text-amber-500 font-bold uppercase tracking-wider">Rate: <?php echo formatPrice($_SESSION['shipping']['cost']); ?> (Express Delivery)</p>
              <?php endif; ?>
            </form>
          </div>
        </div>

      </div>

      <!-- Cost Summary Card -->
      <div>
        <div class="glass-morphism rounded-xl p-6 border border-opacity-10 sticky top-28">
          <h3 class="text-lg font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Order Summary</h3>
          
          <div class="space-y-4 text-xs font-semibold text-gray-600 dark:text-gray-400 pb-6 border-b border-gray-400 border-opacity-10">
            <!-- Subtotal -->
            <div class="flex justify-between">
              <span>Cart Subtotal</span>
              <span class="text-gray-950 dark:text-white font-bold" id="summary-subtotal"><?php echo formatPrice($subtotal); ?></span>
            </div>
            
            <!-- Applied Coupon -->
            <?php if (isset($_SESSION['coupon'])): ?>
              <div class="flex justify-between text-emerald-500">
                <span>Discount (<?php echo htmlspecialchars($_SESSION['coupon']['code']); ?>)</span>
                <span class="font-bold">- <?php echo formatPrice($discount); ?></span>
              </div>
              <a href="cart.php?remove_coupon=1" class="text-[9px] text-red-500 underline font-bold tracking-wider hover:text-red-600 block mt-1">Remove Coupon Code</a>
            <?php endif; ?>

            <!-- Shipping -->
            <div class="flex justify-between">
              <span>Shipping cost (<?php echo isset($_SESSION['shipping']) ? htmlspecialchars($_SESSION['shipping']['country']) : 'Default'; ?>)</span>
              <span class="text-gray-950 dark:text-white font-bold" id="summary-shipping"><?php echo formatPrice($shippingCost); ?></span>
            </div>
          </div>

          <!-- Grand Total -->
          <div class="flex justify-between items-center py-6 text-gray-950 dark:text-white">
            <span class="text-sm font-serif uppercase tracking-wider">Total Value</span>
            <span class="text-2xl font-bold text-amber-500" id="summary-total"><?php echo formatPrice($total); ?></span>
          </div>

          <!-- Proceed -->
          <a href="checkout.php" onclick="trackGaEvent('begin_checkout', { value: <?php echo $total; ?>, currency: 'PKR' })" class="block text-center w-full py-4 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold shine-hover shadow-lg">Proceed To Checkout</a>
          
          <div class="mt-6 flex items-center justify-center space-x-2 text-[10px] text-gray-400 uppercase tracking-widest font-bold">
            <i data-lucide="shield-check" class="w-4 h-4 text-amber-500"></i>
            <span>Secure 256-Bit SSL Checkout</span>
          </div>
        </div>
      </div>

    </div>

  <?php endif; ?>

</main>

<script>
  // Modify item quantity via AJAX
  function changeCartQty(productId, color, size, offset, inputId) {
    const input = document.getElementById(inputId);
    let val = parseInt(input.value) + offset;
    if (val < 1) val = 1;

    const params = new URLSearchParams();
    params.append('action', 'update');
    params.append('product_id', productId);
    params.append('quantity', val);
    params.append('color', color);
    params.append('size', size);

    fetch('api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        input.value = val;
        // Update summary nodes dynamically
        updateCartBadgeCount(data.cart_count);
        document.location.reload(); // Reload to recalculate coupons/taxes cleanly
      } else {
        showToast(data.message, 'error');
      }
    });
  }

  // Remove cart item via AJAX
  function removeCartItem(productId, color, size, rowId) {
    const row = document.getElementById(rowId);
    removeFromCartAjax(productId, color, size, (data) => {
        row.remove();
        document.location.reload(); // Reload to sync counts and coupons
    });
  }

  function updateCartBadgeCount(count) {
    const badge = document.getElementById('header-cart-badge');
    if (badge) {
      badge.innerText = count;
      if (parseInt(count) > 0) {
        badge.classList.remove('opacity-0');
        badge.classList.add('opacity-100');
      } else {
        badge.classList.add('opacity-0');
        badge.classList.remove('opacity-100');
      }
    }
  }
</script>

<?php require_once 'includes/footer.php'; ?>
