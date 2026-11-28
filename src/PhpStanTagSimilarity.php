<?php

declare(strict_types=1);

namespace PhpStubs\WordPress\Core;

use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\PhpDoc\InvalidTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IntersectionTypeNode;
use PHPStan\PhpDocParser\Ast\Type\InvalidTypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;

final class PhpStanTagSimilarity
{
    /**
     * @return array{similarity: int<0, 10>, recommendation: 'delete'|'review', difference: string}
     */
    public function compare(string $coreTag, string $mappedTag): array
    {
        try {
            $core = $this->parse($coreTag);
            $mapped = $this->parse($mappedTag);
            if ($core->name !== $mapped->name) {
                return ['similarity' => 0, 'recommendation' => 'review', 'difference' => 'Different tag kinds.'];
            }

            $coreTree = $this->normalizeNode($core->value);
            $mappedTree = $this->normalizeNode($mapped->value);
        } catch (\InvalidArgumentException | \PHPStan\PhpDocParser\Parser\ParserException $exception) {
            return ['similarity' => 0, 'recommendation' => 'review', 'difference' => 'Unsupported or invalid annotation; manual review required.'];
        }

        if ($coreTree === $mappedTree) {
            return ['similarity' => 10, 'recommendation' => 'delete', 'difference' => 'Identical after PHPDoc normalization.'];
        }

        // Matching parameter names or descriptions must not inflate type similarity.
        $coreFeatures = $this->features($coreTree['type'] ?? $coreTree);
        $mappedFeatures = $this->features($mappedTree['type'] ?? $mappedTree);
        $common = array_intersect($coreFeatures, $mappedFeatures);
        $total = count($coreFeatures) + count($mappedFeatures);
        $similarity = $total === 0 ? 0 : max(0, min(9, (int)round(20 * count($common) / $total)));
        $coreDetails = $this->features($coreTree);
        $mappedDetails = $this->features($mappedTree);
        $coreOnly = array_values(array_diff($coreDetails, $mappedDetails));
        $mappedOnly = array_values(array_diff($mappedDetails, $coreDetails));

        return [
            'similarity' => $similarity,
            'recommendation' => 'review',
            'difference' => sprintf(
                'Core only: %s. Map only: %s. Structural similarity does not establish type equivalence or subtyping.',
                $coreOnly === [] ? '(none)' : implode('; ', array_slice($coreOnly, 0, 5)),
                $mappedOnly === [] ? '(none)' : implode('; ', array_slice($mappedOnly, 0, 5))
            ),
        ];
    }

    private function parse(string $tag): PhpDocTagNode
    {
        $config = new ParserConfig([]);
        $constExprParser = new ConstExprParser($config);
        $parser = new PhpDocParser($config, new TypeParser($config, $constExprParser), $constExprParser);
        $tokens = new TokenIterator((new Lexer($config))->tokenize(sprintf("/**\n * %s\n */", $tag)));
        $tags = $parser->parse($tokens)->getTags();
        if (count($tags) !== 1 || ! str_starts_with($tags[0]->name, '@phpstan-')) {
            throw new \InvalidArgumentException('Expected one PHPStan annotation.');
        }

        return $tags[0];
    }

    /** @return array<string, mixed> */
    private function normalizeNode(Node $node): array
    {
        if ($node instanceof InvalidTagValueNode || $node instanceof InvalidTypeNode) {
            throw new \InvalidArgumentException('Invalid PHPDoc type.');
        }
        $properties = [];
        foreach (get_object_vars($node) as $property => $child) {
            if ($property === 'description') {
                continue;
            }
            $properties[$property] = $this->normalize($child);
        }
        if ($node instanceof IdentifierTypeNode) {
            $properties['name'] = ltrim($node->name, '\\');
        }
        if ($node instanceof UnionTypeNode || $node instanceof IntersectionTypeNode) {
            $properties['types'] = array_values(
                array_map([$this, 'normalizeNode'], $node->types)
            );
            $members = [];
            foreach ($properties['types'] as $member) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- No WordPress runtime is loaded.
                $members[json_encode($member, JSON_THROW_ON_ERROR)] = $member;
            }
            ksort($members);
            $properties['types'] = array_values($members);
        }

        // phpcs:ignore SlevomatCodingStandard.Classes.ModernClassNameReference.ClassNameReferencedViaFunctionCall -- Dynamic ::class requires PHP 8; support PHP 7.4.
        return ['node' => get_class($node)] + $properties;
    }

    /**
     * @param mixed $node
     * @return mixed
     */
    // phpcs:ignore NeutronStandard.Functions.TypeHint.NoReturnType -- PHP 7.4 has no mixed return type.
    private function normalize($node)
    {
        if ($node instanceof Node) {
            return $this->normalizeNode($node);
        }
        if (is_array($node)) {
            return array_map([$this, 'normalize'], $node);
        }

        return $node;
    }

    /**
     * @param mixed $tree
     * @return list<string>
     */
    private function features($tree, string $path = ''): array
    {
        if (! is_array($tree)) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- No WordPress runtime is loaded.
            return [sprintf('%s=%s', $path, json_encode($tree, JSON_THROW_ON_ERROR))];
        }

        $features = [];
        if (($tree['node'] ?? null) === IdentifierTypeNode::class && isset($tree['name']) && is_string($tree['name'])) {
            foreach (['integer' => ['int', 'positive-int', 'negative-int', 'non-negative-int', 'non-positive-int', 'non-zero-int'], 'string' => ['string', 'non-empty-string', 'non-falsy-string', 'numeric-string', 'lowercase-string', 'uppercase-string', 'literal-string']] as $family => $types) {
                if (! in_array($tree['name'], $types, true)) {
                    continue;
                }

                $features[] = sprintf('%s.family=%s', $path, $family);
            }
        }
        if (isset($tree['node']) && in_array($tree['node'], [UnionTypeNode::class, IntersectionTypeNode::class], true) && isset($tree['types']) && is_array($tree['types'])) {
            $features[] = sprintf('%s.operator=%s', $path, $tree['node']);
            foreach ($tree['types'] as $member) {
                $features = array_merge($features, $this->features($member, $path));
            }
            return array_values(array_unique($features));
        }
        foreach ($tree as $property => $child) {
            if ($property === 'node') {
                continue;
            }
            $childPath = sprintf('%s.%s', $path, $property);
            $features = array_merge($features, $this->features($child, $childPath));
        }

        return array_values(array_unique($features));
    }
}
