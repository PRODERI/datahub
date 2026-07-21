<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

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

    /**
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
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

        return Cache::rememberForever(
            "document_type_id:{$codigo}",
            fn () => static::where('codigo', $codigo)->value('id')
        );
    }
}
