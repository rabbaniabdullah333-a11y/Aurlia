<?php
/* Admin Media Management Portal */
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

// Create uploads/gallery directory if missing
$galleryDir = __DIR__ . '/../uploads/gallery/';
if (!is_dir($galleryDir)) {
    mkdir($galleryDir, 0755, true);
}

// 1. Process Upload Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_media'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $title = trim(strip_tags($_POST['title']));
        $mediaType = $_POST['media_type'] === 'video' ? 'video' : 'image';

        // Check Count Limits (Max 4 images, Max 1 video)
        try {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM media_gallery WHERE media_type = ?");
            $stmtCount->execute([$mediaType]);
            $count = (int)$stmtCount->fetchColumn();

            if ($mediaType === 'image' && $count >= 4) {
                $errorMsg = "Maximum limit of 4 images reached. Please edit or delete existing images first.";
            } elseif ($mediaType === 'video' && $count >= 1) {
                $errorMsg = "Maximum limit of 1 video reached. Please edit or delete the existing video first.";
            } else {
                // Handle file upload
                if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['media_file'];
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    
                    // Verify extensions
                    $allowed = $mediaType === 'video' ? ['mp4'] : ['jpg', 'jpeg', 'png', 'webp'];
                    if (!in_array($ext, $allowed)) {
                        $errorMsg = "Invalid file type. Allowed: " . implode(', ', $allowed);
                    } else {
                        $fileName = "gallery_" . $mediaType . "_" . time() . "_" . mt_rand(100, 999) . "." . $ext;
                        $destPath = $galleryDir . $fileName;

                        if (move_uploaded_file($file['tmp_name'], $destPath)) {
                            $dbPath = 'uploads/gallery/' . $fileName;
                            
                            $stmtInsert = $pdo->prepare("INSERT INTO media_gallery (media_type, file_path, title) VALUES (?, ?, ?)");
                            $stmtInsert->execute([$mediaType, $dbPath, $title]);
                            
                            logActivity($pdo, 'Media', "Uploaded new {$mediaType}: {$title} ({$dbPath})");
                            $successMsg = "Media file uploaded successfully.";
                            $action = 'list';
                        } else {
                            $errorMsg = "Error saving file to storage folder.";
                        }
                    }
                } else {
                    $errorMsg = "Please select a valid file to upload.";
                }
            }
        } catch (\PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// 2. Process Edit Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_media'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = "Security alert. CSRF verification failed.";
    } else {
        $editId = (int)$_POST['edit_id'];
        $title = trim(strip_tags($_POST['title']));

        try {
            $stmtFetch = $pdo->prepare("SELECT * FROM media_gallery WHERE id = ?");
            $stmtFetch->execute([$editId]);
            $media = $stmtFetch->fetch();

            if ($media) {
                $dbPath = $media['file_path'];

                // Handle replacement file if selected
                if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['media_file'];
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $allowed = $media['media_type'] === 'video' ? ['mp4'] : ['jpg', 'jpeg', 'png', 'webp'];

                    if (!in_array($ext, $allowed)) {
                        $errorMsg = "Invalid file type. Allowed: " . implode(', ', $allowed);
                    } else {
                        // Delete old file
                        $oldPath = __DIR__ . '/../' . $media['file_path'];
                        if (file_exists($oldPath) && strpos($media['file_path'], 'uploads/gallery/') === 0) {
                            @unlink($oldPath);
                        }

                        $fileName = "gallery_" . $media['media_type'] . "_" . time() . "_" . mt_rand(100, 999) . "." . $ext;
                        $destPath = $galleryDir . $fileName;

                        if (move_uploaded_file($file['tmp_name'], $destPath)) {
                            $dbPath = 'uploads/gallery/' . $fileName;
                        } else {
                            $errorMsg = "Error replacing file in storage.";
                        }
                    }
                }

                if (empty($errorMsg)) {
                    $stmtUpdate = $pdo->prepare("UPDATE media_gallery SET file_path = ?, title = ? WHERE id = ?");
                    $stmtUpdate->execute([$dbPath, $title, $editId]);
                    
                    logActivity($pdo, 'Media', "Updated media record ID {$editId}: {$title}");
                    $successMsg = "Media record updated successfully.";
                    $action = 'list';
                }
            } else {
                $errorMsg = "Media record not found.";
            }
        } catch (\PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// 3. Process Delete Action
if ($action === 'delete' && isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    try {
        $stmtFetch = $pdo->prepare("SELECT * FROM media_gallery WHERE id = ?");
        $stmtFetch->execute([$deleteId]);
        $media = $stmtFetch->fetch();

        if ($media) {
            $fullPath = __DIR__ . '/../' . $media['file_path'];
            if (file_exists($fullPath) && strpos($media['file_path'], 'uploads/gallery/') === 0) {
                @unlink($fullPath);
            }

            $stmtDelete = $pdo->prepare("DELETE FROM media_gallery WHERE id = ?");
            $stmtDelete->execute([$deleteId]);

            logActivity($pdo, 'Media', "Deleted {$media['media_type']} record ID {$deleteId}");
            $successMsg = "Media item deleted successfully.";
        }
    } catch (\PDOException $e) {
        $errorMsg = "Database error: " . $e->getMessage();
    }
    $action = 'list';
}

// 4. Load Media Data for Edit Form
$mediaData = null;
if ($action === 'edit' && $editId > 0) {
    $stmtEdit = $pdo->prepare("SELECT * FROM media_gallery WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $mediaData = $stmtEdit->fetch();
}

// 5. Fetch Full Media Lists
try {
    $imagesList = $pdo->query("SELECT * FROM media_gallery WHERE media_type = 'image' ORDER BY id DESC")->fetchAll();
    $videoList = $pdo->query("SELECT * FROM media_gallery WHERE media_type = 'video' ORDER BY id DESC")->fetchAll();
} catch (\PDOException $e) {
    $imagesList = [];
    $videoList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gallery Management | Aurelia Admin</title>
  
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

  <?php $activePage = 'media'; require_once 'partials/sidebar.php'; ?>

  <!-- Content Panel -->
  <main class="flex-grow p-8 overflow-y-auto max-h-screen">
    
    <!-- Top toolbar -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-400 border-opacity-10 pb-4">
      <div>
        <h1 class="text-3xl font-serif uppercase tracking-wider">Gallery Media Management</h1>
        <p class="text-[10px] uppercase tracking-widest text-amber-500 font-bold mt-1">Status: Media Assets Manager</p>
      </div>
      
      <?php if ($action === 'list'): ?>
        <a href="media.php?action=add" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs uppercase tracking-widest font-bold transition-all shadow-lg flex items-center space-x-2">
          <i data-lucide="upload" class="w-4 h-4"></i>
          <span>Upload Media</span>
        </a>
      <?php else: ?>
        <a href="media.php" class="px-6 py-2.5 border border-amber-500 text-amber-500 hover:bg-amber-500 hover:text-white rounded text-xs uppercase tracking-widest font-bold transition-all shadow-lg flex items-center space-x-2">
          <i data-lucide="arrow-left" class="w-4 h-4"></i>
          <span>Back to Gallery</span>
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
      
      <!-- List separate tabs for images and video -->
      <section class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Images Segment -->
        <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex flex-col justify-between">
          <div>
            <div class="flex justify-between items-center mb-6">
              <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500">Uploaded Gallery Images (<?php echo count($imagesList); ?>/4)</h3>
              <span class="text-[9px] uppercase tracking-wider text-gray-500 font-semibold">Allowed: JPEG, PNG, WEBP</span>
            </div>
            
            <?php if (empty($imagesList)): ?>
              <div class="text-center py-16 text-gray-500 text-xs font-semibold">No custom images uploaded. Displaying homepage placeholders.</div>
            <?php else: ?>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <?php foreach ($imagesList as $img): ?>
                  <div class="border border-gray-400 border-opacity-10 rounded-xl p-3 flex flex-col justify-between space-y-3 bg-stone-100 dark:bg-stone-900 bg-opacity-20 hover:border-amber-500 transition-colors">
                    <div class="h-36 rounded-lg overflow-hidden border border-opacity-10">
                      <img src="<?php echo '../' . $img['file_path']; ?>" alt="Preview" class="w-full h-full object-cover">
                    </div>
                    <div>
                      <h4 class="font-serif text-sm uppercase truncate text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($img['title']); ?></h4>
                      <p class="text-[9px] text-gray-400 font-light truncate mt-0.5"><?php echo basename($img['file_path']); ?></p>
                    </div>
                    <div class="flex justify-end space-x-2 pt-2 border-t border-gray-400 border-opacity-10">
                      <a href="media.php?action=edit&edit_id=<?php echo $img['id']; ?>" class="p-1.5 text-amber-500 hover:bg-amber-500 hover:text-white rounded transition-colors" title="Edit/Replace Image"><i data-lucide="edit-2" class="w-4 h-4"></i></a>
                      <a href="media.php?action=delete&delete_id=<?php echo $img['id']; ?>" onclick="return confirm('DANGER: Permanent deletion of image asset. Continue?')" class="p-1.5 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors" title="Delete Image"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Video Segment -->
        <div class="glass-morphism rounded-xl border border-opacity-10 p-6 flex flex-col justify-between">
          <div>
            <div class="flex justify-between items-center mb-6">
              <h3 class="text-xs uppercase tracking-widest font-bold text-amber-500">Runway Video Spotlight (<?php echo count($videoList); ?>/1)</h3>
              <span class="text-[9px] uppercase tracking-wider text-gray-500 font-semibold">Allowed: MP4</span>
            </div>

            <?php if (empty($videoList)): ?>
              <div class="text-center py-16 text-gray-500 text-xs font-semibold">No custom spotlight video uploaded. Showing default system clip.</div>
            <?php else: 
                $vid = $videoList[0];
            ?>
              <div class="border border-gray-400 border-opacity-10 rounded-xl p-4 flex flex-col space-y-4 bg-stone-100 dark:bg-stone-900 bg-opacity-20 hover:border-amber-500 transition-colors">
                <div class="relative rounded-lg overflow-hidden border border-opacity-10 h-64 bg-black">
                  <video src="<?php echo '../' . $vid['file_path']; ?>" controls class="w-full h-full object-cover"></video>
                </div>
                <div>
                  <h4 class="font-serif text-base uppercase text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($vid['title']); ?></h4>
                  <p class="text-[9px] text-gray-400 font-light truncate mt-0.5"><?php echo basename($vid['file_path']); ?></p>
                </div>
                <div class="flex justify-end space-x-2 pt-2 border-t border-gray-400 border-opacity-10">
                  <a href="media.php?action=edit&edit_id=<?php echo $vid['id']; ?>" class="p-1.5 text-amber-500 hover:bg-amber-500 hover:text-white rounded transition-colors" title="Edit/Replace Video"><i data-lucide="edit-2" class="w-4 h-4"></i></a>
                  <a href="media.php?action=delete&delete_id=<?php echo $vid['id']; ?>" onclick="return confirm('DANGER: Permanent deletion of video asset. Continue?')" class="p-1.5 text-red-500 hover:bg-red-500 hover:text-white rounded transition-colors" title="Delete Video"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </section>

    <?php elseif ($action === 'add' || $action === 'edit'): ?>
      
      <!-- Upload / Replace Media Form View -->
      <section class="glass-morphism rounded-xl border border-opacity-10 p-6 md:p-8 max-w-xl mx-auto">
        <h3 class="text-xl font-serif uppercase tracking-wider mb-6 text-gray-800 dark:text-gray-200">
          <?php echo ($action === 'edit') ? 'Replace Atelier Media' : 'Upload Luxury Media'; ?>
        </h3>
        
        <form method="POST" action="media.php?action=<?php echo $action; ?>" enctype="multipart/form-data" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
          <?php if ($action === 'edit'): ?>
            <input type="hidden" name="edit_id" value="<?php echo $editId; ?>">
          <?php endif; ?>

          <!-- Media Title -->
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Media Description Title</label>
            <input type="text" name="title" required placeholder="e.g. Silk Gown Summer Preview" value="<?php echo $mediaData ? htmlspecialchars($mediaData['title']) : ''; ?>" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>

          <!-- Select Media Type (Only on Add) -->
          <?php if ($action === 'add'): ?>
            <div>
              <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Media Type Category</label>
              <select name="media_type" id="media-type-select" onchange="updateFileTypeLabel()" required class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300 font-bold">
                <option value="image">Image Display (up to 4 items)</option>
                <option value="video">Featured Spotlight Video (up to 1 item)</option>
              </select>
            </div>
          <?php endif; ?>

          <!-- File Upload -->
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Select File Asset</label>
            <input type="file" name="media_file" <?php echo ($action === 'add') ? 'required' : ''; ?> class="w-full text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-white hover:file:bg-amber-600 cursor-pointer">
            <p id="file-helper-text" class="text-[9px] text-gray-400 font-light mt-1.5 uppercase">
              <?php echo ($mediaData && $mediaData['media_type'] === 'video') ? 'Supports MP4 video format.' : 'Supports JPG, JPEG, PNG, WEBP image formats.'; ?>
            </p>
          </div>

          <?php if ($action === 'edit' && $mediaData): ?>
            <!-- Preview of Current Asset -->
            <div>
              <span class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Current Media Preview</span>
              <div class="border border-gray-400 border-opacity-10 rounded-xl p-3 bg-stone-100 dark:bg-stone-900 bg-opacity-20 max-w-xs">
                <?php if ($mediaData['media_type'] === 'video'): ?>
                  <video src="<?php echo '../' . $mediaData['file_path']; ?>" controls class="w-full h-40 object-cover rounded-lg"></video>
                <?php else: ?>
                  <img src="<?php echo '../' . $mediaData['file_path']; ?>" alt="Current Preview" class="w-full h-40 object-cover rounded-lg">
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <button type="submit" name="<?php echo ($action === 'edit') ? 'edit_media' : 'upload_media'; ?>" class="w-full py-4 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shine-hover shadow-lg">
            <?php echo ($action === 'edit') ? 'Replace Atelier Media' : 'Upload Luxury Media'; ?>
          </button>
        </form>
      </section>

      <script>
        function updateFileTypeLabel() {
          const select = document.getElementById('media-type-select');
          const helper = document.getElementById('file-helper-text');
          if (select && helper) {
            if (select.value === 'video') {
              helper.innerText = "Supports MP4 video format.";
            } else {
              helper.innerText = "Supports JPG, JPEG, PNG, WEBP image formats.";
            }
          }
        }
      </script>

    <?php endif; ?>

  </main>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
