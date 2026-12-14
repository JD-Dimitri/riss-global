<?php

declare(strict_types=1);

namespace App\Enum;

/** Types de relations (prompt §8). La proximité graphique n'implique aucune causalité. */
enum RelationType: string
{
    case BELONGS_TO = 'BELONGS_TO';
    case RELATED_TO = 'RELATED_TO';
    case CAUSES = 'CAUSES';
    case MAY_CAUSE = 'MAY_CAUSE';
    case CORRELATES_WITH = 'CORRELATES_WITH';
    case AGGRAVATES = 'AGGRAVATES';
    case REDUCES = 'REDUCES';
    case PREVENTS = 'PREVENTS';
    case CONTRADICTS = 'CONTRADICTS';
    case DEPENDS_ON = 'DEPENDS_ON';
    case REGULATED_BY = 'REGULATED_BY';
    case DOCUMENTED_BY = 'DOCUMENTED_BY';
    case SUPPORTS = 'SUPPORTS';
    case REFUTES = 'REFUTES';
    case DERIVED_FROM = 'DERIVED_FROM';
    case PART_OF = 'PART_OF';
    case PRECEDES = 'PRECEDES';
    case FOLLOWS = 'FOLLOWS';
    case IMPACTS = 'IMPACTS';
    case REQUIRES_INVESTIGATION = 'REQUIRES_INVESTIGATION';

    /** Relations qui affirment un mécanisme causal : elles exigent une justification. */
    public function isCausal(): bool
    {
        return \in_array($this, [self::CAUSES, self::AGGRAVATES, self::REDUCES, self::PREVENTS, self::IMPACTS], true);
    }
}
