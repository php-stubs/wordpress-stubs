<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

use function get_post_stati;
use function PHPStan\Testing\assertType;

// Default
assertType('array<non-falsy-string, non-falsy-string>', get_post_stati());
assertType('array<non-falsy-string, non-falsy-string>', get_post_stati([]));
assertType('array<non-falsy-string, non-falsy-string>', get_post_stati([], 'names'));

// Objects
assertType('array<non-falsy-string, stdClass>', get_post_stati([], 'objects'));

// Unexpected
assertType('array<non-falsy-string, stdClass>', get_post_stati([], 'Hello'));

// Unknown
assertType('array<non-falsy-string, stdClass|non-falsy-string>', get_post_stati([], Faker::string()));

// Unions
assertType('array<non-falsy-string, stdClass|non-falsy-string>', get_post_stati([], Faker::union('names', 'objects')));
assertType('array<non-falsy-string, stdClass|non-falsy-string>', get_post_stati([], Faker::union(Faker::string(), 'names')));
assertType('array<non-falsy-string, stdClass|non-falsy-string>', get_post_stati([], Faker::union(Faker::string(), 'objects')));
