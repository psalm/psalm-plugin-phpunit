<?php

namespace CliOnly\FileOutsideTestSuitesCallingTestCaseReported;

// error: CliOnlyCall "The method CliOnly\FileOutsideTestSuitesCallingTestCaseReported\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
$basePath = ExampleTest::applicationBasePath();
// error: CliOnlyCall "The method CliOnly\FileOutsideTestSuitesCallingTestCaseReported\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
$render = static fn (): string => ExampleTest::applicationBasePath();
