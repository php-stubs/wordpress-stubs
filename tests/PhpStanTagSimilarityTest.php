<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core\Tests;

use PhpStubs\WordPress\Core\PhpStanTagSimilarity;
use PHPUnit\Framework\TestCase;

final class PhpStanTagSimilarityTest extends TestCase
{
    /** @dataProvider identicalAnnotations */
    public function testOnlyNormalizedIdentityRecommendsDeletion(string $core, string $mapped): void
    {
        $result = (new PhpStanTagSimilarity())->compare($core, $mapped);

        self::assertSame(10, $result['similarity']);
        self::assertSame('delete', $result['recommendation']);
    }

    /** @return iterable<string, array{string, string}> */
    public function identicalAnnotations(): iterable
    {
        yield 'template' => ['@phpstan-template T of string = string', '@phpstan-template T of string = string'];
        yield 'formatting' => ["@phpstan-return array{\n * id: int,\n * }", '@phpstan-return array{id: int}'];
        yield 'union order' => ['@phpstan-return int|string', '@phpstan-return string|int'];
        yield 'intersection order' => ['@phpstan-return First&Second', '@phpstan-return Second&First'];
        yield 'global namespace' => ['@phpstan-return WP_Post', '@phpstan-return \WP_Post'];
        yield 'description' => ['@phpstan-param int $id Existing description.', '@phpstan-param int $id'];
    }

    /** @dataProvider differentAnnotations */
    public function testDifferentAnnotationsNeverRecommendDeletion(string $core, string $mapped): void
    {
        $result = (new PhpStanTagSimilarity())->compare($core, $mapped);

        self::assertGreaterThanOrEqual(0, $result['similarity']);
        self::assertLessThanOrEqual(9, $result['similarity']);
        self::assertSame('review', $result['recommendation']);
        self::assertNotSame('', $result['difference']);
    }

    /** @return iterable<string, array{string, string}> */
    public function differentAnnotations(): iterable
    {
        yield 'unrelated' => ['@phpstan-return int', '@phpstan-return string'];
        yield 'refinement' => ['@phpstan-return int', '@phpstan-return positive-int'];
        yield 'open shape' => ['@phpstan-return array{exit: false}', '@phpstan-return array{exit: false, ...}'];
        yield 'optional key' => ['@phpstan-return array{id: int}', '@phpstan-return array{id?: int}'];
        yield 'conditional' => ['@phpstan-return ($flag is true ? int : string)', '@phpstan-return ($flag is false ? int : string)'];
        yield 'template bound' => ['@phpstan-template T of int', '@phpstan-template T of string'];
        yield 'template default' => ['@phpstan-template T of int = int', '@phpstan-template T of int'];
        yield 'template variance' => ['@phpstan-template T', '@phpstan-template-covariant T'];
        yield 'parameter target' => ['@phpstan-param int $first', '@phpstan-param int $second'];
        yield 'invalid identical' => ['@phpstan-return array{', '@phpstan-return array{'];
        yield 'multiple tags' => ["@phpstan-return int\n * @phpstan-pure", '@phpstan-return int'];
    }

    public function testSmallShapeChangeRanksAboveUnrelatedTypes(): void
    {
        $comparator = new PhpStanTagSimilarity();
        $smallChange = $comparator->compare('@phpstan-return array{exit: false}', '@phpstan-return array{exit: false, ...}');
        $unrelated = $comparator->compare('@phpstan-return int', '@phpstan-return string');

        self::assertSame(0, $unrelated['similarity']);
        self::assertGreaterThanOrEqual(8, $smallChange['similarity']);
        self::assertStringContainsString('sealed', $smallChange['difference']);
    }
}
