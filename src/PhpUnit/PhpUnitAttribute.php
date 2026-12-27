<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Psalm\Aliases;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Type;

/**
 * An attribute as it is written on a test method or test class.
 *
 * @internal
 */
final class PhpUnitAttribute
{
    /** @param array<array-key, Expr> $args */
    private function __construct(
        public readonly string $class,
        public readonly int $line,
        private readonly array $args,
        private readonly Aliases $aliases,
    ) {}

    /**
     * The attributes of the given classes. A class is named by string where not every supported PHPUnit version has it.
     *
     * @return list<self>
     */
    public static function of(ClassMethod|ClassLike $node, Aliases $aliases, string ...$classes): array
    {
        $attributes = [];
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                // toCodeString() keeps the leading backslash of a fully qualified name
                $class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                if (\in_array($class, $classes, true)) {
                    $attributes[] = new self(
                        $class,
                        $attribute->getStartLine(),
                        Arguments::byName($attribute->args),
                        $aliases,
                    );
                }
            }
        }

        return $attributes;
    }

    /** @psalm-mutation-free */
    public function argument(string $name, int $position): ?Expr
    {
        return $this->args[$name] ?? $this->args[$position] ?? null;
    }

    /** @return bool|null null for anything but a literal true or false */
    public function flag(string $name, int $position, bool $default): ?bool
    {
        $argument = $this->argument($name, $position);

        return match ($argument instanceof ConstFetch ? $argument->name->toLowerString() : $argument) {
            null => $default,
            'true' => true,
            'false' => false,
            default => null,
        };
    }

    /**
     * @param ClassLikeStorage $class what `self`, `static` and `parent` refer to
     * @return string|null null when the class cannot be told
     */
    public function className(string $name, int $position, ClassLikeStorage $class): ?string
    {
        $argument = $this->argument($name, $position);
        if ($argument instanceof String_) {
            return \ltrim($argument->value, '\\');
        }

        if (
            !$argument instanceof ClassConstFetch
            || !$argument->class instanceof Name
            || !$argument->name instanceof Identifier
            || $argument->name->toLowerString() !== 'class'
        ) {
            return null;
        }

        if ($argument->class->isSpecialClassName()) {
            return $argument->class->toLowerString() === 'parent' ? $class->parent_class : $class->name;
        }

        return Type::getFQCLNFromString($argument->class->toCodeString(), $this->aliases);
    }
}
