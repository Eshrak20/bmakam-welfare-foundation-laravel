<?php

namespace App\Enums;

enum ReferNameAccountStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
    case Revoked = 'revoked';
}
