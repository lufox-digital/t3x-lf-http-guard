<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Netresearch\HttpGuard\Tests\Unit\Policy;

use Netresearch\HttpGuard\Cidr;
use Netresearch\HttpGuard\GuardConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** A policy keeps only the networks that no other network of the list contains. Its revision depends on them. */
final class GuardConfigNetworkListTest extends TestCase
{
    /** @param list<string> $networks */
    #[DataProvider('overlappingNetworks')]
    public function testExactlyTheNetworksOutsideOfEveryOtherOneRemain(array $networks): void
    {
        $parsed   = array_map(static fn (string $network): Cidr => Cidr::parse($network), array_values(array_unique($networks)));
        $expected = [];
        foreach ($parsed as $network) {
            foreach ($parsed as $other) {
                if ($other !== $network && $other->containsNetwork($network)) {
                    continue 2;
                }
            }
            $expected[] = $network->cidr;
        }
        $config = GuardConfig::fromArray(['deniedCidrs' => $networks]);
        self::assertEqualsCanonicalizing($expected, $config->data['deniedCidrs']);
        self::assertSame($config->data['deniedCidrs'], GuardConfig::fromArray(['deniedCidrs' => array_reverse($networks)])->data['deniedCidrs']);
        self::assertSame($config->revision, GuardConfig::fromArray(['deniedCidrs' => $expected])->revision);
    }

    /** @return iterable<string,array{list<string>}> */
    public static function overlappingNetworks(): iterable
    {
        yield 'one inside a network that is itself inside another one' => [['10.1.2.0/24', '10.0.0.0/8', '10.1.0.0/16', '10.1.2.0/24']];
        yield 'neighbours and equal bits with another length' => [['10.0.0.0/9', '10.128.0.0/9', '11.0.0.0/8', '10.0.0.0/32', '10.127.255.255/32', '12.0.0.0/32']];
        yield 'everything in one family' => [['0.0.0.0/0', '0.0.0.0/32', '255.255.255.255/32', '::/128', 'fd00::/8']];
        yield 'both families' => [['::/0', 'fd00::/8', '0.0.0.0/0', '10.0.0.0/8']];
        $random = new Randomizer(new Mt19937(20261226));
        foreach ([0, 4, 9, 16, 23, 30] as $shortest) {
            foreach ([10, 60, 300] as $count) {
                $networks = [];
                for ($index = 0; $index < $count; ++$index) {
                    $bytes  = $random->getInt(0, 2) === 0 ? 16 : 4;
                    $prefix = $random->getInt($shortest * $bytes / 4, $bytes * 8);
                    $packed = '';
                    // Few different bytes, so that many networks contain each other.
                    for ($byte = 0; $byte < $bytes; ++$byte) {
                        $packed .= chr([0, 32, 128, 255][$random->getInt(0, $byte < 2 ? 3 : 1)]);
                    }
                    $networks[] = inet_ntop(Cidr::networkBits($packed, $prefix)) . '/' . $prefix;
                }
                yield $count . ' random networks from /' . $shortest => [$networks];
            }
        }
    }

    /** The revision depends on the order as well: family, length, then the text of the network and not its bits. */
    public function testNetworksOfTheSameLengthAreOrderedByTheirText(): void
    {
        $config = GuardConfig::fromArray(['deniedCidrs' => ['9.0.0.0/8', '100.0.0.0/8', '10.0.0.0/8', 'fd00:9::/32', 'fd00:10::/32']]);
        self::assertSame(['10.0.0.0/8', '100.0.0.0/8', '9.0.0.0/8', 'fd00:10::/32', 'fd00:9::/32'], $config->data['deniedCidrs']);
    }

    /** Every PHP request reads the policy. To compare each network with every other one, a list of ten times the length would take a hundred times as long. */
    public function testALongListIsReadInTimeInProportionToItsLength(): void
    {
        $networks = [];
        for ($index = 0; $index < 10000; ++$index) {
            $networks[] = '11.' . intdiv($index, 256) . '.' . $index % 256 . '.0/24';
        }
        $short = min(array_map(static fn (int $offset): float => self::processorTimeToRead(array_slice($networks, $offset, 1000)), [0, 1000, 2000]));
        self::assertLessThan(30 * $short, self::processorTimeToRead($networks));
        $config = GuardConfig::fromArray(['deniedCidrs' => [...$networks, '11.0.0.1/32', '11.39.15.128/25']]);
        self::assertEqualsCanonicalizing($networks, $config->data['deniedCidrs']);
    }

    /**
     * Seconds of the processor, which do not depend on other programs of the machine.
     *
     * @param list<string> $networks
     */
    private static function processorTimeToRead(array $networks): float
    {
        $before = getrusage();
        GuardConfig::fromArray(['deniedCidrs' => $networks]);
        $after = getrusage();
        self::assertIsArray($before);
        self::assertIsArray($after);
        $seconds = 0.0;
        foreach (['ru_utime', 'ru_stime'] as $part) {
            $seconds += $after[$part . '.tv_sec'] - $before[$part . '.tv_sec'] + ($after[$part . '.tv_usec'] - $before[$part . '.tv_usec']) / 1e6;
        }

        return $seconds;
    }
}
