<?php // phpcs:disable

declare(strict_types=1);

use PhpStubs\WordPress\Core\Tests\Faker;

$file = Faker::string();

// Incorrect $callback
register_uninstall_hook($file, static function (bool $incorrect): void {}); // Closures are not supported
register_uninstall_hook($file, static function (): int {return Faker::int();}); // Closures are not supported

// Closures are not supported, even without parameters
register_uninstall_hook($file, static function (): void {});

// Correct callbacks: function name and static method
function uninstallCallback(): int { return 1; }
class UninstallCallbacks
{
    public static function uninstall(): void {}
}
register_uninstall_hook($file, 'uninstallCallback');
register_uninstall_hook($file, [UninstallCallbacks::class, 'uninstall']);
