<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiClient extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'form_id',
        'nombre',
        'api_key_hash',
        'last_used_at',
        'is_active',
        'rate_limit_per_minute',
    ];

    protected $hidden = [
        'api_key_hash',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'is_active' => 'boolean',
        'rate_limit_per_minute' => 'integer',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    // ── Helpers de key ──────────────────────────────────────────

    /**
     * Genera un key en texto plano y devuelve también su hash para guardar.
     * El texto plano SOLO se muestra una vez al crear el api_client, nunca
     * se persiste. Uso: [$plainKey, $hash] = ApiClient::generateKey();
     *
     * @return array{0: string, 1: string}
     */
    public static function generateKey(): array
    {
        $plain = Str::random(48);

        return [$plain, hash('sha256', $plain)];
    }

    public static function findByPlainKey(string $plainKey): ?self
    {
        return static::where('api_key_hash', hash('sha256', $plainKey))
            ->where('is_active', true)
            ->first();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
