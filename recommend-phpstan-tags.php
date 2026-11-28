<?php

declare(strict_types=1);

// phpcs:disable Generic.PHP.ForbiddenFunctions.Found,WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
// Standalone CLI: output, exit codes, and STDERR do not use a WordPress runtime.

use PhpStubs\WordPress\Core\PhpStanTagSimilarity;

require sprintf('%s/vendor/autoload.php', __DIR__);

$arguments = $argv ?? [];
if (count($arguments) !== 2 || $arguments[1] === '--help') {
    fwrite(STDERR, "Usage: php8.5 recommend-phpstan-tags.php /path/to/overrides.log\n");
    exit(count($arguments) === 2 ? 0 : 1);
}

if (! is_file($arguments[1]) || ! is_readable($arguments[1])) {
    fwrite(STDERR, "Cannot read the override log.\n");
    exit(1);
}

$lines = file($arguments[1], FILE_IGNORE_NEW_LINES);
if ($lines !== false) {
    $lines = array_values(
        array_filter(
            $lines,
            static function (string $line): bool {
                return trim($line) !== '';
            }
        )
    );
}
if ($lines === false || count($lines) % 3 !== 0) {
    fwrite(STDERR, "Expected three lines per override: symbol, Core tag, Map tag.\n");
    exit(1);
}

$comparator = new PhpStanTagSimilarity();
$recommendations = [];
$lineCount = count($lines);
for ($offset = 0; $offset < $lineCount; $offset += 3) {
    if (trim($lines[$offset]) === '' || ! str_starts_with($lines[$offset + 1], 'Core: ') || ! str_starts_with($lines[$offset + 2], 'Map:  ')) {
        fwrite(STDERR, sprintf("Invalid override record starting at line %d.\n", $offset + 1));
        exit(1);
    }

    $coreTag = substr($lines[$offset + 1], 6);
    $mappedTag = substr($lines[$offset + 2], 6);
    $recommendations[] = [
        'symbol' => explode(' [similarity:', $lines[$offset], 2)[0],
        'core' => $coreTag,
        'map' => $mappedTag,
    ] + $comparator->compare($coreTag, $mappedTag);
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- This CLI runs without WordPress.
echo json_encode($recommendations, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
