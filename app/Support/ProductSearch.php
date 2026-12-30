<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Public catalog search. Normalization only affects comparisons, never the
 * printed part number, inventory identity or revision stored in the database.
 */
final class ProductSearch
{
    private const FOLD = [
        'İ' => 'i', 'ı' => 'i', 'Ç' => 'c', 'ç' => 'c', 'Ş' => 's', 'ş' => 's',
        'Ö' => 'o', 'ö' => 'o', 'Ü' => 'u', 'ü' => 'u', 'Ğ' => 'g', 'ğ' => 'g',
        ' ' => '', '-' => '', '_' => '', '.' => '', '/' => '', ':' => '',
        '‐' => '', '‑' => '', '‒' => '', '–' => '', '—' => '', '−' => '',
    ];

    public static function compact(string $value): string
    {
        return mb_strtolower(strtr($value, self::FOLD), 'UTF-8');
    }

    private static function compactSql(string $expression): string
    {
        // Only fixed SQL expressions and constants enter this function.
        $sql = "LOWER($expression)";
        foreach (self::FOLD as $from => $to) {
            $sql = "REPLACE($sql, '$from', '$to')";
        }
        return $sql;
    }

    /**
     * @return array{string, array<string,string>} WHERE suffix and bindings
     */
    public static function condition(?string $query): array
    {
        $query = trim((string) $query);
        if ($query === '') {
            return ['', []];
        }

        // Shared manufacturer codes can have distinct merchant SKUs in the feed.
        $key = self::compact($query);
        if (preg_match('/^bsc([1-9]\d{0,9})$/D', $key, $matches)
            && self::compact(ProductSeo::sku(['id' => (int) $matches[1]])) === $key) {
            return [' AND p.id = :merchantId', ['merchantId' => $matches[1]]];
        }

        $words = preg_split('/[\s,;|]+/u', ProductCode::normalize($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [];
        foreach ($words as $word) {
            $word = self::compact($word);
            if (!preg_match('/[\p{L}\p{N}]/u', $word)) {
                continue;
            }
            // WCU507R 4 must not match WCU507R-1 just because the TV model contains a 4.
            $last = array_key_last($terms);
            if ($last !== null && preg_match('/^[a-z]$/D', $word) && preg_match('/\d$/D', $terms[$last])) {
                $terms[$last] .= $word;
            } elseif ($last !== null && preg_match('/^\d{1,2}$/D', $word) && preg_match('/\d.*[a-z]$/D', $terms[$last])) {
                $terms[$last] .= $word;
            } else {
                $terms[] = $word;
            }
        }
        if (count($terms) > 1) {
            $terms = array_diff($terms, ['tv', 'televizyon']);
        }
        $terms = array_values(array_unique($terms));
        if ($terms === [] || count($terms) > 16) {
            return [' AND 1 = 0', []];
        }

        // Keep fields apart so that two unrelated identifiers cannot form a code.
        $fields = self::compactSql("CONCAT_WS('|', pc.code, m.name, b.name, p.name, c.name,
            CASE LOWER(REPLACE(c.name, ' ', ''))
                WHEN 'mainboard' THEN 'anakarti'
                WHEN 'powerboard' THEN 'beslemekarti|guckarti'
                WHEN 'tconbord' THEN 'tconkarti'
                WHEN 'tconboard' THEN 'tconkarti'
                WHEN 'inverterboard' THEN 'inverterkarti'
                ELSE '' END)");
        $spec = self::compactSql('pts.value');
        $sql = '';
        $params = [];
        foreach ($terms as $i => $term) {
            // INSTR never interprets the search term as a LIKE pattern.
            $sql .= " AND (INSTR($fields, :word$i) > 0 OR EXISTS (
                SELECT 1 FROM product_technical_specs pts
                WHERE pts.product_id = p.id AND INSTR($spec, :spec$i) > 0
            ))";
            $params['word' . $i] = $term;
            $params['spec' . $i] = $term;
        }
        return [$sql, $params];
    }

    public static function orderBy(?string $query, array &$params): string
    {
        $key = self::compact(trim((string) $query));
        if ($key === '') {
            return ' ORDER BY p.id DESC';
        }

        $params['exactCode'] = $key;
        $params['exactModel'] = $key;
        return ' ORDER BY CASE WHEN ' . self::compactSql('pc.code') . ' = :exactCode THEN 0
                               WHEN ' . self::compactSql('m.name') . ' = :exactModel THEN 1 ELSE 2 END,
                          CASE WHEN p.stock > 0 AND p.price > 0 THEN 0 ELSE 1 END, p.id DESC';
    }
}
