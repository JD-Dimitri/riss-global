<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Référence RISS où l'entrée doit être prise en compte : la boîte INBOX elle-même, un domaine ou un nœud existant.
 * Ce n'est qu'une orientation : rien n'est rattaché automatiquement au corpus (V2.0 §30.3).
 */
enum InboxTarget: string
{
    case INBOX = 'INBOX';
    case DOMAIN = 'DOMAIN';
    case NODE = 'NODE';
}
