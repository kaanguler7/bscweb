<?php

namespace App\Models;

use App\Core\App;
use App\Core\Database;

final class RelatedProducts
{
    /** Related listings for comparison only, never automatic substitutes. */
    public static function forProduct(array $product): array
    {
        $code = trim((string) ($product['part_code'] ?? ''));
        $modelId = (int) ($product['model_id'] ?? 0);
        if ($code === '' && $modelId < 1) {
            return [];
        }

        $sql = 'SELECT p.id, p.name, p.stock, p.price, c.name AS category_name,
                       b.name AS brand, m.name AS model, pc.code AS part_code,
                       CASE WHEN pc.code = :sort_code THEN 1 ELSE 0 END AS same_code
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN brands b ON b.id = p.brand_id
                LEFT JOIN product_models m ON m.id = p.model_id
                LEFT JOIN part_codes pc ON pc.id = p.part_code_id
                WHERE p.id <> :id AND (p.model_id = :model_id OR pc.code = :part_code)
                ORDER BY same_code DESC, (p.stock > 0 AND p.price > 0) DESC, p.id DESC LIMIT 6';
        $stmt = Database::connection(App::config())->prepare($sql);
        $stmt->execute([
            'id' => (int) $product['id'],
            'model_id' => $modelId > 0 ? $modelId : null,
            'part_code' => $code !== '' ? $code : null,
            'sort_code' => $code !== '' ? $code : null,
        ]);
        return $stmt->fetchAll();
    }
}
