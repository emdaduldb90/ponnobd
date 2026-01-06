<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SeoRedirect extends Model
{
    use HasFactory;

    protected $table = 'seo_redirects';

    protected $fillable = [
        'from_path',
        'to_path',
        'status_code',
        'is_active',
        'hits',
        'last_hit_at',
        'notes',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'hits'        => 'integer',
        'last_hit_at' => 'datetime',
        'status_code' => 'integer',
    ];

    /**
     * Always store normalized paths (SEO safe):
     * - leading slash
     * - no domain
     * - no fragments
     * - trim spaces
     */
    public function setFromPathAttribute($value): void
    {
        $this->attributes['from_path'] = self::normalizePath($value);
    }

    public function setToPathAttribute($value): void
    {
        $this->attributes['to_path'] = self::normalizePath($value);
    }

    /**
     * Normalize to a clean relative path:
     *  - accepts full URL or path
     *  - removes domain, query, fragment
     *  - keeps leading slash
     */
    public static function normalizePath(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') return '/';

        // If full URL, extract path only
        $parts = @parse_url($value);
        if (is_array($parts) && isset($parts['host'])) {
            $value = $parts['path'] ?? '/';
        }

        // Remove query & fragment if someone pasted them into a path
        $value = preg_split('/[?#]/', $value)[0] ?? $value;

        // Ensure starts with /
        if (!str_starts_with($value, '/')) {
            $value = '/' . $value;
        }

        // Remove duplicate slashes
        $value = preg_replace('#/+#', '/', $value);

        // Remove trailing slash (except root)
        if ($value !== '/') {
            $value = rtrim($value, '/');
        }

        return $value;
    }

    /**
     * Query scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeFrom($query, string $path)
    {
        return $query->where('from_path', self::normalizePath($path));
    }
}
