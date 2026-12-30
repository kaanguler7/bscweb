<?php

namespace App\Models;

use App\Core\App;
use App\Core\Database;
use App\Support\ProductCode;
use App\Support\ProductSearch;
use App\Support\ProductSeo;
use PDO;
use RuntimeException;
use Throwable;

final class Product
{
    private const CATALOG_FROM = ' FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN brands b ON b.id = p.brand_id
                LEFT JOIN product_models m ON m.id = p.model_id
                LEFT JOIN part_codes pc ON pc.id = p.part_code_id';

    public const KDV_RATE = 0.20;

    private static function pdo(): PDO
    {
        return Database::connection(App::config());
    }

    private static function isSqlSrv(): bool
    {
        return Database::isSqlSrv();
    }

    private static function baseSelect(): string
    {
        return 'SELECT p.*, c.name AS category_name, b.name AS brand, m.name AS model, pc.code AS part_code'
            . self::CATALOG_FROM;
    }

    public static function all(): array
    {
        $sql = self::baseSelect() . ' ORDER BY p.id DESC';
        return self::pdo()->query($sql)->fetchAll();
    }

    public static function sitemapEntries(int $limit = 50000): array
    {
        $limit = max(1, min(50000, $limit));
        $pdo = self::pdo();
        // Convert MySQL DATETIME in the same session time zone that writes CURRENT_TIMESTAMP.
        // SQLite CURRENT_TIMESTAMP already uses UTC, and SQLite has no UNIX_TIMESTAMP function.
        $dates = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'UNIX_TIMESTAMP(created_at) AS created_epoch, UNIX_TIMESTAMP(updated_at) AS updated_epoch'
            : 'created_at, updated_at';
        $columns = 'id, category_id, image_path, ' . $dates;
        $sql = self::isSqlSrv()
            ? "SELECT TOP(:limit) $columns FROM products ORDER BY id DESC"
            : "SELECT $columns FROM products ORDER BY id DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function latest(int $limit = 4): array
    {
        if (self::isSqlSrv()) {
            $sql = self::baseSelect() . ' ORDER BY p.id DESC OFFSET 0 ROWS FETCH NEXT :limit ROWS ONLY';
        } else {
            $sql = self::baseSelect() . ' ORDER BY p.id DESC LIMIT :limit';
        }
        $stmt = self::pdo()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        if (self::isSqlSrv()) {
            $sql = 'SELECT TOP 1 p.*, c.name AS category_name, b.name AS brand, m.name AS model, pc.code AS part_code
                    FROM products p
                    LEFT JOIN categories c ON c.id = p.category_id
                    LEFT JOIN brands b ON b.id = p.brand_id
                    LEFT JOIN product_models m ON m.id = p.model_id
                    LEFT JOIN part_codes pc ON pc.id = p.part_code_id
                    WHERE p.id = :id';
        } else {
            $sql = self::baseSelect() . ' WHERE p.id = :id LIMIT 1';
        }
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch();

        if ($product === false) {
            return null;
        }

        $technicalRows = self::technicalRows((int) $product['id']);
        $technicalMap = [];
        foreach ($technicalRows as $row) {
            $technicalMap[(string) $row['code']] = (string) $row['value'];
        }

        $product['technical'] = $technicalMap;
        $product['technical_rows'] = $technicalRows;

        return $product;
    }

    private static function catalogWhere(?string $query, ?int $categoryId, array $brands, bool $inStockOnly): array
    {
        [$search, $params] = ProductSearch::condition($query);
        $where = ' WHERE 1=1' . $search;
        if ($categoryId !== null) {
            [$clause, $categoryParams] = self::categoryInClause($categoryId, 'cat');
            $where .= $clause;
            $params += $categoryParams;
        }

        $placeholders = [];
        foreach (array_values($brands) as $i => $brand) {
            if (is_string($brand) && trim($brand) !== '') {
                $placeholders[] = ':brand' . $i;
                $params['brand' . $i] = trim($brand);
            }
        }
        if ($placeholders !== []) {
            $where .= ' AND b.name IN (' . implode(',', $placeholders) . ')';
        }
        if ($inStockOnly) {
            $where .= ' AND p.stock > 0';
        }
        return [$where, $params];
    }

    public static function filter(?string $query, ?int $categoryId, array $brands = [], bool $inStockOnly = false): array
    {
        [$where, $params] = self::catalogWhere($query, $categoryId, $brands, $inStockOnly);
        $sql = self::baseSelect() . $where . ProductSearch::orderBy($query, $params);
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Katalog filtreleme ve sayfalama
     * @return array{items: array, total: int, page: int, perPage: int, totalPages: int}
     */
    public static function filterPaginated(?string $query, ?int $categoryId, array $brands = [], bool $inStockOnly = false, int $page = 1, int $perPage = 15): array
    {
        [$where, $params] = self::catalogWhere($query, $categoryId, $brands, $inStockOnly);
        $countSql = 'SELECT COUNT(*)' . self::CATALOG_FROM . $where;
        $countStmt = self::pdo()->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page < 1) $page = 1;
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $sql = self::baseSelect() . $where . ProductSearch::orderBy($query, $params);
        $sql .= self::isSqlSrv() ? ' OFFSET :offset ROWS FETCH NEXT :limit ROWS ONLY' : ' LIMIT :limit OFFSET :offset';

        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public static function brandFacets(?int $categoryId, ?string $query = null, bool $inStockOnly = false): array
    {
        [$where, $params] = self::catalogWhere($query, $categoryId, [], $inStockOnly);
        $sql = 'SELECT b.name AS brand, COUNT(*) AS total' . self::CATALOG_FROM . $where
            . ' AND b.name IS NOT NULL GROUP BY b.name ORDER BY b.name ASC';
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        $facets = [];
        foreach ($stmt->fetchAll() as $row) {
            $facets[] = [
                'brand' => (string) $row['brand'],
                'count' => (int) $row['total'],
            ];
        }

        return $facets;
    }

    public static function create(array $data): int
    {
        $data = self::validatedWriteData($data);
        $pdo = self::pdo();
        $ownsTransaction = !$pdo->inTransaction();

        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $brandId = self::ensureBrandId($data['brand']);
            $modelId = self::ensureModelId($data['model'], $brandId);
            $partCodeId = self::ensurePartCodeId($data['part_code']);

            if (self::isSqlSrv()) {
                $sql = 'INSERT INTO products (name, description, category_id, brand_id, model_id, part_code_id, price, stock, image_path, created_at, updated_at)
                        VALUES (:name, :description, :category_id, :brand_id, :model_id, :part_code_id, :price, :stock, :image_path, GETDATE(), GETDATE())';
            } else {
                $sql = 'INSERT INTO products (name, description, category_id, brand_id, model_id, part_code_id, price, stock, image_path, created_at, updated_at)
                        VALUES (:name, :description, :category_id, :brand_id, :model_id, :part_code_id, :price, :stock, :image_path, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)';
            }
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':description', $data['description'], $data['description'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
            $stmt->bindValue(':model_id', $modelId, $modelId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':part_code_id', $partCodeId, PDO::PARAM_INT);
            $stmt->bindValue(':price', $data['price']);
            $stmt->bindValue(':stock', $data['stock'], PDO::PARAM_INT);
            $stmt->bindValue(':image_path', $data['image_path']);
            $stmt->execute();

            $id = (int) $pdo->lastInsertId();
            self::saveTechnicalValues($id, $data['technical']);

            if ($ownsTransaction) {
                $pdo->commit();
            }

            return $id;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function update(int $id, array $data): void
    {
        $data = self::validatedWriteData($data);
        $pdo = self::pdo();
        $ownsTransaction = !$pdo->inTransaction();

        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $brandId = self::ensureBrandId($data['brand']);
            $modelId = self::ensureModelId($data['model'], $brandId);
            $partCodeId = self::ensurePartCodeId($data['part_code']);

            if (self::isSqlSrv()) {
                $sql = 'UPDATE products SET
                            name = :name,
                            description = :description,
                            category_id = :category_id,
                            brand_id = :brand_id,
                            model_id = :model_id,
                            part_code_id = :part_code_id,
                            price = :price,
                            stock = :stock,
                            image_path = :image_path,
                            updated_at = GETDATE()
                        WHERE id = :id';
            } else {
                $sql = 'UPDATE products SET
                            name = :name,
                            description = :description,
                            category_id = :category_id,
                            brand_id = :brand_id,
                            model_id = :model_id,
                            part_code_id = :part_code_id,
                            price = :price,
                            stock = :stock,
                            image_path = :image_path,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = :id';
            }
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':description', $data['description'], $data['description'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':brand_id', $brandId, PDO::PARAM_INT);
            $stmt->bindValue(':model_id', $modelId, $modelId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':part_code_id', $partCodeId, PDO::PARAM_INT);
            $stmt->bindValue(':price', $data['price']);
            $stmt->bindValue(':stock', $data['stock'], PDO::PARAM_INT);
            $stmt->bindValue(':image_path', $data['image_path']);
            $stmt->execute();

            self::saveTechnicalValues($id, $data['technical']);

            if ($ownsTransaction) {
                $pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function delete(int $id): void
    {
        $stmt = self::pdo()->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Check only on admin writes. Different models can legitimately share a printed board code. */
    public static function checkListing(array $data, ?array $current = null): array
    {
        $code = ProductSearch::compact($data['part_code']);
        $model = ProductSearch::compact((string) $data['model']);
        $brand = ProductSearch::compact($data['brand']);
        $sameListing = $current !== null
            && $code === ProductSearch::compact(ProductSeo::primaryCode($current))
            && $model === ProductSearch::compact((string) $current['model'])
            && $brand === ProductSearch::compact((string) $current['brand']);
        $description = trim((string) $data['description']);
        $notes = [];
        if ($model === '') {
            $notes[] = 'TV modeli biliniyorsa ürün bilgilerine ekleyin.';
        }
        if ($description === '' || strcasecmp($description, $data['name']) === 0) {
            $notes[] = 'Açıklamaya etiketteki ek kodu veya bu parçayı ayırt eden bir ayrıntıyı yazın.';
        }
        // Compare primary codes in PHP so legacy comma-separated values use the storefront rules.
        $stmt = self::pdo()->prepare(
            'SELECT p.id, pc.code AS part_code, m.name AS model, b.name AS brand,
                CASE WHEN LOWER(TRIM(p.description)) = LOWER(:description) THEN 1 ELSE 0 END AS repeated'
            . self::CATALOG_FROM . ' WHERE p.id <> :id'
        );
        $stmt->execute(['description' => $description, 'id' => (int) ($current['id'] ?? 0)]);
        while ($row = $stmt->fetch()) {
            $id = (int) $row['id'];
            if ($description !== '' && (int) $row['repeated'] === 1) {
                $notes['copy'] ??= "Açıklama $id numaralı ilanla aynı. Bu ürüne özgü ayrıntıları ekleyin.";
            }
            if ($sameListing || $code !== ProductSearch::compact(ProductSeo::primaryCode($row))) {
                continue;
            }
            $otherModel = ProductSearch::compact((string) $row['model']);
            if ($model === '' || $otherModel === '' || ($model === $otherModel && $brand === ProductSearch::compact((string) $row['brand']))) {
                throw new RuntimeException("Bu kod $id numaralı ilanda kayıtlı. Aynı ürün için stoğu güncelleyin. Farklı ürünler için iki ilanın marka ve modelini kontrol edin.");
            }
            $notes['shared'] ??= "Aynı ana kod $id numaralı ilanda farklı bir modelle kayıtlı. İki parçayı ayıran etiket bilgilerini kontrol edin.";
        }
        return array_values($notes);
    }

    public static function technicalDefinitions(): array
    {
        $stmt = self::pdo()->query('SELECT id, code, label FROM technical_spec_definitions ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    // --- KDV Hesaplama Metodlari ---

    public static function priceFormatted(float $price): string
    {
        return number_format($price, 2, ',', '.') . ' TL';
    }

    public static function priceWithKdv(float $price): float
    {
        return round($price * (1 + self::KDV_RATE), 2);
    }

    public static function kdvAmount(float $price): float
    {
        return round($price * self::KDV_RATE, 2);
    }

    public static function priceWithKdvFormatted(float $price): string
    {
        return number_format(self::priceWithKdv($price), 2, ',', '.') . ' TL';
    }

    public static function kdvFormatted(float $price): string
    {
        return number_format(self::kdvAmount($price), 2, ',', '.') . ' TL';
    }

    // --- Admin Sayfalama + Arama ---

    /**
     * Admin ürün listesi: sayfalama + arama desteği (MSSQL uyumlu)
     * @return array{items: array, total: int, page: int, perPage: int, totalPages: int}
     */
    public static function adminPaginated(int $page = 1, int $perPage = 20, string $search = ''): array
    {
        $where = '';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where = ' WHERE (
                p.name LIKE :s1
                OR COALESCE(b.name, \'\') LIKE :s2
                OR COALESCE(m.name, \'\') LIKE :s3
                OR COALESCE(pc.code, \'\') LIKE :s4
            )';
            $params['s1'] = $like;
            $params['s2'] = $like;
            $params['s3'] = $like;
            $params['s4'] = $like;
        }

        // Toplam sayı
        $countSql = 'SELECT COUNT(*) FROM products p
                     LEFT JOIN brands b ON b.id = p.brand_id
                     LEFT JOIN product_models m ON m.id = p.model_id
                     LEFT JOIN part_codes pc ON pc.id = p.part_code_id' . $where;
        $countStmt = self::pdo()->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page < 1) $page = 1;
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        // Ürünleri çek
        if (self::isSqlSrv()) {
            $sql = self::baseSelect() . $where . ' ORDER BY p.id DESC OFFSET :offset ROWS FETCH NEXT :limit ROWS ONLY';
        } else {
            $sql = self::baseSelect() . $where . ' ORDER BY p.id DESC LIMIT :limit OFFSET :offset';
        }

        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    // --- Envanter Arama ---

    public static function searchInventory(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return self::all();
        }

        $like = '%' . $term . '%';
        $sql = self::baseSelect() . ' WHERE (
            p.name LIKE :q1
            OR COALESCE(pc.code, \'\') LIKE :q2
            OR COALESCE(b.name, \'\') LIKE :q3
            OR COALESCE(m.name, \'\') LIKE :q4
        ) ORDER BY p.name ASC';

        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like]);
        return $stmt->fetchAll();
    }

    /**
     * Envanter arama + sayfalama (MSSQL uyumlu)
     * @return array{items: array, total: int, page: int, perPage: int, totalPages: int}
     */
    public static function searchInventoryPaginated(string $term = '', int $page = 1, int $perPage = 20): array
    {
        $where = '';
        $params = [];

        $term = trim($term);
        if ($term !== '') {
            $like = '%' . $term . '%';
            $where = ' WHERE (
                p.name LIKE :q1
                OR COALESCE(pc.code, \'\') LIKE :q2
                OR COALESCE(b.name, \'\') LIKE :q3
                OR COALESCE(m.name, \'\') LIKE :q4
            )';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $countSql = 'SELECT COUNT(*) FROM products p
                     LEFT JOIN brands b ON b.id = p.brand_id
                     LEFT JOIN product_models m ON m.id = p.model_id
                     LEFT JOIN part_codes pc ON pc.id = p.part_code_id' . $where;
        $countStmt = self::pdo()->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page < 1) $page = 1;
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        if (self::isSqlSrv()) {
            $sql = self::baseSelect() . $where . ' ORDER BY p.name ASC OFFSET :offset ROWS FETCH NEXT :limit ROWS ONLY';
        } else {
            $sql = self::baseSelect() . $where . ' ORDER BY p.name ASC LIMIT :limit OFFSET :offset';
        }

        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public static function suggestions(string $term, int $limit = 12): array
    {
        $term = trim($term);
        $key = ProductSearch::compact($term);
        if ($limit < 1 || mb_strlen($key, 'UTF-8') < 2) {
            return [];
        }

        // A single bounded query keeps suggestions in sync with the result page.
        [$where, $params] = self::catalogWhere($term, null, [], false);
        $sql = 'SELECT p.id, p.name, p.category_id, c.name AS category_name,
                       b.name AS brand, m.name AS model, pc.code AS part_code'
            . self::CATALOG_FROM . $where . ProductSearch::orderBy($term, $params) . ' LIMIT :limit';
        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $products = [];
        $groups = [];
        foreach ($stmt->fetchAll() as $row) {
            $part = trim((string) $row['part_code']);
            $category = ProductSeo::categoryLabel((string) $row['category_name']);
            $products[] = [
                'type' => 'Ürün',
                'title' => $part !== '' ? $part : $row['name'],
                'meta' => trim($row['brand'] . ' ' . $row['model'] . ' ' . $category),
                'url' => 'index.php?route=product&id=' . (int) $row['id'],
            ];

            foreach (['model' => 'Model', 'brand' => 'Marka', 'category_name' => 'Kategori'] as $field => $type) {
                $raw = trim((string) $row[$field]);
                $label = $field === 'category_name' ? $category : $raw;
                if (!str_starts_with(ProductSearch::compact($raw), $key)
                    && !str_starts_with(ProductSearch::compact($label), $key)) {
                    continue;
                }
                $url = $field === 'category_name'
                    ? 'index.php?route=products&category=' . (int) $row['category_id']
                    : 'index.php?route=products&q=' . rawurlencode($label);
                $groups[$url] = ['type' => $type, 'title' => $label, 'meta' => '', 'url' => $url];
            }
        }
        // Keep the first product first, even if the query also names a model.
        array_splice($products, 1, 0, array_slice(array_values($groups), 0, 3));
        return array_slice($products, 0, $limit);
    }

    private static function technicalRows(int $productId): array
    {
        $stmt = self::pdo()->prepare(
            'SELECT d.code, d.label, pts.value
             FROM product_technical_specs pts
             JOIN technical_spec_definitions d ON d.id = pts.spec_id
             WHERE pts.product_id = :product_id
             ORDER BY d.id ASC'
        );
        $stmt->execute(['product_id' => $productId]);

        return $stmt->fetchAll();
    }

    private static function saveTechnicalValues(int $productId, array $values): void
    {
        $definitions = self::technicalDefinitions();
        $codeToId = [];
        foreach ($definitions as $definition) {
            $codeToId[(string) $definition['code']] = (int) $definition['id'];
        }
        if (!isset($codeToId['alternate_code']) && trim((string) ($values['alternate_code'] ?? '')) !== '') {
            throw new RuntimeException('Diğer Kart Kodu alanı bulunamadı. Ek kodları ürün açıklamasına yazın.');
        }

        $deleteStmt = self::pdo()->prepare(
            'DELETE FROM product_technical_specs WHERE product_id = :product_id AND spec_id = :spec_id'
        );
        $insertStmt = self::pdo()->prepare(
            'INSERT INTO product_technical_specs (product_id, spec_id, value) VALUES (:product_id, :spec_id, :value)'
        );

        foreach ($codeToId as $code => $specId) {
            $value = self::cleanText($values[$code] ?? null);

            $deleteStmt->execute([
                'product_id' => $productId,
                'spec_id' => $specId,
            ]);

            if ($value !== null) {
                $insertStmt->execute([
                    'product_id' => $productId,
                    'spec_id' => $specId,
                    'value' => $value,
                ]);
            }
        }
    }

    private static function ensureBrandId(?string $name): ?int
    {
        if ($name === null) {
            return null;
        }

        if (self::isSqlSrv()) {
            $select = self::pdo()->prepare('SELECT TOP 1 id FROM brands WHERE LOWER(name) = LOWER(:name)');
        } else {
            $select = self::pdo()->prepare('SELECT id FROM brands WHERE LOWER(name) = LOWER(:name) LIMIT 1');
        }
        $select->execute(['name' => $name]);
        $existing = $select->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = self::pdo()->prepare('INSERT INTO brands (name) VALUES (:name)');
        $insert->execute(['name' => $name]);

        return (int) self::pdo()->lastInsertId();
    }

    private static function ensureModelId(?string $name, ?int $brandId): ?int
    {
        if ($name === null) {
            return null;
        }

        if ($brandId === null) {
            if (self::isSqlSrv()) {
                $select = self::pdo()->prepare('SELECT TOP 1 id FROM product_models WHERE brand_id IS NULL AND LOWER(name) = LOWER(:name)');
            } else {
                $select = self::pdo()->prepare('SELECT id FROM product_models WHERE brand_id IS NULL AND LOWER(name) = LOWER(:name) LIMIT 1');
            }
            $select->execute(['name' => $name]);
        } else {
            if (self::isSqlSrv()) {
                $select = self::pdo()->prepare('SELECT TOP 1 id FROM product_models WHERE brand_id = :brand_id AND LOWER(name) = LOWER(:name)');
            } else {
                $select = self::pdo()->prepare('SELECT id FROM product_models WHERE brand_id = :brand_id AND LOWER(name) = LOWER(:name) LIMIT 1');
            }
            $select->execute(['brand_id' => $brandId, 'name' => $name]);
        }

        $existing = $select->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = self::pdo()->prepare('INSERT INTO product_models (brand_id, name) VALUES (:brand_id, :name)');
        $insert->bindValue(':brand_id', $brandId, $brandId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $insert->bindValue(':name', $name);
        $insert->execute();

        return (int) self::pdo()->lastInsertId();
    }

    private static function ensurePartCodeId(string $code): int
    {
        $code = ProductCode::requireValid($code);

        if (self::isSqlSrv()) {
            $select = self::pdo()->prepare('SELECT TOP 1 id FROM part_codes WHERE LOWER(code) = LOWER(:code)');
        } else {
            $select = self::pdo()->prepare('SELECT id FROM part_codes WHERE LOWER(code) = LOWER(:code) LIMIT 1');
        }
        $select->execute(['code' => $code]);
        $existing = $select->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = self::pdo()->prepare('INSERT INTO part_codes (code) VALUES (:code)');
        $insert->execute(['code' => $code]);

        return (int) self::pdo()->lastInsertId();
    }

    private static function cleanText(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    /**
     * @return array{
     *   name: string,
     *   category_id: int,
     *   brand: string,
     *   model: ?string,
     *   part_code: string,
     *   price: float,
     *   stock: int,
     *   image_path: string,
     *   technical: array<string, mixed>
     * }
     */
    private static function validatedWriteData(array $data): array
    {
        $name = self::cleanText($data['name'] ?? null);
        $description = self::cleanText($data['description'] ?? null);
        $brand = self::cleanText($data['brand'] ?? null);
        $model = self::cleanText($data['model'] ?? null);
        $partCode = ProductCode::requireValid($data['part_code'] ?? null);
        $categoryId = (int) ($data['category_id'] ?? 0);
        $price = (float) ($data['price'] ?? 0);
        $stock = (int) ($data['stock'] ?? -1);
        $imagePath = self::cleanText($data['image_path'] ?? null);
        $technical = isset($data['technical']) && is_array($data['technical']) ? $data['technical'] : [];

        if ($name === null || mb_strlen($name, 'UTF-8') > 180) {
            throw new RuntimeException('Ürün adı zorunludur ve en fazla 180 karakter olabilir.');
        }
        if ($description !== null && mb_strlen($description, 'UTF-8') > 5000) {
            throw new RuntimeException('Ürün açıklaması en fazla 5000 karakter olabilir.');
        }
        if ($brand === null || mb_strlen($brand, 'UTF-8') > 120) {
            throw new RuntimeException('Marka zorunludur ve en fazla 120 karakter olabilir.');
        }
        if ($model !== null && mb_strlen($model, 'UTF-8') > 160) {
            throw new RuntimeException('Model en fazla 160 karakter olabilir.');
        }
        if ($categoryId <= 0) {
            throw new RuntimeException('Kategori zorunludur.');
        }
        if ($price <= 0) {
            throw new RuntimeException('Yayınlanan ürünün fiyatı 0 TL olamaz.');
        }
        if ($stock < 0) {
            throw new RuntimeException('Stok 0 veya daha büyük olmalıdır.');
        }
        if ($imagePath === null) {
            throw new RuntimeException('Ürün fotoğrafı zorunludur.');
        }

        return [
            'name' => $name,
            'description' => $description,
            'category_id' => $categoryId,
            'brand' => $brand,
            'model' => $model,
            'part_code' => $partCode,
            'price' => $price,
            'stock' => $stock,
            'image_path' => $imagePath,
            'technical' => $technical,
        ];
    }

    private static function categoryInClause(int $categoryId, string $prefix): array
    {
        $categoryIds = [$categoryId, ...Category::descendantIds($categoryId)];
        $placeholders = [];
        $params = [];
        foreach ($categoryIds as $idx => $id) {
            $key = ':' . $prefix . $idx;
            $placeholders[] = $key;
            $params[ltrim($key, ':')] = $id;
        }

        return [' AND p.category_id IN (' . implode(',', $placeholders) . ')', $params];
    }
}

