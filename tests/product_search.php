<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Product;

require __DIR__ . '/../vendor/autoload.php';

// Exercise real PDO bindings and SQL without loading the site's .env or touching customer data.
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
if (version_compare($pdo->query('SELECT sqlite_version()')->fetchColumn(), '3.44', '<')) {
    $pdo->sqliteCreateFunction('concat_ws', static fn($sep, ...$items) => implode($sep, $items));
}
(new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);
$pdo->exec("
    CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, category_id INTEGER, brand_id INTEGER,
        model_id INTEGER, part_code_id INTEGER, stock INTEGER, price NUMERIC);
    CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, parent_id INTEGER);
    CREATE TABLE brands (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE product_models (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE part_codes (id INTEGER PRIMARY KEY, code TEXT);
    CREATE TABLE product_technical_specs (product_id INTEGER, value TEXT);

    INSERT INTO categories VALUES (1,'Power Board',NULL),(2,'Main Board',NULL),
        (3,'TV Kablo',NULL),(4,'FLEX KABLO',3),(5,'TCON BORD',NULL);
    INSERT INTO brands VALUES (1,'Vestel'),(2,'SEG'),(3,'Grundig'),(4,'Samsung'),(5,'Arçelik');
    INSERT INTO product_models VALUES (1,'50FD7300'),(2,'48SCF7620'),(3,'49CLX7820BP'),(4,'UE55ES8000');
    INSERT INTO part_codes VALUES (1,'17IPS12'),(2,'WCU507R-1'),(3,'BN41-01790C'),
        (4,'SSI320_4UG01 REV:1.0'),(5,'17IPS120');
    INSERT INTO products VALUES (34,'48FD7300 güç kartı',1,1,1,1,1,960),
        (24,'Power Board',1,2,2,1,0,1200),(49,'Flex kablo',4,3,3,2,1,240),
        (38,'T-Con',5,4,4,3,1,720),(41,'Kart',2,5,NULL,4,2,100),(60,'Kart',2,4,NULL,5,1,100);
    INSERT INTO product_technical_specs VALUES (34,'23321119'),(34,'VES490UNDS-2D-N13'),
        (41,'TEST_001'),(41,'ŞASE ÜÇ ÖĞE');
");

function matchingIds(string $query, ?int $category = null, array $brands = [], bool $stockOnly = false): array
{
    return array_column(Product::filter($query, $category, $brands, $stockOnly), 'id');
}

function checkSearch(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': ' . json_encode([$expected, $actual], JSON_UNESCAPED_UNICODE));
    }
}

$cases = [
    'WCU507R-1' => [49], 'WCU507R1' => [49], 'wcu507r‑1' => [49], 'WCU507R 1' => [49],
    'WCU507R 4' => [], 'WCU507R-4' => [], 'wcu507r4' => [], 'WCU507R' => [49],
    'wcu 507 r 1' => [49], 'wcu 507 r 4' => [], 'BSC-24' => [24], 'bsc24' => [24],
    'bn41 01790c' => [38], 'BN4101790C' => [38], 'bn41-01790c' => [38],
    'vestel 17ips12' => [34], '17ıps12 VESTEL' => [34], '17İPS12 vestel' => [34],
    '48fd7300 besleme kartı' => [34], 'televizyon anakartı' => [60,41],
    'arcelik ssi3204ug01rev10' => [41], 'ssi320_4ug01 rev:1.1' => [],
    'SASE uc oge' => [41], '49clx 7820bp' => [49], '23321119 ves490unds2dn13' => [34],
    't-con' => [38], 't-con kartı' => [38], 'TEST001' => [41], '%_' => [], '   ' => [60,49,41,38,34,24],
];
foreach ($cases as $query => $expected) {
    checkSearch($expected, matchingIds($query), $query);
    $paginated = Product::filterPaginated($query, null);
    checkSearch($expected, array_column($paginated['items'], 'id'), 'pagination ' . $query);
    checkSearch(count($expected), $paginated['total'], 'total ' . $query);
    checkSearch(count($expected), array_sum(array_column(Product::brandFacets(null, $query), 'count')), 'facets ' . $query);
    if (trim($query) !== '') {
        $suggestions = Product::suggestions($query);
        $links = array_column($suggestions, 'url');
        foreach ($expected as $id) {
            checkSearch(true, in_array('index.php?route=product&id=' . $id, $links, true), 'suggestion ' . $query);
        }
        if (!$expected) checkSearch([], $suggestions, 'empty suggestions ' . $query);
    }
}
checkSearch([49], matchingIds('WCU507R1', 3), 'parent category');
checkSearch([], matchingIds('WCU507R1', 1), 'category exclusion');
checkSearch([34,24,60], matchingIds('17ips12'), 'same code keeps distinct products before partial match');
checkSearch([24], matchingIds('17ips12', 1, ['SEG']), 'brand');
checkSearch([34], matchingIds('17ips12', 1, [], true), 'stock');
checkSearch([['brand' => 'Vestel', 'count' => 1]], Product::brandFacets(1, '17ips12', true), 'in-stock facet');
$second = Product::filterPaginated('17ips12', 1, [], false, 2, 1);
checkSearch([24], array_column($second['items'], 'id'), 'second page');
checkSearch(2, $second['totalPages'], 'page count');
checkSearch(1, count(Product::suggestions('17ips12', 1)), 'bounded suggestions');
checkSearch([], Product::suggestions('a'), 'short query');
checkSearch(true, in_array('index.php?route=products&category=4', array_column(Product::suggestions('flex'), 'url'), true), 'category suggestion');
checkSearch(true, in_array('index.php?route=products&q=Grundig', array_column(Product::suggestions('grun'), 'url'), true), 'brand suggestion');
checkSearch(6, count(Product::all()), 'unfiltered catalog');
echo "PRODUCT_SEARCH_TEST_OK\n";
