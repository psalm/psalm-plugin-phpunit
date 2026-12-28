<?php

// A test case implements an interface from outside the test suites

namespace CliOnly\TestCaseImplementsInterfaceOutsideTestSuites;

use PHPUnit\Framework\TestCase;

final class PublisherTest extends TestCase implements Publisher
{
    #[\Override]
    public function publish(): void
    {
        (new ImportCommand())->handle();
        print_r($_GET);
        $print = static function (): void {
            (new ImportCommand())->handle();
            print_r($_GET);
        };
        $print();
    }

    #[\Override]
    public function close(): void {}

    #[\Override]
    public function toString(): string
    {
        return 'publisher';
    }
}
