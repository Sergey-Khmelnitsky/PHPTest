<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repositories\CategoryRepository;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\DatabaseTestCase;

#[Group('unit')]
final class CategoryRepositoryTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDatabase();
    }

    public function testListExcludesEmptyCategory(): void
    {
        $repo = new CategoryRepository($this->pdo());
        $list = $repo->listWithPublishedArticles();
        $slugs = array_column($list, 'slug');

        $this->assertNotContains('empty-drafts', $slugs);
        $this->assertContains('php', $slugs);
        $this->assertContains('singleton', $slugs);
    }

    public function testEmptyDraftsExistsWithZeroCount(): void
    {
        $repo = new CategoryRepository($this->pdo());
        $category = $repo->findBySlug('empty-drafts');

        $this->assertNotNull($category);
        $this->assertSame(0, $category['articles_count']);
    }

    public function testUnknownSlugReturnsNull(): void
    {
        $repo = new CategoryRepository($this->pdo());
        $this->assertNull($repo->findBySlug('no-such-category'));
    }

    public function testSingletonHasOnePublishedArticle(): void
    {
        $repo = new CategoryRepository($this->pdo());
        $category = $repo->findBySlug('singleton');
        $this->assertNotNull($category);
        $this->assertSame(1, $category['articles_count']);
    }
}
