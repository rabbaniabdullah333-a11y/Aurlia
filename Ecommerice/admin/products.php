<?php
/* Admin Product CRUD Management Portal */
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Auto-login as admin - no password required
if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Admin';
    $_SESSION['user_email'] = 'admin@aurelia.com';
    $_SESSION['user_role'] = 'admin';
}

$action = $_GET['action'] ?? 'list';
$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;

$errorMsg = '';
$successMsg = '';

// Create /uploads/ directory if not exists
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 1. Process Product Form Submission (Add & Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $title = trim(strip_tags($_POST['title']));
        $categoryId = (int)$_POST['category_id'];
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $desc = trim(strip_tags($_POST['description']));
        $bestSeller = isset($_POST['best_seller']) ? 1 : 0;
        $newArrival = isset($_POST['new_arrival']) ? 1 : 0;
        $flashSale = isset($_POST['flash_sale']) ? 1 : 0;
        $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
        
        // Formulate Specifications JSON
        $specKeys = $_POST['spec_keys'] ?? [];
        $specVals = $_POST['spec_vals'] ?? [];
        $specsArr = [];
        for ($i=0; $i < count($specKeys); $i++) {
            if (!empty($specKeys[$i])) {
                $specsArr[trim(strip_tags($specKeys[$i]))] = trim(strip_tags($specVals[$i]));
            }
        }
        $specsJson = json_encode($specsArr);

        if (empty($title) || $price <= 0 || $categoryId <= 0) {
            $errorMsg = "Product Title, Category, and positive price are required.";
        } else {
            try {
                if ($editId > 0) {
                    // Update Product details
                    $stmtUpdate = $pdo->prepare("
                        UPDATE products 
                        SET title = ?, category_id = ?, price = ?, stock = ?, description = ?, best_seller = ?, new_arrival = ?, flash_sale = ?, discount_price = ?, specifications = ? 
                        WHERE id = ?
                    ");
                    $stmtUpdate->execute([$title, $categoryId, $price, $stock, $desc, $bestSeller, $newArrival, $flashSale, $discountPrice, $specsJson, $editId]);
                    $productId = $editId;
                    $successMsg = "Product updated successfully.";
                } else {
                    // Insert Product details
                    $stmtInsert = $pdo->prepare("
                        INSERT INTO products (title, category_id, price, stock, description, best_seller, new_arrival, flash_sale, discount_price, specifications) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtInsert->execute([$title, $categoryId, $price, $stock, $desc, $bestSeller, $newArrival, $flashSale, $discountPrice, $specsJson]);
                    $productId = $pdo->lastInsertId();
                    $successMsg = "Product created successfully.";
                }

                // Handle Multiple Image Uploads
                if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                    $files = $_FILES['images'];
                    $hasPrimary = false;

                    // If editing and no images exist yet, first image will be primary
                    if ($editId > 0) {
                        $stmtCheckImg = $pdo->prepare("SELECT COUNT(*) FROM product_images WHERE product_id = ?");
                        $stmtCheckImg->execute([$editId]);
                        $hasPrimary = ($stmtCheckImg->fetchColumn() > 0);
                    }

                    for ($i=0; $i < count($files['name']); $i++) {
                        if ($files['error'][$i] === UPLOAD_ERR_OK) {
                            $tmpName = $files['tmp_name'][$i];
                            $ext = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                            $fileName = "prod_" . $productId . "_" . mt_rand(1000, 9999) . "." . $ext;
                            $destPath = $uploadDir . $fileName;

                            if (move_uploaded_file($tmpName, $destPath)) {
                                $dbPath = 'uploads/' . $fileName;
                                $isPrimary = (!$hasPrimary) ? 1 : 0;
                                $hasPrimary = true;

                                $stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)");
                                $stmtImg->execute([$productId, $dbPath, $isPrimary]);
                            }
                        }
                    }
                }

                // If adding, redirect to list
                if ($editId === 0) {
                    header("Location: products.php?success=1");
                    exit;
                }
            } catch (\PDOException $e) {
                $errorMsg = "Database write error: " . $e->getMessage();
            }
        }
    }
}

// 2. Handle Delete Product action
if ($action === 'delete' && isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    try {
        // Fetch files associated with product to delete from uploads
        $stmtImg = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
        $stmtImg->execute([$deleteId]);
        $imgs = $stmtImg->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($imgs as $path) {
            $fullPath = __DIR__ . '/../' . $path;
            if (file_exists($fullPath) && strpos($path, 'uploads/') === 0) {
                unlink($fullPath);
            }
        }

        // Delete Row (Cascades via foreign keys)
        $stmtDelete = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmtDelete->execute([$deleteId]);
        header("Location: products.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $errorMsg = "Deletion failed.";
    }
}

// Read alert parameters
if (isset($_GET['success'])) $successMsg = "Product added successfully.";
if (isset($_GET['deleted'])) $successMsg = "Product deleted successfully.";

// 3. Fetch categories list for form dropdown selection
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch (\PDOException $e) {
    $categories = [];
}

// 4. Load edit row details
$productData = null;
$specsList = [];
if ($action === 'edit' && $editId > 0) {
    $stmtEdit = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $productData = $stmtEdit->fetch();
    if ($productData) {
        $specsList = json_decode($productData['specifications'], true) ?: [];
    }
}

// 5. Fetch full products list for listing table view
try {
    $productsList = $pdo->query("
        SELECT p.*, c.name as category,
               (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        ORDER BY p.id DESC
    ")->fetchAll();
} catch (\PDOException $e) {
    $productsList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Products Management | Aurelia Admin</title>
  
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
<body class="bg-stone-950 min-h-screen flex text-gray-200" style="background:#0a0a0a;">

  <?php $activePage = 'products'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen" style="background:#0a0a0a;">
    
    <!-- Top toolbar -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Product Management</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Product Catalog Manager</p>
      </div>
      
      <?php if ($action === 'list'): ?>
        <a href="products.php?action=add" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs uppercase tracking-widest font-bold transition-all shadow-lg flex items-center space-x-2">
          <i data-lucide="plus" class="w-4 h-4"></i>
          <span>Add Product</span>
        </a>
      <?php else: ?>
        <a href="products.php" class="px-6 py-2.5 border border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white rounded text-xs uppercase tracking-widest font-bold transition-all shadow-lg flex items-center space-x-2">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Back to Catalog</span>
        </a>
      <?php endif; ?>
    </header>

    <!-- Feedback messages -->
    <?php if (!empty($successMsg)): ?>
      <div class="bg-emerald-950 border border-emerald-500 text-emerald-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
        <?php echo $successMsg; ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($errorMsg)): ?>
      <div class="bg-red-950 border border-red-500 text-red-300 p-4 rounded-xl mb-8 text-xs uppercase tracking-wider font-semibold">
        <?php echo $errorMsg; ?>
      </div>
    <?php endif; ?>

    <!-- Action views routing -->
    <?php if ($action === 'list'): ?>
      
      <!-- Catalog list table view -->
      <section class="glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Product Catalog List</h3>
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                <th class="py-3.5 w-16">Preview</th>
                <th>Product Title</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Promotion Badges</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($productsList as $p): 
                  // If image is URL path, use it directly, otherwise prepend base
                  $imgSrc = $p['image'] ?: 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80';
                  if (strpos($imgSrc, 'uploads/') === 0) {
                      $imgSrc = '../' . $imgSrc;
                  }
              ?>
                <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                  <td class="py-3">
                    <img src="<?php echo $imgSrc; ?>" alt="Preview" class="w-10 h-12 object-cover rounded border border-opacity-10">
                  </td>
                  <td class="font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($p['title']); ?></td>
                  <td class="font-semibold text-gray-500"><?php echo htmlspecialchars($p['category']); ?></td>
                  <td class="font-bold text-amber-500"><?php echo formatPrice($p['price']); ?></td>
                  <td class="font-semibold"><?php echo $p['stock']; ?> units</td>
                  <td>
                    <div class="flex space-x-1">
                      <?php if ($p['best_seller']): ?><span class="bg-amber-500 text-white text-[8px] px-1.5 py-0.5 rounded font-bold uppercase tracking-wider">Best</span><?php endif; ?>
                      <?php if ($p['new_arrival']): ?><span class="bg-stone-900 text-white text-[8px] px-1.5 py-0.5 border border-stone-700 rounded font-bold uppercase tracking-wider">New</span><?php endif; ?>
                      <?php if ($p['flash_sale']): ?><span class="bg-red-500 text-white text-[8px] px-1.5 py-0.5 rounded font-bold uppercase tracking-wider">Flash</span><?php endif; ?>
                    </div>
                  </td>
                  <td class="text-right space-x-2">
                    <a href="products.php?action=edit&edit_id=<?php echo $p['id']; ?>" class="inline-block p-2 text-amber-500 hover:bg-amber-500 hover:text-white rounded transition-colors"><i data-lucide="edit" class="w-4 h-4"></i></a>
                    <a href="products.php?action=delete&delete_id=<?php echo $p['id']; ?>" onclick="return confirm('DANGER: Delete this product cascades images and wishlist. Proceed?')" class="inline-block p-2 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($action === 'add' || $action === 'edit'): ?>
      
      <!-- Product forms -->
      <section class="glass-morphism rounded-xl border border-opacity-10 p-6 md:p-8 max-w-4xl mx-auto">
        <h3 class="text-xl font-serif uppercase tracking-wider mb-6 text-gray-800 dark:text-gray-200"><?php echo ($action === 'edit') ? 'Edit Atelier Product' : 'Add New Product'; ?></h3>
        
        <form method="POST" action="products.php?action=<?php echo $action; ?>&edit_id=<?php echo $editId; ?>" enctype="multipart/form-data" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
          
          <!-- Basic fields -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Product Title</label>
              <input type="text" name="title" required value="<?php echo $productData ? htmlspecialchars($productData['title']) : ''; ?>" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200">
            </div>
            
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Atelier Category</label>
              <select name="category_id" required class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200 font-semibold">
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): 
                    $selected = ($productData && $productData['category_id'] == $cat['id']) ? 'selected' : '';
                ?>
                  <option value="<?php echo $cat['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Retail Price (PKR)</label>
              <input type="number" step="0.01" name="price" required value="<?php echo $productData ? $productData['price'] : ''; ?>" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200">
            </div>
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Inventory Stock level</label>
              <input type="number" name="stock" required value="<?php echo $productData ? $productData['stock'] : '0'; ?>" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200">
            </div>
          </div>

          <!-- Description -->
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Product Description</label>
            <textarea name="description" rows="4" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200"><?php echo $productData ? htmlspecialchars($productData['description']) : ''; ?></textarea>
          </div>

          <!-- Promotion Flags -->
          <div class="border-t border-b border-gray-400 border-opacity-10 py-6">
            <h4 class="text-[10px] uppercase tracking-wider font-bold text-amber-500 mb-4">Promotions & Status Settings</h4>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-4">
              <label class="flex items-center space-x-3 cursor-pointer text-xs font-semibold text-gray-400 hover:text-amber-500">
                <input type="checkbox" name="best_seller" value="1" <?php echo ($productData && $productData['best_seller']) ? 'checked' : ''; ?> class="custom-checkbox">
                <span>Toggle Best Seller Badge</span>
              </label>
              <label class="flex items-center space-x-3 cursor-pointer text-xs font-semibold text-gray-400 hover:text-amber-500">
                <input type="checkbox" name="new_arrival" value="1" <?php echo ($productData && $productData['new_arrival']) ? 'checked' : ''; ?> class="custom-checkbox">
                <span>Toggle New Arrival Badge</span>
              </label>
              <label class="flex items-center space-x-3 cursor-pointer text-xs font-semibold text-gray-400 hover:text-amber-500">
                <input type="checkbox" name="flash_sale" value="1" <?php echo ($productData && $productData['flash_sale']) ? 'checked' : ''; ?> class="custom-checkbox">
                <span>Toggle Active Flash Sale</span>
              </label>
            </div>

            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Discount Price (PKR) (active if Flash Sale checked)</label>
              <input type="number" step="0.01" name="discount_price" value="<?php echo ($productData && $productData['discount_price']) ? $productData['discount_price'] : ''; ?>" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200">
            </div>
          </div>

          <!-- Specifications JSON builder -->
          <div>
            <h4 class="text-[10px] uppercase tracking-wider font-bold text-amber-500 mb-4">Technical Specifications Key-Values</h4>
            
            <div id="specs-container" class="space-y-3">
              <?php if (empty($specsList)): ?>
                <div class="grid grid-cols-2 gap-4">
                  <input type="text" name="spec_keys[]" placeholder="e.g. Material" class="text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-200">
                  <input type="text" name="spec_vals[]" placeholder="e.g. 100% Cashmere" class="text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-200">
                </div>
              <?php else: ?>
                <?php foreach ($specsList as $k => $v): ?>
                  <div class="grid grid-cols-2 gap-4">
                    <input type="text" name="spec_keys[]" value="<?php echo htmlspecialchars($k); ?>" placeholder="e.g. Material" class="text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-200">
                    <input type="text" name="spec_vals[]" value="<?php echo htmlspecialchars($v); ?>" placeholder="e.g. 100% Cashmere" class="text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-200">
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            
            <button type="button" onclick="addSpecRow()" class="mt-3 text-[10px] uppercase tracking-wider font-bold text-amber-500 flex items-center space-x-1.5"><i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Add Attribute Row</span></button>
          </div>

          <!-- Multiple Image File Upload -->
          <div>
            <h4 class="text-[10px] uppercase tracking-wider font-bold text-amber-500 mb-2">Upload Product Images (Max 4 files)</h4>
            <input type="file" name="images[]" multiple class="w-full text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-white hover:file:bg-amber-600 cursor-pointer">
            <p class="text-[9px] text-gray-400 font-light mt-1.5 uppercase">Supports PNG, JPG, JPEG formats. First file acts as catalog thumbnail.</p>
          </div>

          <button type="submit" name="save_product" class="w-full py-4 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shine-hover shadow-lg">Save Atelier Product</button>
        </form>
      </section>

    <?php endif; ?>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }

    // Spec row builder
    function addSpecRow() {
      const container = document.getElementById("specs-container");
      const div = document.createElement("div");
      div.className = "grid grid-cols-2 gap-4";
      div.innerHTML = `
        <input type="text" name="spec_keys[]" placeholder="Spec Name" class="text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-200">
        <input type="text" name="spec_vals[]" placeholder="Value Details" class="text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2 outline-none focus:border-amber-500 text-gray-200">
      `;
      container.appendChild(div);
    }
  </script>
</body>
</html>
