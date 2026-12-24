<?php

namespace Shopee\Tests;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Shopee\ClientV2;

class ClientV2UploadVideoPartTest extends TestCase
{
    use ClientTrait;

    private function sendPart(string $chunk): array
    {
        $history = [];
        $httpClient = $this->createHttpClient(new Response(200, [], '{}'), $history);
        $client = $this->createClientV2([], $httpClient);

        $request = $client->newRequest('/api/v2/media_space/upload_video_part', ClientV2::API_TYPE_SHOP);
        $client->uploadVideoPart($request, 'sg-video-upload-id', 'video.mp4', $chunk, 0);

        $this->assertCount(1, $history);

        return [$history[0]['request'], (string) $history[0]['request']->getBody()];
    }

    /**
     * curl 8.x stops sending the body after Content-Length bytes. A Content-Length smaller than the
     * multipart body cuts off the end of part_content and the closing boundary, and Shopee rejects
     * the part with "product.error_param: parameter invalid".
     */
    public function testContentLengthDoesNotUnderstateMultipartBody()
    {
        [$request, $body] = $this->sendPart(str_repeat('A', 4096));

        if ($request->hasHeader('Content-Length')) {
            $this->assertSame(strlen($body), (int) $request->getHeaderLine('Content-Length'));
        }
        $this->assertSame(strlen($body), $request->getBody()->getSize());
    }

    public function testBodyCarriesWholeChunkAndClosingBoundary()
    {
        $chunk = random_bytes(4096);

        [$request, $body] = $this->sendPart($chunk);

        preg_match('/boundary=([^;\s]+)/', $request->getHeaderLine('Content-Type'), $matches);
        $this->assertNotEmpty($matches, 'request must be multipart/form-data');
        $this->assertStringContainsString($chunk . "\r\n--" . $matches[1] . "--\r\n", $body);
        $this->assertStringContainsString(md5($chunk), $body);
    }
}
