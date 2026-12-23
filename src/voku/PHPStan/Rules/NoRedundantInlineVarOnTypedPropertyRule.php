<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\FileTypeMapper;
use PHPStan\Type\MixedType;
use PHPStan\Type\VerbosityLevel;
use function array_search;
use function array_values;
use function count;
use function is_string;
use function preg_match;
use function preg_quote;
use function sprintf;
use function stripos;

/**
 * Reports an inline `@var` that only restates the type of the property it reads:
 *
 *     /** @var Status::ID_* $id *\/
 *     $id = $row->statusId;   // property is already exactly that type
 *
 * Scalar casts around the property are unwrapped. Only an exactly equal type is reported, so real
 * narrowing (e.g. `int` property asserted as `positive-int`) stays silent. A standalone single-line
 * annotation gets an autofix that removes it (PHPStan >= 2.3.5), but not in a trait (another using
 * class may type the property differently) and not when only PHPDoc types the property. Opt-in.
 *
 * @implements Rule<Node\Stmt\Expression>
 */
final class NoRedundantInlineVarOnTypedPropertyRule implements Rule
{
    /**
     * @var FileTypeMapper
     */
    private $fileTypeMapper;

    public function __construct(FileTypeMapper $fileTypeMapper)
    {
        $this->fileTypeMapper = $fileTypeMapper;
    }

    public function getNodeType(): string
    {
        return Node\Stmt\Expression::class;
    }

    /**
     * @param Node\Stmt\Expression $node
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $docComment = $node->getDocComment();
        if ($docComment === null) {
            return [];
        }

        $docText = $docComment->getText();
        if (stripos($docText, '@var') === false) {
            return [];
        }

        $assign = $node->expr;
        if (
            !$assign instanceof Node\Expr\Assign
            || !$assign->var instanceof Node\Expr\Variable
            || !is_string($assign->var->name)
        ) {
            return [];
        }

        $variableName = $assign->var->name;

        $source = $assign->expr;
        while ($source instanceof Node\Expr\Cast) {
            $source = $source->expr;
        }

        if (!$source instanceof Node\Expr\PropertyFetch && !$source instanceof Node\Expr\StaticPropertyFetch) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        $traitReflection = $scope->getTraitReflection();
        $function = $scope->getFunction();
        $varTags = $this->fileTypeMapper->getResolvedPhpDoc(
            $scope->getFile(),
            $classReflection !== null ? $classReflection->getName() : null,
            $traitReflection !== null ? $traitReflection->getName() : null,
            $function !== null ? $function->getName() : null,
            $docText
        )->getVarTags();
        if ($varTags === []) {
            return [];
        }

        // inline tags are keyed by variable name; a single unnamed @var has no name key
        $varTag = $varTags[$variableName] ?? (count($varTags) === 1 ? array_values($varTags)[0] : null);
        if ($varTag === null) {
            return [];
        }

        $inlineType = $varTag->getType();
        if (!$inlineType->equals($scope->getType($source))) {
            return [];
        }

        $error = RuleErrorBuilder::message(sprintf(
            'Inline @var for $%s is redundant: the property is already typed as %s.',
            $variableName,
            $inlineType->describe(VerbosityLevel::typeOnly())
        ))
            ->identifier('voku.redundantInlineVarOnTypedProperty')
            ->tip('Remove the inline @var (and any cast that only re-widens the property type) and read the property directly.');

        // only remove an isolated annotation; descriptions and other tags may carry context
        $pattern = '/^\/\*\*[ \t]*@var[ \t]+[^\s*]+[ \t]+\$' . preg_quote($variableName, '/') . '[ \t]*\*\/$/';
        $commentIndex = array_search($docComment, $node->getComments(), true);
        if (
            $commentIndex !== false
            && !$scope->isInTrait()
            && self::isNativelyTyped($source, $scope)
            && RuleFixSupport::isAvailable()
            && preg_match($pattern, $docText) === 1
        ) {
            $error->fixNode($node, static function (Node\Stmt\Expression $statement) use ($commentIndex): Node\Stmt\Expression {
                $comments = $statement->getComments();
                unset($comments[$commentIndex]);
                $statement->setAttribute('comments', array_values($comments));

                return $statement;
            });
        }

        return [$error->build()];
    }

    /**
     * @param Node\Expr\PropertyFetch|Node\Expr\StaticPropertyFetch $source
     */
    private static function isNativelyTyped(Node\Expr $source, Scope $scope): bool
    {
        if (!$scope->getNativeType($source) instanceof MixedType) {
            return true;
        }

        // `mixed` is also PHPStan's answer for a property without a type, so look at the declaration
        if ($source instanceof Node\Expr\PropertyFetch) {
            $receiverType = $scope->getNativeType($source->var);
        } elseif ($source->class instanceof Node\Name) {
            $receiverType = $scope->resolveTypeByName($source->class);
        } else {
            return false;
        }

        $classReflections = $receiverType->getObjectClassReflections();
        if ($classReflections === [] || !$source->name instanceof Node\Identifier) {
            return false;
        }

        foreach ($classReflections as $classReflection) {
            $propertyName = $source->name->toString();
            if (
                !$classReflection->hasNativeProperty($propertyName)
                || !$classReflection->getNativeProperty($propertyName)->hasNativeType()
            ) {
                return false;
            }
        }

        return true;
    }
}
