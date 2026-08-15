<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\ListQuery;
use App\Repositories\ArticleRepository;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\DatabaseTestCase;

#[Group('unit')]
final class ArticleRepositoryTest extends DatabaseTestCase
{
    private ArticleRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDatabase();
        $this->repo = new ArticleRepository($this->pdo());
    }

    public function testFutureArticleIsNotFound(): void
    {
        $this->assertNull($this->repo->findPublishedBySlug('scheduled-article-tomorrow'));
    }

    public function testListDoesNotIncludeFutureArticles(): void
    {
        $result = $this->repo->listPublished(null, ListQuery::fromArray(['per_page' => '50']));
        $slugs = array_column($result['items'], 'slug');
        $this->assertNotContains('scheduled-article-tomorrow', $slugs);
    }

    public function testSortByViewsDesc(): void
    {
        $result = $this->repo->listPublished(
            'php',
            ListQuery::fromArray(['sort' => 'views', 'order' => 'desc', 'per_page' => '5'])
        );
        $views = array_column($result['items'], 'views');
        $sorted = $views;
        rsort($sorted);
        $this->assertSame($sorted, $views);
    }

    public function testSortByPublishedAtAsc(): void
    {
        $result = $this->repo->listPublished(
            'php',
            ListQuery::fromArray(['sort' => 'published_at', 'order' => 'asc', 'per_page' => '5'])
        );
        $dates = array_column($result['items'], 'published_at');
        $sorted = $dates;
        sort($sorted);
        $this->assertSame($sorted, $dates);
    }

    public function testTieBreakSameDatetimeUsesIdDesc(): void
    {
        $result = $this->repo->listPublished(
            'php',
            ListQuery::fromArray([
                'sort' => 'published_at',
                'order' => 'desc',
                'per_page' => '50',
            ])
        );

        $pair = array_values(array_filter(
            $result['items'],
            static fn (array $a): bool => in_array($a['slug'], ['same-datetime-article-a', 'same-datetime-article-b'], true)
        ));

        $this->assertCount(2, $pair);
        $this->assertSame($pair[0]['published_at'], $pair[1]['published_at']);
        $this->assertGreaterThan($pair[1]['id'], $pair[0]['id']);
    }

    public function testPaginationBoundaries(): void
    {
        $page1 = $this->repo->listPublished(
            'php',
            ListQuery::fromArray(['page' => '1', 'per_page' => '2'])
        );
        $this->assertCount(2, $page1['items']);
        $this->assertGreaterThan(2, $page1['total']);

        $beyond = $this->repo->listPublished(
            'php',
            ListQuery::fromArray([
                'page' => (string) ((int) ceil($page1['total'] / 2) + 10),
                'per_page' => '2',
            ])
        );
        $this->assertSame([], $beyond['items']);
        $this->assertSame($page1['total'], $beyond['total']);
    }

    public function testRelatedEmptyForSingleton(): void
    {
        $related = $this->repo->related('singleton-only-article', 3);
        $this->assertSame([], $related);
    }

    public function testRelatedAtMostThree(): void
    {
        $related = $this->repo->related('escaping-ampersand-lt-quotes', 3);
        $this->assertLessThanOrEqual(3, count($related));
        $this->assertNotEmpty($related);
        foreach ($related as $item) {
            $this->assertNotSame('escaping-ampersand-lt-quotes', $item['slug']);
        }
    }

    public function testMultiCategoryArticle(): void
    {
        $article = $this->repo->findPublishedBySlug('prepared-statements-vs-concat');
        $this->assertNotNull($article);
        $slugs = array_column($article['categories'], 'slug');
        sort($slugs);
        $this->assertSame(['mysql', 'php', 'security'], $slugs);
    }

    public function testXssBodyIsPreservedAsText(): void
    {
        $article = $this->repo->findPublishedBySlug('escaping-ampersand-lt-quotes');
        $this->assertNotNull($article);
        $this->assertStringContainsString('<script>alert("xss")</script>', $article['body']);
    }

    public function testLatestPublishedByCategoryIdsLimitsAndOrder(): void
    {
        $pdo = $this->pdo();
        $ids = $pdo->query(
            "SELECT id, slug FROM categories WHERE slug IN ('php', 'singleton', 'empty-drafts')"
        )->fetchAll();
        $bySlug = [];
        foreach ($ids as $row) {
            $bySlug[$row['slug']] = (int) $row['id'];
        }

        $grouped = $this->repo->latestPublishedByCategoryIds(
            [$bySlug['php'], $bySlug['singleton'], $bySlug['empty-drafts']],
            3
        );

        $this->assertCount(3, $grouped[$bySlug['php']]);
        $this->assertCount(1, $grouped[$bySlug['singleton']]);
        $this->assertSame([], $grouped[$bySlug['empty-drafts']]);

        $phpDates = array_column($grouped[$bySlug['php']], 'published_at');
        $sorted = $phpDates;
        rsort($sorted);
        $this->assertSame($sorted, $phpDates);

        foreach ($grouped[$bySlug['php']] as $article) {
            $this->assertNotSame('scheduled-article-tomorrow', $article['slug']);
        }
    }

    public function testLatestPublishedByCategoryIdsEmptyInput(): void
    {
        $this->assertSame([], $this->repo->latestPublishedByCategoryIds([], 3));
        $this->assertSame([], $this->repo->latestPublishedByCategoryIds([1], 0));
    }

    public function testListForEmptyCategoryReturnsZeroItems(): void
    {
        $result = $this->repo->listPublished(
            'empty-drafts',
            ListQuery::fromArray(['per_page' => '10'])
        );
        $this->assertSame(0, $result['total']);
        $this->assertSame([], $result['items']);
    }

    public function testTieBreakSameViewsUsesIdDesc(): void
    {
        $result = $this->repo->listPublished(
            'php',
            ListQuery::fromArray([
                'sort' => 'views',
                'order' => 'desc',
                'per_page' => '50',
            ])
        );

        $sameViews = array_values(array_filter(
            $result['items'],
            static fn (array $a): bool => $a['views'] === 333
        ));

        $this->assertCount(3, $sameViews);
        $this->assertGreaterThan($sameViews[1]['id'], $sameViews[0]['id']);
        $this->assertGreaterThan($sameViews[2]['id'], $sameViews[1]['id']);
    }

    public function testRelatedExcludesSelfAndFutureArticles(): void
    {
        $related = $this->repo->related('fullstack-php-mysql-docker', 3);
        $this->assertNotEmpty($related);
        $this->assertLessThanOrEqual(3, count($related));

        $slugs = array_column($related, 'slug');
        $this->assertNotContains('fullstack-php-mysql-docker', $slugs);
        $this->assertNotContains('scheduled-article-tomorrow', $slugs);

        $dates = array_column($related, 'published_at');
        $sorted = $dates;
        rsort($sorted);
        $this->assertSame($sorted, $dates);
    }

    public function testRelatedForUnknownSlugIsEmpty(): void
    {
        $this->assertSame([], $this->repo->related('no-such-article-slug', 3));
    }

    public function testSqlInjectionInSlugDoesNotBreakQueries(): void
    {
        $payload = "php' OR '1'='1";
        $this->assertNull($this->repo->findPublishedBySlug($payload));

        $result = $this->repo->listPublished($payload, ListQuery::fromArray(['per_page' => '5']));
        $this->assertSame(0, $result['total']);
        $this->assertSame([], $result['items']);

        // Tables still readable after malicious slug attempts.
        $ok = $this->repo->listPublished('php', ListQuery::fromArray(['per_page' => '1']));
        $this->assertGreaterThan(0, $ok['total']);
    }

    public function testPaginationPagesAreDisjoint(): void
    {
        $page1 = $this->repo->listPublished(
            'php',
            ListQuery::fromArray(['page' => '1', 'per_page' => '5', 'sort' => 'published_at', 'order' => 'desc'])
        );
        $page2 = $this->repo->listPublished(
            'php',
            ListQuery::fromArray(['page' => '2', 'per_page' => '5', 'sort' => 'published_at', 'order' => 'desc'])
        );

        $ids1 = array_column($page1['items'], 'id');
        $ids2 = array_column($page2['items'], 'id');
        $this->assertSame([], array_intersect($ids1, $ids2));
        $this->assertSame($page1['total'], $page2['total']);
    }

    public function testLongSlugArticleIsFindable(): void
    {
        $slug = 'very-long-article-title-slug-for-edge-case-wrapping-and-layout-stress-testing-on-home-and-category-pages';
        $article = $this->repo->findPublishedBySlug($slug);
        $this->assertNotNull($article);
        $this->assertSame($slug, $article['slug']);
        $this->assertGreaterThanOrEqual(2, count($article['categories']));
    }

    public function testIncrementViewsAtomic(): void
    {
        $this->reseedDatabase();
        $this->repo = new ArticleRepository($this->pdo());

        $before = $this->repo->findPublishedBySlug('singleton-only-article');
        $this->assertNotNull($before);
        $viewsBefore = (int) $before['views'];

        $this->repo->incrementViews((int) $before['id']);
        $this->repo->incrementViews((int) $before['id']);

        $after = $this->repo->findPublishedBySlug('singleton-only-article');
        $this->assertNotNull($after);
        $this->assertSame($viewsBefore + 2, (int) $after['views']);
    }
}
