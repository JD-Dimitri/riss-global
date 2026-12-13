<?php

declare(strict_types=1);

namespace App\Enum;

enum AliasKind: string
{
    case HISTORICAL_ID = 'HISTORICAL_ID';
    case COLLISION_CANDIDATE = 'COLLISION_CANDIDATE';
    case FORMER_SLUG = 'FORMER_SLUG';
    case MERGED_INTO = 'MERGED_INTO';
}
