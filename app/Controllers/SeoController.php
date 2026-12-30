<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Models\Category;
use App\Models\Product;
use DateTimeImmutable;
use DateTimeZone;

final class SeoController extends Controller
{
    // The storefront, product information, links and structured data changed on this release.
    // Do not advance this date for rebuilds or unrelated deployments.
    private const CATALOG_RELEASE_DATE = '2026-12-30';

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $this->writeSitemap();
        exit;
    }

    private function writeSitemap(): void
    {
        $baseUrl = $this->applicationBaseUrl();
        $release = self::CATALOG_RELEASE_DATE <= gmdate('Y-m-d') ? self::CATALOG_RELEASE_DATE : null;
        $urls = $this->sitemapUrls($baseUrl, Product::sitemapEntries(), Category::all(), $release);

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
            . ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as $url) {
            echo '  <url>' . "\n";
            echo '    <loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>' . "\n";
            if ($url['lastmod'] !== null) {
                echo '    <lastmod>' . htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>' . "\n";
            }
            if (isset($url['image'])) {
                echo '    <image:image><image:loc>' . htmlspecialchars($url['image'], ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    . '</image:loc></image:image>' . "\n";
            }
            echo '  </url>' . "\n";
        }
        echo '</urlset>';
    }

    /** @return list<array{loc:string,lastmod:?string,image?:?string}> */
    private function sitemapUrls(string $baseUrl, array $productEntries, array $categories, ?string $catalogRelease = null): array
    {
        $parents = array_column($categories, 'parent_id', 'id');
        $lastByCategory = [];
        $latestProductModification = $catalogRelease;
        $productUrls = [];
        foreach ($productEntries as $entry) {
            $modified = max($catalogRelease, $this->entryModification($entry));
            $productUrls[] = [
                'loc' => $baseUrl . '/index.php?route=product&id=' . (int) $entry['id'],
                'lastmod' => $modified,
                'image' => $this->productImage($baseUrl, (string) ($entry['image_path'] ?? '')),
            ];
            $latestProductModification = max($latestProductModification, $modified);
            // A parent listing includes products from its subcategories.
            $id = (int) ($entry['category_id'] ?? 0);
            $seen = [];
            while ($id > 0 && !isset($seen[$id])) {
                $seen[$id] = true;
                $lastByCategory[$id] = max($lastByCategory[$id] ?? null, $modified);
                $id = (int) ($parents[$id] ?? 0);
            }
        }

        $urls = [
            [
                'loc' => $baseUrl . '/',
                'lastmod' => $latestProductModification,
            ],
            [
                'loc' => $baseUrl . '/index.php?route=products',
                'lastmod' => $latestProductModification,
            ],
            [
                'loc' => $baseUrl . '/index.php?route=about',
                'lastmod' => null,
            ],
            [
                'loc' => $baseUrl . '/index.php?route=contact',
                'lastmod' => null,
            ],
        ];

        foreach ($categories as $category) {
            $categoryId = (int) $category['id'];
            if (!array_key_exists($categoryId, $lastByCategory)) {
                continue;
            }
            $urls[] = [
                'loc' => $baseUrl . '/index.php?route=products&category=' . $categoryId,
                'lastmod' => $lastByCategory[$categoryId],
            ];
        }

        return array_merge($urls, $productUrls);
    }

    private function productImage(string $baseUrl, string $path): ?string
    {
        // Only advertise original files created by ProductImageService, never thumbnails or placeholders.
        if (!preg_match('~^storage/uploads/products/[a-f0-9]{24,32}\.webp$~iD', $path)) {
            return null;
        }
        $file = App::basePath($path);
        return is_file($file) && !is_link($file) ? $baseUrl . '/' . $path : null;
    }

    public function robots(): void
    {
        $baseUrl = $this->applicationBaseUrl();
        header('Content-Type: text/plain; charset=utf-8');

        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /index.php?route=admin/\n";
        echo "Disallow: /index.php?route=search/suggest\n";
        echo 'Sitemap: ' . $baseUrl . "/sitemap.xml\n";
        exit;
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function entryModification(array $entry): ?string
    {
        foreach (['updated', 'created'] as $field) {
            if (array_key_exists($field . '_epoch', $entry)) {
                $timestamp = filter_var($entry[$field . '_epoch'], FILTER_VALIDATE_INT);
            } else {
                $value = trim((string) ($entry[$field . '_at'] ?? ''));
                if (!preg_match('/^[1-9]\d{3}-\d\d-\d\d(?:[T ]\d\d:\d\d:\d\d(?:Z|[+-]\d\d:\d\d)?)?$/D', $value)) {
                    continue;
                }
                $parsed = date_parse($value);
                if ($parsed['warning_count'] || $parsed['error_count']) {
                    continue;
                }
                $timestamp = (new DateTimeImmutable($value, new DateTimeZone('UTC')))->getTimestamp();
            }
            if ($timestamp > 0 && $timestamp <= time()) {
                return gmdate('c', $timestamp);
            }
        }
        return null;
    }
}
