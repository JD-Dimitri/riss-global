<?php

declare(strict_types=1);

namespace App\Enum;

/** Axe 4 : statut épistémique (prompt §7). */
enum EpistemicStatus: string
{
    case FE = 'FE';   // fait établi
    case FR = 'FR';   // fait rapporté
    case HYP = 'HYP'; // hypothèse
    case CTR = 'CTR'; // controverse
    case INV = 'INV'; // à investiguer
    case PL = 'PL';   // proposition normative ou législative
    case INC = 'INC'; // inconnue
    case REF = 'REF'; // référence

    public function label(): string
    {
        return match ($this) {
            self::FE => 'Fait établi',
            self::FR => 'Fait rapporté',
            self::HYP => 'Hypothèse',
            self::CTR => 'Controverse',
            self::INV => 'À investiguer',
            self::PL => 'Proposition normative',
            self::INC => 'Inconnue',
            self::REF => 'Référence',
        };
    }
}
