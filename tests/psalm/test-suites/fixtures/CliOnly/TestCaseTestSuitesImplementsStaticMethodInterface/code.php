<?php

// A test case of the test suites implements a static method of an interface from outside the test suites

namespace CliOnly\TestCaseTestSuitesImplementsStaticMethodInterface;

interface Subscriber
{
    public static function events(): string;
}
