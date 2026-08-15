<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Router;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/api/articles/{slug}', static function (): void {});
        $this->router->get('/api/articles/{slug}/related', static function (): void {});
        $this->router->get('/api/categories/{slug}/articles', static function (): void {});
        $this->router->get('/api/categories', static function (): void {});
    }

    public function testMatchesApiArticleSlug(): void
    {
        $match = $this->router->match('GET', '/api/articles/foo-bar');
        $this->assertNotNull($match);
        $this->assertSame('/api/articles/{slug}', $match['pattern']);
        $this->assertSame(['slug' => 'foo-bar'], $match['params']);
    }

    public function testTrailingSlashIsNormalized(): void
    {
        $match = $this->router->match('GET', '/api/articles/foo-bar/');
        $this->assertNotNull($match);
        $this->assertSame('foo-bar', $match['params']['slug']);
    }

    public function testQueryStringIsIgnoredForMatching(): void
    {
        $match = $this->router->match('GET', '/api/articles/foo?sort=views');
        $this->assertNotNull($match);
        $this->assertSame('foo', $match['params']['slug']);
    }

    public function testRelatedRouteIsDistinctFromShow(): void
    {
        $match = $this->router->match('GET', '/api/articles/foo/related');
        $this->assertNotNull($match);
        $this->assertSame('/api/articles/{slug}/related', $match['pattern']);
    }

    public function testInvalidSlugCharsetDoesNotMatch(): void
    {
        $this->assertNull($this->router->match('GET', '/api/articles/Foo'));
        $this->assertNull($this->router->match('GET', '/api/articles/foo_bar'));
        $this->assertNull($this->router->match('GET', '/api/categories/PHP'));
        $this->assertNull($this->router->match('GET', '/api/articles/' . rawurlencode('статья')));
    }

    public function testMethodMismatchReturnsNull(): void
    {
        $this->assertNull($this->router->match('POST', '/api/articles/foo'));
        $this->assertNull($this->router->match('PUT', '/api/categories'));
    }

    public function testNormalizePath(): void
    {
        $this->assertSame('/', $this->router->normalizePath(''));
        $this->assertSame('/', $this->router->normalizePath('/'));
        $this->assertSame('/api/articles/x', $this->router->normalizePath('/api/articles/x/'));
        $this->assertSame('/api/articles/x', $this->router->normalizePath('/api/articles/x?q=1'));
    }

    public function testCategoryArticlesRoute(): void
    {
        $match = $this->router->match('GET', '/api/categories/php/articles');
        $this->assertNotNull($match);
        $this->assertSame('/api/categories/{slug}/articles', $match['pattern']);
        $this->assertSame('php', $match['params']['slug']);
    }

    public function testSqlAndTraversalSlugsDoNotMatch(): void
    {
        $this->assertNull($this->router->match('GET', "/api/articles/foo' OR '1'='1"));
        $this->assertNull($this->router->match('GET', '/api/articles/foo;drop-table'));
        $this->assertNull($this->router->match('GET', '/api/articles/../categories'));
        $this->assertNull($this->router->match('GET', '/api/articles/foo/bar'));
        $this->assertNull($this->router->match('GET', '/category/php%00x'));
    }

    public function testHtmlRoutesMatchValidSlugs(): void
    {
        $this->router->get('/category/{slug}', static function (): void {});
        $this->router->get('/article/{slug}', static function (): void {});

        $category = $this->router->match('GET', '/category/php');
        $this->assertNotNull($category);
        $this->assertSame('php', $category['params']['slug']);

        $article = $this->router->match('GET', '/article/singleton-only-article');
        $this->assertNotNull($article);
        $this->assertSame('singleton-only-article', $article['params']['slug']);
    }
}
