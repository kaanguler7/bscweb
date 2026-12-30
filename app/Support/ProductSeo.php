<?php

namespace App\Support;

final class ProductSeo
{
    private const SITE_SUFFIX = ' | BSC Elektronik';

    // Previously published, unique merchant identifiers from the 2026-12-30 catalogue.
    // Never derive new SKUs from a potentially shared or mutable manufacturer number.
    private const LEGACY_SKUS = [
        1 => '715G8132-M01-B00-005T', 4 => '17IPS62', 5 => '17MB211S', 7 => '17IPS20',
        8 => '17MB120', 9 => 'S100FAPC2LV0.2', 10 => 'SST320_4UA01', 11 => 'BN44-00438C',
        12 => 'BN41-01751A', 13 => 'BN96-17116L', 14 => '17-INV02-4', 16 => '17PW20.1',
        17 => '17MB12-2', 18 => 'V460HJ1-C01', 19 => 'BN44-00422A', 20 => 'BN94-05074A',
        21 => 'BN96-17116G', 22 => '715G6353-P01-001-002H', 23 => '715G6165-M02-000-005N',
        25 => '17MB211', 26 => '715G5784-M0A-000-005K', 27 => '715G5246-P01-000-002S',
        29 => '17IPS71', 30 => '6870C-0469A', 31 => 'hv6500ub_f70_v00', 32 => '17MB180E',
        33 => '17IPS72', 35 => '17MB110S', 36 => 'BN94-06149Y', 37 => 'BN44-00523B',
        38 => 'BN41-01790C', 39 => '6632L-0520A', 40 => '17PW26-4', 43 => '1-881-019-13',
        44 => '1-880-417-11', 45 => 'TP.MS3463S.PB801', 46 => 'Z02190R-5', 47 => 'DNUR-A60',
        48 => 'APP125AM', 49 => 'WCU507R-1', 50 => 'DPS139DP', 51 => 'E159315',
        53 => 'BN44-00472A', 54 => 'BN9404900P', 55 => 'ELMT6886-FG95', 56 => 'BN4400645A',
        57 => '50T11-C02', 58 => 'BN4400804A', 59 => 'BN9409121M',
    ];

    public static function sku(array $product): string
    {
        $id = (int) $product['id'];
        return self::LEGACY_SKUS[$id] ?? 'BSC-' . $id;
    }

    public static function primaryCode(array $product): string
    {
        return ProductCode::firstIdentifier(
            $product['part_code'] ?? null,
            $product['technical']['supplier_code'] ?? null,
            $product['technical']['part_number'] ?? null
        ) ?? '';
    }

    public static function categoryLabel(string $name): string
    {
        $key = mb_strtolower(str_replace(['İ', 'ı'], 'i', trim($name)), 'UTF-8');
        return match ($key) {
            'main board', 'mainboard', 'ana kart' => 'Anakart',
            'power board' => 'Besleme Kartı',
            'tcon bord', 'tcon board', 't-con board' => 'T-Con Kartı',
            'inverter board' => 'İnverter Kartı',
            'tv kablo' => 'TV Kablosu',
            'flex kablo' => 'Flex Kablo',
            'tuş takimlari' => 'Tuş Takımı',
            'tv wifi kartlari', 'tv wi-fi kartlari' => 'Wi-Fi Kartı',
            'tv panelleri' => 'TV Paneli',
            'tv stant ayaği' => 'TV Stand Ayağı',
            default => trim($name),
        };
    }

    /** @return array{string, string} */
    public static function categoryPage(string $name): array
    {
        return match (self::categoryLabel($name)) {
            'Anakart' => ['TV Anakartları (Main Board)', 'TV anakartlarını marka, model ve kart koduyla bulun. Aynı televizyon modelinde farklı anakartlar olabilir. Kart etiketiyle birlikte panel kodunu kontrol edin.'],
            'Besleme Kartı' => ['TV Besleme Kartları (Power Board)', 'TV güç kartlarını parça koduna göre karşılaştırın. Besleme kartının üzerindeki tam kodu, revizyonu ve soket yerleşimini kontrol edin.'],
            'T-Con Kartı' => ['TV T-Con Kartları', 'T-Con kartı seçerken televizyon modelinin yanı sıra panel etiketi, kart numarası ve flex kablo bağlantılarını karşılaştırın.'],
            'İnverter Kartı' => ['TV İnverter Kartları', 'İnverter kartındaki baskı kodunu ve sürüm bilgisini bulun. Bağlantı noktalarını ürün fotoğrafıyla karşılaştırın.'],
            'TV Kablosu' => ['TV Bağlantı Kabloları', 'TV bağlantı kablolarını marka ve parça koduyla inceleyin. Kablonun iki ucundaki bağlantı tipini ve kontak yönünü kontrol edin.'],
            'Flex Kablo' => ['TV Flex Kabloları', 'Flex kablo üzerindeki baskıyı son karakterine kadar karşılaştırın. Kablo genişliğini, uç yönünü ve kontak dizilimini kontrol edin.'],
            'Tuş Takımı' => ['TV Tuş Takımları', 'Televizyon tuş kartını model ve parça koduna göre bulun. Tuş dizilimi, bağlantı soketi ve montaj noktalarını karşılaştırın.'],
            'Wi-Fi Kartı' => ['TV Wi-Fi Kartları', 'Televizyonun kablosuz ağ modülünü seçerken kart etiketini, anten bağlantısını ve soket tipini kontrol edin.'],
            '' => ['TV Yedek Parçaları', 'Anakart, besleme kartı, T-Con ve kabloları marka veya kodla arayın. Parça kodunu ve televizyon modelini ürün fotoğrafıyla karşılaştırın.'],
            default => [$name, $name . ' kategorisindeki TV yedek parçalarını marka, model ve parça koduna göre inceleyin.'],
        };
    }

    public static function displayName(array $product): string
    {
        $code = self::primaryCode($product);
        $name = self::clean($product['name'] ?? '');
        $category = self::categoryLabel((string) ($product['category_name'] ?? ''));
        if ($code === '') {
            return $name;
        }
        if ($category === '' || (empty($product['brand']) && empty($product['model']))) {
            if ($name === '' || mb_stripos($name, $code, 0, 'UTF-8') === 0) {
                return $name !== '' ? $name : $code;
            }
            return $code . ' ' . $name;
        }

        // Use the hyphenated printing already in the listing only for an exact code match.
        if (preg_match('/^(?:' . preg_quote($code, '/') . ',\s*)?([a-z0-9]+(?:-[a-z0-9]+)+)(?:[\s,]|$)/i', $name, $match)
            && strcasecmp(str_replace('-', '', $match[1]), $code) === 0) {
            $code = $match[1];
        }

        return implode(' ', self::uniqueNonEmpty([
            $code, $product['brand'] ?? '', $product['model'] ?? '', $category,
        ]));
    }

    public static function pageTitle(array $product): string
    {
        $name = self::displayName($product) ?: 'TV Yedek Parça';
        // Never cut through a model or revision code to fit a character target.
        if (mb_strlen($name . self::SITE_SUFFIX, 'UTF-8') > 70) {
            return $name;
        }

        return $name . self::SITE_SUFFIX;
    }

    private static function comparisonTip(array $product): string
    {
        return match (self::categoryLabel((string) ($product['category_name'] ?? ''))) {
            'Anakart' => 'Kart etiketini, panel kodunu ve soketlerin yerini kendi anakartınızla karşılaştırın.',
            'Besleme Kartı' => 'Besleme kartındaki tam kodu, revizyonu ve güç soketlerinin yerini karşılaştırın.',
            'T-Con Kartı' => 'Panel etiketini, T-Con kodunu ve flex bağlantılarını kontrol edin.',
            'İnverter Kartı' => 'İnverterin sürümünü ve bağlantı noktalarını kendi kartınızla karşılaştırın.',
            'Flex Kablo', 'TV Kablosu' => 'Kablo üzerindeki son karakteri, uç yönünü ve bağlantı düzenini karşılaştırın.',
            'Wi-Fi Kartı' => 'Modül kodunu ve anten bağlantılarını kendi kartınızla karşılaştırın.',
            'Tuş Takımı' => 'Tuş dizilimini ve bağlantı soketinin yerini karşılaştırın.',
            default => 'Parça kodunu ve bağlantı noktalarını kendi parçanızla karşılaştırın.',
        };
    }

    // Replace only the old generated template, retaining manually written product copy.
    public static function productDescription(array $product): string
    {
        $original = trim((string) ($product['description'] ?? ''));
        if ($original !== '' && !preg_match('/^[^\n]+ kodlu [^\n]+ ilanı\. İlan adındaki diğer bilgiler: (.+)\. [^.]+fotoğrafla karşılaştırın\.$/u', $original, $matches)) {
            return $original;
        }

        $name = self::displayName($product);
        $details = $matches[1] ?? ($product['name'] ?? '');
        $references = [];
        // Keep secondary identifiers from the listing without inferring compatibility.
        $segments = preg_split('/\s*[,;|]+\s*/u', $details) ?: [];
        if ($original === '' && !empty($product['technical']['alternate_code'])) {
            $segments = array_merge(
                preg_split('/\s*[,;|]+\s*/u', $product['technical']['alternate_code']) ?: [],
                $segments
            );
        }
        $seen = preg_split('/[\s,]+/u', mb_strtolower($name . ' ' . self::primaryCode($product), 'UTF-8')) ?: [];
        foreach ($segments as $segment) {
            // Quote a continuous fragment so that "V14 42 DRD TM120" and "49VLX 7810BP" remain intact.
            $words = explode(' ', self::clean($segment));
            $start = null;
            foreach ($words as $position => $word) {
                if (preg_match('~^(?=.*[0-9])[a-z0-9][a-z0-9._/:-]*$~iD', $word) && !in_array(strtolower($word), $seen, true)) {
                    $start ??= $position;
                    $end = $position;
                }
            }
            if ($start !== null) {
                if (preg_match('/^[A-Z]$/D', $words[$end + 1] ?? '')) {
                    $end++;
                }
                $value = implode(' ', array_slice($words, $start, $end - $start + 1));
                if (strlen($value) >= 4) {
                    $references[strtolower($value)] = $value;
                }
            }
        }

        $lead = $name . '.';
        if ($references) {
            $lead .= ' Ürün kaydında ' . implode(', ', $references) . (count($references) === 1
                ? ' bilgisi de yer alıyor.' : ' bilgileri de yer alıyor.');
        }

        return $lead . "\n" . self::comparisonTip($product);
    }

    public static function metaDescription(array $product): string
    {
        $description = self::productDescription($product);
        $text = self::clean($description);
        if ($text !== '' && mb_strlen($text, 'UTF-8') <= 160) {
            return $text;
        }

        // Keep the complete identifying paragraph. Punctuation often belongs to a part number.
        $lead = self::clean(explode("\n", $description, 2)[0]);
        if (mb_strlen($lead, 'UTF-8') >= 45 && mb_strlen($lead, 'UTF-8') <= 160) {
            return $lead;
        }

        $title = self::displayName($product);
        foreach (['alternate_code', 'supplier_code', 'part_number', 'tv_panel_model'] as $field) {
            $code = self::clean($product['technical'][$field] ?? '');
            if ($code === '' || $code === '-' || mb_stripos($title, $code, 0, 'UTF-8') !== false) {
                continue;
            }
            $candidate = $title . '. ' . $code . ' kodunu ve bağlantıları ürün fotoğrafıyla karşılaştırın.';
            if (mb_strlen($candidate, 'UTF-8') <= 160) {
                return $candidate;
            }
        }
        $tip = self::comparisonTip($product);
        if (mb_strlen($title . '. ' . $tip, 'UTF-8') <= 160) {
            return $title . '. ' . $tip;
        }
        return self::primaryCode($product) . '. Parça kodunu kontrol edin.';
    }

    /** @return array<int, string> */
    public static function codes(array $product): array
    {
        $technical = isset($product['technical']) && is_array($product['technical']) ? $product['technical'] : [];
        $candidates = [self::primaryCode($product)];
        foreach (['part_number', 'supplier_code', 'alternate_code', 'tv_panel_model', 'known_brand_model'] as $key) {
            $candidates[] = $technical[$key] ?? '';
        }
        $candidates[] = $product['model'] ?? '';

        return array_slice(self::uniqueNonEmpty($candidates), 0, 24);
    }

    /** @return array<int, string> */
    private static function uniqueNonEmpty(array $values): array
    {
        $result = [];
        foreach ($values as $value) {
            $value = self::clean($value);
            if ($value === '' || $value === '-') {
                continue;
            }
            $result[mb_strtolower($value, 'UTF-8')] ??= $value;
        }
        return array_values($result);
    }

    private static function clean(mixed $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }
}
