<?php

declare(strict_types=1);

use App\Controllers\SeoController;
use App\Core\Database;
use App\Models\Product;

require __DIR__ . '/../vendor/autoload.php';

function checkSitemap(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

// Exercise both the SQLite and MySQL timestamp projections without a live connection.
$pdo = new class('sqlite::memory:') extends PDO {
    public bool $simulateMysql = false;

    public function getAttribute(int $attribute): mixed
    {
        return $this->simulateMysql && $attribute === PDO::ATTR_DRIVER_NAME ? 'mysql' : parent::getAttribute($attribute);
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if ($this->simulateMysql) {
            // Emulate the database session's UTC+03:00 wall clock in SQLite.
            $query = strtr($query, [
                'UNIX_TIMESTAMP(created_at)' => "strftime('%s', created_at, '-3 hours')",
                'UNIX_TIMESTAMP(updated_at)' => "strftime('%s', updated_at, '-3 hours')",
            ]);
        }
        return parent::prepare($query, $options);
    }
};
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
(new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);
$pdo->exec("
    CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, parent_id INTEGER);
    CREATE TABLE products (id INTEGER PRIMARY KEY, category_id INTEGER, image_path TEXT, created_at TEXT, updated_at TEXT);
    INSERT INTO categories VALUES (1,'TV Kartları',NULL),(2,'Power Board',1),(3,'Boş',NULL);
");
$base = 'https://www.bscelektronik.com';
$controller = new SeoController(['app_url' => $base . '/']);
$write = new ReflectionMethod(SeoController::class, 'writeSitemap');
$render = static function () use ($write, $controller): string {
    ob_start();
    try {
        $write->invoke($controller);
        return (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
};

// The catalog contains original WebPs and a set of smaller images with the same filenames.
$folder = 'storage/uploads/products/';
$photos = array_slice(glob(__DIR__ . '/../' . $folder . 'thumbs/*.webp') ?: [], 0, 57);
checkSitemap(count($photos) === 57, 'Expected 57 local catalog photo fixtures');
$insert = $pdo->prepare("INSERT INTO products VALUES (?, 2, ?, '2025-02-01 05:00:00', '2026-10-15 18:22:25')");
$expectedImages = [];
foreach ($photos as $index => $photo) {
    $id = $index + 1;
    $path = $folder . basename($photo);
    $insert->execute([$id, $path]);
    $expectedImages[$base . '/index.php?route=product&id=' . $id] = $base . '/' . $path;
}
date_default_timezone_set('America/Los_Angeles');
$xml = $render();
checkSitemap($xml === $render(), 'Unchanged sitemap must be stable');
checkSitemap(str_contains($xml, 'route=product&amp;id=1'), 'Product URLs are XML escaped');
$document = new DOMDocument();
checkSitemap($document->loadXML($xml, LIBXML_NONET), 'Parse XML');
$xpath = new DOMXPath($document);
$xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
$xpath->registerNamespace('i', 'http://www.google.com/schemas/sitemap-image/1.1');
$urls = $xpath->query('/s:urlset/s:url');
checkSitemap($urls->length === 63, '57 products, two populated categories and four main URLs');
checkSitemap($xpath->query('//i:image/i:loc')->length === 57, 'Exactly one image per product');
$expectedDate = gmdate('Y-m-d') >= '2026-12-30' ? '2026-12-30' : '2026-10-15T18:22:25+00:00';
foreach ($urls as $node) {
    $loc = $xpath->evaluate('string(s:loc)', $node);
    $date = $xpath->evaluate('string(s:lastmod)', $node);
    $image = $xpath->evaluate('string(i:image/i:loc)', $node);
    checkSitemap(!str_contains($loc, 'category=3'), 'Empty category omitted');
    $unaffected = in_array($loc, [$base . '/index.php?route=about', $base . '/index.php?route=contact'], true);
    checkSitemap($date === ($unaffected ? '' : $expectedDate), 'Catalog release scope ' . $loc);
    checkSitemap($image === ($expectedImages[$loc] ?? ''), 'Correct original image for ' . $loc);
    unset($expectedImages[$loc]);
}
checkSitemap(!$expectedImages, 'Every product URL is present');

$photoMethod = new ReflectionMethod(SeoController::class, 'productImage');
$file = basename($photos[0]);
foreach (['', $folder . 'thumbs/' . $file, 'assets/img/product/home-one/product-1.jpg', 'https://example.org/' . $file,
    $folder . '../' . $file, $folder . $file . '?cache=1', $folder . '000000000000000000000000.webp'] as $invalid) {
    checkSitemap($photoMethod->invoke($controller, $base, $invalid) === null, 'Reject unsafe or missing image ' . $invalid);
}
$modified = new ReflectionMethod(SeoController::class, 'entryModification');
foreach (['2026-02-31 12:00:00', '0000-00-00 00:00:00', 'tomorrow', '2999-01-01'] as $invalid) {
    $fallback = ['updated_at' => $invalid, 'created_at' => '2025-04-07 08:00:00'];
    checkSitemap($modified->invoke($controller, $fallback) === '2025-04-07T08:00:00+00:00', 'Use UTC SQLite fallback');
}

$pdo->simulateMysql = true;
$pdo->exec("UPDATE products SET updated_at = '2026-10-18 11:42:17' WHERE id = 57");
$entry = Product::sitemapEntries(1)[0];
checkSitemap($modified->invoke($controller, $entry) === '2026-10-18T08:42:17+00:00', 'Use database time zone, independent of PHP');
$entry['updated_epoch'] = time() + 3600;
checkSitemap($modified->invoke($controller, $entry) === '2025-02-01T02:00:00+00:00', 'Ignore future database updates');
$entry['updated_epoch'] = (string) strtotime('2026-10-20T09:00:01Z');
$urls = (new ReflectionMethod(SeoController::class, 'sitemapUrls'))->invoke($controller, $base, [$entry], [], '2026-10-19');
checkSitemap($urls[0]['lastmod'] === '2026-10-20T09:00:01+00:00', 'Newer updates override the catalog release');
echo "SITEMAP_DISCOVERY_TEST_OK\n";
