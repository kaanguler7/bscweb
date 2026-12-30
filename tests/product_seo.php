<?php

declare(strict_types=1);

use App\Controllers\ProductController;
use App\Controllers\SeoController;
use App\Support\ProductCode;
use App\Support\ProductSeo;

require __DIR__ . '/../vendor/autoload.php';

$product = [
    'id' => 999,
    'name' => 'Vestel 42PF7014 Power Board',
    'part_code' => "17PW26\u{2011}4",
    'brand' => 'Vestel',
    'model' => '42PF7014',
    'category_name' => 'Power Board',
    'price' => 800,
    'stock' => 1,
    'image_path' => 'storage/uploads/example.webp',
    'technical' => [
        'supplier_code' => '20453122',
        'part_number' => '17PW26-4',
    ],
];

seoAssertSame('17PW26-4', ProductCode::requireValid(" 17PW26\u{2013}4 "), 'Unicode dash normalization');
seoAssertThrows(static fn() => ProductCode::requireValid(''), 'Empty part code rejected');
seoAssertThrows(static fn() => ProductCode::requireValid('17PW26-4, 20453122'), 'Multiple primary codes rejected');

$displayName = ProductSeo::displayName($product);
$pageTitle = ProductSeo::pageTitle($product);
$description = ProductSeo::metaDescription($product);
$codes = ProductSeo::codes($product);

seoAssertSame('17PW26-4 Vestel 42PF7014 Besleme Kartı', $displayName, 'Turkish display name starts with primary code');
seoAssertTrue(str_starts_with($pageTitle, '17PW26-4 '), 'Page title starts with primary code');
seoAssertTrue(mb_strlen($pageTitle, 'UTF-8') <= 70, 'Page title length');
seoAssertTrue(str_starts_with($description, '17PW26-4 '), 'Meta description starts with primary code');
seoAssertTrue(mb_strlen($description, 'UTF-8') <= 160, 'Meta description length');
$describedProduct = $product;
$describedProduct['description'] = "Orijinal Vestel güç kartı.\nTest edilmiş ürün.";
seoAssertSame('Orijinal Vestel güç kartı. Test edilmiş ürün.', ProductSeo::metaDescription($describedProduct), 'Verified product description is used for meta description');
seoAssertSame('17PW26-4', $codes[0] ?? null, 'Primary code is first SEO code');
seoAssertSame('Tuş Takımı', ProductSeo::categoryLabel('TUŞ TAKIMLARI'), 'Turkish uppercase category');
seoAssertSame('Wi-Fi Kartı', ProductSeo::categoryLabel('TV WİFİ KARTLARI'), 'Turkish dotted I');
seoAssertSame('WCU507R-1', ProductSeo::sku(['id' => 49]), 'Keep published merchant identifier');
seoAssertSame('BSC-24', ProductSeo::sku(['id' => 24, 'part_code' => '17IPS12']), 'Duplicate SKU A');
seoAssertSame('BSC-34', ProductSeo::sku(['id' => 34, 'part_code' => '17IPS12']), 'Duplicate SKU B');
seoAssertSame('BSC-52', ProductSeo::sku(['id' => 52, 'part_code' => 'SSL4000D5A REV10']), 'No spaces in SKU');
seoAssertSame('BSC-999', ProductSeo::sku(['id' => 999, 'part_code' => 'WCU507R-1']), 'New listing cannot reuse existing SKU');
$samsung = [
    'name' => 'BN9409121M, BN94-09121M, Samsung UE55J6370, Main Board',
    'category_name' => 'Main Board', 'brand' => 'Samsung', 'model' => 'UE55J6370', 'part_code' => 'BN9409121M',
];
seoAssertSame('BN94-09121M Samsung UE55J6370 Anakart', ProductSeo::displayName($samsung), 'Preserve known punctuation, remove duplicate');
$samsung['name'] = 'BN94-09121A, Samsung UE55J6370';
seoAssertTrue(str_starts_with(ProductSeo::displayName($samsung), 'BN9409121M '), 'Do not guess another revision');
$oldListing = [
    'name' => '17IPS12, 17IPS12, 23321119', 'part_code' => '17IPS12',
    'brand' => 'Vestel', 'model' => '50FD7300', 'category_name' => 'POWER BOARD',
    'description' => '17IPS12 kodlu kart ilanı. İlan adındaki diğer bilgiler: 17IPS12, 23321119. Kodu fotoğrafla karşılaştırın.',
];
$newDescription = ProductSeo::productDescription($oldListing);
seoAssertTrue(str_contains($newDescription, '23321119'), 'Retain secondary reference');
seoAssertTrue(str_contains(ProductSeo::metaDescription($oldListing), '23321119'), 'Keep the reference in the summary');
$photo = $product;
$lead = '17PW26-4 Vestel 42PF7014 besleme kartının etiketinde 20453122 yazıyor.';
$photo['description'] = $lead . "\n" . trim(str_repeat('Uzun ürün açıklaması. ', 12));
seoAssertSame($lead, ProductSeo::metaDescription($photo), 'Use the complete identifying paragraph');
seoAssertSame($photo['description'], ProductSeo::productDescription($photo), 'Keep all visible details');
$photo['description'] = str_repeat('Uzun tek paragraf. ', 15);
seoAssertTrue(str_contains(ProductSeo::metaDescription($photo), '20453122'), 'Keep secondary code for long text');
seoAssertSame(1, substr_count($newDescription, '17IPS12'), 'Avoid duplicate primary reference');
seoAssertSame($describedProduct['description'], ProductSeo::productDescription($describedProduct), 'Preserve custom text');

$controller = new ProductController(['app_url' => 'https://www.bscelektronik.com']);
$method = (new ReflectionClass($controller))->getMethod('buildProductJsonLd');
$json = (string) $method->invoke(
    $controller,
    $product,
    $codes,
    'https://www.bscelektronik.com/index.php?route=product&id=999',
    'https://www.bscelektronik.com/storage/uploads/example.webp',
    $description,
    $displayName
);
$schema = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

seoAssertSame(14, $schema['offers']['hasMerchantReturnPolicy']['merchantReturnDays'], 'Merchant return period');
seoAssertSame('TR', $schema['offers']['hasMerchantReturnPolicy']['applicableCountry'], 'Domestic returns');
seoAssertTrue(!isset($schema['offers']['shippingDetails']), 'No unknown delivery rate');
seoAssertSame('Product', $schema['@type'] ?? null, 'Product schema type');
seoAssertSame('BSC-999', $schema['sku'] ?? null, 'Product schema merchant SKU');
seoAssertSame('17PW26-4', $schema['mpn'] ?? null, 'Product schema manufacturer code');
seoAssertSame($displayName, $schema['name'] ?? null, 'Product schema name');
seoAssertSame('960.00', $schema['offers']['price'] ?? null, 'KDV dahil Product offer price');

$zeroPriceProduct = $product;
$zeroPriceProduct['price'] = 0;
$zeroPriceJson = (string) $method->invoke(
    $controller,
    $zeroPriceProduct,
    $codes,
    'https://www.bscelektronik.com/index.php?route=product&id=999',
    'https://www.bscelektronik.com/storage/uploads/example.webp',
    $description,
    $displayName
);
$zeroPriceSchema = json_decode($zeroPriceJson, true, 512, JSON_THROW_ON_ERROR);
seoAssertTrue(!isset($zeroPriceSchema['offers']), 'Zero price does not publish a false offer');

$baseUrl = 'https://www.bscelektronik.com';
$seoController = new SeoController(['app_url' => $baseUrl]);
$sitemap = (new ReflectionMethod(SeoController::class, 'sitemapUrls'))->invoke($seoController, $baseUrl, [
    ['id' => 30, 'category_id' => 2, 'updated_at' => '2024-04-12T11:35:20+03:00'],
    ['id' => 31, 'category_id' => 2, 'updated_at' => '2039-01-01T00:00:00Z', 'created_at' => '2023-08-21T00:00:00Z'],
    ['id' => 32, 'category_id' => 3, 'updated_at' => '2024-05-18T12:25:44Z'],
    ['id' => 33, 'category_id' => 5, 'created_at' => '0000-00-00 00:00:00'],
], [
    ['id' => 1, 'parent_id' => null], ['id' => 2, 'parent_id' => 1], ['id' => 3, 'parent_id' => 1],
    ['id' => 4, 'parent_id' => null], ['id' => 5, 'parent_id' => null],
]);
$dates = array_column($sitemap, 'lastmod', 'loc');
seoAssertSame('2024-05-18T12:25:44+00:00', $dates[$baseUrl . '/index.php?route=products&category=1'], 'Parent inherits latest child');
seoAssertSame('2024-04-12T08:35:20+00:00', $dates[$baseUrl . '/index.php?route=products&category=2'], 'Category has own latest update');
seoAssertSame('2023-08-21T00:00:00+00:00', $dates[$baseUrl . '/index.php?route=product&id=31'], 'Skip future dates');
seoAssertTrue(!array_key_exists($baseUrl . '/index.php?route=products&category=4', $dates), 'Skip empty categories');
seoAssertSame(null, $dates[$baseUrl . '/index.php?route=products&category=5'], 'Keep category, omit invalid date');

echo "PRODUCT_SEO_TEST_OK\n";

function seoAssertSame(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, $label . " failed\n");
        exit(1);
    }
}

function seoAssertTrue(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, $label . " failed\n");
        exit(1);
    }
}

function seoAssertThrows(callable $callback, string $label): void
{
    try {
        $callback();
    } catch (Throwable) {
        return;
    }

    fwrite(STDERR, $label . " failed\n");
    exit(1);
}
