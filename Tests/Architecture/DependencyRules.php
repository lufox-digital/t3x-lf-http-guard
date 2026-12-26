<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class DependencyRules
{
    public function testKernelDoesNotDependOnTypo3(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Lufox\HttpGuard'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('TYPO3'), Selector::inNamespace('Lufox\LfHttpGuard'));
    }

    public function testPolicyDoesNotDependOnClientOrTransport(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Lufox\HttpGuard'))
            ->excluding(
                Selector::inNamespace('Lufox\HttpGuard\Client'),
                Selector::inNamespace('Lufox\HttpGuard\Transport'),
            )
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Lufox\HttpGuard\Client'),
                Selector::inNamespace('Lufox\HttpGuard\Transport'),
            );
    }

    public function testPolicyDoesNotDependOnGuzzleHandlers(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Lufox\HttpGuard'))
            ->excluding(
                Selector::inNamespace('Lufox\HttpGuard\Client'),
                Selector::inNamespace('Lufox\HttpGuard\Transport'),
            )
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('GuzzleHttp\Handler'));
    }

    public function testCommandsDoNotDependOnNativeTransferInternals(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('Lufox\LfHttpGuard\Command'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('Lufox\HttpGuard\Transport'));
    }
}
