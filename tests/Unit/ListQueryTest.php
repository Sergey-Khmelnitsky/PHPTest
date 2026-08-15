<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\ListQuery;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class ListQueryTest extends TestCase
{
    public function testDefaults(): void
    {
        $q = ListQuery::fromArray([]);
        $this->assertSame('published_at', $q->sort);
        $this->assertSame('desc', $q->order);
        $this->assertSame(1, $q->page);
        $this->assertSame(10, $q->perPage);
        $this->assertSame(0, $q->offset());
    }

    public function testValidCustomValues(): void
    {
        $q = ListQuery::fromArray([
            'sort' => 'views',
            'order' => 'asc',
            'page' => '3',
            'per_page' => '25',
        ]);
        $this->assertSame('views', $q->sort);
        $this->assertSame('asc', $q->order);
        $this->assertSame(3, $q->page);
        $this->assertSame(25, $q->perPage);
        $this->assertSame(50, $q->offset());
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(array $query, string $messageContains): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($messageContains);
        ListQuery::fromArray($query);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidProvider(): iterable
    {
        yield 'bad sort' => [['sort' => 'hacked'], 'Invalid sort'];
        yield 'sql injection sort' => [['sort' => 'views; DROP TABLE'], 'Invalid sort'];
        yield 'union sort' => [['sort' => 'published_at UNION SELECT'], 'Invalid sort'];
        yield 'comment sort' => [['sort' => 'views--'], 'Invalid sort'];
        yield 'subquery sort' => [['sort' => '(SELECT 1)'], 'Invalid sort'];
        yield 'bad order' => [['order' => 'sideways'], 'Invalid order'];
        yield 'sql order' => [['order' => 'desc; DROP TABLE articles'], 'Invalid order'];
        yield 'order boolean' => [['order' => 'true'], 'Invalid order'];
        yield 'page zero' => [['page' => 0], 'Invalid page'];
        yield 'page negative' => [['page' => -1], 'Invalid page'];
        yield 'page float string' => [['page' => '2.5'], 'Invalid page'];
        yield 'page empty' => [['page' => ''], 'Invalid page'];
        yield 'page alpha' => [['page' => 'abc'], 'Invalid page'];
        yield 'page sql' => [['page' => '1 OR 1=1'], 'Invalid page'];
        yield 'page array-like' => [['page' => '1; SELECT'], 'Invalid page'];
        yield 'page above max' => [['page' => ListQuery::MAX_PAGE + 1], 'Invalid page'];
        yield 'page int max' => [['page' => PHP_INT_MAX], 'Invalid page'];
        yield 'per_page zero' => [['per_page' => 0], 'Invalid per_page'];
        yield 'per_page 51' => [['per_page' => 51], 'Invalid per_page'];
        yield 'per_page empty' => [['per_page' => ''], 'Invalid per_page'];
        yield 'per_page float' => [['per_page' => '10.5'], 'Invalid per_page'];
        yield 'per_page sql' => [['per_page' => '10; DROP'], 'Invalid per_page'];
        yield 'per_page negative string' => [['per_page' => '-5'], 'Invalid per_page'];
    }

    public function testMaxPageAllowed(): void
    {
        $q = ListQuery::fromArray(['page' => (string) ListQuery::MAX_PAGE]);
        $this->assertSame(ListQuery::MAX_PAGE, $q->page);
    }
}