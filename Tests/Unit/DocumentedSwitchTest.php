<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Tests\Unit;

use Lufox\HttpGuard\GuardConfig;
use Lufox\LfHttpGuard\Configuration\ConfigurationLoader;
use Lufox\LfHttpGuard\EventListener\RegisterGuardListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Service\DependencyOrderingService;

/** What the manual prints for the switch from nr_http_guard: code for config/system/additional.php, run below the policy of a project, and entries for listeners. */
final class DocumentedSwitchTest extends TestCase
{
    /** The releases 0.1.x and 0.2.x of the extension have this key. */
    private const FORMER_KEY = 'nr_http_guard';

    private const FORMER_LISTENER = 'nr-http-guard/register';

    /** An identifier between the former and the present one of the guard. */
    private const LISTENER = 'my-site/boot';

    /** An identifier before both of them. */
    private const EARLIER_LISTENER = 'acme-core/handler';

    private const POLICY = [
        'mode'        => 'observe',
        'deniedCidrs' => ['198.51.100.0/24'],
        'endpoints'   => ['erp-orders' => [
            'origin'       => 'https://erp.internal.example:8443',
            'allowedCidrs' => ['10.23.4.12/32'],
            'methods'      => ['POST'],
            'purpose'      => 'Order reconciliation with the internal ERP',
            'owner'        => 'ERP team',
        ]],
    ];

    private mixed $original;

    protected function setUp(): void
    {
        $this->original = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->original === null) {
            unset($GLOBALS['TYPO3_CONF_VARS']);
        } else {
            $GLOBALS['TYPO3_CONF_VARS'] = $this->original;
        }
    }

    /**
     * @param array<string,mixed> $extensions
     * @param array<string,mixed> $policy
     */
    #[DataProvider('projects')]
    public function testThePrintedLinesStartTheGuardWithThisPolicy(string $page, string $part, array $extensions, array $policy): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => $extensions];
        $this->execute($page, $part);
        $loader = new ConfigurationLoader();
        self::assertSame([], $loader->problems());
        self::assertSame(GuardConfig::fromArray($policy)->revision, $loader->load()->revision);
    }

    /** @return iterable<string,array{string,string,array<string,mixed>,array<string,mixed>}> */
    public static function projects(): iterable
    {
        foreach (['English' => '', 'German' => 'Localization.de_DE/'] as $language => $directory) {
            $lines = [$directory . 'Installation/Renaming.rst', 'if (isset('];
            yield $language . ', step 3 below a policy' => [...$lines, [self::FORMER_KEY => self::POLICY], self::POLICY];
            yield $language . ', step 3 in a project without a policy' => [...$lines, [], []];
            $lines[1] = "['lf_http_guard'] = [];";
            foreach (['a valid' => self::POLICY, 'an invalid' => ['mode' => 'on']] as $state => $policy) {
                yield $language . ', emergency policy instead of ' . $state . ' one under both keys' => [
                    ...$lines, [self::FORMER_KEY => $policy, 'lf_http_guard' => $policy], [],
                ];
            }
        }
    }

    /** TYPO3 orders listeners by their identifiers, so a listener can run at another time than with the former version. */
    public function testAListenerWithoutAnEntryRunsAfterTheGuardNowAndRanBeforeItWithTheFormerName(): void
    {
        self::assertSame([self::LISTENER, self::FORMER_LISTENER], $this->orderOf(self::FORMER_LISTENER, [self::LISTENER => []]));
        $listener = $this->registeredListener();
        self::assertSame([$listener, self::LISTENER], $this->orderOf($listener, [self::LISTENER => []]));
    }

    #[DataProvider('pagesWithEntries')]
    public function testThePrintedEntriesPlaceAListenerBesideTheOneOfTheGuard(string $page, bool $worksWithBothVersions): void
    {
        foreach ($this->printedEntries($page) as $relation => $identifiers) {
            foreach ($this->guards($worksWithBothVersions) as $guard) {
                self::assertContains($guard, $identifiers, $relation);
                self::assertSame(
                    $relation === 'before' ? [self::LISTENER, $guard] : [$guard, self::LISTENER],
                    $this->orderOf($guard, [self::LISTENER => [$relation => $identifiers]]),
                    $relation . ' ' . $guard,
                );
            }
        }
    }

    /** The pages therefore ask for an entry at every listener that adds a handler or changes the policy. */
    #[DataProvider('pagesWithEntries')]
    public function testOnePrintedEntryMovesEveryListenerWithoutAnEntryBehindTheGuard(string $page, bool $worksWithBothVersions): void
    {
        $entries = $this->printedEntries($page);
        foreach ($this->guards($worksWithBothVersions) as $guard) {
            self::assertSame([self::EARLIER_LISTENER, $guard], $this->orderOf($guard, [self::EARLIER_LISTENER => []]));
            foreach ($entries as $relation => $identifiers) {
                $printed = [self::LISTENER => [$relation => $identifiers]];
                self::assertContains(self::EARLIER_LISTENER, $this->after($guard, [self::EARLIER_LISTENER => [], ...$printed]), $relation . ' ' . $guard);
                self::assertNotContains(
                    self::EARLIER_LISTENER,
                    $this->after($guard, [self::EARLIER_LISTENER => ['before' => $entries['before']], ...$printed]),
                    $relation . ' ' . $guard,
                );
            }
        }
    }

    /** @return iterable<string,array{string,bool}> */
    public static function pagesWithEntries(): iterable
    {
        foreach (['English' => '', 'German' => 'Localization.de_DE/'] as $language => $directory) {
            yield $language . ', switch' => [$directory . 'Installation/Renaming.rst', true];
            yield $language . ', security' => [$directory . 'Security/Index.rst', false];
        }
    }

    /** @return array{after:list<string>,before:list<string>} the identifiers that the page prints in an entry */
    private function printedEntries(string $page): array
    {
        $text = (string) file_get_contents(dirname(__DIR__, 2) . '/Documentation/' . $page);
        preg_match_all("/:literal:`(before|after): '([^']+)'`/", $text, $entries, PREG_SET_ORDER);
        $printed = [];
        foreach ($entries as [, $relation, $identifiers]) {
            self::assertSame($printed[$relation] ?? $identifiers, $identifiers, $page);
            $printed[$relation] = $identifiers;
        }
        self::assertArrayHasKey('after', $printed, $page);
        self::assertArrayHasKey('before', $printed, $page);

        return ['after' => explode(',', $printed['after']), 'before' => explode(',', $printed['before'])];
    }

    /** @return list<string> the listener of the guard under every name that a page speaks of */
    private function guards(bool $worksWithBothVersions): array
    {
        return [$this->registeredListener(), ...$worksWithBothVersions ? [self::FORMER_LISTENER] : []];
    }

    /**
     * @param array<string,array<string,list<string>>> $listeners of a project, by their identifiers, each with its own entry
     *
     * @return list<int|string> all listeners in the order in which TYPO3 calls them
     */
    private function orderOf(string $guard, array $listeners): array
    {
        $listeners[$guard] = [];

        return array_values(array_intersect(array_keys((new DependencyOrderingService())->orderByDependencies($listeners)), array_keys($listeners)));
    }

    /**
     * @param array<string,array<string,list<string>>> $listeners
     *
     * @return list<int|string> the listeners that TYPO3 calls after the one of the guard
     */
    private function after(string $guard, array $listeners): array
    {
        $order = $this->orderOf($guard, $listeners);

        return array_slice($order, (int) array_search($guard, $order, true) + 1);
    }

    private function registeredListener(): string
    {
        $services = Yaml::parseFile(dirname(__DIR__, 2) . '/Configuration/Services.yaml', Yaml::PARSE_CUSTOM_TAGS);
        self::assertIsArray($services);
        $identifier = $services['services'][RegisterGuardListener::class]['tags'][0]['identifier'] ?? null;
        self::assertIsString($identifier);

        return $identifier;
    }

    /** Runs the one PHP block of the page that contains this text. */
    private function execute(string $page, string $part): void
    {
        $text = (string) file_get_contents(dirname(__DIR__, 2) . '/Documentation/' . $page);
        preg_match_all('/^( *)\.\. code-block:: php\n(?:\1 {4}:.*\n)*\n((?:(?:\1 {4}.*)?\n)+)/m', $text, $blocks);
        $code = array_values(array_filter($blocks[2], static fn (string $block): bool => str_contains($block, $part)));
        self::assertCount(1, $code, $page);
        $file = sys_get_temp_dir() . '/lf-http-guard-' . bin2hex(random_bytes(8)) . '.php';
        self::assertNotFalse(file_put_contents($file, "<?php\n" . $code[0]));
        try {
            require $file;
        } finally {
            // Delete exactly the file that this test wrote to the temporary directory; no part of the path is input.
            // nosemgrep: php.lang.security.unlink-use.unlink-use
            unlink($file);
        }
    }
}
