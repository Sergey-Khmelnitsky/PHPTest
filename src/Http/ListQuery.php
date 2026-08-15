<?php

declare(strict_types=1);

namespace App\Http;

use InvalidArgumentException;

final class ListQuery
{
    public const SORT_PUBLISHED_AT = 'published_at';
    public const SORT_VIEWS = 'views';

    public const ORDER_ASC = 'asc';
    public const ORDER_DESC = 'desc';

    public const MAX_PAGE = 1000;
    public const MAX_PER_PAGE = 50;

    public readonly string $sort;
    public readonly string $order;
    public readonly int $page;
    public readonly int $perPage;

    private function __construct(string $sort, string $order, int $page, int $perPage)
    {
        $this->sort = $sort;
        $this->order = $order;
        $this->page = $page;
        $this->perPage = $perPage;
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function fromArray(array $query): self
    {
        $sort = array_key_exists('sort', $query) ? (string) $query['sort'] : self::SORT_PUBLISHED_AT;
        if ($sort !== self::SORT_PUBLISHED_AT && $sort !== self::SORT_VIEWS) {
            throw new InvalidArgumentException('Invalid sort. Allowed: published_at, views.');
        }

        $order = array_key_exists('order', $query)
            ? strtolower((string) $query['order'])
            : self::ORDER_DESC;
        if ($order !== self::ORDER_ASC && $order !== self::ORDER_DESC) {
            throw new InvalidArgumentException('Invalid order. Allowed: asc, desc.');
        }

        $page = self::parseBoundedInt($query['page'] ?? 1, 'page', 1, self::MAX_PAGE);
        $perPage = self::parseBoundedInt($query['per_page'] ?? 10, 'per_page', 1, self::MAX_PER_PAGE);

        return new self($sort, $order, $page, $perPage);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    private static function parseBoundedInt(mixed $value, string $field, int $min, int $max): int
    {
        if (is_int($value)) {
            $int = $value;
        } elseif (is_string($value) && $value !== '' && ctype_digit($value)) {
            $int = (int) $value;
        } else {
            throw new InvalidArgumentException(self::invalidMessage($field));
        }

        if ($int < $min || $int > $max) {
            throw new InvalidArgumentException(self::invalidMessage($field));
        }

        return $int;
    }

    private static function invalidMessage(string $field): string
    {
        if ($field === 'per_page') {
            return 'Invalid per_page. Must be an integer between 1 and ' . self::MAX_PER_PAGE . '.';
        }

        return 'Invalid page. Must be an integer between 1 and ' . self::MAX_PAGE . '.';
    }
}
