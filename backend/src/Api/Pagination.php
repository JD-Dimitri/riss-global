<?php

declare(strict_types=1);

namespace App\Api;

use Symfony\Component\HttpFoundation\Request;

final class Pagination
{
    public const MAX_LIMIT = 100;

    private function __construct(public readonly int $page, public readonly int $limit)
    {
    }

    public static function fromRequest(Request $request, int $defaultLimit = 25): self
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', $defaultLimit)));

        return new self($page, $limit);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->limit;
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return array<string, mixed>
     */
    public function envelope(array $items, int $total): array
    {
        return [
            'items' => $items,
            'page' => $this->page,
            'limit' => $this->limit,
            'total' => $total,
            'pages' => (int) ceil($total / $this->limit),
        ];
    }
}
