<!-- Reusable Premium Footer Layout -->
<footer class="border-t border-gray-400 border-opacity-10 py-16 px-6 glass-morphism mt-20">
  <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-4 gap-12">
    <!-- Brand Summary -->
    <div>
      <h3 class="font-serif tracking-widest text-xl font-bold uppercase mb-6 text-gold-gradient">A U R E L I A</h3>
      <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
        World-class designs inspired by the pinnacle of haute couture. Bringing unmatched luxury and status directly to your doorstep.
      </p>
      <div class="flex space-x-4 mt-6">
        <a href="#" class="text-gray-500 hover:text-amber-500 transition-colors"><i data-lucide="instagram" class="w-5 h-5"></i></a>
        <a href="#" class="text-gray-500 hover:text-amber-500 transition-colors"><i data-lucide="facebook" class="w-5 h-5"></i></a>
        <a href="#" class="text-gray-500 hover:text-amber-500 transition-colors"><i data-lucide="twitter" class="w-5 h-5"></i></a>
      </div>
    </div>

    <!-- Collections -->
    <div>
      <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Collections</h4>
      <ul class="space-y-4 text-xs font-semibold text-gray-500 dark:text-gray-400">
        <li><a href="shop.php?category=Apparel" class="hover:text-amber-500 transition-colors">Apparel</a></li>
        <li><a href="shop.php?category=Timepieces" class="hover:text-amber-500 transition-colors">Timepieces</a></li>
        <li><a href="shop.php?category=Fragrance" class="hover:text-amber-500 transition-colors">Fragrances</a></li>
        <li><a href="shop.php?category=Accessories" class="hover:text-amber-500 transition-colors">Accessories</a></li>
      </ul>
    </div>

    <!-- Customer Assistance -->
    <div>
      <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">Assistance</h4>
      <ul class="space-y-4 text-xs font-semibold text-gray-500 dark:text-gray-400">
        <li><a href="#" class="hover:text-amber-500 transition-colors">Shipping & Returns</a></li>
        <li><a href="#" class="hover:text-amber-500 transition-colors">Sizing Consultations</a></li>
        <li><a href="#" class="hover:text-amber-500 transition-colors">Store Locator</a></li>
        <li><a href="#" class="hover:text-amber-500 transition-colors">VIP Loyalty Program</a></li>
      </ul>
    </div>

    <!-- Newsletter subscription form with AJAX link -->
    <div>
      <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500 mb-6">The Newsletter</h4>
      <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 leading-relaxed font-light">
        Sign up to receive early access to new releases, bespoke offers, and runway collections.
      </p>
      <form onsubmit="handleFooterSubscribe(event)" class="flex border-b border-gray-400 border-opacity-20 pb-1">
        <input type="email" id="footer-newsletter-email" required placeholder="Your email address" class="bg-transparent text-xs w-full py-2 outline-none text-gray-700 dark:text-gray-300">
        <button type="submit" class="hover:text-amber-500 transition-colors text-xs uppercase tracking-widest font-bold">Join</button>
      </form>
      <p id="footer-newsletter-success" class="text-emerald-500 text-[10px] mt-2 hidden">Subscription complete. Welcome to the inner circle.</p>
    </div>
  </div>

  <div class="max-w-7xl mx-auto border-t border-gray-400 border-opacity-10 mt-12 pt-8 flex flex-col md:flex-row items-center justify-between text-[10px] text-gray-500 dark:text-gray-400 tracking-wider">
    <p>© 2026 AURELIA. ALL RIGHTS RESERVED.</p>
    <div class="flex space-x-6 mt-4 md:mt-0">
      <a href="#" class="hover:text-amber-500 transition-colors">PRIVACY POLICY</a>
      <a href="#" class="hover:text-amber-500 transition-colors">TERMS & CONDITIONS</a>
      <a href="#" class="hover:text-amber-500 transition-colors">ACCESSIBILITY</a>
    </div>
  </div>
</footer>

<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-GA4MOCKID"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-GA4MOCKID');

  // GTM/GA4 Event tracking helper
  function trackGaEvent(eventName, eventParams = {}) {
    if (typeof gtag === 'function') {
      gtag('event', eventName, eventParams);
    }
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: eventName,
      ...eventParams
    });
  }
</script>

<!-- Global Scripts -->
<script src="assets/js/app.js"></script>

<script>
  // 1. Theme Configuration
  const currentTheme = localStorage.getItem('luxury_theme') || 'light';
  applyThemeClass(currentTheme);

  function applyThemeClass(theme) {
    document.documentElement.className = ''; // Reset html class list
    document.body.className = 'pt-20'; // Reset body base spacing class
    
    if (theme === 'dark') {
      document.body.classList.add('dark');
      document.documentElement.classList.add('dark');
    } else if (theme === 'blue') {
      document.body.classList.add('blue');
      document.documentElement.classList.add('blue');
    }
    
    // Sync dropdown select element if it exists in DOM
    const themeSelects = document.querySelectorAll('#mobile-menu select');
    themeSelects.forEach(select => {
      select.value = theme;
    });
  }

  function changeTheme(themeName) {
    localStorage.setItem('luxury_theme', themeName);
    applyThemeClass(themeName);
    showToast(`Switched to ${themeName.charAt(0).toUpperCase() + themeName.slice(1)} Theme`);
  }

  // Helper JS function to format dynamic numbers to PKR
  function formatPriceJS(amount) {
    return "Rs " + parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
  }

  // 2. Mobile Nav Drawer Toggle
  function toggleMobileMenu() {
    const menu = document.getElementById("mobile-menu");
    const icon = document.getElementById("hamburger-icon");
    if (menu.classList.contains("translate-x-full")) {
      menu.classList.remove("translate-x-full");
      menu.classList.add("translate-x-0");
      icon.setAttribute("data-lucide", "x");
    } else {
      menu.classList.add("translate-x-full");
      menu.classList.remove("translate-x-0");
      icon.setAttribute("data-lucide", "menu");
    }
    if (window.lucide) window.lucide.createIcons();
  }

  // 3. Search Overlays
  function openSearchOverlay() {
    const overlay = document.getElementById("search-overlay");
    overlay.classList.remove("opacity-0", "pointer-events-none");
    document.getElementById("search-input").focus();
  }

  function closeSearchOverlay() {
    const overlay = document.getElementById("search-overlay");
    overlay.classList.add("opacity-0", "pointer-events-none");
    document.getElementById("search-suggestions").innerHTML = "";
    document.getElementById("search-input").value = "";
  }

  // 4. AJAX Header Search Suggestions
  function handleSearchSuggestions(e) {
    const query = e.target.value.trim();
    const suggestionsContainer = document.getElementById("search-suggestions");
    
    if (query.length < 2) {
      suggestionsContainer.innerHTML = "";
      return;
    }

    fetch(`api/search.php?q=${encodeURIComponent(query)}`)
      .then(res => res.json())
      .then(matched => {
        if (matched.length === 0) {
          suggestionsContainer.innerHTML = `<div class="col-span-2 text-center text-gray-500 text-sm">No luxury item matches your search.</div>`;
          return;
        }

        // Track search event
        trackGaEvent('search', { search_term: query });

        suggestionsContainer.innerHTML = matched.map(p => `
          <a href="product.php?id=${p.id}" class="flex items-center space-x-4 p-2 hover:bg-gray-900 rounded transition-all">
            <img src="${p.image}" alt="${p.title}" class="w-12 h-12 object-cover rounded">
            <div>
              <h4 class="text-white text-xs font-semibold">${p.title}</h4>
              <p class="text-amber-500 text-[10px]">${formatPriceJS(p.price)}</p>
            </div>
          </a>
        `).join('');
      });
  }

  // 5. AJAX Newsletter Sign Up
  function handleFooterSubscribe(e) {
    e.preventDefault();
    const emailInput = document.getElementById("footer-newsletter-email");
    const email = emailInput.value.trim();
    const successMsg = document.getElementById("footer-newsletter-success");

    fetch('api/subscribe.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `email=${encodeURIComponent(email)}`
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        emailInput.value = "";
        successMsg.classList.remove("hidden");
        showToast(data.message);
        // Track Sign Up newsletter
        trackGaEvent('sign_up', { method: 'Newsletter' });
        setTimeout(() => successMsg.classList.add("hidden"), 5000);
      } else {
        showToast(data.message, "error");
      }
    });
  }

  // 6. Global Quick View Loader via AJAX
  function openQuickView(productId) {
    const modal = document.getElementById("quickview-modal");
    const content = document.getElementById("quickview-content");
    
    content.innerHTML = `<div class="col-span-2 text-center py-10"><i data-lucide="loader" class="w-8 h-8 animate-spin text-amber-500 mx-auto"></i></div>`;
    modal.classList.remove("opacity-0", "pointer-events-none");
    if (window.lucide) window.lucide.createIcons();

    fetch(`api/cart.php?action=quickview&product_id=${productId}`)
      .then(res => res.json())
      .then(p => {
        if (p.error) {
          content.innerHTML = `<div class="col-span-2 text-center text-red-500 text-xs">${p.error}</div>`;
          return;
        }

        // Track item view event
        trackGaEvent('view_item', {
          items: [{
            item_id: p.id,
            item_name: p.title,
            price: p.flash_sale ? p.discount_price : p.price,
            item_category: p.category
          }]
        });

        const priceHtml = p.flash_sale 
          ? `<span class="text-2xl font-bold text-amber-500">${formatPriceJS(p.discount_price)}</span> <span class="text-sm line-through text-gray-500 ml-2">${formatPriceJS(p.price)}</span>`
          : `<span class="text-2xl font-bold text-gray-900 dark:text-white">${formatPriceJS(p.price)}</span>`;

        const isOutOfStock = p.stock <= 0;

        content.innerHTML = `
          <!-- Images Gallery -->
          <div>
            <img id="qv-main-img" src="${p.images[0]}" alt="${p.title}" class="w-full h-80 object-cover rounded-lg border border-opacity-10 mb-4 animate-fade-in-up">
            <div class="grid grid-cols-4 gap-2">
              ${p.images.map(img => `
                <img src="${img}" alt="thumbnail" onclick="document.getElementById('qv-main-img').src='${img}'" class="w-full h-16 object-cover rounded cursor-pointer border hover:border-amber-500 transition-all">
              `).join('')}
            </div>
          </div>
          <!-- Info Details -->
          <div class="flex flex-col justify-between">
            <div>
              <span class="text-xs uppercase tracking-widest text-amber-500 font-bold">${p.category}</span>
              <h3 class="text-2xl font-serif font-bold uppercase mt-1 mb-2 text-gray-900 dark:text-white">${p.title}</h3>
              <div class="flex items-center space-x-2 mb-4">
                <span class="flex items-center text-amber-500 text-sm">
                  <i data-lucide="star" class="w-4 h-4 fill-current"></i>
                  <span class="ml-1 font-bold">${parseFloat(p.rating).toFixed(1)}</span>
                </span>
                <span class="text-gray-400 text-xs">Verified Luxury Item</span>
              </div>
              <div class="mb-4">
                ${priceHtml}
              </div>
              <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed mb-6">${p.description.slice(0, 180)}...</p>
            </div>

            <div>
              ${isOutOfStock ? `
                <button class="w-full py-3 bg-red-500 text-white rounded uppercase tracking-wider text-xs font-bold opacity-60 cursor-not-allowed mb-2">Out of Stock</button>
              ` : `
                <div class="grid grid-cols-2 gap-4 mb-3">
                  <button onclick="handleQuickViewAddToCart(${p.id})" class="py-3 border border-amber-500 hover:bg-amber-500 hover:text-white transition-all text-amber-500 rounded uppercase tracking-wider text-xs font-bold shine-hover">Add to Cart</button>
                  <button onclick="handleQuickViewBuyNow(${p.id})" class="py-3 bg-amber-500 hover:bg-amber-600 transition-all text-white rounded uppercase tracking-wider text-xs font-bold shine-hover">Buy Now</button>
                </div>
              `}
              <a href="product.php?id=${p.id}" class="block text-center text-xs text-amber-500 uppercase tracking-wider font-bold hover:underline">View Full Details</a>
            </div>
          </div>
        `;
        if (window.lucide) window.lucide.createIcons();
      });
  }

  function closeQuickView() {
    const modal = document.getElementById("quickview-modal");
    modal.classList.add("opacity-0", "pointer-events-none");
  }

  function handleQuickViewAddToCart(productId) {
    updateCartAjax(productId, 1, 'Default', 'OS', () => {
      closeQuickView();
    });
  }

  // Quick View purchase tracker
  function handleQuickViewBuyNow(productId) {
    updateCartAjax(productId, 1, 'Default', 'OS', () => {
      window.location.href = "cart.php";
    });
  }

  // 7. Global Toast Notification
  function showToast(message, type = "success") {
    const container = document.getElementById("toast-container");
    if (!container) return;

    const toast = document.createElement("div");
    const bgColor = type === "success" ? "bg-stone-900 border-amber-500 text-white" : "bg-red-900 border-red-500 text-white";
    
    toast.className = `flex items-center space-x-3 px-6 py-4 rounded-lg border shadow-xl transition-all duration-500 opacity-0 transform translate-y-8 glass-morphism ${bgColor}`;
    toast.innerHTML = `
      <i data-lucide="${type === 'success' ? 'check-circle-2' : 'alert-circle'}" class="w-5 h-5 text-amber-500"></i>
      <span class="text-xs uppercase tracking-wider font-bold">${message}</span>
    `;

    container.appendChild(toast);
    if (window.lucide) window.lucide.createIcons();

    setTimeout(() => {
      toast.classList.remove("opacity-0", "translate-y-8");
    }, 10);

    setTimeout(() => {
      toast.classList.add("opacity-0", "translate-y-8");
      setTimeout(() => toast.remove(), 500);
    }, 3500);
  }

  // Trigger Lucide initialization on load
  if (window.lucide) {
    window.lucide.createIcons();
  }
</script>
</body>
</html>
