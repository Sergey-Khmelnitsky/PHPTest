<?php

declare(strict_types=1);

namespace Tests\E2E;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\HttpClient;

#[Group('e2e')]
#[Group('security')]
final class SecurityE2ETest extends TestCase
{
    private HttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();
        $this->http = new HttpClient();
    }

    #[DataProvider('sqlInjectionQueryProvider')]
    public function testApiRejectsSqlInjectionInListQuery(string $path, array $query): void
    {
        $response = $this->http->get($path, $query);
        $this->assertSame(400, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('bad_request', $json['error']['code']);

        // Schema still intact.
        $check = $this->http->get('/api/categories');
        $this->assertSame(200, $check->getStatusCode());
        $this->assertNotEmpty(HttpClient::json($check)['data']);
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, scalar>}>
     */
    public static function sqlInjectionQueryProvider(): iterable
    {
        yield 'sort drop' => ['/api/articles', ['sort' => 'views; DROP TABLE articles']];
        yield 'sort union' => ['/api/categories/php/articles', ['sort' => 'id UNION SELECT']];
        yield 'order injection' => ['/api/articles', ['order' => 'desc)--']];
        yield 'page or' => ['/api/articles', ['page' => '1 OR 1=1']];
        yield 'per_page comment' => ['/api/categories/php/articles', ['per_page' => '10--']];
    }

    #[DataProvider('pathInjectionProvider')]
    public function testMaliciousSlugsDoNotMatchRoutes(string $path): void
    {
        $response = $this->http->get($path);
        $this->assertSame(404, $response->getStatusCode());
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function pathInjectionProvider(): iterable
    {
        yield 'sql in article slug' => ["/api/articles/foo'%20OR%201=1--"];
        yield 'union slug' => ['/api/articles/x%20UNION%20SELECT%201'];
        yield 'dots in slug' => ['/api/articles/foo..bar'];
        yield 'encoded slash' => ['/api/articles/foo%2Fbar'];
        yield 'null byte style' => ['/api/categories/php%00'];
        yield 'html sql slug' => ["/category/php'%20OR%20'1'='1"];
        yield 'html traversal' => ['/article/../../etc/passwd'];
    }

    public function testHtmlEscapesXssPayloadInArticleBody(): void
    {
        $response = $this->http->get('/article/escaping-ampersand-lt-quotes');
        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();

        $this->assertStringNotContainsString('<script>alert("xss")</script>', $body);
        $this->assertStringContainsString('&lt;script&gt;', $body);
        $this->assertStringContainsString('alert(&quot;xss&quot;)', $body);
    }

    public function testHtmlEscapesXssInTitleWithQuotesAndAmpersand(): void
    {
        $response = $this->http->get('/article/title-with-quotes-and-ampersand');
        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();

        $this->assertStringContainsString('&amp;', $body);
        $this->assertStringNotContainsString('Заголовок с «кавычками» и символом & в середине</title>', $body);
    }

    public function testHtmlInvalidSortReturns400(): void
    {
        $response = $this->http->get('/category/php', ['sort' => 'views; DROP TABLE']);
        $this->assertSame(400, $response->getStatusCode());
        $body = (string) $response->getBody();
        $this->assertStringContainsString('400', $body);
        $this->assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    public function testHtmlFutureArticleReturns404(): void
    {
        $response = $this->http->get('/article/scheduled-article-tomorrow');
        $this->assertSame(404, $response->getStatusCode());
    }

    public function testHtmlUnknownCategoryReturns404(): void
    {
        $response = $this->http->get('/category/no-such-category');
        $this->assertSame(404, $response->getStatusCode());
    }

    public function testRelatedApiNeverReturnsSelf(): void
    {
        $response = $this->http->get('/api/articles/fullstack-php-mysql-docker/related');
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $slugs = array_column($json['data'], 'slug');
        $this->assertNotContains('fullstack-php-mysql-docker', $slugs);
        $this->assertNotContains('scheduled-article-tomorrow', $slugs);
        $this->assertLessThanOrEqual(3, count($slugs));
    }

    public function testPerPageBoundaryFiftyAllowedFiftyOneRejected(): void
    {
        $ok = $this->http->get('/api/articles', ['per_page' => 50]);
        $this->assertSame(200, $ok->getStatusCode());

        $bad = $this->http->get('/api/articles', ['per_page' => 51]);
        $this->assertSame(400, $bad->getStatusCode());
    }

    public function testPageAboveMaxRejected(): void
    {
        $bad = $this->http->get('/api/articles', ['page' => 1001]);
        $this->assertSame(400, $bad->getStatusCode());
        $json = HttpClient::json($bad);
        $this->assertSame('bad_request', $json['error']['code']);
    }

    public function testHomeDoesNotRenderEmptyDraftsOrRawScript(): void
    {
        $response = $this->http->get('/');
        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        $this->assertStringNotContainsString('Empty Drafts', $body);
        $this->assertStringNotContainsString('<script>alert', $body);
        $this->assertStringContainsString('Singleton', $body);
    }

    public function testCategoryPaginationPreservesSortQuery(): void
    {
        $response = $this->http->get('/category/php', [
            'sort' => 'views',
            'order' => 'desc',
            'page' => 2,
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        $this->assertStringContainsString('sort=views', $body);
        $this->assertStringContainsString('Page 2 of', $body);
    }
}
