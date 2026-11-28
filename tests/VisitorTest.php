<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PhpStubs\WordPress\Core\Visitor;
use PHPUnit\Framework\TestCase;
use StubsGenerator\Result;
use StubsGenerator\StubsGenerator;

final class VisitorTest extends TestCase
{
    /**
     * Generates stub output for a snippet of PHP source using the WordPress stubs Visitor.
     *
     * Symbols are only emitted if they are not already declared, so snippets must use
     * function names that do not exist in the generated `wordpress-stubs.php` (which the
     * PHPStan-based tests load into the process).
     */
    private static function generateStubs(string $code): string
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();

        $visitor = new Visitor();
        $visitor->init(StubsGenerator::ALL);

        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        $traverser->addVisitor($visitor);

        $stmts = $parser->parse($code);
        self::assertNotNull($stmts);
        $traverser->traverse($stmts);

        return (new Result($visitor, []))->prettyPrint();
    }

    /**
     * An existing `@phpstan-return` in the source docblock must be preserved as the only instance.
     */
    public function testHandWrittenPhpStanReturnIsNotDuplicated(): void
    {
        $code = <<<'PHP'
        <?php
        /**
         * @return array|null {
         *     @type string $name Name.
         *     @type string $type Type.
         * }
         * @phpstan-return ?array{name: non-empty-string, type: non-empty-string}
         */
        function wpstubs_test_connector_with_phpstan_return( string $id ): ?array {
            return null;
        }
        PHP;

        $stubs = self::generateStubs($code);

        self::assertSame(1, substr_count($stubs, '@phpstan-return'), $stubs);
        self::assertStringContainsString(
            '@phpstan-return ?array{name: non-empty-string, type: non-empty-string}',
            $stubs
        );
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testMapReturnOverridesExistingReturn(): void
    {
        $code = <<<'PHP'
        <?php
        /**
         * Keep the original description.
         *
         * @param int|string $action Action to verify.
         * @phpstan-param int $action
         * @phpstan-return (
         *     $action is -1 ? int|false : int
         * )
         */
        function check_admin_referer($action = -1) {}
        /**
         * @return int|false
         */
        function check_ajax_referer($action = -1, $query_arg = false, $stop = true) {}
        PHP;

        $logFile = tempnam(sys_get_temp_dir(), 'wpstubs-overrides-');
        self::assertNotFalse($logFile);
        // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found,WordPress.PHP.IniSet.Risky -- Capture generator diagnostics in the isolated test.
        $previousLog = ini_set('error_log', $logFile);
        try {
            $stubs = self::generateStubs($code);
            $log = file_get_contents($logFile);
            self::assertNotFalse($log);
            self::assertStringContainsString("check_admin_referer [similarity: 0, recommendation: review]\nCore: @phpstan-param int \$action\nMap:  @phpstan-param string \$action", $log);
            self::assertStringContainsString("\nCore: @phpstan-return", $log);
            self::assertStringContainsString('Map:  @phpstan-return ($action is -1 ? (1 | 2 | false) : (1 | 2))', $log);
            self::assertStringNotContainsString('check_ajax_referer', $log);
        } finally {
            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found,WordPress.PHP.IniSet.Risky -- Restore the original log destination.
            ini_set('error_log', $previousLog === false ? '' : $previousLog);
            unlink($logFile);
        }

        self::assertSame(2, substr_count($stubs, '@phpstan-return'), $stubs);
        self::assertStringContainsString('@phpstan-return ($action is -1 ? 1|2|false : 1|2)', $stubs);
        self::assertStringNotContainsString('@phpstan-param int $action', $stubs);
        self::assertSame(2, substr_count($stubs, '@phpstan-param string $action'), $stubs);
        self::assertStringContainsString('Keep the original description.', $stubs);
        self::assertStringContainsString('Action to verify.', $stubs);
        self::assertStringContainsString('@phpstan-param string $action', $stubs);
        self::assertStringContainsString('@phpstan-return ($stop is true ? 1|2 : 1|2|false)', $stubs);
    }

    /**
     * Without an existing `@phpstan-return`, the visitor still synthesises one from
     * a `@return` tag that uses array hash notation.
     */
    public function testPhpStanReturnIsStillGeneratedFromReturnHash(): void
    {
        $code = <<<'PHP'
        <?php
        /**
         * @return array|null {
         *     @type string $name Name.
         *     @type string $type Type.
         * }
         */
        function wpstubs_test_connector_without_phpstan_return( string $id ): ?array {
            return null;
        }
        PHP;

        $stubs = self::generateStubs($code);

        self::assertSame(1, substr_count($stubs, '@phpstan-return'), $stubs);
        self::assertStringContainsString('name: string', $stubs);
        self::assertStringContainsString('type: string', $stubs);
    }

    /**
     * Args inherited from a `@see`d symbol must not duplicate the keys which
     * are documented on the symbol itself, only missing keys are inherited.
     */
    public function testInheritedArgsDoNotDuplicateDocumentedArgs(): void
    {
        $code = <<<'PHP'
        <?php
        /**
         * @param array $args {
         *     Optional. Arguments.
         *
         *     @type bool $foo Description of foo.
         *     @type int  $bar Description of bar.
         * }
         */
        function donor($args = []) {}
        /**
         * @param array $args {
         *     Optional. Arguments. See donor() for additional arguments.
         *
         *     @type bool $foo Description of foo.
         * }
         */
        function recipient($args = []) {}
        PHP;

        $stubs = self::generateStubs($code);

        [, $listItems] = explode('function donor', $stubs, 2);

        self::assertSame(1, substr_count($listItems, 'foo?: bool'), $listItems);
        self::assertSame(1, substr_count($listItems, 'bar?: int'), $listItems);
    }

    /**
     * Args inherited from a `@see`d symbol must not override the keys which are
     * documented on the symbol itself.
     */
    public function testInheritedArgsDoNotOverrideDocumentedArgs(): void
    {
        $code = <<<'PHP'
        <?php
        /**
         * @param array $args {
         *     Optional. Arguments.
         *
         *     @type int $foo Description of foo.
         * }
         */
        function donor($args = []) {}
        /**
         * @param array $args {
         *     Optional. Arguments. See donor() for additional arguments.
         *
         *     @type bool $foo Description of foo.
         * }
         */
        function recipient($args = []) {}
        PHP;

        $stubs = self::generateStubs($code);

        [, $listItems] = explode('function donor', $stubs, 2);

        self::assertStringContainsString('foo?: bool', $listItems);
        self::assertStringNotContainsString('foo?: int', $listItems);
    }
}
