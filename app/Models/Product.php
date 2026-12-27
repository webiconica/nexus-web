<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'price',
        'currency',
        'short_description',
        'description',
        'specifications',
        'variants',
        'image',
        'gallery',
        'datasheet_path',
        'is_featured',
        'is_active',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'price'          => 'float',
        'specifications' => 'array',
        'variants'       => 'array',
        'gallery'        => 'array',
        'is_featured'    => 'boolean',
        'is_active'      => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /**
     * Devuelve la galería limpia garantizando que la portada esté incluida al inicio.
     */
    public function resolvedGallery(): array
    {
        $items = [];

        if (!empty($this->image) && is_string($this->image)) {
            $items[] = trim($this->image);
        }

        if (is_array($this->gallery)) {
            foreach ($this->gallery as $url) {
                if (is_string($url)) {
                    $clean = trim($url);
                    if ($clean !== '' && !in_array($clean, $items, true)) {
                        $items[] = $clean;
                    }
                }
            }
        }

        return $items;
    }

    /**
     * Normaliza las variantes al esquema flexible v2 manteniendo 100% compatibilidad
     * con productos creados en el formato anterior [{ name, options }].
     */
    public function normalizedVariants(): array
    {
        $raw = $this->variants;

        if (!is_array($raw) || empty($raw)) {
            return [
                'version'      => 2,
                'groups'       => [],
                'combinations' => [],
            ];
        }

        // Formato nuevo v2: { groups: [...], combinations: [...] }
        if (array_key_exists('groups', $raw) || array_key_exists('combinations', $raw)) {
            $groups = [];
            foreach (($raw['groups'] ?? []) as $group) {
                if (!is_array($group)) {
                    continue;
                }
                $groupName = trim((string) ($group['name'] ?? ''));
                if ($groupName === '') {
                    continue;
                }

                $values = [];
                foreach (($group['values'] ?? []) as $val) {
                    if (is_string($val)) {
                        $label = trim($val);
                        if ($label === '') {
                            continue;
                        }
                        $values[] = [
                            'label'      => $label,
                            'price_type' => 'none',
                            'price'      => null,
                            'sku'        => '',
                            'image'      => '',
                            'available'  => true,
                        ];
                        continue;
                    }

                    if (!is_array($val)) {
                        continue;
                    }

                    $label = trim((string) ($val['label'] ?? ''));
                    if ($label === '') {
                        continue;
                    }

                    $priceType = in_array(($val['price_type'] ?? 'none'), ['none', 'fixed', 'delta', 'quote'], true)
                        ? $val['price_type']
                        : 'none';

                    $rawPrice = $val['price'] ?? null;
                    $price = ($priceType === 'fixed' || $priceType === 'delta') && $rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice)
                        ? round((float) $rawPrice, 2)
                        : null;

                    $values[] = [
                        'label'      => $label,
                        'price_type' => $priceType,
                        'price'      => $price,
                        'sku'        => trim((string) ($val['sku'] ?? '')),
                        'image'      => trim((string) ($val['image'] ?? '')),
                        'available'  => array_key_exists('available', $val) ? (bool) $val['available'] : true,
                    ];
                }

                if (!empty($values)) {
                    $groups[] = [
                        'name'     => $groupName,
                        'required' => array_key_exists('required', $group) ? (bool) $group['required'] : true,
                        'values'   => $values,
                    ];
                }
            }

            $combinations = [];
            foreach (($raw['combinations'] ?? []) as $combo) {
                if (!is_array($combo) || empty($combo['match']) || !is_array($combo['match'])) {
                    continue;
                }

                $match = [];
                foreach ($combo['match'] as $k => $v) {
                    $mk = trim((string) $k);
                    $mv = trim((string) $v);
                    if ($mk !== '' && $mv !== '') {
                        $match[$mk] = $mv;
                    }
                }

                if (empty($match)) {
                    continue;
                }

                $rawPrice = $combo['price'] ?? null;
                $combinations[] = [
                    'match'     => $match,
                    'price'     => ($rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice)) ? round((float) $rawPrice, 2) : null,
                    'sku'       => trim((string) ($combo['sku'] ?? '')),
                    'image'     => trim((string) ($combo['image'] ?? '')),
                    'available' => array_key_exists('available', $combo) ? (bool) $combo['available'] : true,
                ];
            }

            return [
                'version'      => 2,
                'groups'       => $groups,
                'combinations' => $combinations,
            ];
        }

        // Formato anterior: [{ name: "Talla", options: ["S", "M", "L"] }]
        $groups = [];
        foreach ($raw as $legacy) {
            if (!is_array($legacy)) {
                continue;
            }
            $groupName = trim((string) ($legacy['name'] ?? ''));
            if ($groupName === '') {
                continue;
            }

            $values = [];
            foreach (($legacy['options'] ?? []) as $opt) {
                $label = trim((string) $opt);
                if ($label !== '') {
                    $values[] = [
                        'label'      => $label,
                        'price_type' => 'none',
                        'price'      => null,
                        'sku'        => '',
                        'image'      => '',
                        'available'  => true,
                    ];
                }
            }

            if (!empty($values)) {
                $groups[] = [
                    'name'     => $groupName,
                    'required' => true,
                    'values'   => $values,
                ];
            }
        }

        return [
            'version'      => 2,
            'groups'       => $groups,
            'combinations' => [],
        ];
    }

    public function hasVariants(): bool
    {
        return !empty($this->normalizedVariants()['groups']);
    }

    /**
     * Calcula el precio mínimo y máximo posible considerando precio base,
     * opciones con precio fijo/ajuste y combinaciones exactas.
     *
     * @return array{min: float|null, max: float|null, variable: bool}
     */
    public function priceRange(): array
    {
        $config = $this->normalizedVariants();
        $groups = $config['groups'];
        $combos = $config['combinations'];

        if (empty($groups)) {
            return [
                'min'      => $this->price,
                'max'      => $this->price,
                'variable' => false,
            ];
        }

        $prices = [];

        // Si el producto cartesiano es manejable (<= 250 combinaciones), evaluamos todas las rutas reales
        $cartesianCount = 1;
        foreach ($groups as $g) {
            $activeValues = array_values(array_filter($g['values'], fn ($v) => $v['available'] ?? true));
            $count = max(1, count($activeValues));
            $cartesianCount *= $count;
            if ($cartesianCount > 250) {
                break;
            }
        }

        if ($cartesianCount <= 250) {
            $selectedList = [[]];
            foreach ($groups as $g) {
                $activeValues = array_values(array_filter($g['values'], fn ($v) => $v['available'] ?? true));
                if (empty($activeValues)) {
                    continue;
                }
                $next = [];
                foreach ($selectedList as $partial) {
                    foreach ($activeValues as $val) {
                        $copy = $partial;
                        $copy[$g['name']] = $val;
                        $next[] = $copy;
                    }
                }
                $selectedList = $next;
            }

            foreach ($selectedList as $selection) {
                $selectionLabels = array_map(fn ($v) => $v['label'], $selection);

                // Buscar combinación exacta
                $matchedCombo = null;
                foreach ($combos as $combo) {
                    $allMatch = true;
                    foreach ($combo['match'] as $mk => $mv) {
                        if (($selectionLabels[$mk] ?? null) !== $mv) {
                            $allMatch = false;
                            break;
                        }
                    }
                    if ($allMatch) {
                        $matchedCombo = $combo;
                        break;
                    }
                }

                if ($matchedCombo !== null) {
                    if (!($matchedCombo['available'] ?? true)) {
                        continue;
                    }
                    if ($matchedCombo['price'] !== null) {
                        $prices[] = max(0.0, (float) $matchedCombo['price']);
                        continue;
                    }
                }

                $hasQuote = false;
                $resolved = $this->price;
                $deltaSum = 0.0;

                foreach ($selection as $val) {
                    if ($val['price_type'] === 'quote') {
                        $hasQuote = true;
                        break;
                    }
                    if ($val['price_type'] === 'fixed' && $val['price'] !== null) {
                        $resolved = (float) $val['price'];
                    } elseif ($val['price_type'] === 'delta' && $val['price'] !== null) {
                        $deltaSum += (float) $val['price'];
                    }
                }

                if (!$hasQuote && $resolved !== null) {
                    $prices[] = max(0.0, round($resolved + $deltaSum, 2));
                }
            }
        } else {
            // Respaldo rápido para catálogos con muchas combinaciones
            if ($this->price !== null) {
                $prices[] = $this->price;
            }
            foreach ($groups as $g) {
                foreach ($g['values'] as $v) {
                    if (!($v['available'] ?? true)) {
                        continue;
                    }
                    if ($v['price_type'] === 'fixed' && $v['price'] !== null) {
                        $prices[] = max(0.0, (float) $v['price']);
                    } elseif ($v['price_type'] === 'delta' && $v['price'] !== null && $this->price !== null) {
                        $prices[] = max(0.0, round($this->price + (float) $v['price'], 2));
                    }
                }
            }
            foreach ($combos as $c) {
                if (($c['available'] ?? true) && $c['price'] !== null) {
                    $prices[] = max(0.0, (float) $c['price']);
                }
            }
        }

        if (empty($prices)) {
            return [
                'min'      => $this->price,
                'max'      => $this->price,
                'variable' => false,
            ];
        }

        $min = min($prices);
        $max = max($prices);

        return [
            'min'      => $min,
            'max'      => $max,
            'variable' => abs($max - $min) > 0.009,
        ];
    }

    public function formattedPrice(): string
    {
        $currency = $this->currency ?: 'MXN';
        $range    = $this->priceRange();

        if ($range['min'] === null) {
            return 'A cotizar';
        }

        if ($range['variable']) {
            return 'Desde $' . number_format($range['min'], 2) . ' ' . $currency;
        }

        return '$' . number_format($range['min'], 2) . ' ' . $currency;
    }
}