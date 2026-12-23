<?php

namespace CliOnly\TestSuiteFileCallsTestCaseTopLevelClosure;

$basePath = ExampleTest::applicationBasePath();
$render = static fn (): string => ExampleTest::applicationBasePath();
$nested = static function (): string {
    return (static fn (): string => ExampleTest::applicationBasePath())();
};
