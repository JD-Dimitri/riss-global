<?php

declare(strict_types=1);

namespace App\Enum;

enum DomainStatus: string
{
    case VALIDATED = 'VALIDATED';
    case PROPOSED = 'PROPOSED';
}
