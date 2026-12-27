<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

$autoload = getenv('HTTP_GUARD_TEST_AUTOLOAD') ?: dirname(__DIR__) . '/.Build/vendor/autoload.php';
require $autoload;
spl_autoload_register(
    static function (string $class): void {
        $roots = [
            'Lufox\LfHttpGuard\Tests\\' => __DIR__ . '/',
            'Lufox\HttpGuard\Tests\\'   => __DIR__ . '/HttpGuard/',
            'Lufox\LfHttpGuard\\'       => dirname(__DIR__) . '/Classes/',
            'Lufox\HttpGuard\\'         => dirname(__DIR__) . '/Classes/HttpGuard/',
        ];
        foreach ($roots as $prefix => $root) {
            if (str_starts_with($class, $prefix)) {
                $path = $root . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($path)) {
                    require $path;
                }

                return;
            }
        }
    },
    prepend: true,
);
