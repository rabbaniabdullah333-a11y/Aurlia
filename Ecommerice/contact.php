<?php
/* Contact Us Page */
$pageTitle = "Contact Our Atelier Concierge";
require_once 'includes/header.php';
?>

<!-- Hero Section -->
<header class="py-24 bg-stone-100 dark:bg-stone-900 border-b border-gray-400 border-opacity-10 text-center relative overflow-hidden">
  <div class="absolute inset-0 bg-cover bg-center opacity-10 pointer-events-none" style="background-image: url('https://images.unsplash.com/photo-1557438159-51eec7a6c9e8?auto=format&fit=crop&w=1200&q=80');"></div>
  <span class="text-amber-500 text-xs uppercase tracking-widest font-bold block mb-3 animate-fade-in-up">Bespoke Concierge</span>
  <h1 class="text-4xl md:text-6xl font-serif uppercase tracking-wider mb-4 animate-fade-in-up">Contact Us</h1>
  <p class="text-xs md:text-sm uppercase tracking-widest text-gray-500 dark:text-gray-400 font-light max-w-xl mx-auto leading-relaxed px-6 font-semibold">Have inquiries regarding sizing, custom orders, or shipping? Reach our concierges.</p>
</header>

<!-- Main Form & Info Grid -->
<main class="max-w-7xl mx-auto px-6 py-20">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 items-start">
    
    <!-- Left Column - Contact Details -->
    <section class="lg:col-span-5 space-y-10">
      
      <div>
        <span class="text-amber-500 text-[10px] uppercase tracking-widest font-bold mb-2 block">Direct Communication</span>
        <h2 class="text-3xl font-serif uppercase tracking-wider mb-6 text-gray-800 dark:text-gray-200">Get In Touch</h2>
        <p class="text-xs font-light text-gray-500 dark:text-gray-400 leading-relaxed">Our atelier concierge team is available to assist you with order placements, size selections, and personalized styling recommendations.</p>
      </div>

      <div class="space-y-6">
        <!-- Physical Address -->
        <div class="flex items-start space-x-4">
          <span class="p-3 bg-amber-500 bg-opacity-10 rounded-full text-amber-500 mt-1"><i data-lucide="map-pin" class="w-5 h-5"></i></span>
          <div>
            <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200">Main Headquarters</h4>
            <p class="text-xs font-light text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">12 Rue Royale, Paris, France</p>
          </div>
        </div>

        <!-- Phone & WhatsApp -->
        <div class="flex items-start space-x-4">
          <span class="p-3 bg-amber-500 bg-opacity-10 rounded-full text-amber-500 mt-1"><i data-lucide="phone" class="w-5 h-5"></i></span>
          <div>
            <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200">Phone Support</h4>
            <p class="text-xs font-light text-gray-500 dark:text-gray-400 mt-1">+92 347 712 8889</p>
          </div>
        </div>

        <!-- Email Address -->
        <div class="flex items-start space-x-4">
          <span class="p-3 bg-amber-500 bg-opacity-10 rounded-full text-amber-500 mt-1"><i data-lucide="mail" class="w-5 h-5"></i></span>
          <div>
            <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200">Concierge Email</h4>
            <p class="text-xs font-light text-gray-500 dark:text-gray-400 mt-1">concierge@aurelia.com</p>
          </div>
        </div>
      </div>

      <!-- Quick WhatsApp Action Card -->
      <div class="glass-morphism rounded-2xl p-6 border border-opacity-10 border-amber-500 border-opacity-20 bg-amber-500 bg-opacity-5 flex items-center justify-between">
        <div class="space-y-1">
          <h4 class="text-xs uppercase tracking-widest font-bold text-amber-500">Concierge WhatsApp Chat</h4>
          <p class="text-[10px] text-gray-500 dark:text-gray-400 font-light leading-relaxed">Direct connection to styling consultations.</p>
        </div>
        <a href="https://wa.me/923477128889" target="_blank" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 transition-colors text-white font-bold uppercase tracking-wider rounded text-[10px] flex items-center space-x-1.5 shadow-md">
          <i data-lucide="message-circle" class="w-4 h-4"></i>
          <span>Chat Now</span>
        </a>
      </div>

    </section>

    <!-- Right Column - AJAX Contact Form -->
    <section class="lg:col-span-7 glass-morphism rounded-2xl p-8 md:p-10 border border-opacity-10">
      <span class="text-amber-500 text-[10px] uppercase tracking-widest font-bold block mb-2">Message Terminal</span>
      <h3 class="text-2xl font-serif uppercase tracking-wider mb-8 text-gray-800 dark:text-gray-200">Send A Request</h3>

      <form id="atelier-contact-form" onsubmit="submitContactForm(event)" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Your Full Name</label>
            <input type="text" name="name" required placeholder="John Doe" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Email Address</label>
            <input type="email" name="email" required placeholder="john@example.com" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Phone (Optional)</label>
            <input type="tel" name="phone" placeholder="+92 347..." class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
          <div>
            <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Subject</label>
            <input type="text" name="subject" placeholder="e.g. Sizing Consult / Custom Order" class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300">
          </div>
        </div>

        <div>
          <label class="block text-[9px] uppercase tracking-wider font-bold text-gray-500 mb-2">Message details</label>
          <textarea name="message" required rows="5" placeholder="Write your message here..." class="w-full text-xs bg-stone-100 dark:bg-stone-900 border border-gray-400 border-opacity-10 rounded px-3 py-2.5 outline-none focus:border-amber-500 text-gray-700 dark:text-gray-300"></textarea>
        </div>

        <button type="submit" id="submit-btn" class="w-full py-4 bg-amber-500 hover:bg-amber-600 text-white rounded uppercase tracking-wider text-xs font-bold transition-all shine-hover shadow-lg flex items-center justify-center space-x-2">
          <i data-lucide="send" class="w-4 h-4"></i>
          <span>Submit Request</span>
        </button>
      </form>
    </section>

  </div>
</main>

<script>
  function submitContactForm(e) {
    e.preventDefault();
    const form = document.getElementById("atelier-contact-form");
    const btn = document.getElementById("submit-btn");
    const submitText = btn.querySelector("span");
    const submitIcon = btn.querySelector("i");
    
    // Set loading status
    btn.disabled = true;
    submitText.innerText = "Transmitting...";
    if (submitIcon) submitIcon.classList.add("animate-pulse");

    const formData = new FormData(form);

    fetch('api/contact.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      // Restore status
      btn.disabled = false;
      submitText.innerText = "Submit Request";
      if (submitIcon) submitIcon.classList.remove("animate-pulse");
      
      if (data.success) {
        showToast(data.message);
        form.reset();
      } else {
        showToast(data.message, "error");
      }
    })
    .catch(err => {
      btn.disabled = false;
      submitText.innerText = "Submit Request";
      if (submitIcon) submitIcon.classList.remove("animate-pulse");
      showToast("Network transmission failed. Check connection.", "error");
    });
  }
</script>

<?php require_once 'includes/footer.php'; ?>
