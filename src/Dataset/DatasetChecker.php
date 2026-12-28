<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Dataset;

use Psalm\Codebase;
use Psalm\Internal\Type\Comparator\TypeComparisonResult;
use Psalm\Internal\Type\Comparator\UnionTypeComparator;
use Psalm\Internal\Type\TemplateResult;
use Psalm\Issue;
use Psalm\Issue\CodeIssue;
use Psalm\IssueBuffer;
use Psalm\PhpUnitPlugin\PhpUnit\PhpUnitVersion;
use Psalm\Storage\FunctionLikeParameter;
use Psalm\Storage\MethodStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TIterable;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Union;

/**
 * Checks datasets against the parameters of a test method, as Psalm checks the arguments of a call.
 *
 * @internal
 */
final class DatasetChecker
{
    private readonly bool $is_variadic;

    /**
     * @param string $method_name how issues name the test
     * @param list<FunctionLikeParameter> $params of the test, with expanded types
     * @param int $dependency_values how many values of depended-upon tests PHPUnit may append to a dataset
     * @param bool $appends_dependency_value whether it certainly appends one
     * @param array<array-key, string> $suppressions
     */
    public function __construct(
        private readonly Codebase $codebase,
        private readonly MethodStorage $method,
        private readonly string $method_name,
        private readonly array $params,
        private readonly int $dependency_values,
        private readonly bool $appends_dependency_value,
        private readonly array $suppressions,
    ) {
        $last_param = \array_slice($params, -1)[0] ?? null;
        $this->is_variadic = $last_param !== null && $last_param->is_variadic;
    }

    public function check(ProvidedDatasets $provided): void
    {
        $dataset = $this->dataset($provided);
        if ($dataset === null) {
            return;
        }

        if ($dataset instanceof TArray && $dataset->isEmptyArray()) {
            if (($this->method->required_param_count ?? 0) > $this->dependency_values) {
                $this->report(new Issue\TooFewArguments(
                    'Too few arguments for ' . $this->method_name . ' - expecting at least 1, but saw 0 provided by '
                        . $provided->describe(),
                    $provided->location,
                    $this->method_name,
                ));
            }

            return;
        }

        if ($dataset instanceof TArray) {
            $this->checkUnknownLength($dataset, $provided);

            return;
        }

        $this->checkSurplus($dataset, $provided);
        if (DatasetBinding::hasStringKeys($dataset)) {
            $this->checkNamed($dataset, $provided);
        } else {
            $this->checkPositional($dataset, $provided);
        }
    }

    /**
     * @return TArray|TKeyedArray|null null when there is no dataset to check, or the provider has a wrong type
     */
    private function dataset(ProvidedDatasets $provided): TArray|TKeyedArray|null
    {
        $iterables = [];
        foreach ($provided->type->getAtomicTypes() as $type) {
            // PHPUnit allows returning null from providers and treats it as an empty set
            // resulting in the test being skipped
            if ($type instanceof TNull) {
                continue;
            }

            if (!$type->isIterable($this->codebase)) {
                $this->reportProviderType($provided);

                return null;
            }
            $iterables[] = $type;
        }

        if ($iterables === []) {
            $this->reportProviderType($provided);

            return null;
        }

        // unionize iterable so that instead of array<int,string>|Traversable<object|int>
        // we get iterable<int|object,string|int>
        //
        // TODO: this may get implemented in a future Psalm version, remove it then
        [$key, $value] = ProviderType::unionizeIterables($this->codebase, new Union($iterables))->type_params;

        // A single-argument iterable such as iterable<V> has a mixed key, and PHPUnit rejects keys
        // that are not int|string at runtime.
        if (!$key->isMixed() && !$this->codebase->isTypeContainedByType($key, Type::getArrayKey())) {
            $this->reportProviderType($provided, is_uncertain: $key->hasMixed() || $key->hasArrayKey());

            return null;
        }

        if (!$this->codebase->isTypeContainedByType($value, Type::getArray())) {
            $this->reportProviderType($provided, is_uncertain: $value->hasMixed());

            return null;
        }

        // An empty array has no datasets to check
        if ($value->isNever()) {
            return null;
        }

        /** @var TArray|TKeyedArray */
        return FreshObjects::of($value)->getAtomicTypes()['array'];
    }

    private function reportProviderType(ProvidedDatasets $provided, bool $is_uncertain = false): void
    {
        $expected = new TIterable([Type::getArrayKey(), Type::getArray()]);
        $message = 'Providers must return ' . $expected->getId() . ', ' . ($is_uncertain ? 'possibly different ' : '')
            . $provided->type->getId() . ' provided';

        IssueBuffer::accepts(
            $is_uncertain
                ? new Issue\MixedReturnStatement($message . $provided->hint, $provided->type_location)
                : new Issue\InvalidReturnType($message, $provided->type_location),
            $provided->type_suppressions,
        );
    }

    /**
     * PHPUnit counts the values of the dataset, before those of depended-upon tests are appended.
     * A required string key without a parameter is already an InvalidNamedArgument.
     */
    private function checkSurplus(TKeyedArray $dataset, ProvidedDatasets $provided): void
    {
        if (
            $provided->validates_count
            && !$this->is_variadic
            && $dataset->getMinCount() > \count($this->params)
            && !DatasetBinding::hasStringKeys($dataset, required_only: true)
            && PhpUnitVersion::reportsTooManyDatasetValues()
        ) {
            $this->report(new Issue\TooManyArguments(
                'Too many arguments for ' . $this->method_name . ' - expecting ' . \count($this->params)
                . ' but saw ' . $dataset->getMinCount() . ' provided by ' . $provided->describe(),
                $provided->location,
                $this->method_name,
            ));
        }
    }

    /** @param TArray $dataset every parameter may receive its value type */
    private function checkUnknownLength(TArray $dataset, ProvidedDatasets $provided): void
    {
        // Assume the trailing params receive the return values of depended-upon tests, unless a variadic param
        // could consume them.
        $params = \array_slice(
            $this->params,
            0,
            $this->is_variadic ? null : \max(0, \count($this->params) - $this->dependency_values),
        );
        foreach ($params as $offset => $param) {
            if ($param->type !== null) {
                $this->checkArgument(
                    new BoundArgument($offset, null, $dataset->type_params[1], $param->type, $param->is_optional),
                    $provided,
                );
            }
        }
    }

    private function checkNamed(TKeyedArray $dataset, ProvidedDatasets $provided): void
    {
        $binding = DatasetBinding::bind($dataset, $this->params, $this->codebase, $this->method);
        $this->checkArguments($binding->arguments, $provided);

        foreach ($binding->unknown as $name) {
            $this->report(new Issue\InvalidNamedArgument(
                'Parameter $' . $name . ' does not exist on ' . $this->method_name . ', provided by ' . $provided->describe(),
                $provided->location,
                $this->method_name,
            ));
        }

        foreach ($binding->duplicate as $name) {
            $this->report(new Issue\InvalidNamedArgument(
                'Parameter $' . $name . ' has already been used in ' . $this->method_name . ', provided by ' . $provided->describe(),
                $provided->location,
                $this->method_name,
            ));
        }

        if ($this->appends_dependency_value && DatasetBinding::hasStringKeys($dataset, required_only: true)) {
            $this->report(new Issue\InvalidNamedArgument(
                'Cannot use positional argument after named argument in ' . $this->method_name
                . ': PHPUnit appends the return value of a depended-upon test to dataset '
                . $provided->describe(),
                $provided->location,
                $this->method_name,
            ));

            return;
        }

        // the return values of depended-upon tests fill the first parameters the dataset leaves open
        $missing = \array_slice($binding->missing, $this->dependency_values);
        if ($missing !== []) {
            $this->report(new Issue\TooFewArguments(
                'Too few arguments for ' . $this->method_name . ' - parameter $' . $missing[0] . ' is not provided by '
                . $provided->describe(),
                $provided->location,
                $this->method_name,
            ));
        }
    }

    private function checkPositional(TKeyedArray $dataset, ProvidedDatasets $provided): void
    {
        // let's hope properties are sorted in array order
        $values = \array_values($dataset->properties);

        // An open list supplies any number of further positions. A `mixed` tail only tells the
        // arity: nothing is known about its values, so they are not checked.
        $list_tail = $dataset->is_list ? $dataset->fallback_params[1] ?? null : null;
        $typed_tail = $list_tail !== null && !$list_tail->hasMixed() ? $list_tail : null;

        // PHPUnit appends the return values of depended-upon tests right after the dataset, so the
        // dataset certainly supplies only the positions that the required params need beyond them.
        // A trailing variadic param could consume them as well.
        $tail_checked_until = \count($this->params);
        if ($this->dependency_values > 0 && !$this->is_variadic) {
            $tail_checked_until = ($this->method->required_param_count ?? $tail_checked_until)
                - $this->dependency_values;
        }

        $arguments = [];
        foreach ($this->params as $offset => $param) {
            $param_type = $param->type ?? Type::getMixed();
            if ($param->is_variadic) {
                // variadics are never required and they always come last
                $variadic_type = new Union(\array_values($param_type->getAtomicTypes()));
                for (; $offset < \count($values); $offset++) {
                    $arguments[] = new BoundArgument($offset, null, $values[$offset], $variadic_type, true);
                }
                if ($typed_tail !== null) {
                    $arguments[] = new BoundArgument($offset, null, $typed_tail, $variadic_type, true);
                }
                break;
            }

            $value = $values[$offset] ?? null;
            if ($value === null && $list_tail !== null) {
                if ($typed_tail === null || $offset >= $tail_checked_until) {
                    continue;
                }
                $value = $typed_tail;
            }

            if ($value !== null) {
                $arguments[] = new BoundArgument($offset, null, $value, $param_type, $param->is_optional);
                continue;
            }

            // An optional param may be followed by a required one, as MisplacedRequiredParam could be suppressed.
            // The return values of depended-upon tests follow the provider values.
            if ($param->is_optional || $offset < $dataset->getMinCount() + $this->dependency_values) {
                continue;
            }

            $this->report(new Issue\TooFewArguments(
                'Too few arguments for ' . $this->method_name
                . ' - expecting at least ' . ($offset + 1 - $this->dependency_values)
                . ', but saw ' . $dataset->getMinCount() . ' provided by ' . $provided->describe(),
                $provided->location,
                $this->method_name,
            ));
            break;
        }

        $this->checkArguments($arguments, $provided);
    }

    /**
     * The dataset values are passed together: the templates are inferred from all of them, as in a call
     *
     * @param list<BoundArgument> $arguments
     */
    private function checkArguments(array $arguments, ProvidedDatasets $provided): void
    {
        $inferred = TemplateInference::infer(
            $this->codebase,
            $this->method,
            \array_map(static fn(BoundArgument $argument): array => [$argument->param_type, $argument->type], $arguments),
        );
        foreach ($arguments as $argument) {
            $this->checkArgument($argument, $provided, $inferred);
        }
    }

    private function checkArgument(
        BoundArgument $argument,
        ProvidedDatasets $provided,
        ?TemplateResult $inferred = null,
    ): void {
        $type = $argument->type;
        $param_type = TemplateInference::resolve($this->codebase, $this->method, $argument->param_type, $type, $inferred);
        if ($argument->is_optional) {
            $param_type = $param_type->setPossiblyUndefined(true);
        }

        $comparison = new TypeComparisonResult();
        $contained = UnionTypeComparator::isContainedBy(
            $this->codebase,
            $type,
            $param_type,
            union_comparison_result: $comparison,
        );
        if ($contained) {
            return;
        }

        if (!$comparison->type_coerced) {
            // Like core, null and false are reported on their own, so they don't keep the rest from
            // being a coercion
            $rest_comparison = new TypeComparisonResult();
            UnionTypeComparator::isContainedBy(
                $this->codebase,
                $type,
                $param_type,
                true,
                !isset($param_type->getAtomicTypes()['true']),
                $rest_comparison,
            );
            if ($rest_comparison->type_coerced) {
                $comparison = $rest_comparison;
            }
        }

        $location = $provided->location;
        $subject = 'Argument ' . ($argument->position + 1)
            . ($argument->name === null ? '' : ' ($' . $argument->name . ')')
            . ' of ' . $this->method_name;
        $by = ' by ' . $provided->describe();
        $param_id = $param_type->getId();
        $argument_id = $type->getId();

        if ($type->hasMixed() && (!$type->possibly_undefined || $argument->is_optional)) {
            // A possibly undefined value for a required parameter is an InvalidArgument below
            $this->report(new Issue\MixedArgument(
                $subject . ' cannot be ' . $argument_id . ', expecting ' . $param_id . ' provided' . $by,
                $location,
            ));
        } elseif ($comparison->type_coerced) {
            $message = $subject . ' expects ' . $param_id . ', but parent type ' . $argument_id
                . ' provided' . $by;
            $this->report(
                $comparison->type_coerced_from_mixed
                    ? new Issue\MixedArgumentTypeCoercion($message, $location)
                    : new Issue\ArgumentTypeCoercion($message, $location),
            );
            // Core reports these separately from the coercion, so they must not be hidden by it
            if ($type->isNullable() && !$param_type->isNullable()) {
                $this->report(new Issue\PossiblyNullArgument(
                    $subject . ' cannot be null, possibly null value provided' . $by,
                    $location,
                ));
            }
            if (
                $type->isFalsable()
                && !$param_type->isFalsable()
                && !$param_type->hasBool()
                && !$param_type->hasScalar()
            ) {
                $this->report(new Issue\PossiblyFalseArgument(
                    $subject . ' cannot be false, possibly ' . $param_id . ' value expected' . $by,
                    $location,
                ));
            }
        } elseif (UnionTypeComparator::canBeContainedBy($this->codebase, $type, $param_type, coerced_parts_match: true)) {
            $this->report(new Issue\PossiblyInvalidArgument(
                $subject . ' expects ' . $param_id . ', ' . $argument_id . ' provided' . $by,
                $location,
            ));
        } elseif ($type->possibly_undefined && !$argument->is_optional) {
            $this->report(new Issue\InvalidArgument(
                $subject . ' is not optional, but possibly undefined ' . $argument_id . ' provided' . $by,
                $location,
            ));
        } else {
            $this->report(new Issue\InvalidArgument(
                $subject . ' expects ' . $param_id . ', ' . $argument_id . ' provided' . $by,
                $location,
            ));
        }
    }

    private function report(CodeIssue $issue): void
    {
        IssueBuffer::accepts($issue, $this->suppressions);
    }
}
