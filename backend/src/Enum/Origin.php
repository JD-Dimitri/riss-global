<?php

declare(strict_types=1);

namespace App\Enum;

/** Axe 1 : origine intellectuelle (prompt V1.3 §23). FOND est un alias historique de ORI. */
enum Origin: string
{
    case ORI = 'ORI';
    case IA = 'IA';
    case COLLABORATIVE = 'COLLABORATIVE';
    case SOURCE = 'SOURCE';
    case UNKNOWN = 'UNKNOWN';
}
