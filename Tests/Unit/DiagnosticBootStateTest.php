<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Tests\Unit;

use GuzzleHttp\Psr7\Request;
use Lufox\HttpGuard\PolicyException;
use Lufox\LfHttpGuard\Diagnostics\DiagnosticBootState;
use Lufox\LfHttpGuard\EventListener\RegisterGuardListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;
use UnexpectedValueException;

final class DiagnosticBootStateTest extends TestCase
{
    private mixed $globals;
    private array $argv;

    protected function setUp(): void
    {
        $this->globals = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $this->argv    = $_SERVER['argv'];
    }

    protected function tearDown(): void
    {
        $_SERVER['argv'] = $this->argv;
        if ($this->globals === null) {
            unset($GLOBALS['TYPO3_CONF_VARS']);
        } else {
            $GLOBALS['TYPO3_CONF_VARS'] = $this->globals;
        }
    }

    public function testOnlyTheDiagnosticCommandsAreEligible(): void
    {
        $state = new DiagnosticBootState();
        foreach (['doctor', 'config-check', 'policy-check', 'legacy-report', 'connection-check'] as $command) {
            self::assertTrue($state->isDiagnosticInvocation(['typo3', '--quiet', 'http-guard:' . $command]));
        }
        // The connection check takes a profile ID and an option after the command name.
        self::assertTrue($state->isDiagnosticInvocation(['typo3', 'http-guard:connection-check', 'erp-files', '--no-dns']));
        self::assertFalse($state->isDiagnosticInvocation(['typo3', 'cache:flush', 'http-guard:doctor']));
        self::assertFalse($state->isDiagnosticInvocation(['typo3', 'http-guard:unknown']));
    }

    public function testDiagnosticFailureLeavesAFirstDenialBeforeAnyLeaf(): void
    {
        $_SERVER['argv'] = ['typo3', '--no-interaction', 'http-guard:doctor'];
        $state           = new DiagnosticBootState();
        $listener        = new RegisterGuardListener(
            static function (): never {
                throw new PolicyException('configuration_invalid');
            },
            $state,
        );
        $listener(new BootCompletedEvent(false));
        self::assertSame('configuration_invalid', $state->failureReason);
        $leafCalls = 0;
        $first     = array_values($GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler'])[0];
        $handler   = $first(
            static function () use (&$leafCalls): void {
                ++$leafCalls;
            },
        );
        try {
            $handler(new Request('GET', 'http://guard.test/a'), []);
            self::fail('expected first denial');
        } catch (PolicyException $exception) {
            self::assertSame('configuration_invalid', $exception->reasonCode());
        }
        self::assertSame(0, $leafCalls);
    }

    public function testOrdinaryBootstrapStillThrows(): void
    {
        $_SERVER['argv'] = ['typo3', 'cache:flush'];
        $listener        = new RegisterGuardListener(
            static function (): never {
                throw new PolicyException('configuration_invalid');
            },
            new DiagnosticBootState(),
        );
        $this->expectException(PolicyException::class);
        $listener(new BootCompletedEvent(false));
    }

    /** @param array<string,mixed> $extensions */
    #[DataProvider('policiesLostWithTheFormerName')]
    public function testAStopBecauseOfTheFormerNameSaysWhatToDo(array $extensions, string $explanation): void
    {
        $_SERVER['argv']            = ['typo3', 'cache:flush'];
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => $extensions];
        $failure                    = new PolicyException('configuration_invalid');
        $listener                   = new RegisterGuardListener(static fn (): never => throw $failure, new DiagnosticBootState());
        try {
            $listener(new BootCompletedEvent(false));
            self::fail('TYPO3 must not start without the rules of the project.');
        } catch (UnexpectedValueException $exception) {
            self::assertSame($failure, $exception->getPrevious());
            self::assertStringStartsWith('Outbound HTTP policy: configuration_invalid. ' . $explanation, $exception->getMessage());
        }
    }

    /** @return iterable<string,array{array<string,mixed>,string}> */
    public static function policiesLostWithTheFormerName(): iterable
    {
        yield 'policy under the former key' => [['nr_http_guard' => ['mode' => 'observe']], 'HTTP Guard does not read a policy under its former name. '];
        yield 'key without a value' => [['lf_http_guard' => null], 'The policy of HTTP Guard has no value '];
    }

    /** The former key has nothing to do with a runtime that the guard does not support. */
    public function testAnotherReasonKeepsItsOwnException(): void
    {
        $_SERVER['argv']            = ['typo3', 'cache:flush'];
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTCONF' => ['nr_http_guard' => ['mode' => 'observe']]];
        $listener                   = new RegisterGuardListener(static fn (): never => throw new PolicyException('transport_unsupported'), new DiagnosticBootState());
        $this->expectException(PolicyException::class);
        $this->expectExceptionMessage('transport_unsupported');
        $listener(new BootCompletedEvent(false));
    }

    public function testPolicyFailuresAreNotAcceptedAsDiagnosticBootstrapFailures(): void
    {
        $_SERVER['argv'] = ['typo3', 'http-guard:doctor'];
        $listener        = new RegisterGuardListener(
            static function (): never {
                throw new PolicyException('grant_invalid');
            },
            new DiagnosticBootState(),
        );
        $this->expectException(PolicyException::class);
        $listener(new BootCompletedEvent(false));
    }
}
