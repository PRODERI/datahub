<?php

namespace App\Models;

use App\Enums\EmailFrequency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaign extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'email_template_id',
        'profile_status_id',
        'nombre',
        'frecuencia',
        'dia_semana',
        'dia_mes',
        'hora',
        'is_active',
    ];

    protected $casts = [
        'frecuencia' => EmailFrequency::class,
        'dia_semana' => 'integer',
        'dia_mes' => 'integer',
        'is_active' => 'boolean',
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
     * @return BelongsTo<EmailTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }

    /**
     * @return BelongsTo<ProfileStatus, $this>
     */
    public function profileStatus(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class);
    }

    /**
     * @return HasMany<EmailCampaignRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(EmailCampaignRun::class);
    }

    // ── Scopes ──────────────────────────────────────────────────

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForCompany(Builder $query, string $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Traduce la programación (frecuencia + día + hora) a una expresión
     * cron estándar de 5 campos, para que Schedule::job()->cron(...) la
     * use directo — así se reutiliza el motor de "¿toca ahora?" de
     * Laravel en vez de reinventar esa lógica.
     *
     * `hora` se guarda y se lee como string plano "HH:MM[:SS]" (sin cast
     * a datetime) — la columna es `time` en MySQL, y castear a datetime
     * arriesgaría que Eloquent intente guardar un string tipo
     * "2026-07-22 08:30:00" en una columna que solo espera "08:30:00".
     *
     * Nota: dia_mes = 31 simplemente no corre en meses más cortos, es
     * comportamiento estándar de cron, no un bug.
     */
    public function toCronExpression(): string
    {
        [$hour, $minute] = explode(':', $this->hora);
        $hour = (int) $hour;
        $minute = (int) $minute;

        return match ($this->frecuencia) {
            EmailFrequency::Diario => "{$minute} {$hour} * * *",
            EmailFrequency::Semanal => "{$minute} {$hour} * * {$this->dia_semana}",
            EmailFrequency::Mensual => "{$minute} {$hour} {$this->dia_mes} * *",
        };
    }
}
