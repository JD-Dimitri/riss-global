<?php

declare(strict_types=1);

namespace App\Editor;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Valide et normalise le contenu structuré d'un article (format « standard »).
 * Le contenu est du texte brut : aucun HTML n'est interprété à l'affichage.
 */
final class ArticleContentValidator
{
    public const TYPES = [
        'notice', 'summary', 'definition', 'text', 'mechanisms', 'hypotheses', 'controversies',
        'proposals', 'investigations', 'sources', 'bibliography',
    ];
    private const MAX_SECTIONS = 100;
    private const MAX_TITLE = 200;
    private const MAX_TEXT = 20000;
    private const MAX_ITEMS = 200;
    private const MAX_ITEM = 2000;

    /**
     * @return array{sections: list<array{type: string, title?: string, text?: string, items?: list<string>}>}
     */
    public function normalize(mixed $content): array
    {
        if (!\is_array($content) || !\is_array($content['sections'] ?? null) || !array_is_list($content['sections'])) {
            throw new UnprocessableEntityHttpException('Contenu invalide : une liste « sections » est attendue.');
        }
        if (\count($content['sections']) > self::MAX_SECTIONS) {
            throw new UnprocessableEntityHttpException('Contenu invalide : trop de sections.');
        }
        $sections = [];
        foreach ($content['sections'] as $i => $s) {
            $n = $i + 1;
            if (!\is_array($s) || !\in_array($s['type'] ?? null, self::TYPES, true)) {
                throw new UnprocessableEntityHttpException(\sprintf('Section %d : type inconnu.', $n));
            }
            $out = ['type' => (string) $s['type']];
            if (null !== ($title = $this->text($s, 'title', self::MAX_TITLE, $n))) {
                $out['title'] = $title;
            }
            if (null !== ($text = $this->text($s, 'text', self::MAX_TEXT, $n))) {
                $out['text'] = $text;
            }
            if (\array_key_exists('items', $s)) {
                $items = $s['items'];
                if (!\is_array($items) || !array_is_list($items) || \count($items) > self::MAX_ITEMS) {
                    throw new UnprocessableEntityHttpException(\sprintf('Section %d : liste d\'éléments invalide.', $n));
                }
                $clean = [];
                foreach ($items as $item) {
                    if (!\is_string($item) || mb_strlen($item) > self::MAX_ITEM) {
                        throw new UnprocessableEntityHttpException(\sprintf('Section %d : élément invalide ou trop long.', $n));
                    }
                    if ('' !== trim($item)) {
                        $clean[] = trim($item);
                    }
                }
                $out['items'] = $clean;
            }
            $sections[] = $out;
        }

        return ['sections' => $sections];
    }

    /** @param array<mixed> $s */
    private function text(array $s, string $key, int $max, int $n): ?string
    {
        if (!\array_key_exists($key, $s) || null === $s[$key]) {
            return null;
        }
        if (!\is_string($s[$key]) || mb_strlen($s[$key]) > $max) {
            throw new UnprocessableEntityHttpException(\sprintf('Section %d : champ « %s » invalide ou trop long.', $n, $key));
        }
        $v = trim($s[$key]);

        return '' === $v ? null : $v;
    }
}
