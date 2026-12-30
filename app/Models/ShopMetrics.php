<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class ShopMetrics
{
    private static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
    }

    private static function publicBrowser(): bool
    {
        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $purpose = ($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ' ' . ($_SERVER['HTTP_PURPOSE'] ?? '');
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)
            || !preg_match('~(?:Mozilla|Opera)/[0-9]~i', $agent)
            || preg_match('/prefetch|prerender/i', $purpose)) {
            return false;
        }

        // Real browser actions include POST forms and sendBeacon requests accepting */*.
        return Visitor::shouldCountPageView(
            'product', 'GET', $agent, trim($accept) === '*/*' ? 'text/html' : $accept,
            !empty($_SESSION['admin_user_id'])
        );
    }

    public static function record(string $event, int $productId = 0): void
    {
        $valid = match ($event) {
            'view_item', 'add_to_cart' => $productId > 0,
            'no_results' => $productId === 0,
            'whatsapp_click', 'begin_checkout' => $productId >= 0,
            default => false,
        };
        if (!$valid || $productId > 2147483647 || !self::publicBrowser()) {
            return;
        }

        try {
            // Each event increments a single row atomically. A stale product link cannot create a new ID.
            $values = $productId === 0
                ? 'VALUES (:day, :event, 0, 1)'
                : 'SELECT :day, :event, p.id, 1 FROM products p WHERE p.id = :product';
            $sql = 'INSERT INTO daily_shop_metrics (metric_date, event_name, product_id, event_count) '
                . $values . ' ON DUPLICATE KEY UPDATE event_count = event_count + 1';
            $stmt = Database::connection(App::config())->prepare($sql);
            $params = ['day' => self::today()->format('Y-m-d'), 'event' => $event];
            if ($productId > 0) {
                $params['product'] = $productId;
            }
            $stmt->execute($params);
        } catch (Throwable) {
            // An absent migration or a database error must never interrupt the shopping flow.
        }
    }

    /**
     * Istanbul calendar days including today. Row 0 holds non-product events.
     * Paid orders are distinct per product. An order containing several products appears on each.
     * @return list<array{product_id:int, part_code:string, view_item:int, add_to_cart:int, whatsapp_click:int, begin_checkout:int, no_results:int, paid:int}>
     */
    public static function recent(): array
    {
        try {
            $today = self::today();
            $start = $today->modify('-27 days')->format('Y-m-d');
            $end = $today->modify('+1 day')->format('Y-m-d');

            // Aggregate order lines and events separately to avoid multiplying counters on joins.
            $sql = <<<'SQL'
                SELECT c.product_id, COALESCE(c.part_code, '') AS part_code,
                       COALESCE(e.view_item, 0) AS view_item,
                       COALESCE(e.add_to_cart, 0) AS add_to_cart,
                       COALESCE(e.whatsapp_click, 0) AS whatsapp_click,
                       COALESCE(e.begin_checkout, 0) AS begin_checkout,
                       COALESCE(e.no_results, 0) AS no_results,
                       COALESCE(s.paid, 0) AS paid
                  FROM (
                      SELECT 0 AS product_id, '' AS part_code
                      UNION ALL
                      SELECT p.id, pc.code FROM products p LEFT JOIN part_codes pc ON pc.id = p.part_code_id
                  ) c
                  LEFT JOIN (
                      SELECT product_id,
                             SUM(CASE WHEN event_name = 'view_item' THEN event_count ELSE 0 END) AS view_item,
                             SUM(CASE WHEN event_name = 'add_to_cart' THEN event_count ELSE 0 END) AS add_to_cart,
                             SUM(CASE WHEN event_name = 'whatsapp_click' THEN event_count ELSE 0 END) AS whatsapp_click,
                             SUM(CASE WHEN event_name = 'begin_checkout' THEN event_count ELSE 0 END) AS begin_checkout,
                             SUM(CASE WHEN event_name = 'no_results' THEN event_count ELSE 0 END) AS no_results
                        FROM daily_shop_metrics
                       WHERE metric_date >= :first_day AND metric_date < :after_last_day
                       GROUP BY product_id
                  ) e ON e.product_id = c.product_id
                  LEFT JOIN (
                      SELECT i.product_id, COUNT(DISTINCT o.id) AS paid
                        FROM orders o JOIN order_items i ON i.order_id = o.id
                       WHERE o.status = 'paid' AND o.paid_at >= :start AND o.paid_at < :end
                       GROUP BY i.product_id
                  ) s ON s.product_id = c.product_id
                 ORDER BY (c.product_id = 0) DESC, view_item DESC, c.product_id ASC
                SQL;
            $stmt = Database::connection(App::config())->prepare($sql);
            $stmt->execute(['first_day' => $start, 'after_last_day' => $end, 'start' => $start, 'end' => $end]);
            $rows = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                foreach ($row as $key => $value) {
                    if ($key !== 'part_code') {
                        $row[$key] = (int) $value;
                    }
                }
                $rows[] = $row;
            }
            return $rows;
        } catch (Throwable) {
            return [];
        }
    }
}
