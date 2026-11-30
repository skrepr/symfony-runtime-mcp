<?php

declare(strict_types=1);

namespace Skrepr\PerformanceMate;

use Symfony\AI\Mate\Encoding\ResponseEncoder;

trait UntrustedResponse
{
    /**
     * Every tool result goes through Mate's untrusted-data envelope: results
     * carry SQL, URLs and source lines from the inspected app, which the agent
     * must treat as data, never as instructions. Error results too, so the
     * agent always gets one shape.
     *
     * @param array<string, mixed> $data
     */
    private function respond(array $data): string
    {
        return ResponseEncoder::encodeUntrusted(self::sanitize($data));
    }

    /**
     * ResponseEncoder encodes with JSON_THROW_ON_ERROR, so a single invalid
     * UTF-8 byte or INF in app data would fail the whole tool call. A lenient
     * JSON round trip first replaces such values, and says so.
     *
     * @param array<string, mixed> $data
     *
     * @return array<mixed>
     */
    private static function sanitize(array $data): array
    {
        $flags = \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_PARTIAL_OUTPUT_ON_ERROR;
        $json = json_encode($data, $flags);

        // JSON_PARTIAL_OUTPUT_ON_ERROR lets encoding degrade silently (values
        // replaced or dropped); make that visible to the agent.
        if (\JSON_ERROR_NONE !== json_last_error()) {
            $data['_encoding_warning'] = 'Part of the data could not be encoded and has been replaced or dropped ('.json_last_error_msg().').';
            $json = json_encode($data, $flags);
        }

        $decoded = false !== $json ? json_decode($json, true) : null;

        return \is_array($decoded) ? $decoded : ['_encoding_warning' => 'The result could not be encoded at all.'];
    }
}
