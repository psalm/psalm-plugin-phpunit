<?php

namespace CliOnly\TestSuiteDirectoryWildcardMarksFilesMatchingDirectories;

$name = 'other';
// error: CliOnlyCall "The method CliOnly\TestSuiteDirectoryWildcardMarksFilesMatchingDirectories\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
$basePath = ExampleTest::applicationBasePath();
