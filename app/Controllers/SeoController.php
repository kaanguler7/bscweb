<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Product;

final class SeoController extends Controller
{
    public function sitemap(): void
    {
        $baseUrl = $this->applicationBaseUrl();
        $productEntries = Product::sitemapEntries();
        $urls = $this->sitemapUrls($baseUrl, $productEntries, Category::all());

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            echo '  <url>' . "\n";
            echo '    <loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>' . "\n";
            if ($url['lastmod'] !== null) {
                echo '    <lastmod>' . htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>' . "\n";
            }
            echo '  </url>' . "\n";
        }
        echo '</urlset>';
        exit;
    }

    /** @return list<array{loc:string,lastmod:?string}> */
    private function sitemapUrls(string $baseUrl, array $productEntries, array $categories): array
    {
        $parents = array_column($categories, 'parent_id', 'id');
        $lastByCategory = [];
        $latestProductModification = null;
        $productUrls = [];
        foreach ($productEntries as $entry) {
            $modified = $this->entryModification($entry);
            $productUrls[] = [
                'loc' => $baseUrl . '/index.php?route=product&id=' . (int) $entry['id'],
                'lastmod' => $modified,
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
        $updatedAt = trim((string) ($entry['updated_at'] ?? ''));
        $createdAt = trim((string) ($entry['created_at'] ?? ''));
        foreach ([$updatedAt, $createdAt] as $value) {
            if ($value === '' || str_starts_with($value, '0000-00-00')) {
                continue;
            }
            $timestamp = strtotime($value);
            if ($timestamp !== false && $timestamp <= time()) {
                return gmdate('c', $timestamp);
            }
        }
        return null;
    }
}
