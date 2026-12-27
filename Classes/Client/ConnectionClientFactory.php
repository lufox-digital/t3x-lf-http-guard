<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Client;

use Closure;
use Lufox\HttpGuard\Client\GuardedConnectionFactory;
use Lufox\HttpGuard\ConnectionClientFactoryInterface;
use Lufox\HttpGuard\FileTransferClientInterface;
use Lufox\HttpGuard\GuardedSocket;
use Lufox\HttpGuard\TransferCredentials;
use SensitiveParameter;

/** Public service for outbound connections that are not HTTP; every one is bound to a connection profile. */
final readonly class ConnectionClientFactory implements ConnectionClientFactoryInterface
{
    public function __construct(private GuardedConnectionFactory $factory) {}

    public function fileTransfer(
        string $configuredConnectionId,
        TransferCredentials $credentials,
        int $connectTimeoutMs = 10000,
        int $timeoutMs = 300000,
    ): FileTransferClientInterface {
        return $this->factory->fileTransfer($configuredConnectionId, $credentials, $connectTimeoutMs, $timeoutMs);
    }

    public function openSocket(string $configuredConnectionId, int $connectTimeoutMs = 10000): GuardedSocket
    {
        return $this->factory->openSocket($configuredConnectionId, $connectTimeoutMs);
    }

    public function openSshSocket(string $configuredConnectionId, #[SensitiveParameter] Closure $keyExchange, int $connectTimeoutMs = 10000): GuardedSocket
    {
        return $this->factory->openSshSocket($configuredConnectionId, $keyExchange, $connectTimeoutMs);
    }
}
