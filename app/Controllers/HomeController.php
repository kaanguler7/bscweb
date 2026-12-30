<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\UserAuth;
use App\Models\Category;
use App\Models\Product;
use App\Models\Wishlist;

final class HomeController extends Controller
{
    public function index(): void
    {
        $catalog = Product::latest(120);
        $products = [];
        $directory = [];
        foreach ($catalog as $item) {
            if ((int) $item['stock'] > 0 && (float) $item['price'] > 0 && count($products) < 9) {
                $products[] = $item;
            }
            $brand = trim((string) ($item['brand'] ?? '')) ?: 'Diğer';
            $directory[$brand][] = $item;
        }
        ksort($directory, SORT_NATURAL | SORT_FLAG_CASE);
        $userId = UserAuth::id();
        $organizationJsonLd = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'OnlineStore',
            'hasMerchantReturnPolicy' => \App\Support\StorePolicy::returns(),
            'name' => 'BSC Elektronik',
            'url' => $this->applicationBaseUrl() . '/',
            'logo' => $this->applicationBaseUrl() . '/assets/img/logo/busebsc.png',
            'email' => 'bscelektronik@outlook.com',
            'telephone' => '+90 216 573 93 02',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Fındıklı Mahallesi Evren Caddesi No:3/a',
                'addressLocality' => 'Maltepe',
                'addressRegion' => 'İstanbul',
                'addressCountry' => 'TR',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $this->view('home/index', [
            'pageTitle' => 'BSC Elektronik | TV Yedek Parçaları',
            'products' => $products,
            'categories' => Category::flatForSelect(true),
            'directory' => $directory,
            'favoriteIds' => $userId !== null ? Wishlist::productIdsForUser($userId) : [],
            'metaDescription' => 'TV anakartı, besleme kartı, T-Con, inverter ve flex kabloları parça kodu veya televizyon modeline göre BSC Elektronik\'te bulun.',
            'canonicalUrl' => $this->applicationBaseUrl() . '/',
            'jsonLd' => $organizationJsonLd ?: '',
        ]);
    }
}
