<?php

declare(strict_types=1);

namespace Tests\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

final class HttpClient
{
    private Client $client;

    public function __construct(?string $baseUrl = null)
    {
        $base = rtrim($baseUrl ?? (getenv('APP_BASE_URL') ?: 'http://127.0.0.1:8080'), '/');
        $this->client = new Client([
            'base_uri' => $base . '/',
            'http_errors' => false,
            'timeout' => 15,
        ]);
    }

    /**
     * @param array<string, scalar|null> $query
     * @throws GuzzleException
     */
    public function get(string $path, array $query = []): ResponseInterface
    {
        return $this->client->request('GET', ltrim($path, '/'), [
            'query' => $query,
        ]);
    }

    /**
     * @throws GuzzleException
     */
    public function request(string $method, string $path): ResponseInterface
    {
        return $this->client->request($method, ltrim($path, '/'));
    }

    /**
     * @return array<string, mixed>
     */
    public static function json(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Response is not valid JSON: ' . $body);
        }

        return $decoded;
    }
}
