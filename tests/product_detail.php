<?php

declare(strict_types=1);

use App\Core\Csrf;

require __DIR__ . '/../vendor/autoload.php';

function detailCheck(bool $ok, string $reason): void
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

function detailExample(int $stock, float $price, bool $member = false): string
{
    $_SESSION = $member ? ['user_id' => 123] : [];
    $csrfToken = Csrf::token();
    $product = [
        'id' => 999,
        'image_path' => 'storage/uploads/products/example.webp',
        'name' => 'Test <parça>',
        'part_code' => 'TEST-123',
        'brand' => 'Örnek',
        'model' => 'TV1',
        'category_id' => 2,
        'category_name' => 'Anakart',
        'stock' => $stock,
        'price' => $price,
        'description' => 'Deneme <b>etiketi</b>',
        'technical_rows' => [
            ['code' => 'a', 'label' => 'Kod', 'value' => 'ABC & DEF'],
            ['code' => 'b', 'label' => 'Boş bilgi', 'value' => '  '],
        ],
    ];
    $displayName = $product['name'];
    $seoCodes = ['TEST-123', 'TV1', 'ABC'];
    $canonicalUrl = 'https://example.test/index.php?route=product&id=999';
    $isFavorite = $member;
    $relatedProducts = [];
    ob_start();
    require __DIR__ . '/../app/Views/product/show.php';
    $html = (string) ob_get_clean();
    detailCheck(substr_count($html, '<h1') === 1 && str_contains($html, 'Test &lt;parça&gt;'), 'Visible escaped product title');
    detailCheck(!str_contains($html, '<b>etiketi</b>'), 'Description escaped');
    detailCheck(str_contains($html, 'ABC &amp; DEF') && !str_contains($html, 'Boş bilgi'), 'Only populated technical details');
    detailCheck(str_contains($html, 'route=products&amp;category=2'), 'Category link');
    detailCheck(str_contains($html, '<dialog') && str_contains($html, 'method="dialog"'), 'Native photo dialog and close control');
    detailCheck(str_contains($html, 'href="storage/uploads/products/example.webp"'), 'No-JavaScript photo fallback');
    detailCheck((bool) preg_match('~href="https://wa\.me/\d+\?text=([^"]+)"~', $html, $match), 'Contextual support');
    $message = rawurldecode($match[1]);
    detailCheck(str_contains($message, 'TEST-123') && str_contains($message, $canonicalUrl), 'Support has code and canonical link');
    detailCheck(!str_contains($message, $csrfToken), 'CSRF is private');
    return $html;
}

foreach ([false, true] as $member) {
    $html = detailExample(2, 200.0, $member);
    detailCheck(str_contains($html, '240,00 TL') && str_contains($html, 'Stokta 2 adet'), 'Visible VAT-inclusive price and stock');
    detailCheck(str_contains($html, 'uyum sor'), 'Support for in-stock item');
    detailCheck((bool) preg_match('~<form[^>]*method="post" action="index.php\?route=cart/add">(.*?)</form>~s', $html, $form), 'Cart form for guests and members');
    detailCheck((bool) preg_match('~name="_csrf" value="([^"]+)"~', $form[1], $token) && Csrf::validate($token[1]), 'Cart token verified');
    detailCheck(str_contains($form[1], 'name="product_id" value="999"') && str_contains($form[1], 'min="1" max="2"'), 'Stock-limited cart quantity');
    detailCheck(!str_contains($html, 'add_product=') && !str_contains($html, 'guest-cart-choice'), 'No forced login or guest modal');
    detailCheck(str_contains($html, 'route=wishlist/toggle') === $member, 'Wishlist only for members');
}

foreach ([[0, 100.0, 'tedarik sor'], [0, 0.0, 'tedarik sor'], [1, 0.0, 'fiyat sor']] as [$stock, $price, $label]) {
    $html = detailExample($stock, $price);
    detailCheck(!str_contains($html, 'route=cart/add') && str_contains($html, $label), 'Unavailable item uses support only');
    if (!$price) {
        detailCheck(!str_contains($html, '0,00 TL'), 'Missing price never shown as zero');
    }
}

echo "PRODUCT_DETAIL_TEST_OK\n";
