<?php

namespace CliOnly\TestCaseImplementsInterfaceOutsideTestSuites;

/** @psalm-mutable */
interface Publisher
{
    /** @psalm-impure */
    public function publish(): void;

    /** @psalm-impure */
    public function close(): void;
}

/** @psalm-cli-only */
final class ImportCommand
{
    public function handle(): void {}
}
