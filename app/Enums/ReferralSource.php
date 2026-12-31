<?php

namespace App\Enums;

enum ReferralSource: string
{
    case ReferName = 'refer_name';
    case Email = 'email';
    case SocialMedia = 'social_media';
    case DirectChamber = 'direct_chamber';
    case Self = 'self';
    case Other = 'other';
}
