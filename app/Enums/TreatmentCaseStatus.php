<?php

namespace App\Enums;

enum TreatmentCaseStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
