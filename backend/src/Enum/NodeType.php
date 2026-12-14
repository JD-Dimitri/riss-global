<?php

declare(strict_types=1);

namespace App\Enum;

/** Types de nœuds (prompt §8). Extensible. */
enum NodeType: string
{
    case DOMAIN = 'domain';
    case SUBDOMAIN = 'subdomain';
    case KNOWLEDGE = 'knowledge';
    case PROBLEM = 'problem';
    case CONCEPT = 'concept';
    case EVENT = 'event';
    case HYPOTHESIS = 'hypothesis';
    case CONTROVERSY = 'controversy';
    case INSTITUTION = 'institution';
    case PERSON = 'person';
    case LAW = 'law';
    case PROPOSITION = 'proposition';
    case SOLUTION = 'solution';
    case PRINCIPLE = 'principle';
    case NEED = 'need';
    case RESOURCE = 'resource';
    case PUBLICATION = 'publication';
    case INVESTIGATION = 'investigation';
    case UNKNOWN = 'unknown';
    case STATISTIC = 'statistic';
}
