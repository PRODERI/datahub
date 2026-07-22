<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\View\View;

class EmailUnsubscribeController extends Controller
{
    /**
     * La ruta usa middleware 'signed' — la firma ya se valida antes de
     * llegar aquí (403 automático si falta o es inválida), no hace falta
     * comprobarlo a mano. No pasa por ProfileMatchingService/
     * ProfileStatusService: no crea perfiles ni toca profile_status_id.
     */
    public function show(Profile $profile): View
    {
        if (! $profile->email_opt_out_at) {
            $profile->update(['email_opt_out_at' => now()]);
        }

        return view('emails.unsubscribed', ['company' => $profile->company]);
    }
}
