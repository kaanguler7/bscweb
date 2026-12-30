<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

final class SearchController extends Controller
{
    public function suggest(): void
    {
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $suggestions = Product::suggestions($query, 12);

        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo json_encode([
            'query' => $query,
            'items' => $suggestions,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
