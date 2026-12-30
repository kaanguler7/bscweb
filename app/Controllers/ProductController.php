<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\UserAuth;
use App\Models\Category;
use App\Models\Product;
use App\Models\RelatedProducts;
use App\Models\Wishlist;
use App\Models\ShopMetrics;
use App\Support\ProductCode;
use App\Support\ProductSeo;

final class ProductController extends Controller
{
    public function index(): void
    {
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : null;
        $category = null;
        if (isset($_GET['category']) && $_GET['category'] !== '') {
            $category = self::positiveInt($_GET['category']);
            if ($category === null) {
                $this->notFound();
                return;
            }
        }
        $selectedBrands = $_GET['brands'] ?? [];
        if (!is_array($selectedBrands)) {
            $selectedBrands = [$selectedBrands];
        }
        $selectedBrands = array_filter($selectedBrands, 'is_string');
        $selectedBrands = array_values(array_filter(array_map('trim', $selectedBrands), static fn(string $v): bool => $v !== ''));
        $inStockOnly = ($_GET['in_stock'] ?? '') === '1';
        $page = self::positiveInt($_GET['page'] ?? 1);
        $categoryBreadcrumb = $category !== null ? Category::breadcrumb($category) : [];
        if ($page === null || ($category !== null && !$categoryBreadcrumb)) {
            $this->notFound();
            return;
        }
        $paginated = Product::filterPaginated($query, $category, $selectedBrands, $inStockOnly, $page, $category === null ? 15 : 24);
        if ($page > $paginated['totalPages']) {
            $this->notFound();
            return;
        }

        $brandFacets = Product::brandFacets($category, $query, $inStockOnly);
        $userId = UserAuth::id();
        $categoryName = $categoryBreadcrumb !== [] ? (string) end($categoryBreadcrumb)['name'] : '';
        [$listingHeading, $categoryIntro] = ProductSeo::categoryPage($categoryName);
        foreach ($categoryBreadcrumb as &$crumb) {
            $crumb['name'] = ProductSeo::categoryLabel($crumb['name']);
        }
        unset($crumb);
        $pageTitle = $listingHeading;
        $metaDescription = $categoryIntro;

        $qTrimmed = trim((string) $query);
        if ($qTrimmed !== '') {
            $pageTitle = $qTrimmed . ' Arama Sonuçları';
            $metaDescription = $qTrimmed . ' için bulunan TV yedek parçalarını inceleyin.';
            $listingHeading = 'Arama sonuçları: ' . $qTrimmed;
        }

        if ($page > 1) {
            $pageTitle .= ' - Sayfa ' . $page;
            $metaDescription .= ' Sayfa ' . $page . '.';
        }

        $pageTitle .= ' | BSC Elektronik';
        $canonicalParams = [];
        if ($category !== null) {
            $canonicalParams['category'] = $category;
        }
        if ($page > 1) {
            $canonicalParams['page'] = $page;
        }
        $canonicalUrl = $this->absoluteRouteUrl('products', $canonicalParams);

        if ($qTrimmed !== '' && !$paginated['items'] && !$selectedBrands && !$inStockOnly && $category === null) {
            ShopMetrics::record('no_results');
        }
        $this->view('product/index', [
            'pageTitle' => $pageTitle,
            'listingHeading' => $listingHeading,
            'categoryIntro' => $categoryIntro,
            'products' => $paginated['items'],
            'pagination' => $paginated,
            'categories' => Category::flatForSelect(true),
            'query' => $query,
            'selectedCategory' => $category,
            'selectedBrands' => $selectedBrands,
            'brandFacets' => $brandFacets,
            'inStockOnly' => $inStockOnly,
            'categoryBreadcrumb' => $categoryBreadcrumb,
            'favoriteIds' => $userId !== null ? Wishlist::productIdsForUser($userId) : [],
            'metaDescription' => $metaDescription,
            'canonicalUrl' => $canonicalUrl,
            'metaRobots' => ($qTrimmed !== '' || $selectedBrands !== [] || $inStockOnly || !$paginated['items'])
                ? 'noindex,follow'
                : 'index,follow',
        ]);
    }

    public function show(): void
    {
        $id = self::positiveInt($_GET['id'] ?? null);
        $product = $id !== null ? Product::find($id) : null;

        if ($product === null) {
            $this->notFound();
            return;
        }

        $userId = UserAuth::id();
        $seoCodes = ProductSeo::codes($product);
        $displayName = ProductSeo::displayName($product);
        $canonicalUrl = $this->absoluteRouteUrl('product', ['id' => (int) $product['id']]);
        $imagePath = trim((string) ($product['image_path'] ?? ''));
        if ($imagePath === '') {
            $imagePath = 'assets/img/product/home-one/product-1.jpg';
        }
        $ogImage = $this->buildAbsoluteAssetUrl($imagePath);
        $metaDescription = ProductSeo::metaDescription($product);
        $product['description'] = ProductSeo::productDescription($product);
        $product['category_name'] = ProductSeo::categoryLabel((string) ($product['category_name'] ?? ''));
        $productTrail = [
            ['name' => 'Ana Sayfa', 'url' => $this->applicationBaseUrl() . '/'],
            ['name' => 'TV Yedek Parçaları', 'url' => $this->absoluteRouteUrl('products')],
        ];
        if (!empty($product['category_id'])) {
            foreach (Category::breadcrumb((int) $product['category_id']) as $crumb) {
                $productTrail[] = [
                    'name' => ProductSeo::categoryLabel($crumb['name']),
                    'url' => $this->absoluteRouteUrl('products', ['category' => $crumb['id']]),
                ];
            }
        }
        $productTrail[] = ['name' => $displayName];
        $metaKeywords = implode(', ', array_slice($seoCodes, 0, 14));
        $jsonLd = $this->buildProductJsonLd(
            $product,
            $seoCodes,
            $canonicalUrl,
            $ogImage,
            $metaDescription,
            $displayName
        );

        ShopMetrics::record('view_item', $id);
        $this->view('product/show', [
            'pageTitle' => ProductSeo::pageTitle($product),
            'product' => $product,
            'productTrail' => $productTrail,
            'relatedProducts' => RelatedProducts::forProduct($product),
            'displayName' => $displayName,
            'isFavorite' => $userId !== null ? Wishlist::exists($userId, (int) $product['id']) : false,
            'seoCodes' => $seoCodes,
            'metaDescription' => $metaDescription,
            'metaKeywords' => $metaKeywords,
            'canonicalUrl' => $canonicalUrl,
            'ogImage' => $ogImage,
            'ogType' => 'product',
            'jsonLd' => $jsonLd,
        ]);
    }

    /**
     * @param array<int, string> $seoCodes
     */
    private function buildProductJsonLd(
        array $product,
        array $seoCodes,
        string $canonicalUrl,
        string $ogImage,
        string $description,
        string $displayName
    ): string
    {
        $technical = isset($product['technical']) && is_array($product['technical']) ? $product['technical'] : [];
        $partNumber = trim((string) ($technical['part_number'] ?? ''));
        $partCode = trim((string) ($product['part_code'] ?? ''));
        $sku = ProductSeo::sku($product);
        $mpn = ProductCode::firstIdentifier($partNumber, $partCode);
        $availability = ((int) ($product['stock'] ?? 0) > 0)
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';
        $price = number_format(Product::priceWithKdv((float) ($product['price'] ?? 0)), 2, '.', '');

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $displayName,
            'description' => $description,
            'url' => $canonicalUrl,
            'image' => $ogImage,
            'brand' => [
                '@type' => 'Brand',
                'name' => (string) ($product['brand'] ?? 'BSC Elektronik'),
            ],
            'sku' => $sku,
            'category' => (string) ($product['category_name'] ?? ''),
            'keywords' => implode(', ', array_slice($seoCodes, 0, 18)),
        ];

        if ($mpn !== null) {
            $data['mpn'] = $mpn;
        }

        if ((float) ($product['price'] ?? 0) > 0) {
            $data['offers'] = [
                '@type' => 'Offer',
                'priceCurrency' => 'TRY',
                'hasMerchantReturnPolicy' => \App\Support\StorePolicy::returns(),
                'price' => $price,
                'availability' => $availability,
                'url' => $canonicalUrl,
            ];
        }

        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        );
    }

    // This POST is protected by the same session CSRF check as cart actions.
    public function whatsappClick(): void
    {
        $id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($id !== false) {
            ShopMetrics::record('whatsapp_click', $id);
        }
        http_response_code(204);
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $number === false ? null : $number;
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '<!doctype html><html lang="tr"><meta charset="utf-8"><title>Sayfa bulunamadı</title>'
            . '<h1>Sayfa bulunamadı</h1><a href="index.php?route=products">Ürünlere dön</a></html>';
    }

    private function buildAbsoluteAssetUrl(string $assetPath): string
    {
        if (preg_match('/^https?:\/\//i', $assetPath) === 1) {
            return $assetPath;
        }

        return $this->applicationBaseUrl() . '/' . ltrim($assetPath, '/');
    }
}
