<?php

declare(strict_types=1);

use App\Controllers\CartController;
use App\Core\Database;
use App\Models\Order;
use App\Models\User;
use App\Support\OrderDelivery;

require __DIR__ . '/../vendor/autoload.php';

function deliveryCheck(bool $passed, string $label): void
{
    if (!$passed) {
        throw new RuntimeException('Delivery check failed: ' . $label);
    }
}

function deliveryView(string $file, array $data): string
{
    extract($data);
    $csrfToken = 'local-test';
    ob_start();
    require __DIR__ . '/../app/Views/' . $file . '.php';
    return ob_get_clean();
}

// Synthetic data in memory only. The user's database and .env are never read.
$pdo = new class('sqlite::memory:') extends PDO {
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(str_replace('ON DUPLICATE KEY UPDATE', 'ON CONFLICT DO UPDATE SET', $query), $options);
    }
};
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
(new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);
(new ReflectionProperty(Order::class, 'columnsEnsured'))->setValue(null, true);
(new ReflectionProperty(User::class, 'schemaEnsured'))->setValue(null, true);

$schema = file_get_contents(__DIR__ . '/../database/schema.sql');
foreach (['orders', 'order_items'] as $table) {
    deliveryCheck(preg_match("/CREATE TABLE IF NOT EXISTS $table \\(.*?\n\\);/s", $schema, $matches) === 1, 'schema ' . $table);
    $pdo->exec(str_replace('INT PRIMARY KEY AUTO_INCREMENT', 'INTEGER PRIMARY KEY', $matches[0]));
}
$pdo->exec("
    CREATE TABLE users (id INTEGER PRIMARY KEY, full_name TEXT, email TEXT, password_hash TEXT, created_at TEXT);
    INSERT INTO users VALUES (7,'Test Üye','test@example.invalid','',CURRENT_TIMESTAMP);
    CREATE TABLE wishlists (user_id INTEGER);
    CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, stock INTEGER, price NUMERIC, category_id INTEGER,
        brand_id INTEGER, model_id INTEGER, part_code_id INTEGER);
    INSERT INTO products VALUES (34,'Kart',3,100,NULL,NULL,NULL,1),(24,'Kablo',1,50,NULL,NULL,NULL,2);
    CREATE TABLE part_codes (id INTEGER PRIMARY KEY, code TEXT);
    INSERT INTO part_codes VALUES (1,'17IPS12'),(2,'TEST-02');
    CREATE TABLE brands (id INTEGER, name TEXT);
    CREATE TABLE categories (id INTEGER, name TEXT);
    CREATE TABLE product_models (id INTEGER, name TEXT);
    CREATE TABLE product_technical_specs (product_id INTEGER, spec_id INTEGER, value TEXT);
    CREATE TABLE technical_spec_definitions (id INTEGER, code TEXT, label TEXT);
    CREATE TABLE daily_shop_metrics (metric_date TEXT, event_name TEXT, product_id INTEGER, event_count INTEGER,
        PRIMARY KEY (metric_date, event_name, product_id));
");

$address = "Örnek & Test Mah.\n  Deneme Sk. 1/3, Test İlçesi";
$normalized = 'Örnek & Test Mah. Deneme Sk. 1/3, Test İlçesi';
foreach (['(500) 000 00 00', '0500-000-00-00', '+90 (0)500 000 00 00', '0090 500 000 00 00'] as $phone) {
    $delivery = new OrderDelivery($phone, $address);
    deliveryCheck(!$delivery->errors && $delivery->phone === '+905000000000', 'phone normalization');
    deliveryCheck($delivery->address === $normalized, 'multiline Turkish address');
}
deliveryCheck(!(new OrderDelivery('+44 20 0000 0000', $address))->errors, 'international prefix');
foreach ([null, [], '', '123', '+90 123', 'a05000000000', '+12345678901234567'] as $invalid) {
    deliveryCheck(isset((new OrderDelivery($invalid, $address))->errors['phone']), 'reject invalid phone');
}
foreach ([null, ['a'], '    ', 'kısa', '<invalid> test', 'A '.str_repeat('ü', 499)] as $invalid) {
    deliveryCheck(isset((new OrderDelivery($phone, $invalid))->errors['address']), 'reject invalid address');
}
deliveryCheck(!(new OrderDelivery($phone, 'A '.str_repeat('ü', 498)))->errors, '500 character address');

$item = ['product'=>['id'=>34, 'name'=>'Kart', 'part_code'=>'17IPS12', 'price'=>100], 'quantity'=>1, 'lineTotal'=>100];
$legacy = Order::create('Test', null, 8, [$item], 100);
$old = Order::paymentForUser($legacy, 8);
deliveryCheck($old['delivery_phone'] === null && $old['delivery_address'] === null, 'legacy order');
$id = Order::create('Test', null, 7, [$item], 100, $delivery);
deliveryCheck(Order::paymentForUser($id, 8) === null && Order::paymentForUser($id, 0) === null, 'owner-only payment');
$order = Order::paymentForUser($id, 7);
deliveryCheck($order['delivery_phone'] === $delivery->phone && $order['delivery_address'] === $normalized, 'owner payment');
deliveryCheck(count(Order::forUser(7)) === 1, 'history scope');
$history = deliveryView('account/orders', ['user'=>['full_name'=>'Test'], 'orders'=>Order::forUser(7)]);
$admin = deliveryView('admin/orders', ['rows'=>Order::adminRowsPaginated([])['items'], 'todayOrders'=>2, 'todayVisitors'=>0]);
$payment = deliveryView('cart/index', ['items'=>[], 'loggedUser'=>['id'=>7], 'paymentOrder'=>$order]);
foreach ([$history, $admin, $payment] as $view) {
    deliveryCheck(str_contains($view, 'Örnek &amp; Test') && str_contains($view, $delivery->phone), 'escaped display');
    deliveryCheck(!preg_match('/(?:action|href)="[^"]*(?:905000000000|Örnek)/u', $view), 'no delivery data in links');
}
foreach ([8, 7, 7] as $i => $userId) {
    try {
        Order::markPaymentNotified($id, $userId, 'Test', null, null);
        $notified = true;
    } catch (RuntimeException) {
        $notified = false;
    }
    deliveryCheck($notified === ($i === 1), 'payment ownership and duplicate prevention');
}

$pdo->exec('ALTER TABLE products ADD COLUMN updated_at TEXT');
Order::approvePayment($id);
deliveryCheck(Order::paymentForUser($id, 7)['status'] === 'paid', 'confirmed once');
foreach (['approvePayment', 'rejectPayment'] as $operation) {
    try {
        Order::$operation($id);
        $blocked = false;
    } catch (RuntimeException) {
        $blocked = true;
    }
    deliveryCheck($blocked, 'paid cannot be re-approved or rejected');
}
deliveryCheck((int) $pdo->query('SELECT stock FROM products WHERE id=34')->fetchColumn() === 2, 'one stock deduction');
$pdo->exec('UPDATE order_items SET quantity = 4 WHERE order_id = ' . $legacy);
try {
    Order::approvePayment($legacy);
    $blocked = false;
} catch (RuntimeException) {
    $blocked = true;
}
deliveryCheck($blocked && Order::paymentForUser($legacy, 8)['status'] === 'pending_payment', 'stock failure rolls back approval');

$_SESSION = ['user_id'=>7, 'cart'=>[34=>2, 24=>1]];
$_GET = ['route'=>'cart/checkout'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Chrome/130.0';
$_SERVER['HTTP_ACCEPT'] = 'text/html';
$cart = new CartController(['name'=>'Test']);
$_POST = ['delivery_phone'=>'abc', 'delivery_address'=>$address];
ob_start();
$cart->checkout();
$errorPage = ob_get_clean();
deliveryCheck(http_response_code() === 422 && str_contains($errorPage, 'id="phone-error"'), 'inline validation');
deliveryCheck(str_contains($errorPage, 'Örnek &amp; Test') && isset($_SESSION['cart']), 'field and cart retained');
deliveryCheck(!str_contains(serialize($_SESSION), 'Örnek'), 'no delivery data saved to session');
deliveryCheck(count(Order::forUser(7)) === 1 && !$pdo->query('SELECT * FROM daily_shop_metrics')->fetch(), 'no order or metric for failure');

// The successful controller path redirects and exits, so check its effects at shutdown.
$_POST = ['delivery_phone'=>$phone, 'delivery_address'=>$address, 'customer_name'=>'Ignore', 'customer_email'=>'ignore@example.invalid'];
register_shutdown_function(static function () use ($pdo, $delivery): void {
    $created = Order::forUser(7)[0];
    deliveryCheck(!isset($_SESSION['cart']) && count($created['items']) === 2 && (float) $created['total'] === 250.0, 'successful checkout');
    deliveryCheck($created['customer_name'] === 'Test Üye' && $created['customer_email'] === 'test@example.invalid', 'account identity');
    deliveryCheck($created['delivery_phone'] === $delivery->phone && $created['delivery_address'] === $delivery->address, 'delivery persisted');
    $metrics = $pdo->query("SELECT product_id FROM daily_shop_metrics WHERE event_name = 'begin_checkout' AND event_count = 1 ORDER BY product_id")->fetchAll(PDO::FETCH_COLUMN);
    deliveryCheck($metrics === [24,34], 'one checkout event per product');
    echo "ORDER_DELIVERY_TEST_OK\n";
});
$cart->checkout();
