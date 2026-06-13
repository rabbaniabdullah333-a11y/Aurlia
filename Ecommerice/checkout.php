<?php
/* Luxury eCommerce Checkout Page */
$pageTitle = "Secure Checkout";
require_once 'includes/header.php';

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

// Calculate summary numbers
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += ($item['price'] * $item['quantity']);
}

$discount = 0;
$couponId = null;
if (isset($_SESSION['coupon'])) {
    $cp = $_SESSION['coupon'];
    $couponId = $cp['id'];
    if ($cp['type'] === 'percent') {
        $discount = $subtotal * ($cp['value'] / 100);
    } else {
        $discount = $cp['value'];
    }
    if ($discount > $subtotal) $discount = $subtotal;
}

$shippingCost = isset($_SESSION['shipping']) ? $_SESSION['shipping']['cost'] : 15;
$total = ($subtotal - $discount) + $shippingCost;

// Autofill details if logged in
$custName = '';
$custEmail = '';
$custPhone = '';
$custAddrInfo = null;
if (isLoggedIn()) {
    $stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmtUser->execute([$_SESSION['user_id']]);
    $userRow = $stmtUser->fetch();
    if ($userRow) {
        $custName = $userRow['name'];
        $custEmail = $userRow['email'];
    }
    
    // Fetch latest structured address from database
    $stmtAddr = $pdo->prepare("SELECT * FROM address_information WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmtAddr->execute([$_SESSION['user_id']]);
    $custAddrInfo = $stmtAddr->fetch() ?: null;
}

// Handle Order Submission
$orderSuccess = false;
$placedOrder = null;
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    // Validate CSRF
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF validation failed.";
    } else {
        $name = trim(strip_tags($_POST['name']));
        $email = trim(filter_var($_POST['email'], FILTER_VALIDATE_EMAIL));
        $phone = trim(strip_tags($_POST['phone']));
        $country = trim(strip_tags($_POST['country']));
        $province_state = trim(strip_tags($_POST['province_state']));
        $city = trim(strip_tags($_POST['city']));
        $area = trim(strip_tags($_POST['area']));
        $house_number = trim(strip_tags($_POST['house_number']));
        $street_number = trim(strip_tags($_POST['street_number']));
        $postal_code = trim(strip_tags($_POST['postal_code']));
        $complete_address = trim(strip_tags($_POST['complete_address']));
        $paymentMethod = trim(strip_tags($_POST['payment_method']));

        if (empty($name) || !$email || empty($phone) || empty($country) || empty($province_state) || empty($city) || empty($area) || empty($house_number) || empty($street_number) || empty($postal_code) || empty($complete_address)) {
            $errorMsg = "Please complete all shipping address fields.";
        } else {
            $fullAddress = $complete_address;
            
            // Build Payment Details
            $paymentStatus = "Pending";
            $transactionId = "MOCK-TX-" . bin2hex(random_bytes(8));
            if ($paymentMethod === 'Stripe' || $paymentMethod === 'PayPal') {
                $paymentStatus = "Paid";
            }

            try {
                // Initialize Order Transaction
                $pdo->beginTransaction();

                // Create Order ID
                $orderId = "ORD-" . floor(10000 + mt_rand(0, 89999));
                $userId = isLoggedIn() ? $_SESSION['user_id'] : null;

                // Save address to database address_information table if logged in
                if ($userId) {
                    $stmtAddr = $pdo->prepare("
                        INSERT INTO address_information (user_id, country, province_state, city, area, house_number, street_number, postal_code, complete_address)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtAddr->execute([
                        $userId, $country, $province_state, $city, $area, $house_number, $street_number, $postal_code, $complete_address
                    ]);
                    logActivity($pdo, 'Address', "User {$_SESSION['user_name']} registered address: {$complete_address}");
                }

                // 1. Insert Order Row
                $stmtOrder = $pdo->prepare("
                    INSERT INTO orders (id, user_id, customer_name, customer_email, subtotal, discount, shipping, total, payment_method, shipping_address, phone, status, coupon_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmtOrder->execute([
                    $orderId, $userId, $name, $email, $subtotal, $discount, $shippingCost, $total, $paymentMethod, $fullAddress, $phone, 
                    ($paymentStatus === 'Paid' ? 'Paid' : 'Pending'), $couponId
                ]);

                // 2. Insert Order Items & Deduct Stock
                $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, price, quantity, color, size) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

                foreach ($_SESSION['cart'] as $item) {
                    // Check stock limit before finalize
                    $stmtCheckStock = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                    $stmtCheckStock->execute([$item['product_id']]);
                    $currentStock = (int)$stmtCheckStock->fetchColumn();

                    if ($currentStock < $item['quantity']) {
                        throw new \Exception("Insufficient stock available for: " . $item['title']);
                    }

                    // Insert item
                    $stmtItem->execute([
                        $orderId, $item['product_id'], $item['price'], $item['quantity'], $item['color'], $item['size']
                    ]);
                    
                    // Deduct stock
                    $stmtStock->execute([
                        $item['quantity'], $item['product_id']
                    ]);
                }

                // 3. Insert Payment Details if Paid
                if ($paymentMethod === 'Stripe' || $paymentMethod === 'PayPal') {
                    $stmtPay = $pdo->prepare("INSERT INTO payments (order_id, payment_gateway, transaction_id, amount, status) VALUES (?, ?, ?, ?, ?)");
                    $stmtPay->execute([
                        $orderId, $paymentMethod, $transactionId, $total, 'succeeded'
                    ]);
                }

                // 4. Send notification alert to customer
                if ($userId) {
                    $notifyTitle = "Order Placed Successfully";
                    $notifyMsg = "Your order {$orderId} has been registered. Tracking total: " . formatPrice($total, true);
                    $stmtNotify = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
                    $stmtNotify->execute([$userId, $notifyTitle, $notifyMsg]);
                }

                // Log Activity in system logs
                logActivity($pdo, 'Order', "New order {$orderId} placed by {$name} for " . formatPrice($total, true));

                // Commit Transaction
                $pdo->commit();
                
                // Clear active cart & coupons
                unset($_SESSION['cart']);
                unset($_SESSION['coupon']);

                $orderSuccess = true;
                
                // Fetch Placed Order Data for Invoice
                $stmtGetOrder = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
                $stmtGetOrder->execute([$orderId]);
                $placedOrder = $stmtGetOrder->fetch();

                // Fetch Placed Order Items
                $stmtGetItems = $pdo->prepare("
                    SELECT oi.*, p.title as product_title 
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.id
                    WHERE oi.order_id = ?
                ");
                $stmtGetItems->execute([$orderId]);
                $placedItems = $stmtGetItems->fetchAll();

            } catch (\Exception $e) {
                $pdo->rollBack();
                $errorMsg = "Order processing failed. Detail error: " . $e->getMessage();
            }
        }
    }
}
?>

<!-- Checkout Frame Header -->
<header class="py-12 bg-stone-100 dark:bg-stone-900 border-b border-gray-400 border-opacity-10 text-center">
  <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Secure Gateway</span>
  <h1 class="text-3xl md:text-5xl font-serif uppercase tracking-wider mt-2 mb-3">Checkout Panel</h1>
  <p class="text-[10px] uppercase tracking-widest text-gray-500 dark:text-gray-400">Complete your luxury orders</p>
</header>

<!-- Main frame -->
<main class="max-w-7xl mx-auto px-6 py-12">

  <?php if ($orderSuccess && $placedOrder): ?>
    <!-- Checkout Success & Invoice view -->
    <script>
      trackGaEvent('purchase', {
        transaction_id: '<?php echo $placedOrder['id']; ?>',
        value: <?php echo $placedOrder['total']; ?>,
        currency: 'PKR',
        items: [
          <?php foreach ($placedItems as $itm): ?>
          {
            item_id: '<?php echo $itm['product_id']; ?>',
            item_name: '<?php echo addslashes($itm['product_title']); ?>',
            price: <?php echo $itm['price']; ?>,
            quantity: <?php echo $itm['quantity']; ?>
          },
          <?php endforeach; ?>
        ]
      });
    </script>
    <div class="max-w-2xl mx-auto glass-morphism rounded-2xl p-8 border border-opacity-10 shadow-2xl animate-fade-in-up text-center mb-16">
      <div class="w-16 h-16 bg-amber-500 rounded-full flex items-center justify-center mx-auto mb-6">
        <i data-lucide="check" class="w-8 h-8 text-white"></i>
      </div>
      <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Thank You</span>
      <h2 class="text-3xl font-serif uppercase tracking-wider mt-1 mb-2">Order Confirmed</h2>
      <p class="text-xs text-gray-500 mb-8 font-light">Invoice generated successfully. Details forwarded to <?php echo htmlspecialchars($placedOrder['customer_email']); ?>.</p>
      
      <!-- Invoice Detail Card -->
      <div class="border border-gray-400 border-opacity-10 rounded-xl p-6 text-left text-xs bg-stone-50 dark:bg-stone-900 bg-opacity-50 space-y-4 mb-8">
        <div class="flex justify-between border-b border-gray-400 border-opacity-10 pb-3 font-bold">
          <span>INVOICE ID: <?php echo $placedOrder['id']; ?></span>
          <span class="text-amber-500"><?php echo date('Y-m-d H:i', strtotime($placedOrder['created_at'])); ?></span>
        </div>
        
        <!-- Address -->
        <div>
          <p class="text-gray-500 font-bold uppercase text-[9px] tracking-wider mb-1">Delivering To:</p>
          <p class="font-semibold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($placedOrder['customer_name']); ?></p>
          <p class="text-gray-600 dark:text-gray-400 font-light"><?php echo htmlspecialchars($placedOrder['shipping_address']); ?></p>
          <p class="text-gray-600 dark:text-gray-400 font-light">Phone: <?php echo htmlspecialchars($placedOrder['phone']); ?></p>
        </div>

        <!-- Items -->
        <div class="border-t border-b border-gray-400 border-opacity-10 py-3 space-y-2">
          <p class="text-gray-500 font-bold uppercase text-[9px] tracking-wider mb-2">Ordered Items:</p>
          <?php foreach ($placedItems as $itm): ?>
            <div class="flex justify-between">
              <span class="text-gray-750 dark:text-gray-300"><?php echo htmlspecialchars($itm['product_title']); ?> <span class="font-bold text-[10px]"> (Qty: <?php echo $itm['quantity']; ?>, Size: <?php echo htmlspecialchars($itm['size']); ?>)</span></span>
              <span class="font-bold text-gray-900 dark:text-white"><?php echo formatPrice($itm['price'] * $itm['quantity']); ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Costs Summary -->
        <div class="space-y-2 border-b border-gray-400 border-opacity-10 pb-3 font-semibold text-gray-600 dark:text-gray-400">
          <div class="flex justify-between">
            <span>Subtotal</span>
            <span><?php echo formatPrice($placedOrder['subtotal']); ?></span>
          </div>
          <?php if ($placedOrder['discount'] > 0): ?>
            <div class="flex justify-between text-emerald-500">
              <span>Discount Applied</span>
              <span>- <?php echo formatPrice($placedOrder['discount']); ?></span>
            </div>
          <?php endif; ?>
          <div class="flex justify-between">
            <span>Shipping & Handling</span>
            <span><?php echo formatPrice($placedOrder['shipping']); ?></span>
          </div>
        </div>

        <!-- Grand Total & Method -->
        <div class="flex justify-between items-center pt-1 font-bold">
          <div>
            <p class="text-[9px] text-gray-400 uppercase tracking-widest">Payment via: <?php echo $placedOrder['payment_method']; ?></p>
            <p class="text-[9px] text-emerald-500 uppercase tracking-widest mt-0.5">Status: <?php echo $placedOrder['status']; ?></p>
          </div>
          <span class="text-xl text-amber-500"><?php echo formatPrice($placedOrder['total']); ?></span>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-4">
        <a href="shop.php" class="w-full py-3 bg-stone-900 dark:bg-stone-100 hover:bg-amber-500 dark:hover:bg-amber-500 text-white dark:text-black hover:text-white dark:hover:text-white transition-all rounded text-xs uppercase tracking-widest font-bold">Continue Shopping</a>
        <a href="dashboard.php" class="w-full py-3 border border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white transition-all rounded text-xs uppercase tracking-widest font-bold">Track Order Status</a>
      </div>
    </div>
  <?php else: ?>

    <!-- Error Banner -->
    <?php if (!empty($errorMsg)): ?>
      <div class="max-w-7xl mx-auto bg-red-950 border border-red-500 text-red-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
        <?php echo $errorMsg; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" id="checkout-form" class="grid grid-cols-1 lg:grid-cols-3 gap-10">
      <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
      
      <!-- Shipping form columns -->
      <div class="lg:col-span-2 space-y-6">
        <div class="glass-morphism rounded-xl p-6 md:p-8 border border-opacity-10">
          <h3 class="text-xl font-serif uppercase tracking-wider mb-6 text-gray-800 dark:text-gray-200">Customer Delivery Info</h3>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Customer Name</label>
              <input type="text" name="name" required value="<?php echo htmlspecialchars($custName); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Email Address</label>
              <input type="email" name="email" required value="<?php echo htmlspecialchars($custEmail); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Phone Number</label>
              <input type="tel" name="phone" required placeholder="+92 347..." value="<?php echo htmlspecialchars($custPhone); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">House Number</label>
              <input type="text" name="house_number" required placeholder="e.g. 4B / House 12" value="<?php echo htmlspecialchars($custAddrInfo['house_number'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Street Name / Number</label>
              <input type="text" name="street_number" required placeholder="e.g. 5th Ave / Street 3" value="<?php echo htmlspecialchars($custAddrInfo['street_number'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Area / Sector</label>
              <input type="text" name="area" required placeholder="e.g. Beverly Hills / Sector G" value="<?php echo htmlspecialchars($custAddrInfo['area'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">City</label>
              <input type="text" name="city" required placeholder="e.g. Los Angeles" value="<?php echo htmlspecialchars($custAddrInfo['city'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Province / State</label>
              <input type="text" name="province_state" required placeholder="e.g. CA / Punjab" value="<?php echo htmlspecialchars($custAddrInfo['province_state'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Country</label>
              <input type="text" name="country" required placeholder="e.g. United States" value="<?php echo htmlspecialchars($custAddrInfo['country'] ?? (isset($_SESSION['shipping']) ? $_SESSION['shipping']['country'] : '')); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
            <div>
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Postal / Zip Code</label>
              <input type="text" name="postal_code" required placeholder="e.g. 90210" value="<?php echo htmlspecialchars($custAddrInfo['postal_code'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[10px] uppercase tracking-wider font-bold text-gray-500 mb-2">Complete Address</label>
              <input type="text" name="complete_address" required placeholder="Automatically combines fields above..." value="<?php echo htmlspecialchars($custAddrInfo['complete_address'] ?? ''); ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
            </div>
          </div>
        </div>

        <!-- Payment selector tabs -->
        <div class="glass-morphism rounded-xl p-6 md:p-8 border border-opacity-10">
          <h3 class="text-xl font-serif uppercase tracking-wider mb-6 text-gray-800 dark:text-gray-200">Secure Payment</h3>
          
          <div class="flex border-b border-gray-400 border-opacity-10 mb-6">
            <button type="button" onclick="selectPaymentTab('COD')" id="btn-tab-cod" class="flex-1 pb-3 text-xs uppercase tracking-widest font-bold border-b-2 border-amber-500 text-amber-500 text-center">COD</button>
            <button type="button" onclick="selectPaymentTab('Stripe')" id="btn-tab-stripe" class="flex-1 pb-3 text-xs uppercase tracking-widest font-bold border-b-2 border-transparent text-gray-400 text-center">Credit Card</button>
            <button type="button" onclick="selectPaymentTab('PayPal')" id="btn-tab-paypal" class="flex-1 pb-3 text-xs uppercase tracking-widest font-bold border-b-2 border-transparent text-gray-400 text-center">PayPal</button>
          </div>

          <input type="hidden" name="payment_method" id="selected-payment" value="COD">

          <!-- COD panel -->
          <div id="panel-cod" class="space-y-3">
            <div class="p-4 bg-stone-100 dark:bg-stone-900 dark:bg-opacity-50 border border-opacity-10 rounded-lg text-xs leading-relaxed font-light text-gray-500">
              <i data-lucide="hand-coins" class="w-5 h-5 text-amber-500 mb-2"></i>
              Cash on Delivery (COD) mode selected. You will pay the courier in cash upon receiving the luxury package.
            </div>
          </div>

          <!-- Stripe panel -->
          <div id="panel-stripe" class="hidden space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div class="sm:col-span-2">
                <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1.5">Card Number</label>
                <input type="text" id="card-num" placeholder="4242 •••• •••• 4242" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1.5">Expiry</label>
                  <input type="text" id="card-exp" placeholder="MM/YY" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none text-center focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>
                <div>
                  <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-1.5">CVC</label>
                  <input type="password" id="card-cvc" placeholder="•••" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none text-center focus:border-amber-500 text-gray-700 dark:text-gray-300">
                </div>
              </div>
            </div>
            <p class="text-[9px] text-gray-400 uppercase tracking-wider"><i data-lucide="lock" class="w-3 h-3 inline mr-1"></i>Mock secure card transaction verified locally.</p>
          </div>

          <!-- PayPal panel -->
          <div id="panel-paypal" class="hidden space-y-4">
            <div class="p-6 border border-amber-500 border-opacity-20 bg-amber-500 bg-opacity-5 rounded-lg flex items-center justify-between">
              <div>
                <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500">PayPal Wallet Sandbox</h4>
                <p class="text-[10px] text-gray-500 mt-1 font-light leading-relaxed">Proceeding checkout triggers a mock PayPal secure redirection overlay.</p>
              </div>
              <i data-lucide="wallet" class="w-8 h-8 text-amber-500"></i>
            </div>
          </div>

        </div>

      </div>

      <!-- Checkout Summary Column -->
      <div>
        <div class="glass-morphism rounded-xl p-6 border border-opacity-10 sticky top-28">
          <h3 class="text-lg font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200">Order Summary</h3>
          
          <div class="space-y-3 max-h-[160px] overflow-y-auto mb-6 pr-2">
            <?php foreach ($_SESSION['cart'] as $item): ?>
              <div class="flex justify-between items-center text-xs">
                <div>
                  <h4 class="font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($item['title']); ?></h4>
                  <p class="text-[9px] text-gray-400 uppercase">Qty: <?php echo $item['quantity']; ?> (Size: <?php echo htmlspecialchars($item['size']); ?>)</p>
                </div>
                <span class="font-bold text-gray-900 dark:text-white"><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Totals -->
          <div class="space-y-4 text-xs font-semibold text-gray-600 dark:text-gray-400 pb-6 border-t border-b border-gray-400 border-opacity-10 pt-6">
            <div class="flex justify-between">
              <span>Subtotal</span>
              <span class="text-gray-955 dark:text-white font-bold"><?php echo formatPrice($subtotal); ?></span>
            </div>
            
            <?php if (isset($_SESSION['coupon'])): ?>
              <div class="flex justify-between text-emerald-500">
                <span>Discount (<?php echo htmlspecialchars($_SESSION['coupon']['code']); ?>)</span>
                <span class="font-bold">- <?php echo formatPrice($discount); ?></span>
              </div>
            <?php endif; ?>

            <div class="flex justify-between">
              <span>Shipping & Handling</span>
              <span class="text-gray-955 dark:text-white font-bold"><?php echo formatPrice($shippingCost); ?></span>
            </div>
          </div>

          <!-- Total -->
          <div class="flex justify-between items-center py-6 text-gray-950 dark:text-white">
            <span class="text-sm font-serif uppercase tracking-wider">Total Value</span>
            <span class="text-2xl font-bold text-amber-500"><?php echo formatPrice($total); ?></span>
          </div>

          <button type="submit" name="place_order" class="w-full py-4 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold shine-hover shadow-lg">Place Secure Order</button>
          
          <div class="mt-6 flex items-center justify-center space-x-2 text-[10px] text-gray-400 uppercase tracking-widest font-bold">
            <i data-lucide="shield-check" class="w-4 h-4 text-amber-500"></i>
            <span>Encrypted Checkout Gateway</span>
          </div>
        </div>
      </div>

    </form>
  <?php endif; ?>

</main>

<script>
  function selectPaymentTab(method) {
    document.getElementById("selected-payment").value = method;
    
    // Toggle active classes on tab headers
    const tabs = ['COD', 'Stripe', 'PayPal'];
    tabs.forEach(t => {
      const btn = document.getElementById(`btn-tab-${t.toLowerCase()}`);
      const panel = document.getElementById(`panel-${t.toLowerCase()}`);
      if (btn && panel) {
        if (t === method) {
          btn.classList.add('border-amber-500', 'text-amber-500');
          btn.classList.remove('border-transparent', 'text-gray-400');
          panel.classList.remove('hidden');
        } else {
          btn.classList.remove('border-amber-500', 'text-amber-500');
          btn.classList.add('border-transparent', 'text-gray-400');
          panel.classList.add('hidden');
        }
      }
    });
  }

  // Address fields concatenation listener
  document.addEventListener("DOMContentLoaded", function() {
    const fields = ['house_number', 'street_number', 'area', 'city', 'province_state', 'country', 'postal_code'];
    const compInput = document.getElementsByName('complete_address')[0];
    
    function updateCompleteAddress() {
      const parts = [];
      const house = document.getElementsByName('house_number')[0]?.value.trim();
      const street = document.getElementsByName('street_number')[0]?.value.trim();
      const area = document.getElementsByName('area')[0]?.value.trim();
      const city = document.getElementsByName('city')[0]?.value.trim();
      const prov = document.getElementsByName('province_state')[0]?.value.trim();
      const country = document.getElementsByName('country')[0]?.value.trim();
      const zip = document.getElementsByName('postal_code')[0]?.value.trim();

      if (house) parts.push(house);
      if (street) parts.push(street);
      if (area) parts.push(area);
      if (city) parts.push(city);
      if (prov) parts.push(prov);
      if (country) parts.push(country);
      if (zip) parts.push(zip);

      if (compInput) {
        compInput.value = parts.join(', ');
      }
    }
    
    fields.forEach(f => {
      document.getElementsByName(f)[0]?.addEventListener('input', updateCompleteAddress);
    });
  });

  // Input listeners / card format mock helpers
  document.getElementById("checkout-form")?.addEventListener("submit", function(e) {
    const method = document.getElementById("selected-payment").value;
    if (method === 'Stripe') {
      const card = document.getElementById("card-num").value.replace(/\s+/g, '');
      const exp = document.getElementById("card-exp").value;
      const cvc = document.getElementById("card-cvc").value;

      if (card.length < 16 || exp.length < 4 || cvc.length < 3) {
        e.preventDefault();
        showToast("Card data format validation failed. Check entries.", "error");
      }
    }
  });
</script>

<?php require_once 'includes/footer.php'; ?>
