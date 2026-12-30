<?php

declare(strict_types=1);

use App\Controllers\ProductController;
use App\Core\Database;
use App\Models\Product;
use App\Models\RelatedProducts;

require __DIR__ . '/../vendor/autoload.php';

// Run the actual listing/detail controllers and templates against isolated data.
$_SESSION = [];
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
if (version_compare($pdo->query('SELECT sqlite_version()')->fetchColumn(), '3.44', '<')) {
    $pdo->sqliteCreateFunction('concat_ws', static fn($separator, ...$items) => implode($separator, $items));
}
(new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);
$pdo->exec("
    CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, parent_id INTEGER);
    CREATE TABLE brands (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE product_models (id INTEGER PRIMARY KEY, name TEXT, brand_id INTEGER);
    CREATE TABLE part_codes (id INTEGER PRIMARY KEY, code TEXT);
    CREATE TABLE products (
        id INTEGER PRIMARY KEY, name TEXT, category_id INTEGER, brand_id INTEGER, model_id INTEGER,
        part_code_id INTEGER, price NUMERIC, stock INTEGER, description TEXT, image_path TEXT, created_at TEXT, updated_at TEXT
    );
    CREATE TABLE product_technical_specs (product_id INTEGER, spec_id INTEGER, value TEXT);
    CREATE TABLE technical_spec_definitions (id INTEGER PRIMARY KEY, code TEXT, label TEXT);

    INSERT INTO categories VALUES (1,'TV Kartları',NULL),(2,'Power Board',1),(3,'Main Board',1),(4,'Boş',NULL);
    INSERT INTO brands VALUES (1,'Vestel'),(2,'SEG');
    INSERT INTO product_models VALUES (1,'50FD7300',1),(2,'48SCF7620',2);
    INSERT INTO part_codes VALUES (1,'17IPS12'),(2,'17MB110S');
    INSERT INTO products(id, name, category_id, brand_id, model_id, part_code_id, price, stock)
        VALUES (24,'Power Board',2,2,2,1,900,0), (34,'Power Board',2,1,1,1,800,1), (35,'Main Board',3,1,1,2,500,1);
");
for ($id = 100; $id <= 121; $id++) {
    $pdo->exec("INSERT INTO products(id, name, category_id, brand_id, price, stock) VALUES ($id,'Test $id',2,1,500,1)");
}

function renderCatalog(array $params, int $expectedStatus = 200): string
{
    $controller = new ProductController(['name' => 'BSC Elektronik', 'app_url' => 'https://www.bscelektronik.com']);
    $_GET = $params + ['route' => 'products'];
    http_response_code(200);
    ob_start();
    try {
        if ($_GET['route'] === 'product') {
            $controller->show();
        } else {
            $controller->index();
        }
        $html = html_entity_decode((string) ob_get_contents(), ENT_QUOTES, 'UTF-8');
    } finally {
        ob_end_clean();
    }
    checkSeoRoute(http_response_code() === $expectedStatus, 'Unexpected HTTP status for ' . http_build_query($params));
    if (preg_match('/(?:Warning|Fatal error|Notice|Deprecated):[^\n]*/i', $html, $warning)) {
        throw new RuntimeException($warning[0]);
    }
    return $html;
}

function checkSeoRoute(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

function productLinkCount(string $html): int
{
    preg_match_all('~href="index\.php\?route=product&id=([0-9]+)"~', $html, $matches);
    return count(array_unique($matches[1]));
}

$base = 'https://www.bscelektronik.com/index.php?route=';
$listing = renderCatalog([]);
checkSeoRoute(productLinkCount($listing) === 15, '15 links on first page');
checkSeoRoute(!str_contains($listing, 'page=0') && !str_contains($listing, 'Boş'), 'Skip invalid page and empty category links');
checkSeoRoute(str_contains($listing, 'name="robots" content="index,follow"'), 'Index the unfiltered catalog');
checkSeoRoute(str_contains($listing, 'rel="canonical" href="' . $base . 'products"'), 'Canonical for catalog');
$page2 = renderCatalog(['page' => '2']);
checkSeoRoute(productLinkCount($page2) === 10, '10 links on last page');
checkSeoRoute(!str_contains($page2, 'page=3') && !str_contains($page2, 'page=1'), 'Skip out-of-range and duplicate first-page links');
checkSeoRoute(str_contains($page2, 'rel="canonical" href="' . $base . 'products&page=2"'), 'Canonical for page 2');
$category = renderCatalog(['category' => '2']);
checkSeoRoute(productLinkCount($category) === 24, 'All 24 category listings are linked');
checkSeoRoute(str_contains($category, 'TV Besleme Kartları'), 'Category heading');
$subpage = renderCatalog(['category' => '1', 'page' => '2']);
checkSeoRoute(str_contains($subpage, 'rel="canonical" href="' . $base . 'products&category=1&page=2"'), 'Category page 2 canonical');
checkSeoRoute(productLinkCount($subpage) === 1, 'Parent catalog includes children');
foreach ([['category' => '4'], ['in_stock' => '1'], ['brands' => ['Vestel']], ['q' => '17ips12']] as $params) {
    checkSeoRoute(str_contains(renderCatalog($params), 'name="robots" content="noindex,follow"'), 'Empty/filtered catalog');
}
$search = renderCatalog(['q' => ' 17ips12 ', 'in_stock' => '1']);
checkSeoRoute(productLinkCount($search) === 1 && str_contains($search, 'route=product&id=34'), 'Search exact code, in stock');
checkSeoRoute(!str_contains($search, 'value="SEG"'), 'Out-of-stock brand hidden when filtering by stock');
foreach ([['page' => '0'], ['page' => '3'], ['page' => 'junk'], ['category' => '999'], ['category' => ['1']],
    ['category' => '2', 'page' => '2'], ['route' => 'product', 'id' => '34a'], ['route' => 'product', 'id' => 987]] as $params) {
    renderCatalog($params, 404);
}

$related = RelatedProducts::forProduct(Product::find(34));
checkSeoRoute(array_column($related, 'id') === [24, 35], 'Same part code before same model, no self-reference');
checkSeoRoute(RelatedProducts::forProduct(Product::find(100)) === [], 'Missing identifiers never match each other');
$detail = renderCatalog(['route' => 'product', 'id' => '34']);
foreach (['https://schema.org/BreadcrumbList', $base . 'products&category=1', $base . 'products&category=2',
    'href="index.php?route=product&id=24"', 'href="index.php?route=product&id=35"', '"sku":"BSC-34"', '"mpn":"17IPS12"',
    '"price":"960.00"', '17IPS12 Vestel 50FD7300 Besleme Kartı'] as $part) {
    checkSeoRoute(str_contains($detail, $part), 'Missing detail ' . $part);
}
checkSeoRoute(productLinkCount($detail) === 2, 'Only relevant product links');
checkSeoRoute(substr_count($detail, '<h1') === 1, 'Single heading');
checkSeoRoute(str_contains($detail, 'rel="canonical" href="' . $base . 'product&id=34"'), 'Canonical product URL');
checkSeoRoute(!str_contains($listing, 'page=0') && !str_contains($page2, 'page=3'), 'No invalid pagination links');
checkSeoRoute(!str_contains($page2, 'page=1"'), 'Page one uses the unpaginated URL');
checkSeoRoute(substr_count($listing, 'name="q"') === 1, 'One visible catalog search');
checkSeoRoute(str_contains($listing, '<details class="shop-filters">'), 'Collapsible filter');
checkSeoRoute(!str_contains($listing, 'Boş'), 'Empty category omitted from filter');
$_GET = ['route' => 'home'];
ob_start();
(new \App\Controllers\HomeController(['app_url' => 'https://www.bscelektronik.com']))->index();
$home = html_entity_decode((string) ob_get_clean(), ENT_QUOTES, 'UTF-8');
checkSeoRoute(productLinkCount($home) === 25, 'Home directory links to every fixture');
checkSeoRoute(!str_contains($home, 'category=4') && str_contains($home, 'category=1'), 'Only populated branches');
checkSeoRoute(str_contains($home, '14 gündür') && str_contains($home, '17.00'), 'Shipping terms');

// Publish a new model sharing a printed part code in the isolated catalogue.
$pdo->exec("INSERT INTO technical_spec_definitions VALUES (1,'alternate_code','Diğer Kart Kodu')");
$admin = (new ReflectionClass(\App\Controllers\AdminController::class))->newInstanceWithoutConstructor();
$payload = new ReflectionMethod($admin, 'validatedPayload');
$_POST = [
    'name' => 'Örnek güç kartı', 'brand' => 'Vestel', 'model' => '40TEST101',
    'part_code' => '17IPS12, 77AB–1234, 17ips12', 'technical' => ['alternate_code' => 'A1-TEST'],
    'category_id' => 2, 'price' => '105,50', 'stock' => 1,
];
$entry = $payload->invoke($admin);
checkSeoRoute($entry['part_code'] === '17IPS12' && $entry['technical']['alternate_code'] === 'A1-TEST, 77AB-1234', 'Preserve aliases and revisions');
checkSeoRoute(count(Product::checkListing($entry)) === 2, 'Missing description and shared code are advisory');
$photo = glob(__DIR__ . '/../storage/uploads/products/*.webp')[0];
$entry['image_path'] = 'storage/uploads/products/' . basename($photo);
$newId = Product::create($entry);
$record = Product::find($newId);
checkSeoRoute(count(Product::checkListing($entry, $record)) === 1, 'Can edit an existing shared code');
$duplicate = array_replace($entry, ['part_code' => '17-ips12', 'model' => '40test101']);
try {
    Product::checkListing($duplicate);
    throw new LogicException('Should reject duplicate listing');
} catch (RuntimeException $e) {
    checkSeoRoute(str_contains($e->getMessage(), (string) $newId), 'Identify duplicate record');
}
$destination = $base . 'product&id=' . $newId;
$page = renderCatalog(['route' => 'product', 'id' => $newId]);
foreach (['17IPS12 Vestel 40TEST101 Besleme Kartı', '77AB-1234', 'A1-TEST', '"sku":"BSC-' . $newId . '"',
    '"mpn":"17IPS12"', '"price":"126.60"', 'rel="canonical" href="' . $destination . '"', 'content="index,follow"'] as $expected) {
    checkSeoRoute(str_contains($page, $expected), 'New product missing ' . $expected);
}
foreach ([[], ['category' => '2'], ['q' => '77ab1234']] as $query) {
    checkSeoRoute(str_contains(renderCatalog($query), 'href="index.php?route=product&id=' . $newId . '"'), 'New product link');
}
checkSeoRoute(in_array('index.php?route=product&id=' . $newId, array_column(Product::suggestions('77AB1234'), 'url'), true), 'Alias suggestion');
$_GET = ['route' => 'home'];
ob_start();
(new \App\Controllers\HomeController(['app_url' => 'https://www.bscelektronik.com']))->index();
$newHome = html_entity_decode((string) ob_get_clean(), ENT_QUOTES, 'UTF-8');
checkSeoRoute(str_contains($newHome, 'href="index.php?route=product&id=' . $newId . '"'), 'New homepage link');
$sitemap = new \App\Controllers\SeoController(['app_url' => 'https://www.bscelektronik.com']);
ob_start();
(new ReflectionMethod($sitemap, 'writeSitemap'))->invoke($sitemap);
$xml = (string) ob_get_clean();
checkSeoRoute(str_contains($xml, '<loc>' . htmlspecialchars($destination, ENT_XML1) . '</loc>'), 'New URL in sitemap');
checkSeoRoute(str_contains($xml, '<image:loc>https://www.bscelektronik.com/' . $entry['image_path'] . '</image:loc>'), 'New original photo in sitemap');
$entry['description'] = 'Ayırt edici açıklama.';
Product::update($newId, $entry);
$other = array_replace($entry, ['part_code' => 'TEST-CODE']);
checkSeoRoute(str_contains(implode(' ', Product::checkListing($other)), (string) $newId), 'Identify repeated listing copy');
$_POST['part_code'] = 'BN41-01751A,';
checkSeoRoute($payload->invoke($admin)['part_code'] === 'BN41-01751A', 'Allow old trailing separator');
$_POST['part_code'] = 'CODE-1, CODE-2';
$_POST['technical'] = ['alternate_code' => str_repeat('X', 255)];
try {
    $payload->invoke($admin);
    throw new LogicException('Should reject loss of alternate codes');
} catch (RuntimeException $e) {
    checkSeoRoute(str_contains($e->getMessage(), '255'), 'Explain alias overflow');
}
echo "PRODUCT_SEO_ROUTES_TEST_OK\n";
