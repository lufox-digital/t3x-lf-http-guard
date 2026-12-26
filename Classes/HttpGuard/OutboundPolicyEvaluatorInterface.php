<?php

/*
 * SPDX-License-Identifier: MIT
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\HttpGuard;

interface OutboundPolicyEvaluatorInterface
{
    public function evaluate(
        \Psr\Http\Message\RequestInterface $request,
        RequestPolicyContext $context,
    ): PolicyDecision;
}
