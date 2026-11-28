<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

final class MonitoringParameterTypeTest extends IntegrationTest
{
    public function testWpdbGetRowOutput(): void
    {
        $this->analyse(
            __DIR__ . '/../tests/monitoring-data/param/wpdb.php',
            [
                [
                    "Parameter #2 \$output of method wpdb::get_row() expects 'ARRAY_A'|'ARRAY_N'|'OBJECT', 'OBJECT_K' given.",
                    22,
                ],
                [
                    "Parameter #2 \$output of method wpdb::get_row() expects 'ARRAY_A'|'ARRAY_N'|'OBJECT', string given.",
                    23,
                ],
                [
                    "Parameter #2 \$output of method wpdb::get_row() expects 'ARRAY_A'|'ARRAY_N'|'OBJECT', int given.",
                    24,
                ],
            ]
        );
    }
}
