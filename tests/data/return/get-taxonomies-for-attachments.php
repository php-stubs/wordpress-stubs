<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

use function get_taxonomies_for_attachments;
use function PHPStan\Testing\assertType;

// Default
assertType('list<non-falsy-string>', get_taxonomies_for_attachments());
assertType('list<non-falsy-string>', get_taxonomies_for_attachments('names'));

// Objects
assertType('array<non-falsy-string, WP_Taxonomy>', get_taxonomies_for_attachments('objects'));

// Unexpected
assertType('array<non-falsy-string, WP_Taxonomy>', get_taxonomies_for_attachments('Hello'));

// Unknown
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_taxonomies_for_attachments(Faker::string()));

// Unions
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_taxonomies_for_attachments(Faker::union('names', 'objects')));
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_taxonomies_for_attachments(Faker::union(Faker::string(), 'names')));
assertType('array<int<0, max>|non-falsy-string, non-falsy-string|WP_Taxonomy>', get_taxonomies_for_attachments(Faker::union(Faker::string(), 'objects')));
