<?php

namespace App\Enums;

enum ReferNameApplicationStatus: string
{
    case Pending = 'pending';
    case UnderReview = 'under_review';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
