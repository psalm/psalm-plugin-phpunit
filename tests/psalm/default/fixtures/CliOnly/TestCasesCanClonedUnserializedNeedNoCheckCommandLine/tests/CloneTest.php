<?php

namespace CliOnly\TestCasesCanClonedUnserializedNeedNoCheckCommandLine;

final class CloneTest extends RuleTestCase
{
    #[\Override]
    public function __clone() {}
}
