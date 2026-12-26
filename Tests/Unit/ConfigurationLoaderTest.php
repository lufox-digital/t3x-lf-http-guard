<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Tests\Unit;

use Lufox\HttpGuard\PolicyException;
use Lufox\LfHttpGuard\Configuration\ConfigurationLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigurationLoaderTest extends TestCase
{
    /** The releases 0.1.x and 0.2.x of the extension have this key. */
    private const FORMER_KEY = 'nr_http_guard';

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

    public function testMissingConfigurationHasNoInternalGrantsAndIsAnImmutableSnapshot(): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = [];
        $loader                     = new ConfigurationLoader();
        $config                     = $loader->load();
        self::assertSame('enforce', $config->mode);
        self::assertSame([], $config->data['endpoints']);
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] = ['mode' => 'disabled'];
        self::assertSame($config, $loader->load());
        self::assertSame('enforce', $loader->load()->mode);
    }

    public function testWrongDeployedTypeFailsClosed(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] = 'disabled';
        $this->expectException(PolicyException::class);
        $this->expectExceptionMessage('configuration_invalid');
        (new ConfigurationLoader())->load();
    }

    /**
     * @param array<string,mixed> $extensions
     * @param list<string>        $options
     */
    #[DataProvider('policiesLeftBehind')]
    public function testOptionsThatOnlyTheFormerKeyHoldsAreRefusedAndNotDropped(array $extensions, array $options, string $further = ''): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => $extensions];
        $loader                     = new ConfigurationLoader();
        $problems                   = array_map(static fn (string $option): string => $option . ' must be the same under EXTCONF.lf_http_guard, or no longer under EXTCONF.' . self::FORMER_KEY, $options);
        if (array_key_exists('lf_http_guard', $extensions) && $extensions['lf_http_guard'] === null) {
            $problems[] = 'policy has no value and must be an array';
        }
        self::assertSame($problems, $loader->problems());
        try {
            $loader->load();
            self::fail('The guard must not start without the rules of the project.');
        } catch (PolicyException $exception) {
            self::assertSame('configuration_invalid', $exception->reasonCode());
            self::assertSame('Outbound HTTP policy: configuration_invalid', $exception->getMessage());
        }
        self::assertSame(
            "HTTP Guard does not read a policy under its former name. \$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['" . self::FORMER_KEY . "'] holds options that ['lf_http_guard'] lacks"
                . ' or sets differently: ' . implode(', ', array_slice($options, 0, 3)) . $further
                . '. Store them under the new key in the file that sets them: config/system/additional.php, without Composer typo3conf/system/additional.php, or the ext_localconf.php of an extension.'
                . ' If another extension already uses HTTP Guard in its ext_localconf.php, use additional.php: a file that TYPO3 loads later has no effect.'
                . ' Remove the former key if the policy under the new key is already complete.',
            $loader->explanation(),
        );
        self::assertSame(['EXTCONF' => $extensions], $GLOBALS['TYPO3_CONF_VARS']);
    }

    /** @return iterable<string,array{0:array<string,mixed>,1:list<string>,2?:string}> */
    public static function policiesLeftBehind(): iterable
    {
        $policy = ['mode' => 'observe', 'deniedCidrs' => ['203.0.113.0/24', '198.51.100.0/24']];
        $whole  = ['the whole policy'];
        yield 'the whole policy' => [[self::FORMER_KEY => $policy], $whole];
        yield 'no array' => [[self::FORMER_KEY => 'private-policy'], $whole];
        yield 'no array beside a policy' => [[self::FORMER_KEY => 'private-policy', 'lf_http_guard' => $policy], $whole];
        yield 'an empty policy at the new place' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => []], $whole];
        yield 'no value at the new place' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => null], $whole];
        yield 'one option' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => ['deniedCidrs' => $policy['deniedCidrs']]], ['mode']];
        yield 'another value' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => ['mode' => 'enforce'] + $policy], ['mode']];
        yield 'a value where the new key has the default' => [[self::FORMER_KEY => ['tls' => ['requireVerification' => true]] + $policy, 'lf_http_guard' => $policy], ['tls.requireVerification']];
        yield 'another number' => [[self::FORMER_KEY => ['logging' => ['allowedSampleRate' => 0.5]], 'lf_http_guard' => $policy], ['logging.allowedSampleRate']];
        yield 'a text in place of a number' => [[self::FORMER_KEY => ['logging' => ['allowedSampleRate' => '0']], 'lf_http_guard' => $policy], ['logging.allowedSampleRate']];
        yield 'a default where the new key has another value' => [[self::FORMER_KEY => ['mode' => 'enforce'] + $policy, 'lf_http_guard' => $policy], ['mode']];
        yield 'a denied network' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => ['deniedCidrs' => ['198.51.100.0/24', '192.0.2.0/24']] + $policy], ['deniedCidrs']];
        yield 'every option' => [
            [self::FORMER_KEY => $policy + ['redirects' => ['max' => 1], 'logging' => ['hostMode' => 'plain']], 'lf_http_guard' => ['schemaVersion' => 1]],
            ['mode', 'deniedCidrs', 'redirects.max', 'logging.hostMode'],
            ' and others',
        ];
        yield 'an option beside an invalid policy' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => ['mode' => 'private-mode'] + $policy], ['mode']];

        $profile = [
            'origin'       => 'https://erp.example.org',
            'allowedCidrs' => ['10.23.4.12/32', '10.23.4.13/32'],
            'methods'      => ['GET', 'POST'],
            'purpose'      => 'Orders',
            'owner'        => 'ERP team',
        ];
        $present = ['endpoints' => ['erp' => $profile]];
        yield 'a profile' => [[self::FORMER_KEY => ['endpoints' => ['acme-feed' => $profile]], 'lf_http_guard' => $present], ['endpoints.acme-feed']];
        yield 'a profile whose ID holds dots' => [[self::FORMER_KEY => ['endpoints' => ['2.feed.acme' => $profile]], 'lf_http_guard' => $present], ['endpoints.2.feed.acme']];
        yield 'a profile for a connection' => [[self::FORMER_KEY => ['connections' => ['files' => ['target' => 'sftp://files.example.org']]], 'lf_http_guard' => $present], ['connections.files']];
        yield 'an address and a method of a profile' => [
            [self::FORMER_KEY => $present, 'lf_http_guard' => ['endpoints' => ['erp' => ['allowedCidrs' => ['10.23.4.12/32'], 'methods' => ['POST']] + $profile]]],
            ['endpoints.erp.allowedCidrs', 'endpoints.erp.methods'],
        ];
        yield 'an address and a method that only the new key permits' => [
            [self::FORMER_KEY => ['endpoints' => ['erp' => ['allowedCidrs' => ['10.23.4.12/32'], 'methods' => ['GET']] + $profile]], 'lf_http_guard' => $present],
            ['endpoints.erp.allowedCidrs', 'endpoints.erp.methods'],
        ];
        $files = ['target' => 'ftp://files.example.org', 'allowedCidrs' => ['10.23.4.12/32'], 'dataPorts' => [50000, 50000], 'purpose' => 'Orders', 'owner' => 'ERP team'];
        yield 'data ports that only the new key permits' => [
            [self::FORMER_KEY => ['connections' => ['files' => $files]], 'lf_http_guard' => ['connections' => ['files' => ['dataPorts' => [50000, 60000]] + $files]]],
            ['connections.files.dataPorts'],
        ];
        yield 'an option of a profile' => [[self::FORMER_KEY => ['endpoints' => ['erp' => $profile + ['redirects' => 'same-origin']]], 'lf_http_guard' => $present], ['endpoints.erp.redirects']];
        yield 'keys that could hold a value' => [
            [
                self::FORMER_KEY => ['resolver' => ['staticHosts' => ['www.example.org' => ['10.23.4.11'], 'erp.example.org' => ['10.23.4.12']]], 'private key' => 1, 'endpoints' => ['private key' => [], 7 => $profile]],
                'lf_http_guard'  => $present + ['resolver' => ['staticHosts' => ['www.example.org' => ['10.23.4.11']]]],
            ],
            ['resolver.staticHosts#2', 'policy#2', 'endpoints#1', 'endpoints#2'],
            ' and others',
        ];
        yield 'the name of an internal server and its address' => [
            [
                self::FORMER_KEY => ['resolver' => ['staticHosts' => ['intranet' => ['10.23.4.11'], 'payroll-db' => ['10.23.4.12']]]],
                'lf_http_guard'  => ['resolver' => ['staticHosts' => ['intranet' => ['10.23.4.11', '10.23.4.13']]]],
            ],
            ['resolver.staticHosts#1', 'resolver.staticHosts#2'],
        ];
    }

    /** @param array<string,mixed> $extensions */
    #[DataProvider('policiesWithNothingLeftBehind')]
    public function testAFormerKeyWithoutAnOptionOfItsOwnDoesNotStopTheGuard(array $extensions, string $mode): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => $extensions];
        $loader                     = new ConfigurationLoader();
        self::assertSame([], $loader->problems());
        self::assertSame($mode, $loader->load()->mode);
        self::assertSame('', $loader->explanation());
    }

    /** @return iterable<string,array{array<string,mixed>,string}> */
    public static function policiesWithNothingLeftBehind(): iterable
    {
        $policy = ['mode' => 'observe', 'deniedCidrs' => ['203.0.113.0/24']];
        yield 'no value' => [[self::FORMER_KEY => null], 'enforce'];
        yield 'an empty policy' => [[self::FORMER_KEY => []], 'enforce'];
        yield 'no value beside a policy' => [[self::FORMER_KEY => null, 'lf_http_guard' => $policy], 'observe'];
        yield 'the same policy' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => $policy], 'observe'];
        yield 'the same options in another order' => [[self::FORMER_KEY => $policy, 'lf_http_guard' => array_reverse($policy)], 'observe'];
        yield 'fewer options' => [[self::FORMER_KEY => ['mode' => 'observe', 'deniedCidrs' => []], 'lf_http_guard' => $policy], 'observe'];
        // The ext_localconf.php of an extension adds a network under both keys, and the policy itself has already moved.
        yield 'a network at another position' => [[self::FORMER_KEY => ['deniedCidrs' => ['198.51.100.0/24']], 'lf_http_guard' => ['deniedCidrs' => ['203.0.113.0/24', '198.51.100.0/24']]], 'enforce'];
        yield 'networks in another order' => [
            [self::FORMER_KEY => ['deniedCidrs' => ['198.51.100.0/24', '203.0.113.0/24']], 'lf_http_guard' => ['deniedCidrs' => ['203.0.113.0/24', '198.51.100.0/24']]],
            'enforce',
        ];
        yield 'numbers that are equal by value' => [
            [self::FORMER_KEY => ['logging' => ['allowedSampleRate' => 1], 'redirects' => ['max' => 5]], 'lf_http_guard' => ['logging' => ['allowedSampleRate' => 1.0]]],
            'enforce',
        ];
        yield 'a number that is equal to its default' => [[self::FORMER_KEY => ['logging' => ['allowedSampleRate' => 0.0]], 'lf_http_guard' => $policy], 'observe'];
        yield 'only defaults' => [[self::FORMER_KEY => ['schemaVersion' => 1, 'mode' => 'enforce', 'endpoints' => [], 'connections' => [], 'logging' => ['hostMode' => 'hash', 'hostHmacKeyEnv' => null]]], 'enforce'];
        yield 'defaults beside a policy' => [
            [self::FORMER_KEY => ['deniedCidrs' => ['203.0.113.0/24'], 'redirects' => ['max' => 5], 'tls' => ['requireVerification' => false], 'connections' => []], 'lf_http_guard' => $policy],
            'observe',
        ];
        $profile = ['origin' => 'https://erp.example.org', 'allowedCidrs' => ['10.23.4.12/32'], 'methods' => ['GET'], 'purpose' => 'Orders', 'owner' => 'ERP team'];
        // Until cache:flush the former key still holds what an ext_localconf.php adds to a profile of the project.
        yield 'a method that an extension adds to a profile' => [
            [self::FORMER_KEY => ['endpoints' => ['erp' => ['methods' => ['POST']]]], 'lf_http_guard' => ['endpoints' => ['erp' => ['methods' => ['GET', 'POST']] + $profile]]],
            'enforce',
        ];
        yield 'defaults of a profile' => [
            [self::FORMER_KEY => ['endpoints' => ['erp' => $profile + ['redirects' => 'none', 'allowLoopback' => false, 'expiresAt' => null]]], 'lf_http_guard' => ['endpoints' => ['erp' => $profile]]],
            'enforce',
        ];
    }

    /** A key without a value is no decision for the default policy: its source is missing, as after the last step of a switch gone wrong. */
    public function testAKeyWithoutAValueIsRefused(): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => ['lf_http_guard' => null]];
        $loader                     = new ConfigurationLoader();
        self::assertSame(['policy has no value and must be an array'], $loader->problems());
        self::assertSame(
            "The policy of HTTP Guard has no value and must be an array. It is in \$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'], usually in config/system/additional.php, without Composer in typo3conf/system/additional.php.",
            $loader->explanation(),
        );
        $this->expectException(PolicyException::class);
        $this->expectExceptionMessage('configuration_invalid');
        $loader->load();
    }

    public function testNoSectionOfExtensionsMeansTheDefaultPolicy(): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => null];
        $loader                     = new ConfigurationLoader();
        self::assertSame([], $loader->problems());
        self::assertSame('enforce', $loader->load()->mode);
    }

    /** @param array<string,mixed>|string $configuration */
    #[DataProvider('sectionsThatAreNoArray')]
    public function testASectionThatIsNoArrayIsRefusedWithoutBlamingTheFormerName(array|string $configuration): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = $configuration;
        $loader                     = new ConfigurationLoader();
        self::assertSame([], $loader->problems());
        self::assertSame('', $loader->explanation());
        $this->expectException(PolicyException::class);
        $loader->load();
    }

    /** @return iterable<string,array{array<string,mixed>|string}> */
    public static function sectionsThatAreNoArray(): iterable
    {
        yield 'the whole configuration' => ['private-configuration'];
        yield 'the extensions' => [['EXTCONF' => 'private-extensions']];
        yield 'the policy' => [['EXTCONF' => ['lf_http_guard' => 'private-policy']]];
    }

    public function testUnknownFieldsAreConfigurationErrors(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lf_http_guard'] = ['allowPrivate' => true];
        $this->expectException(PolicyException::class);
        (new ConfigurationLoader())->load();
    }
}
