<?php

namespace App\Services;

use App\Models\BrandMasterProduct;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AISlipScannerService
{
    /**
     * Common Hindi plumbing dictionary mapping to standard catalog terms.
     */
    protected static array $hindiTerms = [
        'ब्रास एल्बो' => 'BRASS ELBOW',
        'ब्रास टी' => 'BRASS TEE',
        'रे टी' => 'REDUCER TEE',
        'हाफ बेन्ड' => 'HALF BEND',
        'हाफबेन्ड' => 'HALF BEND',
        'P ट्रेप' => 'P TRAP',
        'Pट्रेप' => 'P TRAP',
        'नाहनी ट्रेप' => 'NAHANI TRAP',
        'नाहनीट्रेप' => 'NAHANI TRAP',
        'फ्लस वाल' => 'BALL VALVE',
        'फ्लसवाल' => 'BALL VALVE',
        'काजू क्लीप' => 'PIPE CLIP',
        'काजूक्लीप' => 'PIPE CLIP',
        'साल्वेंट सीमेंट' => 'SOLVENT',
        'साल्वेंट' => 'SOLVENT',
        'टेफलान टेप' => 'TEFLON TAPE',
        'सेफलान टेप' => 'TEFLON TAPE',
        'टेफलान' => 'TEFLON TAPE',
        'सेफलान' => 'TEFLON TAPE',
        'स्टील खिल्ली' => 'STEEL NAIL',
        'खिल्ली' => 'STEEL NAIL',
        'पाइप' => 'PIPE',
        'एल्बो' => 'ELBOW',
        'साकेट' => 'SOCKET',
        'साकेत' => 'SOCKET',
        'बुस' => 'BUSH',
        'बेन्ड' => 'BEND',
        'साइफन' => 'P TRAP',
        'क्लीप' => 'PIPE CLIP',
        'केप' => 'END CAP',
        'वाल' => 'BALL VALVE',
        'टी' => 'TEE',
    ];

    /**
     * Standard Inch to Millimeter size conversion mapping.
     */
    protected static array $sizeMap = [
        '1 1/2' => '40',
        '1.5' => '40',
        '1-1/2' => '40',
        '1 1/4' => '32',
        '1.25' => '32',
        '1' => '25',
        '3/4' => '20',
        '0.75' => '20',
        '1/2' => '15',
        '0.5' => '15',
        '2' => '50',
        '2 1/2' => '65',
        '3' => '75',
        '4' => '110',
    ];

    /**
     * Parse raw text (from contractor slip or OCR) into structured quotation line items.
     */
    public function parseSlipText(string $rawText, ?int $sellerId = null): array
    {
        $lines = explode("\n", $rawText);
        $extractedItems = [];
        $customerName = null;
        $activeCategory = 'UPVC'; // Default plumbing category context

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || mb_strlen($line) < 2) {
                continue;
            }

            // 1. Detect Customer / Contractor Name header (e.g. D.P. SAHU)
            if (preg_match('/^[A-Z\s\.\-_]{3,}$/i', $line) && !preg_match('/(?:pipe|elbow|socket|tee|swr|upvc|cpvc|pvc)/i', $line)) {
                $customerName = trim($line);
                continue;
            }

            // 2. Category section switch (UPVC, SWR, CPVC, PVC)
            if (preg_match('/\b(UPVC|U-PVC)\b/i', $line)) {
                $activeCategory = 'UPVC';
            } elseif (preg_match('/\b(SWR|S\.W\.R)\b/i', $line)) {
                $activeCategory = 'SWR';
            } elseif (preg_match('/\b(CPVC|C-PVC)\b/i', $line)) {
                $activeCategory = 'CPVC';
            } elseif (preg_match('/\b(PVC|AGRI)\b/i', $line)) {
                $activeCategory = 'PVC';
            }

            $parsed = $this->extractItemSpecs($line, $activeCategory);
            if ($parsed) {
                $extractedItems[] = $parsed;
            }
        }

        // Cache seller's master sheet rows if available
        $masterRows = [];
        if ($sellerId) {
            $masterFile = storage_path("app/catalogs/master_sheets/seller_{$sellerId}_master.json");
            if (File::exists($masterFile)) {
                $masterData = json_decode(File::get($masterFile), true);
                $masterRows = $masterData['rows'] ?? [];
            }
        }

        // Match items against database & master catalog
        $matchedResults = [];
        $totalEstimated = 0.0;
        $totalMatchedCount = 0;

        foreach ($extractedItems as $item) {
            $match = $this->resolveProductMatch($item, $sellerId, $masterRows);

            if ($match && $match['is_matched']) {
                $unitPrice = floatval($match['unit_price']);
                $lineTotal = round($unitPrice * $item['quantity'], 2);
                $totalEstimated += $lineTotal;
                $totalMatchedCount++;

                $matchedResults[] = [
                    'item_name' => $item['raw_display'],
                    'detected_size' => $item['size_inch'] ?: ($item['size_mm'] ? $item['size_mm'] . 'mm' : 'Standard'),
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'is_matched' => true,
                    'matched_product_id' => $match['product_id'] ?? null,
                    'matched_product_code' => $match['product_code'] ?? null,
                    'matched_product_name' => $match['product_name'],
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'image' => $match['image'] ?? null,
                    'in_stock' => $match['in_stock'] ?? true,
                    'stock_quantity' => $match['stock_quantity'] ?? null,
                    'source' => $match['source'] ?? 'database',
                ];
            } else {
                $fallbackPrice = $this->estimateMarketPrice($item['raw_display']);
                $lineTotal = round($fallbackPrice * $item['quantity'], 2);
                $totalEstimated += $lineTotal;

                $matchedResults[] = [
                    'item_name' => $item['raw_display'],
                    'detected_size' => $item['size_inch'] ?: 'Standard',
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'is_matched' => false,
                    'matched_product_id' => null,
                    'matched_product_code' => 'CUSTOM',
                    'matched_product_name' => $item['item_type'] . ' (Custom Hardware Estimate)',
                    'unit_price' => $fallbackPrice,
                    'line_total' => $lineTotal,
                    'image' => null,
                    'in_stock' => true,
                    'stock_quantity' => null,
                    'source' => 'market_estimate',
                ];
            }
        }

        return [
            'customer_name' => $customerName,
            'total_items_detected' => count($matchedResults),
            'matched_in_store' => $totalMatchedCount,
            'total_estimated_amount' => round($totalEstimated, 2),
            'items' => $matchedResults,
        ];
    }

    /**
     * Extract structured attributes from a single line item.
     */
    protected function extractItemSpecs(string $text, string $activeCategory): ?array
    {
        $rawDisplay = trim($text);

        // 1. Quantity & Unit
        $qty = 1;
        $unit = 'pcs';
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:नग|nos|pcs|no|pkt|piece|पीस)\b/ui', $text, $qm)) {
            $qty = floatval($qm[1]);
            $unit = 'pcs';
            $text = str_replace($qm[0], ' ', $text);
        } elseif (preg_match('/(\d+)\s*(?:ग्राम|gm|g)\b/ui', $text, $qm)) {
            $qty = 1;
            $unit = $qm[1] . 'g';
            $text = str_replace($qm[0], ' ', $text);
        } elseif (preg_match('/(\d+)\s*पाव\b/ui', $text, $qm)) {
            $qty = floatval($qm[1]);
            $unit = '250g';
            $text = str_replace($qm[0], ' ', $text);
        } elseif (preg_match('/\b(\d+)\s*$/', $text, $qm)) {
            $qty = intval($qm[1]);
            $text = preg_replace('/\b' . $qm[1] . '\s*$/', ' ', $text);
        }

        // 2. Volume detection (e.g. 237 ml, 50 ml)
        $volume = null;
        if (preg_match('/(\d+)\s*(?:ml|एमएल)/i', $text, $vm)) {
            $volume = $vm[1] . 'ml';
            $text = str_replace($vm[0], ' ', $text);
        } elseif ($unit === '250g') {
            $volume = '250ml';
        }

        // 3. Multi-Size detection (e.g. 1 1/2" x 1", 1" x 1/2", 3" x 4")
        $sizeInch = null;
        $sizeMm = null;
        if (preg_match('/(1\s*1\/2|1\/2|3\/4|1|2|3|4)(?:\s*(?:"|inch|इंच))?\s*[\*xX]\s*(1\s*1\/2|1\/2|3\/4|1|2|3|4)(?:\s*(?:"|inch|इंच))?/i', $text, $multiSm)) {
            $s1 = trim($multiSm[1]);
            $s2 = trim($multiSm[2]);
            $mm1 = self::$sizeMap[$s1] ?? $s1;
            $mm2 = self::$sizeMap[$s2] ?? $s2;
            $sizeInch = "{$s1}\" x {$s2}\"";
            $sizeMm = "{$mm1}X{$mm2}";
            $text = str_replace($multiSm[0], ' ', $text);
        } elseif (preg_match('/(1\s*1\/2|1\s*1\/4|2\s*1\/2|1\/2|3\/4|1|2|3|4)(?:\s*(?:"|inch|इंच))?/i', $text, $singleSm)) {
            $s = trim($singleSm[1]);
            $sizeInch = $s . '"';
            $sizeMm = self::$sizeMap[$s] ?? $s;
            $text = str_replace($singleSm[0], ' ', $text);
        }

        // 4. Translate Hindi Plumbing Terminology
        $translatedType = null;
        foreach (self::$hindiTerms as $hindi => $eng) {
            if (mb_stripos($text, $hindi) !== false) {
                $translatedType = $eng;
                break;
            }
        }

        // English keywords fallback
        if (!$translatedType) {
            if (stripos($text, 'PIPE') !== false) $translatedType = 'PIPE';
            elseif (stripos($text, 'ELBOW') !== false) $translatedType = 'ELBOW';
            elseif (stripos($text, 'SOCKET') !== false || stripos($text, 'COUPLER') !== false) $translatedType = 'SOCKET';
            elseif (stripos($text, 'TEE') !== false) $translatedType = 'TEE';
            elseif (stripos($text, 'BEND') !== false) $translatedType = 'BEND';
            elseif (stripos($text, 'MTA') !== false) $translatedType = 'MTA';
            elseif (stripos($text, 'FTA') !== false) $translatedType = 'FTA';
            elseif (stripos($text, 'VALVE') !== false) $translatedType = 'BALL VALVE';
            elseif (stripos($text, 'TRAP') !== false) $translatedType = 'P TRAP';
            elseif (stripos($text, 'SOLVENT') !== false) $translatedType = 'SOLVENT';
            elseif (stripos($text, 'TAPE') !== false) $translatedType = 'TEFLON TAPE';
        }

        if (!$translatedType && empty($sizeMm)) {
            return null;
        }

        return [
            'raw_display' => $rawDisplay,
            'category' => $activeCategory,
            'item_type' => $translatedType ?: 'ITEM',
            'size_inch' => $sizeInch,
            'size_mm' => $sizeMm,
            'volume' => $volume,
            'quantity' => max(1, $qty),
            'unit' => $unit,
        ];
    }

    /**
     * Multi-Tier Catalog Resolver:
     * 1. Product & ProductVariant in DB
     * 2. Seller Master Catalog Sheet (JSON)
     * 3. BrandMasterProduct (Plasto Central Catalog)
     */
    protected function resolveProductMatch(array $item, ?int $sellerId, array $masterRows): ?array
    {
        // Tier 1: Search Live Product Database
        if ($sellerId) {
            $dbMatch = $this->searchProductDatabase($item, $sellerId);
            if ($dbMatch) {
                return $dbMatch;
            }
        }

        // Tier 2: Search Seller's Master Sheet Rows
        if (!empty($masterRows)) {
            $sheetMatch = $this->searchMasterSheet($item, $masterRows);
            if ($sheetMatch) {
                return $sheetMatch;
            }
        }

        // Tier 3: Search Central Brand Master Products (Plasto)
        $bmMatch = $this->searchBrandMasterCatalog($item);
        if ($bmMatch) {
            return $bmMatch;
        }

        return null;
    }

    /**
     * Search Live Products Table & Variants
     */
    protected function searchProductDatabase(array $item, int $sellerId): ?array
    {
        $type = $item['item_type'];
        $cat = $item['category'];
        $sizeMm = $item['size_mm'];

        $query = Product::where('user_id', $sellerId)->with('variants');

        if ($type === 'PIPE') {
            $query->where('name', 'like', "%{$cat}%")
                  ->where('name', 'like', '%PIPE%');
        } elseif ($type === 'ELBOW') {
            $query->where('name', 'like', '%ELBOW%')
                  ->where('name', 'not like', '%BRASS%');
        } elseif ($type === 'BRASS ELBOW') {
            $query->where('name', 'like', '%BRASS%')
                  ->where('name', 'like', '%ELBOW%');
        } elseif ($type === 'BRASS TEE') {
            $query->where('name', 'like', '%BRASS%')
                  ->where('name', 'like', '%TEE%');
        } elseif ($type === 'SOCKET') {
            $query->where(function($q) {
                $q->where('name', 'like', '%SOCKET%')
                  ->orWhere('name', 'like', '%COUPLER%');
            });
        } elseif ($type === 'TEE') {
            $query->where('name', 'like', '%TEE%')
                  ->where('name', 'not like', '%BRASS%')
                  ->where('name', 'not like', '%RED%');
        } elseif ($type === 'REDUCER TEE') {
            $query->where('name', 'like', '%TEE%')
                  ->where(function($q) {
                      $q->where('name', 'like', '%RED%')
                        ->orWhere('name', 'like', '%40%');
                  });
        } elseif ($type === 'BUSH') {
            $query->where(function($q) {
                $q->where('name', 'like', '%BUSH%')
                  ->orWhere('name', 'like', '%RED%');
            });
        } elseif ($type === 'BALL VALVE') {
            $query->where(function($q) {
                $q->where('name', 'like', '%VALVE%')
                  ->orWhere('name', 'like', '%BALL%');
            });
        } elseif ($type === 'SOLVENT') {
            $query->where('name', 'like', '%SOLVENT%');
        }

        $candidates = $query->take(10)->get();

        foreach ($candidates as $cand) {
            // Check Variants first if present
            if ($cand->variants && $cand->variants->isNotEmpty()) {
                foreach ($cand->variants as $var) {
                    $vName = strtoupper($var->variant_name . ' ' . $var->size);
                    if ($sizeMm && (str_contains($vName, $sizeMm . 'MM') || str_contains($vName, $sizeMm))) {
                        return [
                            'is_matched' => true,
                            'product_id' => $cand->id,
                            'product_code' => $var->sku ?: $cand->sku,
                            'product_name' => "{$cand->name} - {$var->variant_name}",
                            'unit_price' => floatval($var->retail_price ?: ($var->price ?: $cand->price)),
                            'image' => $var->image_url ?: $cand->image,
                            'in_stock' => $var->stock_quantity > 0,
                            'stock_quantity' => $var->stock_quantity,
                            'source' => 'db_variant',
                        ];
                    }
                }
            }

            // Check parent product name
            $pName = strtoupper($cand->name);
            if ($sizeMm) {
                if (str_contains($pName, $sizeMm . 'MM') || str_contains($pName, $sizeMm . ' MM') || str_contains($pName, $sizeMm)) {
                    return [
                        'is_matched' => true,
                        'product_id' => $cand->id,
                        'product_code' => $cand->sku,
                        'product_name' => $cand->name,
                        'unit_price' => floatval($cand->price),
                        'image' => $cand->image,
                        'in_stock' => $cand->stock_quantity > 0,
                        'stock_quantity' => $cand->stock_quantity,
                        'source' => 'db_product',
                    ];
                }
            } else {
                return [
                    'is_matched' => true,
                    'product_id' => $cand->id,
                    'product_code' => $cand->sku,
                    'product_name' => $cand->name,
                    'unit_price' => floatval($cand->price),
                    'image' => $cand->image,
                    'in_stock' => $cand->stock_quantity > 0,
                    'stock_quantity' => $cand->stock_quantity,
                    'source' => 'db_product',
                ];
            }
        }

        return null;
    }

    /**
     * Match against Seller's Master Catalog Sheet (Excel/JSON)
     */
    protected function searchMasterSheet(array $item, array $rows): ?array
    {
        $cat = $item['category'];
        $type = $item['item_type'];
        $sizeMm = $item['size_mm'];
        $vol = $item['volume'] ? preg_replace('/[^0-9]/', '', $item['volume']) : null;

        foreach ($rows as $r) {
            $name = strtoupper($r['PRODUCT NAME'] ?? '');
            $code = strtoupper($r['ITAM CODE'] ?? '');
            $sheetCat = strtoupper($r['CATEGORY'] ?? '');

            // Category guard
            if ($cat === 'SWR' && !str_contains($name, 'SWR') && !str_contains($sheetCat, 'SWR') && !str_contains($name, 'TRAP')) continue;
            if ($cat === 'CPVC' && !str_contains($name, 'CPVC') && !str_contains($sheetCat, 'CPVC') && !str_contains($name, 'UPVC')) continue;

            $matched = false;

            if ($type === 'PIPE') {
                if (str_contains($name, $cat) && str_contains($name, 'PIPE')) {
                    if ($sizeMm && (str_contains($name, $sizeMm . 'MM') || str_contains($name, $sizeMm . ' MM'))) {
                        $matched = true;
                    }
                }
            } elseif ($type === 'ELBOW') {
                if (str_contains($name, 'ELBOW') && !str_contains($name, 'BRASS')) {
                    if ($sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
                }
            } elseif ($type === 'SOCKET') {
                if (str_contains($name, 'SOCKET') || str_contains($name, 'COUPLER')) {
                    if ($sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
                }
            } elseif ($type === 'TEE') {
                if (str_contains($name, 'TEE') && !str_contains($name, 'RED') && !str_contains($name, 'BRASS')) {
                    if ($sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
                }
            } elseif ($type === 'REDUCER TEE') {
                if (str_contains($name, 'TEE') && (str_contains($name, '40*25') || str_contains($name, '40X25') || (str_contains($name, '40') && str_contains($name, '25')))) {
                    $matched = true;
                }
            } elseif ($type === 'BUSH') {
                if (str_contains($name, 'BUSH') && (str_contains($name, '40*25') || str_contains($name, '40X25') || (str_contains($name, '40') && str_contains($name, '25')))) {
                    $matched = true;
                }
            } elseif ($type === 'MTA') {
                if (str_contains($name, 'MTA') && $sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
            } elseif ($type === 'FTA') {
                if (str_contains($name, 'FTA') && $sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
            } elseif ($type === 'BALL VALVE') {
                if ((str_contains($name, 'BALL') || str_contains($name, 'VALVE')) && $sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
            } elseif ($type === 'BRASS TEE') {
                if (str_contains($name, 'BRASS') && str_contains($name, 'TEE') && (str_contains($name, '15') || str_contains($name, '25'))) $matched = true;
            } elseif ($type === 'BRASS ELBOW') {
                if (str_contains($name, 'BRASS') && str_contains($name, 'ELBOW') && (str_contains($name, '15') || str_contains($name, '25'))) $matched = true;
            } elseif ($type === 'END CAP') {
                if ((str_contains($name, 'CAP') || str_contains($name, 'PLUG')) && $sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
            } elseif ($type === 'BEND') {
                if (str_contains($name, 'BEND') && !str_contains($name, 'SHO') && $sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
            } elseif ($type === 'HALF BEND') {
                if ((str_contains($name, 'SHOE') || str_contains($name, 'BEND')) && $sizeMm && str_contains($name, $sizeMm . 'MM')) $matched = true;
            } elseif ($type === 'P TRAP' || $type === 'NAHANI TRAP') {
                if (str_contains($name, 'TRAP') && (str_contains($name, 'MULTI') || str_contains($name, '110') || str_contains($name, '75'))) $matched = true;
            } elseif ($type === 'SOLVENT') {
                if (str_contains($name, 'SOLVENT')) {
                    if ($vol && str_contains($name, $vol)) {
                        $matched = true;
                    } elseif (!$vol) {
                        $matched = true;
                    }
                }
            } elseif ($type === 'PIPE CLIP') {
                if (str_contains($name, 'CLIP') || str_contains($name, 'CLAMP')) $matched = true;
            } elseif ($type === 'TEFLON TAPE') {
                if (str_contains($name, 'TEFLON') || str_contains($name, 'TAPE')) $matched = true;
            }

            if ($matched) {
                $salePrice = floatval($r['SALE A'] ?? ($r['MRP'] ?? 0));
                return [
                    'is_matched' => true,
                    'product_id' => null,
                    'product_code' => $code,
                    'product_name' => $r['PRODUCT NAME'],
                    'unit_price' => $salePrice > 0 ? $salePrice : floatval($r['MRP'] ?? 50),
                    'image' => null,
                    'in_stock' => true,
                    'stock_quantity' => 50,
                    'source' => 'master_sheet',
                ];
            }
        }

        return null;
    }

    /**
     * Search Central Brand Master Catalog Table (Plasto)
     */
    protected function searchBrandMasterCatalog(array $item): ?array
    {
        $type = $item['item_type'];
        $cat = $item['category'];
        $sizeMm = $item['size_mm'];

        $query = BrandMasterProduct::where('is_active', true);

        if ($type === 'PIPE') {
            $query->where('product_name', 'like', "%{$cat}%")
                  ->where('product_name', 'like', '%PIPE%');
        } elseif ($type === 'ELBOW') {
            $query->where('product_name', 'like', '%ELBOW%')
                  ->where('product_name', 'not like', '%BRASS%');
        }

        if ($sizeMm) {
            $query->where(function($q) use ($sizeMm) {
                $q->where('size_mm', $sizeMm)
                  ->orWhere('product_name', 'like', "%{$sizeMm}MM%");
            });
        }

        $bm = $query->first();
        if ($bm) {
            $price = floatval($bm->list_price);
            // Apply standard discount if list price
            $estPrice = round($price * 0.44, 2); // 56% less standard Plasto
            return [
                'is_matched' => true,
                'product_id' => null,
                'product_code' => $bm->product_code,
                'product_name' => $bm->product_name,
                'unit_price' => $estPrice > 0 ? $estPrice : $price,
                'image' => $bm->image_url,
                'in_stock' => true,
                'stock_quantity' => 100,
                'source' => 'brand_master',
            ];
        }

        return null;
    }

    /**
     * Fallback standard market rates for hardware items
     */
    protected function estimateMarketPrice(string $name): float
    {
        $lower = strtolower($name);
        if (str_contains($lower, 'pipe') || str_contains($lower, 'पाइप')) return 320.0;
        if (str_contains($lower, 'elbow') || str_contains($lower, 'एल्बो') || str_contains($lower, 'बेन्ड')) return 35.0;
        if (str_contains($lower, 'socket') || str_contains($lower, 'साकेट') || str_contains($lower, 'coupler')) return 25.0;
        if (str_contains($lower, 'tee') || str_contains($lower, 'टी')) return 45.0;
        if (str_contains($lower, 'valve') || str_contains($lower, 'वाल')) return 180.0;
        if (str_contains($lower, 'solvent') || str_contains($lower, 'साल्वेंट') || str_contains($lower, 'cement')) return 110.0;
        if (str_contains($lower, 'tape') || str_contains($lower, 'टेफलान')) return 25.0;
        if (str_contains($lower, 'खिल्ली') || str_contains($lower, 'nail')) return 60.0;
        if (str_contains($lower, 'clip') || str_contains($lower, 'क्लीप')) return 6.0;
        if (str_contains($lower, 'trap') || str_contains($lower, 'साइफन') || str_contains($lower, 'नाहनी')) return 185.0;
        return 75.0;
    }

    /**
     * Generate CSV content for Excel export
     */
    public function generateQuotationCsv(array $parsedData, string $storeName): string
    {
        $output = "VyaparIndia Estimate / Contractor Quotation\n";
        $output .= "Store: " . $storeName . "\n";
        if (!empty($parsedData['customer_name'])) {
            $output .= "Customer/Contractor: " . $parsedData['customer_name'] . "\n";
        }
        $output .= "Date: " . date('d-M-Y H:i') . "\n\n";
        $output .= "S.No,Item Description,Detected Size,Quantity,Unit,Store Matched Item,Item Code,Unit Rate (INR),Line Total (INR),Status\n";

        foreach ($parsedData['items'] as $index => $item) {
            $status = $item['is_matched'] ? 'In Store Catalog' : 'Custom Estimate';
            $output .= sprintf(
                "%d,\"%s\",\"%s\",%s,\"%s\",\"%s\",\"%s\",%.2f,%.2f,\"%s\"\n",
                $index + 1,
                str_replace('"', '""', $item['item_name']),
                str_replace('"', '""', $item['detected_size'] ?? 'Standard'),
                $item['quantity'],
                $item['unit'] ?? 'pcs',
                str_replace('"', '""', $item['matched_product_name']),
                str_replace('"', '""', $item['matched_product_code'] ?? '—'),
                $item['unit_price'],
                $item['line_total'],
                $status
            );
        }

        $output .= sprintf("\n,,,,,,Total Estimated Bill:,,%.2f,\n", $parsedData['total_estimated_amount']);
        return $output;
    }
}
