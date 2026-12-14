<?php

declare(strict_types=1);

namespace App\Enum;

/** Nature d'une entrée INBOX (V2.0 §29, INB-DEC-04). */
enum InboxKind: string
{
    case IDEA = 'IDEA';
    case GENERIC_SITUATION = 'GENERIC_SITUATION';
    case IDENTIFIABLE_EVENT = 'IDENTIFIABLE_EVENT';
    case SOURCE = 'SOURCE';
}
