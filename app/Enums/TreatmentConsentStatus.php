<?php

namespace App\Enums;

enum TreatmentConsentStatus: string
{
    case Pending = 'pending';
    case Consented = 'consented';
    case Revoked = 'revoked';
}
