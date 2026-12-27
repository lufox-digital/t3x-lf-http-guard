<?php

/*
 * SPDX-License-Identifier: GPL-2.0-or-later
 * SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
 */

declare(strict_types=1);

/*
 * Reads file names, each followed by a NUL byte, and prints those whose code differs from the given commit. Comments,
 * layout and the former names of the namespaces do not count: they change no mutant, so the mutation measurement of such
 * a class would only repeat itself. A former name in a string is a value and counts.
 * Classes that the configuration of the measurement leaves out are not printed either.
 *
 * Usage: git diff --name-only -z <commit> HEAD -- Classes | php Build/Scripts/changed-code.php <commit>
 */
$code = static function (string $source, bool $renamed = false): array {
    // Infection and the coverage read these annotations from comments, so in such a class each comment and line break counts.
    $ignored = preg_match('/@(?:infection-ignore|codeCoverageIgnore)/', $source) === 1 ? [] : [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT];
    $code    = [];
    foreach (PhpToken::tokenize($source) as $token) {
        if ($token->is($ignored)) {
            continue;
        }
        $name   = $renamed && $token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]);
        $code[] = [$token->id, $name ? preg_replace(['/^(\\\\?)Netresearch\\\\NrHttpGuard\b/', '/^(\\\\?)Netresearch\\\\HttpGuard\b/'], ['$1Lufox\LfHttpGuard', '$1Lufox\HttpGuard'], $token->text) : $token->text]; // the former names
    }

    return $code;
};
$configuration = json_decode((string) file_get_contents('infection.native.json5'), true, flags: JSON_THROW_ON_ERROR);
$excluded      = array_map(static fn (string $name): string => 'Classes/' . $name, $configuration['source']['excludes'] ?? []);
foreach (array_diff(array_filter(explode("\0", (string) stream_get_contents(STDIN))), $excluded) as $file) {
    // The commit and the name are one quoted argument. A new or renamed file gives no output and counts as changed.
    // nosemgrep: php.lang.security.exec-use.exec-use
    $earlier = shell_exec('git show ' . escapeshellarg($argv[1] . ':' . $file) . ' 2>/dev/null');
    if (!is_string($earlier) || !in_array($code((string) file_get_contents($file)), [$code($earlier), $code($earlier, true)], true)) {
        echo $file, "\0";
    }
}
