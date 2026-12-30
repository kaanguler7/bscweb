<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\ShopMetrics;

require __DIR__ . '/../vendor/autoload.php';

function metricCheck(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ' failed: ' . json_encode([$expected, $actual], JSON_UNESCAPED_UNICODE));
    }
}

// Translate only MySQL-specific SQL syntax for an in-memory fixture, without loading .env.
$pdo = new class('sqlite::memory:') extends PDO {
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(str_replace('ON DUPLICATE KEY UPDATE', 'ON CONFLICT DO UPDATE SET', $query), $options);
    }
};
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
(new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);

$pdo->exec("
    CREATE TABLE products (id INTEGER PRIMARY KEY, part_code_id INTEGER);
    CREATE TABLE part_codes (id INTEGER PRIMARY KEY, code TEXT);
    CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, paid_at TEXT);
    CREATE TABLE order_items (order_id INTEGER, product_id INTEGER, quantity INTEGER);
    INSERT INTO part_codes VALUES (1,'17IPS12'),(2,'WCU507R-1'),(3,'BN44-00011A');
    INSERT INTO products VALUES (24,1),(34,1),(49,2),(50,3);
");
$_SESSION = [];
$_SERVER['HTTP_USER_AGENT'] = $browser = 'Mozilla/5.0 AppleWebKit/537.36 Chrome/129.0 Safari/537.36';
$_SERVER['HTTP_ACCEPT'] = 'text/html,application/xhtml+xml,*/*;q=0.8';
$_SERVER['REQUEST_METHOD'] = 'GET';
ShopMetrics::record('view_item', 24);
metricCheck([], ShopMetrics::recent(), 'Missing migration does not prevent use');

$migration = file_get_contents(__DIR__ . '/../database/migrations/20261230_shop_metrics.sql');
$migration = preg_replace('/ENUM\([^)]+\)/i', 'TEXT', $migration);
$migration = preg_replace('/ENGINE=InnoDB DEFAULT CHARSET=utf8mb4/i', '', $migration);
$pdo->exec($migration);
$pdo->exec($migration);
metricCheck(['metric_date', 'event_name', 'product_id', 'event_count'],
    array_column($pdo->query('PRAGMA table_info(daily_shop_metrics)')->fetchAll(), 'name'), 'Only daily aggregate columns');

foreach (['', 'Go-http-client/2.0', 'curl/8', 'Mozilla/5.0 Googlebot', 'Mozilla/5.0 HeadlessChrome/130.0'] as $agent) {
    $_SERVER['HTTP_USER_AGENT'] = $agent;
    ShopMetrics::record('view_item', 24);
}
$_SERVER['HTTP_USER_AGENT'] = $browser;
$_SESSION['admin_user_id'] = 12;
ShopMetrics::record('view_item', 24);
unset($_SESSION['admin_user_id']);
$_SERVER['HTTP_SEC_PURPOSE'] = 'prefetch';
ShopMetrics::record('view_item', 24);
unset($_SERVER['HTTP_SEC_PURPOSE']);
$_SERVER['REQUEST_METHOD'] = 'HEAD';
ShopMetrics::record('view_item', 24);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
ShopMetrics::record('view_item', 24);
$_SERVER['HTTP_ACCEPT'] = 'text/html';
foreach ([['view_item', 0], ['view_item', 999], ['add_to_cart', 0], ['no_results', 24],
    ['whatsapp_click', -1], ['begin_checkout', -1], ['paid', 24], ['arbitrary search text', 0]] as [$event, $id]) {
    ShopMetrics::record($event, $id);
}
metricCheck(0, (int) $pdo->query('SELECT COUNT(*) FROM daily_shop_metrics')->fetchColumn(), 'Reject invalid events, products, bots, admin and prefetch');

ShopMetrics::record('view_item', 34);
ShopMetrics::record('view_item', 34);
ShopMetrics::record('view_item', 24);
ShopMetrics::record('no_results');
$_SERVER['REQUEST_METHOD'] = 'POST';
ShopMetrics::record('add_to_cart', 34);
ShopMetrics::record('begin_checkout', 34);
ShopMetrics::record('begin_checkout');
$_SERVER['HTTP_ACCEPT'] = '*/*';
ShopMetrics::record('whatsapp_click', 34);
ShopMetrics::record('whatsapp_click');
ShopMetrics::record('whatsapp_click');

$today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
$first = $today->modify('-27 days')->format('Y-m-d');
$outside = $today->modify('-28 days')->format('Y-m-d');
$tomorrow = $today->modify('+1 day')->format('Y-m-d');
$date = $today->format('Y-m-d');
metricCheck(8, (int) $pdo->query("SELECT COUNT(*) FROM daily_shop_metrics WHERE metric_date = '$date'")->fetchColumn(),
    'Duplicate events counted on same row');
$pdo->exec("
    INSERT INTO daily_shop_metrics VALUES
        ('$first','view_item',34,3), ('$outside','view_item',34,1000), ('$tomorrow','view_item',34,1000);
    INSERT INTO orders VALUES
        (1,'paid','$first 00:00:00'),(2,'paid','$date 23:59:59'),(3,'paid','$outside 23:59:59'),
        (4,'paid','$tomorrow 00:00:00'),(5,'payment_notified','$date 12:00:00'),(6,'paid',NULL);
    INSERT INTO order_items VALUES
        (1,34,3),(1,34,2),(1,24,1),(2,34,1),(2,49,1),(3,34,2),(4,34,1),(5,34,2),(6,34,1);
");
$rows = ShopMetrics::recent();
metricCheck([0, 34, 24, 49, 50], array_column($rows, 'product_id'), 'General first, then all products by views');
metricCheck([
    'product_id' => 34, 'part_code' => '17IPS12', 'view_item' => 5, 'add_to_cart' => 1,
    'whatsapp_click' => 1, 'begin_checkout' => 1, 'no_results' => 0, 'paid' => 2,
], $rows[1], '28 day window with distinct paid orders, independent of quantity and event cardinality');
metricCheck(1, $rows[2]['paid'], 'Second product with identical part code has separate orders');
metricCheck(1, $rows[3]['paid'], 'Orders without measured views still counted');
metricCheck(0, $rows[4]['paid'], 'Products with no events');
metricCheck(1, $rows[0]['no_results'], 'Empty search without text');
metricCheck(2, $rows[0]['whatsapp_click'], 'Cart WhatsApp click');
metricCheck(1, $rows[0]['begin_checkout'], 'Cart checkout');
echo "SHOP_METRICS_TEST_OK\n";
