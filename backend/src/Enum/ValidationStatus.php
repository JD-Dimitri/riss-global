<?php

declare(strict_types=1);

namespace App\Enum;

/** Axe 3 : validation. VALIDATED n'est jamais déduit de HIST ou ORI. */
enum ValidationStatus: string
{
    case DRAFT = 'DRAFT';
    case PROPOSED = 'PROPOSED';
    case UNDER_REVIEW = 'UNDER_REVIEW';
    case VALIDATED = 'VALIDATED';
    case REJECTED = 'REJECTED';
    case ARCHIVED = 'ARCHIVED';
}
