<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Dataset;

use Psalm\CodeLocation;
use Psalm\Type\Union;

/**
 * What a data provider, a #[DataProviderClosure] or a #[TestWith] gives to a test.
 *
 * @psalm-immutable
 */
final class ProvidedDatasets
{
    /**
     * @param string $name how issues name the source
     * @param Union $type an iterable of datasets
     * @param CodeLocation $location of the issues about the arguments of the test
     * @param CodeLocation $type_location of the issues about the type itself
     * @param array<array-key, string> $type_suppressions
     * @param string $hint how to make an unknown type known
     * @param bool $validates_count whether PHPUnit warns about surplus values
     */
    public function __construct(
        public readonly string $name,
        public readonly Union $type,
        public readonly CodeLocation $location,
        public readonly CodeLocation $type_location,
        public readonly array $type_suppressions,
        public readonly string $hint = '',
        public readonly bool $validates_count = true,
    ) {}

    /** How issues refer to the datasets: the source and what it provides. */
    public function describe(): string
    {
        return $this->name . ':(' . $this->type->getId() . ')';
    }
}
