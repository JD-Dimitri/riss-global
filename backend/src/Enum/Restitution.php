<?php

declare(strict_types=1);

namespace App\Enum;

/** Axe 2 : restitution historique. HIST n'est pas une vérité scientifique ; REC n'est pas une erreur démontrée. */
enum Restitution: string
{
    case HIST = 'HIST';
    case REC = 'REC';
    case NEW = 'NEW';
    case UNKNOWN = 'UNKNOWN';
}
