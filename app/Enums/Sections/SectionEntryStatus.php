<?php

namespace App\Enums\Sections;

enum SectionEntryStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
