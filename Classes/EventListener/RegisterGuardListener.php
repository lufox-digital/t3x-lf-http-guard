<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\EventListener;

use Closure;
use Lufox\LfHttpGuard\Configuration\ConfigurationLoader;
use Lufox\LfHttpGuard\Diagnostics\DiagnosticBootState;
use Lufox\LfHttpGuard\Http\MiddlewareRegistry;
use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;
use UnexpectedValueException;

final readonly class RegisterGuardListener
{
    /** @param Closure(): MiddlewareRegistry $registry */
    public function __construct(
        private Closure $registry,
        private DiagnosticBootState $boot,
    ) {}

    public function __invoke(BootCompletedEvent $event): void
    {
        try {
            ($this->registry)()->bootCompleted();
            $this->boot->registered                   = true;
            DiagnosticBootState::$registeredInProcess = true;
        } catch (\Lufox\HttpGuard\PolicyException $exception) {
            $argv = $_SERVER['argv'] ?? [];
            if (!is_array($argv) || !$this->boot->isDiagnosticInvocation($argv) || !in_array(
                $exception->reasonCode(),
                ['configuration_invalid', 'transport_unsupported', 'proxy_unsupported'],
                true,
            )) {
                $explanation = $exception->reasonCode() === 'configuration_invalid' ? (new ConfigurationLoader())->explanation() : '';
                if ($explanation !== '') {
                    // The page stays an error, and the message in the log of TYPO3 names the setting.
                    throw new UnexpectedValueException($exception->getMessage() . '. ' . $explanation, 1798297200, $exception);
                }
                throw $exception;
            }
            $this->boot->recordAndBlock($exception->reasonCode());
        }
    }
}
