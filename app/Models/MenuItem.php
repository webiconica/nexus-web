<?php

namespace App\Models;

use App\Services\TenantContext;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class MenuItem extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'location',
        'title',
        'url',
        'target',
        'is_button',
        'parent_id',
        'sort_order',
    ];

    protected $casts = [
        'is_button' => 'boolean',
    ];

    // Relación de elementos hijos
    public function children()
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order', 'asc');
    }

    // Relación padre
    public function parent()
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    /**
     * Construye y formatea el árbol para el frontend ($headerMenu)
     */
    public static function getTree(string $location = 'header'): array
    {
        $items = self::where('location', $location)
            ->whereNull('parent_id')
            ->orderBy('sort_order', 'asc')
            ->with(['children'])
            ->get();

        $previewSlug = request()->route('tenantSlug')
            ?? (request()->is('s/*') ? request()->segment(2) : null);

        $formatUrl = function (?string $rawUrl) use ($previewSlug): string {
            $url = trim((string) ($rawUrl ?? '#'));
            if ($url === '' || $url === '#') {
                return '#';
            }

            // Si estamos en vista previa /s/{tenantSlug} y la URL es interna (/algo o /#ancla)
            if ($previewSlug && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_starts_with($url, "/s/{$previewSlug}")) {
                $prefix = "/s/{$previewSlug}";
                if ($url === '/') {
                    return $prefix;
                }
                if (str_starts_with($url, '/#')) {
                    return $prefix . $url;
                }
                return $prefix . $url;
            }

            return $url;
        };

        return $items->map(function ($item) use ($formatUrl) {
            return [
                'id'        => $item->id,
                'title'     => $item->title,
                'url'       => $formatUrl($item->url),
                'target'    => $item->target ?? '_self',
                'is_button' => (bool) $item->is_button,
                'children'  => $item->children->map(function ($child) use ($formatUrl) {
                    return [
                        'id'        => $child->id,
                        'title'     => $child->title,
                        'url'       => $formatUrl($child->url),
                        'target'    => $child->target ?? '_self',
                        'is_button' => (bool) $child->is_button,
                        'children'  => [],
                    ];
                })->toArray(),
            ];
        })->toArray();
    }

    /**
     * Limpia todas las variantes de caché del menú para el tenant activo.
     */
    public static function clearCache($tenantId = null): void
    {
        $tenantId = $tenantId ?? \App\Services\TenantContext::id();

        foreach (['header', 'footer'] as $loc) {
            Cache::forget("{$loc}_menu_tree");
            Cache::forget("{$loc}_menu_tree_tenant_{$tenantId}");
            Cache::forget("{$loc}_menu_tree_tenant_{$tenantId}_preview");
        }
    }

    // Limpia la caché automáticamente al crear, actualizar o borrar
    protected static function booted()
    {
        static::saved(function (self $item) {
            self::clearCache($item->tenant_id ?? TenantContext::id());
        });

        static::deleted(function (self $item) {
            self::clearCache($item->tenant_id ?? TenantContext::id());
        });
    }
}