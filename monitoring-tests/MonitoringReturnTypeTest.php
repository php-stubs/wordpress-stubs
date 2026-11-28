<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

final class MonitoringReturnTypeTest extends TypeInferenceTest
{
    public function getDataDirectory(): string
    {
        return __DIR__ . '/../tests/monitoring-data/return';
    }
}
