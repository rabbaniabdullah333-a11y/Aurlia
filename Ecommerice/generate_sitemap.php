<?php
/**
 * Dynamic XML Sitemap Generator — Aurelia Luxury Store
 * Run via browser: http://localhost/Ecommerice/generate_sitemap.php
 * or via cron/scheduler for automatic regeneration.
 *
 * Output: Overwrites /sitemap.xml with fresh entries for all
 *   - Static pages (Home, Shop, About, Contact)
 *   - All published products
 *   - All categories
 */

require_once __DIR__ . '/includes/db.php';

/* -------------------------------------------------------
 * Configuration
 * ------------------------------------------------------- */
// Base URL — update this to your live domain when deploying
$baseUrl = 'http://localhost/Ecommerice';

// Sitemap output path
$sitemapPath = __DIR__ . '/sitemap.xml';

/* -------------------------------------------------------
 * Static Pages
 * ------------------------------------------------------- */
$staticPages = [
    ['loc' => '',                  'priority' => '1.0',  'changefreq' => 'daily'],
    ['loc' => 'shop.php',          'priority' => '0.9',  'changefreq' => 'daily'],
    ['loc' => 'about.php',         'priority' => '0.6',  'changefreq' => 'monthly'],
    ['loc' => 'contact.php',       'priority' => '0.6',  'changefreq' => 'monthly'],
];

/* -------------------------------------------------------
 * Fetch Dynamic Products
 * ------------------------------------------------------- */
$productUrls = [];
try {
    $stmt = $pdo->query("
        SELECT id, created_at
        FROM products
        ORDER BY created_at DESC
    ");
    $products = $stmt->fetchAll();
    foreach ($products as $prod) {
        $lastmod = date('Y-m-d', strtotime($prod['created_at'] ?? 'now'));
        $productUrls[] = [
            'loc'        => 'product.php?id=' . $prod['id'],
            'lastmod'    => $lastmod,
            'priority'   => '0.8',
            'changefreq' => 'weekly',
        ];
    }
} catch (\PDOException $e) {
    // Products table missing or empty — skip gracefully
}

/* -------------------------------------------------------
 * Fetch Dynamic Category Pages
 * ------------------------------------------------------- */
$categoryUrls = [];
try {
    $stmtCat = $pdo->query("SELECT name, created_at FROM categories ORDER BY name ASC");
    $categories = $stmtCat->fetchAll();
    foreach ($categories as $cat) {
        $lastmod = date('Y-m-d', strtotime($cat['created_at'] ?? 'now'));
        $categoryUrls[] = [
            'loc'        => 'shop.php?category=' . urlencode($cat['name']),
            'lastmod'    => $lastmod,
            'priority'   => '0.7',
            'changefreq' => 'weekly',
        ];
    }
} catch (\PDOException $e) {
    // Categories table missing — skip gracefully
}

/* -------------------------------------------------------
 * Build XML
 * ------------------------------------------------------- */
$today = date('Y-m-d');

$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
$xml .= '        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"' . "\n";
$xml .= '        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9' . "\n";
$xml .= '          http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">' . "\n";

// Helper closure to write a <url> block
$writeUrl = function(array $entry) use (&$xml, $baseUrl, $today) {
    $loc        = rtrim($baseUrl, '/') . '/' . ltrim($entry['loc'], '/');
    $lastmod    = $entry['lastmod']    ?? $today;
    $changefreq = $entry['changefreq'] ?? 'monthly';
    $priority   = $entry['priority']   ?? '0.5';

    $xml .= "  <url>\n";
    $xml .= "    <loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>\n";
    $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
    $xml .= "    <changefreq>{$changefreq}</changefreq>\n";
    $xml .= "    <priority>{$priority}</priority>\n";
    $xml .= "  </url>\n";
};

// Write static pages
foreach ($staticPages as $page) {
    $page['lastmod'] = $today;
    $writeUrl($page);
}

// Write category pages
foreach ($categoryUrls as $catUrl) {
    $writeUrl($catUrl);
}

// Write product pages
foreach ($productUrls as $prodUrl) {
    $writeUrl($prodUrl);
}

$xml .= '</urlset>';

/* -------------------------------------------------------
 * Save to sitemap.xml
 * ------------------------------------------------------- */
$written = file_put_contents($sitemapPath, $xml);

$totalUrls = count($staticPages) + count($categoryUrls) + count($productUrls);

// Output result
if ($written !== false) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "✓ sitemap.xml generated successfully!\n";
    echo "  — Static pages : " . count($staticPages)    . "\n";
    echo "  — Categories   : " . count($categoryUrls)   . "\n";
    echo "  — Products     : " . count($productUrls)    . "\n";
    echo "  — Total URLs   : {$totalUrls}\n";
    echo "  — File path    : {$sitemapPath}\n";
    echo "  — Generated at : " . date('Y-m-d H:i:s') . "\n";
} else {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "✗ ERROR: Could not write sitemap.xml. Check file permissions on: {$sitemapPath}\n";
}
