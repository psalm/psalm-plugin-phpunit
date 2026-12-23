<?php

namespace CliOnly\ClosureTestSuiteFileBoundTestCaseCallsMethods;

/** @param \Closure(): void $test */
function it(\Closure $test): void {}

/** @psalm-scope-this ExampleTest */
it(function (): void {
    $this->render();
    $this->assertTrue(true);
});
