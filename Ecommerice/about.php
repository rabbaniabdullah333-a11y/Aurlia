<?php
/* About Us Page */
$pageTitle = "Our Atelier Story & Philosophy";
require_once 'includes/header.php';
?>

<!-- Hero Section -->
<header class="py-24 bg-stone-100 dark:bg-stone-900 border-b border-gray-400 border-opacity-10 text-center relative overflow-hidden">
  <div class="absolute inset-0 bg-cover bg-center opacity-10 pointer-events-none" style="background-image: url('https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=1200&q=80');"></div>
  <span class="text-amber-500 text-xs uppercase tracking-widest font-bold block mb-3 animate-fade-in-up">The House of Aurelia</span>
  <h1 class="text-4xl md:text-6xl font-serif uppercase tracking-wider mb-4 animate-fade-in-up">About Our Atelier</h1>
  <p class="text-xs md:text-sm uppercase tracking-widest text-gray-500 dark:text-gray-400 font-light max-w-xl mx-auto leading-relaxed px-6">Haute couture, Swiss engineering precision, and hand-poured scents crafted for the connoisseur.</p>
</header>

<!-- Main Story Area -->
<main class="max-w-7xl mx-auto px-6 py-20 space-y-24">
  
  <!-- Our Story Segment -->
  <section class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
    <div>
      <span class="text-amber-500 text-[10px] uppercase tracking-widest font-bold mb-2 block">Est. 2018</span>
      <h2 class="text-3xl font-serif uppercase tracking-wider mb-6 text-gray-800 dark:text-gray-200">Our Heritage & Origins</h2>
      <div class="space-y-4 text-xs font-light text-gray-600 dark:text-gray-400 leading-relaxed">
        <p>Aurelia Atelier was founded on a simple yet unyielding philosophy: that true luxury is not merely purchased, but experienced. Inspired by the legacy of Parisian haute couture and the uncompromising standards of Swiss automatic movement watchmakers, we set out to build a curation of premium apparel, accessories, and fragrances.</p>
        <p>Every piece in our collection is designed in-house, sourced from the finest global materials, and finished by master artisans. From Florence, Italy, where our mulberry silk evening gowns are tailored, to the Swiss Alps, where our watches are precisely calibrated, we maintain total creative control of our crafts.</p>
      </div>
    </div>
    <div class="h-96 rounded-2xl overflow-hidden shadow-2xl border border-gray-400 border-opacity-10">
      <img src="https://images.unsplash.com/photo-1507679799987-c73779587ccf?auto=format&fit=crop&w=800&q=80" alt="Atelier Craft" class="w-full h-full object-cover">
    </div>
  </section>

  <!-- Mission & Vision Cards -->
  <section class="grid grid-cols-1 md:grid-cols-2 gap-10">
    <!-- Mission -->
    <div class="glass-morphism rounded-2xl p-8 border border-opacity-10 flex flex-col justify-between">
      <div>
        <div class="w-12 h-12 rounded-full bg-amber-500 bg-opacity-10 flex items-center justify-center text-amber-500 mb-6">
          <i data-lucide="target" class="w-6 h-6"></i>
        </div>
        <h3 class="text-xl font-serif uppercase tracking-wider mb-4 text-gray-800 dark:text-gray-200">Our Mission</h3>
        <p class="text-xs font-light text-gray-600 dark:text-gray-400 leading-relaxed">To offer our clients unparalleled status and elegance through products that merge heritage craftsmanship with modern design aesthetic. We aim to inspire confidence, evoke emotion, and redefine the standards of e-commerce convenience without compromising premium luxury quality.</p>
      </div>
      <span class="text-[9px] uppercase tracking-widest text-amber-500 font-bold mt-8">Quality Without Compromise</span>
    </div>

    <!-- Vision -->
    <div class="glass-morphism rounded-2xl p-8 border border-opacity-10 flex flex-col justify-between">
      <div>
        <div class="w-12 h-12 rounded-full bg-amber-500 bg-opacity-10 flex items-center justify-center text-amber-500 mb-6">
          <i data-lucide="eye" class="w-6 h-6"></i>
        </div>
        <h3 class="text-xl font-serif uppercase tracking-wider mb-4 text-gray-800 dark:text-gray-200">Our Vision</h3>
        <p class="text-xs font-light text-gray-600 dark:text-gray-400 leading-relaxed">To become the world's leading boutique digital atelier for premium lifestyle and fashion items. We envision a future where luxury fashion, precision timepieces, and bespoke perfumes are seamlessly accessible globally, setting new milestones in ecological sourcing and ethical luxury production.</p>
      </div>
      <span class="text-[9px] uppercase tracking-widest text-amber-500 font-bold mt-8">Leading the Digital Runway</span>
    </div>
  </section>

  <!-- Value Pillars -->
  <section class="border-t border-gray-400 border-opacity-10 pt-20">
    <div class="text-center mb-16">
      <span class="text-amber-500 text-xs uppercase tracking-widest font-bold">Atelier Standards</span>
      <h2 class="text-3xl font-serif uppercase tracking-wider mt-2 mb-4">Our Three Pillars</h2>
      <div class="w-12 h-0.5 bg-amber-500 mx-auto"></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
      <!-- Pillar 1 -->
      <div class="space-y-4">
        <i data-lucide="gem" class="w-8 h-8 text-amber-500 mx-auto"></i>
        <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200">Heritage Craftsmanship</h4>
        <p class="text-xs font-light text-gray-500 dark:text-gray-400 max-w-xs mx-auto leading-relaxed">Handmade items produced in limited quantities to maintain exclusivity and avoid mass industrial defects.</p>
      </div>
      <!-- Pillar 2 -->
      <div class="space-y-4">
        <i data-lucide="shield-check" class="w-8 h-8 text-amber-500 mx-auto"></i>
        <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200">Bespoke Concierge</h4>
        <p class="text-xs font-light text-gray-500 dark:text-gray-400 max-w-xs mx-auto leading-relaxed">Direct WhatsApp styling consulting and global white-glove courier services ensuring perfect arrival.</p>
      </div>
      <!-- Pillar 3 -->
      <div class="space-y-4">
        <i data-lucide="leaf" class="w-8 h-8 text-amber-500 mx-auto"></i>
        <h4 class="text-xs uppercase tracking-wider font-bold text-gray-800 dark:text-gray-200">Ethical Sourcing</h4>
        <p class="text-xs font-light text-gray-500 dark:text-gray-400 max-w-xs mx-auto leading-relaxed">Materials are ethically gathered from source communities with support programs for local farmers and tailors.</p>
      </div>
    </div>
  </section>

</main>

<?php require_once 'includes/footer.php'; ?>
