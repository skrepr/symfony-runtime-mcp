<?php

declare(strict_types=1);

namespace Skrepr\PerformanceMate\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Discovery\ReflectionDiscoverer;

/**
 * Guards the contract with Mate: the tools must be found by Mate's own
 * reflection discovery over the scan-dirs from composer.json. Discovery
 * swallows per-file errors, so a wrong attribute or an unloadable class
 * would otherwise only show up as a silently missing tool.
 */
final class ToolDiscoveryTest extends TestCase
{
    public function testMateDiscoversAllTools(): void
    {
        $tools = (new ReflectionDiscoverer())->discover(\dirname(__DIR__), ['src'])->getTools();

        $names = array_keys($tools);
        sort($names);

        self::assertSame(
            ['detect_n_plus_one', 'explain_query', 'profile_diff', 'slow_queries'],
            $names,
        );
    }
}
