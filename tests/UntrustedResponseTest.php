<?php

declare(strict_types=1);

namespace Skrepr\PerformanceMate\Tests;

use PHPUnit\Framework\TestCase;
use Skrepr\PerformanceMate\UntrustedResponse;
use Symfony\AI\Mate\Encoding\ResponseEncoder;

final class UntrustedResponseTest extends TestCase
{
    /**
     * Encodes through the trait and returns the payload inside the envelope.
     *
     * @param array<string, mixed> $data
     *
     * @return array<mixed>
     */
    private function payload(array $data): array
    {
        $responder = new class {
            use UntrustedResponse;

            /**
             * @param array<string, mixed> $data
             */
            public function encode(array $data): string
            {
                return $this->respond($data);
            }
        };

        $decoded = ResponseEncoder::decode($responder->encode($data));
        self::assertIsArray($decoded);
        self::assertSame(ResponseEncoder::UNTRUSTED_NOTICE, $decoded['_security_notice'] ?? null);
        self::assertIsArray($decoded['untrusted_data'] ?? null);

        return $decoded['untrusted_data'];
    }

    public function testWrapsCleanDataUnchanged(): void
    {
        self::assertSame(['a' => 1, 'b' => 'two'], $this->payload(['a' => 1, 'b' => 'two']));
    }

    public function testSubstitutesInvalidUtf8InsteadOfFailing(): void
    {
        $payload = $this->payload(['name' => "valid \xB1\x31 partly"]);

        self::assertIsString($payload['name']);
        self::assertStringStartsWith('valid ', $payload['name']);
    }

    public function testAddsEncodingWarningWhenDataDegrades(): void
    {
        $payload = $this->payload(['value' => \INF]);

        self::assertArrayHasKey('_encoding_warning', $payload);
        self::assertSame(0, $payload['value']);
    }

    public function testNoWarningKeyForCleanData(): void
    {
        self::assertArrayNotHasKey('_encoding_warning', $this->payload(['a' => 1]));
    }
}
