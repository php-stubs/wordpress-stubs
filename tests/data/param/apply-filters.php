<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

// Incorrect $hook_name
apply_filters('', Faker::mixed(), Faker::mixed());
apply_filters_ref_array('', [Faker::mixed()]);
apply_filters_deprecated('', [Faker::mixed()], '');

// Maybe incorrect $hook_name
apply_filters(Faker::string(), Faker::mixed(), Faker::mixed());
apply_filters_ref_array(Faker::string(), [Faker::mixed()]);
apply_filters_deprecated(Faker::string(), [Faker::mixed()], '');

// Correct $hook_name
apply_filters(Faker::nonEmptyString(), Faker::mixed());
apply_filters_ref_array(Faker::nonFalsyString(), [Faker::mixed()]);
apply_filters_deprecated('hook_name', [Faker::mixed()], '');
