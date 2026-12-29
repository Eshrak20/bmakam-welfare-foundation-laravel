<?php

namespace App\Enums;

enum PublicPatientIdentity: string
{
    case Anonymous = 'anonymous';
    case Alias = 'alias';
    case ApprovedName = 'approved_name';
}
