<?php

namespace CliOnly\TestCasesCanClonedUnserializedNeedNoCheckCommandLine;

final class UnserializeTest extends RuleTestCase
{
    /** @return array<string, string> */
    public function __serialize(): array
    {
        return [];
    }

    /** @param array<string, string> $data */
    public function __unserialize(array $data): void {}
}
