<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\JsonResponse;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class JsonResponseTest extends TestCase
{
    public function testErrorShape(): void
    {
        ob_start();
        JsonResponse::error('not_found', 'Resource not found.', 404);
        $body = ob_get_clean();

        $decoded = json_decode((string) $body, true);
        $this->assertIsArray($decoded);
        $this->assertSame('not_found', $decoded['error']['code']);
        $this->assertSame('Resource not found.', $decoded['error']['message']);
        $this->assertSame(404, http_response_code());
    }

    public function testSendData(): void
    {
        ob_start();
        JsonResponse::send(['data' => ['ok' => true]], 200);
        $body = ob_get_clean();

        $decoded = json_decode((string) $body, true);
        $this->assertTrue($decoded['data']['ok']);
        $this->assertSame(200, http_response_code());
    }
}
