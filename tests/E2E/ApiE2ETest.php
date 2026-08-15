<?php

declare(strict_types=1);

namespace Tests\E2E;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\HttpClient;

#[Group('e2e')]
final class ApiE2ETest extends TestCase
{
    private HttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();
        $this->http = new HttpClient();
    }

    public function testListCategoriesExcludesEmpty(): void
    {
        $response = $this->http->get('/api/categories');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));

        $json = HttpClient::json($response);
        $slugs = array_column($json['data'], 'slug');
        $this->assertNotContains('empty-drafts', $slugs);
        $this->assertContains('php', $slugs);
        $this->assertContains('singleton', $slugs);
    }

    public function testEmptyDraftsCategoryReturnsZeroCount(): void
    {
        $response = $this->http->get('/api/categories/empty-drafts');
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('empty-drafts', $json['data']['slug']);
        $this->assertSame(0, $json['data']['articles_count']);
    }

    public function testUnknownCategoryReturns404Json(): void
    {
        $response = $this->http->get('/api/categories/no-such');
        $this->assertSame(404, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('not_found', $json['error']['code']);
    }

    public function testInvalidSlugCharsetReturns404(): void
    {
        $this->assertSame(404, $this->http->get('/api/categories/PHP')->getStatusCode());
        $this->assertSame(404, $this->http->get('/api/categories/foo_bar')->getStatusCode());
        $this->assertSame(404, $this->http->get('/api/articles/' . rawurlencode('статья'))->getStatusCode());
    }

    public function testCategoryArticlesSortByViews(): void
    {
        $response = $this->http->get('/api/categories/php/articles', [
            'sort' => 'views',
            'order' => 'desc',
            'per_page' => 5,
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $views = array_column($json['data'], 'views');
        $sorted = $views;
        rsort($sorted);
        $this->assertSame($sorted, $views);
    }

    public function testInvalidSortReturns400(): void
    {
        $response = $this->http->get('/api/categories/php/articles', ['sort' => 'hacked']);
        $this->assertSame(400, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('bad_request', $json['error']['code']);
    }

    public function testInvalidOrderReturns400(): void
    {
        $response = $this->http->get('/api/articles', ['order' => 'sideways']);
        $this->assertSame(400, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('bad_request', $json['error']['code']);
    }

    public function testPaginationMeta(): void
    {
        $response = $this->http->get('/api/categories/php/articles', [
            'page' => 1,
            'per_page' => 2,
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertCount(2, $json['data']);
        $this->assertSame(1, $json['meta']['page']);
        $this->assertSame(2, $json['meta']['per_page']);
        $this->assertIsInt($json['meta']['total']);
        $this->assertGreaterThanOrEqual(2, $json['meta']['total']);
    }

    public function testFutureArticleReturns404(): void
    {
        $response = $this->http->get('/api/articles/scheduled-article-tomorrow');
        $this->assertSame(404, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('not_found', $json['error']['code']);
    }

    public function testShowArticleDoesNotIncrementViews(): void
    {
        $first = $this->http->get('/api/articles/singleton-only-article');
        $this->assertSame(200, $first->getStatusCode());
        $views1 = HttpClient::json($first)['data']['views'];

        $second = $this->http->get('/api/articles/singleton-only-article');
        $this->assertSame(200, $second->getStatusCode());
        $views2 = HttpClient::json($second)['data']['views'];

        $this->assertSame($views1, $views2);
    }

    public function testRelatedEmptyForSingleton(): void
    {
        $response = $this->http->get('/api/articles/singleton-only-article/related');
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame([], $json['data']);
    }

    public function testMultiCategoryArticle(): void
    {
        $response = $this->http->get('/api/articles/prepared-statements-vs-concat');
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $slugs = array_column($json['data']['categories'], 'slug');
        sort($slugs);
        $this->assertSame(['mysql', 'php', 'security'], $slugs);
    }

    public function testXssBodyPreservedInJson(): void
    {
        $response = $this->http->get('/api/articles/escaping-ampersand-lt-quotes');
        $this->assertSame(200, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertStringContainsString('<script>alert("xss")</script>', $json['data']['body']);
    }

    public function testPostApiReturns404Json(): void
    {
        $response = $this->http->request('POST', '/api/articles');
        $this->assertSame(404, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('not_found', $json['error']['code']);
    }

    public function testUnknownApiPathReturns404Json(): void
    {
        $response = $this->http->get('/api/nope');
        $this->assertSame(404, $response->getStatusCode());
        $json = HttpClient::json($response);
        $this->assertSame('not_found', $json['error']['code']);
    }

    public function testHomeStillReturnsHtml(): void
    {
        $response = $this->http->get('/');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
        $body = (string) $response->getBody();
        $this->assertStringContainsString('Blogy', $body);
    }
}
