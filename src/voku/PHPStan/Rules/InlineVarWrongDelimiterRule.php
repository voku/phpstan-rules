<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Comment;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use function preg_match;
use function str_replace;

/**
 * Reports an inline `@var` / `@phpstan-var` written as a plain block comment (`/* @var T $x *\/`)
 * instead of a PHPDoc comment (`/** @var T $x *\/`).
 *
 * php-parser only attaches doc-comment semantics to the double-star form, so the single-star
 * comment looks like a working cast to a reviewer but narrows nothing. A standalone single-line
 * annotation gets an autofix (PHPStan >= 2.3.5); prose and multi-line comments stay a diagnostic.
 * Opt-in.
 *
 * @implements Rule<Node\Stmt>
 */
final class InlineVarWrongDelimiterRule implements Rule
{
    public function getNodeType(): string
    {
        return Node\Stmt::class;
    }

    /**
     * @param Node\Stmt $node
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach ($node->getComments() as $commentIndex => $comment) {
            if ($comment instanceof Comment\Doc) {
                continue;
            }

            $text = $comment->getText();
            // "@var" followed later by a variable (\x24 = "$"), so prose that only mentions "@var" stays silent
            if (preg_match('/@(?:phpstan-)?var\b.*\x24\w+/s', $text) !== 1) {
                continue;
            }

            $error = RuleErrorBuilder::message(
                'Inline @var/@phpstan-var cast must use a PHPDoc comment (/** @var Type $var */), not a plain block comment (/* @var Type $var */) -- PHPStan silently ignores the latter.'
            )
                ->identifier('voku.inlineVarWrongDelimiter')
                ->tip('Change the leading "/*" to "/**" so PHPStan actually recognizes the cast.')
                ->line($comment->getStartLine());

            if (
                RuleFixSupport::isAvailable()
                && preg_match('/^\/\*[ \t]*@(?:phpstan-)?var[ \t]+[^\s*]+[ \t]+\$[a-zA-Z_][a-zA-Z0-9_]*[ \t]*\*\/$/', $text) === 1
            ) {
                $error->fixNode($node, static function (Node\Stmt $statement) use ($commentIndex, $text): Node\Stmt {
                    $comments = $statement->getComments();
                    $comments[$commentIndex] = new Comment\Doc(str_replace('/*', '/**', $text));
                    $statement->setAttribute('comments', $comments);

                    return $statement;
                });
            }

            $errors[] = $error->build();
        }

        return $errors;
    }
}
