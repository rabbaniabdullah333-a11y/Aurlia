<?php
/* Admin Categories CRUD Portal */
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

// 1. Process Category form POST (Add & Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $name = trim(strip_tags($_POST['name']));
        $slug = trim(strtolower(strip_tags($_POST['slug'])));
        
        // Auto slug generator if empty
        if (empty($slug)) {
            $slug = str_replace(' ', '-', $name);
        }

        if (empty($name) || empty($slug)) {
            $errorMsg = "Category Name and URL slug are required.";
        } else {
            try {
                if ($editId > 0) {
                    // Check duplicate slug on update
                    $stmtCheck = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
                    $stmtCheck->execute([$slug, $editId]);
                    if ($stmtCheck->fetch()) {
                        $errorMsg = "Category URL slug is already in use.";
                    } else {
                        $stmtUpdate = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
                        $stmtUpdate->execute([$name, $slug, $editId]);
                        header("Location: categories.php?success=2");
                        exit;
                    }
                } else {
                    // Check duplicate slug on insert
                    $stmtCheck = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
                    $stmtCheck->execute([$slug]);
                    if ($stmtCheck->fetch()) {
                        $errorMsg = "Category URL slug is already in use.";
                    } else {
                        $stmtInsert = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
                        $stmtInsert->execute([$name, $slug]);
                        header("Location: categories.php?success=1");
                        exit;
                    }
                }
            } catch (\PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// 2. Handle Delete Category GET
if ($action === 'delete' && isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    try {
        $stmtDelete = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmtDelete->execute([$deleteId]);
        header("Location: categories.php?deleted=1");
        exit;
    } catch (\PDOException $e) {
        $errorMsg = "Failed to delete category.";
    }
}

// Alert params
if (isset($_GET['success']) && $_GET['success'] == 1) $successMsg = "Category created successfully.";
if (isset($_GET['success']) && $_GET['success'] == 2) $successMsg = "Category updated successfully.";
if (isset($_GET['deleted'])) $successMsg = "Category deleted successfully.";

// 3. Load edit values
$categoryData = null;
if ($action === 'edit' && $editId > 0) {
    $stmtEdit = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $categoryData = $stmtEdit->fetch();
}

// 4. Fetch categories with product counts
try {
    $categoriesList = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id
        ORDER BY c.name ASC
    ")->fetchAll();
} catch (\PDOException $e) {
    $categoriesList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Categories Management | Aurelia Admin</title>
  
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

  <?php $activePage = 'categories'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen" style="background:#0a0a0a;">
    
    <!-- Top Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Category Settings</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Product Categorization Settings</p>
      </div>
      
      <?php if ($action !== 'list'): ?>
        <a href="categories.php" class="px-6 py-2.5 border border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white rounded text-xs uppercase tracking-widest font-bold transition-all shadow-lg flex items-center space-x-2">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Back to List</span>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
      
      <!-- List Column -->
      <div class="lg:col-span-2 glass-morphism rounded-xl border border-opacity-10 p-6">
        <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Atelier Categories</h3>
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-400 border-opacity-10 text-gray-500 uppercase tracking-wider font-bold">
                <th class="py-3.5">Category Name</th>
                <th>URL Slug</th>
                <th>Products Count</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categoriesList as $cat): ?>
                <tr class="border-b border-gray-400 border-opacity-10 hover:bg-stone-100 dark:hover:bg-stone-900 transition-colors">
                  <td class="py-4 font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($cat['name']); ?></td>
                  <td class="font-semibold text-gray-400">/shop.php?category=<?php echo htmlspecialchars($cat['slug']); ?></td>
                  <td class="font-bold text-amber-500"><?php echo $cat['product_count']; ?> products</td>
                  <td class="text-right space-x-2">
                    <a href="categories.php?action=edit&edit_id=<?php echo $cat['id']; ?>" class="inline-block p-2 text-amber-500 hover:bg-amber-500 hover:text-white rounded transition-colors"><i data-lucide="edit" class="w-4 h-4"></i></a>
                    <a href="categories.php?action=delete&delete_id=<?php echo $cat['id']; ?>" onclick="return confirm('DANGER: Deleting category deletes all products associated with it. Proceed?')" class="inline-block p-2 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add/Edit form Column -->
      <div>
        <div class="glass-morphism rounded-xl border border-opacity-10 p-6 sticky top-28">
          <h3 class="text-lg font-serif uppercase tracking-wider mb-6 border-b border-gray-400 border-opacity-10 pb-4 text-gray-800 dark:text-gray-200"><?php echo ($action === 'edit') ? 'Edit Category' : 'Add Category'; ?></h3>
          
          <form method="POST" action="categories.php?action=<?php echo $action; ?>&edit_id=<?php echo $editId; ?>" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Category Name</label>
              <input type="text" name="name" required value="<?php echo $categoryData ? htmlspecialchars($categoryData['name']) : ''; ?>" placeholder="e.g. Fine Jewelry" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200">
            </div>

            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">URL Slug (lowercase, hyphenated)</label>
              <input type="text" name="slug" value="<?php echo $categoryData ? htmlspecialchars($categoryData['slug']) : ''; ?>" placeholder="e.g. fine-jewelry" class="w-full text-xs bg-stone-900 border border-gray-600 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-200">
            </div>

            <button type="submit" name="save_category" class="w-full py-3 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shine-hover shadow-lg">Save Category</button>
          </form>
        </div>
      </div>

    </div>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
