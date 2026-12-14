<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * Jeu de démonstration FICTIF (prompt §15) : distinct du corpus réel, identifiants DEMO-*.
 * Les relations sont des pistes thématiques ou des hypothèses (HYP) : aucune n'affirme un fait établi.
 */
final class DemoDataset
{
    /** @return list<array{id: string, title: string, domain: string, type: string, summary: string}> */
    public static function nodes(): array
    {
        $n = static fn (string $id, string $title, string $domain, string $type = 'knowledge') => [
            'id' => 'DEMO-'.$id,
            'title' => $title,
            'domain' => $domain,
            'type' => $type,
            'summary' => 'Nœud de démonstration, contenu non validé : '.$title.'.',
        ];

        return [
            $n('G001', 'Pollution maritime', 'G', 'problem'),
            $n('G002', 'Déchets ménagers', 'G', 'problem'),
            $n('G003', 'Pollution industrielle', 'G', 'problem'),
            $n('G004', 'Microplastiques', 'G', 'concept'),
            $n('G005', 'Biodiversité marine', 'G', 'concept'),
            $n('A001', 'Santé humaine', 'A', 'concept'),
            $n('K001', 'Législation environnementale', 'K', 'law'),
            $n('L001', 'Fertilité', 'L', 'concept'),
            $n('AO01', 'Alimentation', 'AO', 'concept'),
            $n('J001', 'Corruption', 'J', 'problem'),
            $n('I001', 'Transactions financières', 'I', 'concept'),
            $n('I002', 'Jeux d’argent et paris sportifs', 'I', 'problem'),
            $n('AM01', 'Pauvreté', 'AM', 'problem'),
            $n('AK01', 'Concentration des richesses', 'AK', 'problem'),
            $n('AF01', 'Intelligence artificielle', 'AF', 'concept'),
            $n('AF02', 'Augmentation cognitive', 'AF', 'concept'),
            $n('AF03', 'Décharge cognitive', 'AF', 'hypothesis'),
            $n('AG01', 'Intégrité historique', 'AG', 'concept'),
            $n('H001', 'Éducation', 'H', 'concept'),
            $n('B001', 'Sans-abrisme', 'B', 'problem'),
            $n('B002', 'Besoins humains fondamentaux', 'B', 'need'),
            $n('M001', 'Transport maritime', 'M', 'concept'),
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string}> source, cible, type, statut épistémique */
    public static function relations(): array
    {
        return [
            ['G001', 'G002', 'RELATED_TO', 'HYP'],
            ['G001', 'G003', 'RELATED_TO', 'HYP'],
            ['G004', 'G001', 'PART_OF', 'HYP'],
            ['G001', 'G005', 'MAY_CAUSE', 'HYP'],
            ['G001', 'A001', 'MAY_CAUSE', 'HYP'],
            ['G001', 'K001', 'REGULATED_BY', 'HYP'],
            ['M001', 'G001', 'RELATED_TO', 'HYP'],
            ['G004', 'A001', 'REQUIRES_INVESTIGATION', 'INV'],
            ['A001', 'L001', 'RELATED_TO', 'HYP'],
            ['AO01', 'A001', 'RELATED_TO', 'HYP'],
            ['AO01', 'L001', 'REQUIRES_INVESTIGATION', 'INV'],
            ['J001', 'K001', 'RELATED_TO', 'HYP'],
            ['J001', 'I001', 'RELATED_TO', 'HYP'],
            ['I002', 'I001', 'PART_OF', 'HYP'],
            ['I002', 'AM01', 'REQUIRES_INVESTIGATION', 'INV'],
            ['AK01', 'AM01', 'CONTRADICTS', 'CTR'],
            ['AM01', 'B001', 'RELATED_TO', 'HYP'],
            ['B001', 'B002', 'RELATED_TO', 'HYP'],
            ['AF01', 'AF02', 'RELATED_TO', 'HYP'],
            ['AF01', 'AF03', 'RELATED_TO', 'CTR'],
            ['AF02', 'H001', 'RELATED_TO', 'HYP'],
            ['AG01', 'H001', 'RELATED_TO', 'HYP'],
            ['H001', 'AM01', 'RELATED_TO', 'HYP'],
            ['G003', 'J001', 'REQUIRES_INVESTIGATION', 'INV'],
        ];
    }

    /** @return array<string, mixed> */
    public static function pilotArticle(): array
    {
        return [
            'sections' => [
                ['type' => 'notice', 'text' => 'Article de démonstration. Contenu provisoire, non validé, sans valeur scientifique ; aucune statistique ni source n’y est affirmée.'],
                ['type' => 'summary', 'title' => 'Résumé', 'text' => 'Cette fiche illustre la structure d’un article RISS : définition, mécanismes à documenter, interdépendances, hypothèses, investigations et sources.'],
                ['type' => 'definition', 'title' => 'Définition de travail', 'text' => 'Introduction dans le milieu marin de substances ou d’objets susceptibles d’en altérer l’état, à préciser à partir de définitions institutionnelles sourcées.'],
                ['type' => 'mechanisms', 'title' => 'Mécanismes à documenter', 'items' => ['Apports depuis la terre (déchets, rejets industriels)', 'Apports liés au transport maritime', 'Fragmentation en microplastiques']],
                ['type' => 'hypotheses', 'title' => 'Hypothèses à tester', 'items' => ['Effets sur la biodiversité marine', 'Effets sur la santé humaine par la chaîne alimentaire']],
                ['type' => 'investigations', 'title' => 'Investigations', 'items' => ['Recenser les sources institutionnelles et scientifiques datées', 'Distinguer faits établis, hypothèses et controverses']],
                ['type' => 'bibliography', 'title' => 'Bibliographie', 'items' => []],
            ],
        ];
    }
}
