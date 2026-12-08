<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

use function get_object_taxonomies;
use function PHPStan\Testing\assertType;

// Default output
assertType('list<non-falsy-string>', get_object_taxonomies('post'));
assertType('list<non-falsy-string>', get_object_taxonomies('post', 'names'));

// Objects output
assertType('array<non-falsy-string, WP_Taxonomy>', get_object_taxonomies('post', 'objects'));

// Unexpected output
assertType('array<non-falsy-string, WP_Taxonomy>', get_object_taxonomies('post', 'Hello'));

// Unknown string
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_object_taxonomies('post', Faker::string()));

// Unions
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_object_taxonomies('post', Faker::union('names', 'objects')));
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_object_taxonomies('post', Faker::union(Faker::string(), 'names')));
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_object_taxonomies('post', Faker::union(Faker::string(), 'objects')));
