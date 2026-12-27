<?php

/*
 * SPDX-License-Identifier: MIT
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\HttpGuard;

interface EndpointClientFactoryInterface
{
    public function forEndpoint(string $configuredEndpointId): \Psr\Http\Client\ClientInterface;
}
