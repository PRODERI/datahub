<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    use HasUuids;

    protected $fillable = [
        'codigo',
        'nombre',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Traduce un código ("CC", "CE"...) al id correspondiente. Cacheado
     * indefinidamente porque este catálogo prácticamente nunca cambia;
     * si agregas un tipo de documento nuevo, corre `php artisan cache:clear`
     * o limpia la key específica: Cache::forget("document_type_id:{$codigo}").
     */
    public static function resolveId(string $codigo): ?string
    {
        $codigo = strtoupper(trim($codigo));

        return \Illuminate\Support\Facades\Cache::rememberForever(
            "document_type_id:{$codigo}",
            fn () => static::where('codigo', $codigo)->value('id')
        );
    }
}
