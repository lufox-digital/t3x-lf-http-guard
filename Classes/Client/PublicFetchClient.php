<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Client;

use Closure;
use Lufox\HttpGuard\Client\GuardedClientFactory;
use Lufox\HttpGuard\PublicFetchClientInterface;
use Lufox\HttpGuard\PublicFetchLimits;
use Lufox\LfHttpGuard\Diagnostics\DiagnosticBootState;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

/** @internal */
final class PublicFetchClient implements PublicFetchClientInterface
{
    private ?PublicFetchClientInterface $client = null;

    /**
     * An invalid policy refuses the requests, not the construction of a service that needs this object.
     *
     * @param GuardedClientFactory|(Closure(): GuardedClientFactory) $factory the object itself comes only from a container that TYPO3
     *                                                                        cached with release 0.1.5, see RawRequestGuardTrait
     */
    public function __construct(private readonly Closure|GuardedClientFactory $factory, private readonly ?DiagnosticBootState $boot = null) {}

    public function fetch(
        UriInterface $uri,
        string $method = 'GET',
        PublicFetchLimits $limits = new PublicFetchLimits(),
    ): ResponseInterface {
        $this->boot?->assertRegistered();
        $this->client ??= ($this->factory instanceof Closure ? ($this->factory)() : $this->factory)->publicFetch();

        return $this->client->fetch($uri, $method, $limits);
    }
}
