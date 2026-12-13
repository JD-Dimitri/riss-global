<?php

declare(strict_types=1);

namespace App\Enum;

enum RelationDirection: string
{
    case DIRECTED = 'DIRECTED';
    case SYMMETRIC = 'SYMMETRIC';
    case UNSPECIFIED = 'UNSPECIFIED';
}
