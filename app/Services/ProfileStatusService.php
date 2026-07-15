<?php

namespace App\Services;

use App\Enums\TriggerType;
use App\Models\Profile;
use App\Models\ProfileStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProfileStatusService
{
    /**
     * Único punto de cambio de estado de un perfil — lo usa el webhook de
     * pago, un comercial cambiándolo manualmente, o el sistema al registrar
     * la compra de un producto con triggers_status_id configurado. El
     * modelo Profile nunca se actualiza directo fuera de este Service,
     * porque perder ese control significa perder el historial de auditoría.
     */
    public function change(
        Profile $profile,
        string $toStatusId,
        TriggerType $trigger,
        ?User $user = null,
        ?string $sourceReference = null,
        ?string $note = null,
    ): ?ProfileStatusHistory {
        return DB::transaction(function () use ($profile, $toStatusId, $trigger, $user, $sourceReference, $note) {
            $fromStatusId = $profile->profile_status_id;

            if ($fromStatusId === $toStatusId) {
                // No-op: evita ensuciar el historial si el estado ya era ese
                // (ej: un webhook de pago que el proveedor reintenta enviar).
                return null;
            }

            $profile->update(['profile_status_id' => $toStatusId]);

            return ProfileStatusHistory::create([
                'profile_id' => $profile->id,
                'from_status_id' => $fromStatusId,
                'to_status_id' => $toStatusId,
                'changed_by_user_id' => $user?->id,
                'trigger_type' => $trigger,
                'source_reference' => $sourceReference,
                'note' => $note,
            ]);
        });
    }
}
