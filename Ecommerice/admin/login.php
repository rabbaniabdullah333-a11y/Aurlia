<?php
/* Admin Authentication Gate — Login & Logout */
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php?msg=signed_out");
    exit;
}

// Already logged in as admin → go to dashboard
if (isLoggedIn() && isAdmin()) {
    header("Location: index.php");
    exit;
}

$errorMsg   = '';
$successMsg = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'signed_out') {
    $successMsg = 'You have been signed out of the admin panel.';
}

// Handle login form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Security alert. CSRF verification failed. Please reload the page.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $errorMsg = 'Email and password are required.';
        } else {
            $res = loginUser($pdo, $email, $password);
            if ($res['success']) {
                if (isAdmin()) {
                    // Logged in as admin — go to dashboard
                    header("Location: index.php");
                    exit;
                } else {
                    // Logged in but not admin — reject and destroy session
                    session_destroy();
                    $errorMsg = 'Access denied. This login is restricted to administrators only.';
                }
            } else {
                $errorMsg = $res['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Aurelia Atelier</title>

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            gold: { light: '#F3E5AB', DEFAULT: '#D4AF37', dark: '#AA7C11' }
          },
          animation: {
            'fade-in': 'fadeIn .5s ease-in-out',
          },
          keyframes: {
            fadeIn: { '0%': { opacity: '0', transform: 'translateY(12px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } }
          }
        }
      }
    }
  </script>

  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">

  <style>
    body { font-family: 'Inter', sans-serif; }
    .font-serif { font-family: 'Playfair Display', serif; }
    .bg-luxury {
      background: radial-gradient(ellipse at 20% 50%, #1c1917 0%, #0c0a09 100%);
    }
    .glass-card {
      background: rgba(255,255,255,0.03);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(212,175,55,0.15);
    }
    .gold-glow {
      box-shadow: 0 0 30px rgba(212,175,55,0.15);
    }
  </style>
</head>
<body class="min-h-screen bg-luxury flex items-center justify-center p-6">

  <!-- Decorative background orbs -->
  <div class="fixed inset-0 pointer-events-none overflow-hidden">
    <div class="absolute top-[-10%] right-[-5%] w-80 h-80 bg-amber-500 opacity-5 rounded-full blur-3xl"></div>
    <div class="absolute bottom-[-10%] left-[-5%] w-96 h-96 bg-amber-700 opacity-5 rounded-full blur-3xl"></div>
  </div>

  <!-- Login Card -->
  <div class="w-full max-w-md animate-fade-in relative z-10">

    <!-- Brand header -->
    <div class="text-center mb-10">
      <div class="inline-flex items-center justify-center w-16 h-16 bg-amber-500 bg-opacity-10 border border-amber-500 border-opacity-30 rounded-2xl mb-5 gold-glow">
        <i data-lucide="shield-check" class="w-7 h-7 text-amber-500"></i>
      </div>
      <h1 class="font-serif text-3xl text-white uppercase tracking-widest mb-2">Aurelia Admin</h1>
      <p class="text-[10px] text-stone-500 uppercase tracking-widest font-semibold">Secure Administrator Access Portal</p>
    </div>

    <!-- Alerts -->
    <?php if (!empty($successMsg)): ?>
      <div class="bg-emerald-950 border border-emerald-500 border-opacity-40 text-emerald-400 px-5 py-4 rounded-xl mb-6 text-xs uppercase tracking-wider font-semibold flex items-center space-x-2">
        <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
        <span><?= htmlspecialchars($successMsg) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!empty($errorMsg)): ?>
      <div class="bg-red-950 border border-red-500 border-opacity-40 text-red-400 px-5 py-4 rounded-xl mb-6 text-xs uppercase tracking-wider font-semibold flex items-center space-x-2">
        <i data-lucide="alert-triangle" class="w-4 h-4 flex-shrink-0"></i>
        <span><?= htmlspecialchars($errorMsg) ?></span>
      </div>
    <?php endif; ?>

    <!-- Login Form Card -->
    <div class="glass-card rounded-2xl p-8 gold-glow">
      <form method="POST" action="login.php" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

        <!-- Email -->
        <div>
          <label for="admin-email" class="block text-[10px] uppercase tracking-widest font-bold text-stone-400 mb-2">Admin Email</label>
          <div class="relative">
            <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none">
              <i data-lucide="mail" class="w-4 h-4 text-stone-500"></i>
            </div>
            <input
              type="email"
              id="admin-email"
              name="email"
              required
              autocomplete="email"
              placeholder=""
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
              class="w-full pl-10 pr-4 py-3 bg-stone-900 border border-stone-700 focus:border-amber-500 rounded-lg text-xs text-white placeholder-stone-600 outline-none transition-colors"
            >
          </div>
        </div>

        <!-- Password -->
        <div>
          <label for="admin-password" class="block text-[10px] uppercase tracking-widest font-bold text-stone-400 mb-2">Password</label>
          <div class="relative">
            <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none">
              <i data-lucide="lock" class="w-4 h-4 text-stone-500"></i>
            </div>
            <input
              type="password"
              id="admin-password"
              name="password"
              required
              autocomplete="current-password"
              placeholder=""
              class="w-full pl-10 pr-4 py-3 bg-stone-900 border border-stone-700 focus:border-amber-500 rounded-lg text-xs text-white placeholder-stone-600 outline-none transition-colors"
            >
          </div>
        </div>

        <!-- Submit -->
        <button
          type="submit"
          name="admin_login"
          id="login-btn"
          class="w-full py-3.5 bg-amber-500 hover:bg-amber-400 active:bg-amber-600 text-white rounded-lg uppercase tracking-widest text-xs font-bold transition-all shadow-lg flex items-center justify-center space-x-2"
        >
          <i data-lucide="log-in" class="w-4 h-4"></i>
          <span>Sign In to Admin Panel</span>
        </button>

      </form>
    </div>

    <!-- Security notice -->
    <p class="text-center text-[9px] text-stone-600 uppercase tracking-widest font-semibold mt-6 flex items-center justify-center space-x-1.5">
      <i data-lucide="shield" class="w-3 h-3"></i>
      <span>256-bit encrypted · bcrypt hashed · CSRF protected</span>
    </p>

    <!-- Back to site link -->
    <div class="text-center mt-4">
      <a href="../index.php" class="text-[10px] text-stone-600 hover:text-amber-500 uppercase tracking-widest font-semibold transition-colors">
        ← Back to Store
      </a>
    </div>

  </div>

  <script>
    if (window.lucide) { window.lucide.createIcons(); }

    // Button loading state on submit
    document.querySelector('form').addEventListener('submit', function() {
      const btn = document.getElementById('login-btn');
      btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i><span>Authenticating...</span>';
      btn.disabled = true;
      btn.classList.add('opacity-75', 'cursor-not-allowed');
      if (window.lucide) { window.lucide.createIcons(); }
    });
  </script>
</body>
</html>
