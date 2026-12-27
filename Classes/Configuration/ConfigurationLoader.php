<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

namespace Lufox\LfHttpGuard\Configuration;

use Lufox\HttpGuard\GuardConfig;
use Lufox\HttpGuard\PolicyException;

final class ConfigurationLoader
{
    /** The explanation names this many options. The command http-guard:config-check lists all of them. */
    private const NAMED_OPTIONS = 3;

    private const KEY = 'lf_http_guard';

    private ?GuardConfig $loaded = null;

    public function load(): GuardConfig
    {
        if ($this->loaded instanceof GuardConfig) {
            return $this->loaded;
        }
        $policy = $this->policy();
        if (!is_array($policy) || $this->optionsLeftBehind() !== []) {
            throw new PolicyException('configuration_invalid');
        }

        return $this->loaded = GuardConfig::fromArray($policy);
    }

    /**
     * What is missing under the key of the extension after the change of its name: one entry for each option, with its
     * path and never with a configured value.
     *
     * @return list<string> empty if the former key holds nothing of its own and the present key has a value
     */
    public function problems(): array
    {
        $problems = array_map(
            static fn (string $option): string => $option . ' must be the same under EXTCONF.' . self::KEY . ', or no longer under EXTCONF.' . FormerPolicy::KEY,
            $this->optionsLeftBehind(),
        );

        return $this->policy() === null ? [...$problems, 'policy has no value and must be an array'] : $problems;
    }

    /** The same for a person who sees only one message: what is wrong and what to do, or an empty text without a problem. */
    public function explanation(): string
    {
        $options = $this->optionsLeftBehind();
        if ($options !== []) {
            return "HTTP Guard does not read a policy under its former name. \$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['" . FormerPolicy::KEY . "'] holds options that ['" . self::KEY
                . "'] lacks or sets differently: " . implode(', ', array_slice($options, 0, self::NAMED_OPTIONS)) . (count($options) > self::NAMED_OPTIONS ? ' and others' : '')
                . '. Store them under the new key in the file that sets them: config/system/additional.php, without Composer typo3conf/system/additional.php, or the ext_localconf.php of an extension.'
                . ' If another extension already uses HTTP Guard in its ext_localconf.php, use additional.php: a file that TYPO3 loads later has no effect.'
                . ' Remove the former key if the policy under the new key is already complete.';
        }

        return $this->policy() === null
            ? "The policy of HTTP Guard has no value and must be an array. It is in \$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['" . self::KEY . "'], usually in config/system/additional.php, without Composer in typo3conf/system/additional.php."
            : '';
    }

    /** @return list<string> options that only the former key holds */
    private function optionsLeftBehind(): array
    {
        $extensions = $this->extensions();

        return (new FormerPolicy(is_array($extensions) ? $extensions[FormerPolicy::KEY] ?? null : null))->missingIn($this->policy());
    }

    /** The deployed policy: empty if there is none, and no array if its key exists without a value. */
    private function policy(): mixed
    {
        $extensions = $this->extensions();
        if (!is_array($extensions)) {
            return $extensions;
        }

        return array_key_exists(self::KEY, $extensions) ? $extensions[self::KEY] : [];
    }

    private function extensions(): mixed
    {
        $configuration = $GLOBALS['TYPO3_CONF_VARS'] ?? [];

        return is_array($configuration) ? $configuration['EXTCONF'] ?? [] : $configuration;
    }
}
