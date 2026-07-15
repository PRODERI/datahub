<?php

namespace App\Services;

use App\Models\Company;

class EpaycoSignatureVerifier
{
    public function verify(Company $company, array $payload): bool
    {
        if (blank($company->epayco_p_cust_id_cliente) || blank($company->epayco_p_key)) {
            return false;
        }

        $expected = hash('sha256', implode('^', [
            $company->epayco_p_cust_id_cliente,
            $company->epayco_p_key,
            $payload['x_ref_payco'] ?? '',
            $payload['x_transaction_id'] ?? '',
            $payload['x_amount'] ?? '',
            $payload['x_currency_code'] ?? '',
        ]));

        return hash_equals($expected, $payload['x_signature'] ?? '');
    }
}
