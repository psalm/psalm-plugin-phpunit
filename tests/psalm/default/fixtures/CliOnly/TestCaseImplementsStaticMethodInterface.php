<?php

// A test case implements a static method of an interface that may run outside of the command line

namespace CliOnly\TestCaseImplementsStaticMethodInterface;

use PHPUnit\Framework\TestCase;

interface Subscriber
{
    public static function events(): string;
}

abstract class SubscriberTestCase extends TestCase implements Subscriber {}

final class SubscriberTest extends SubscriberTestCase
{
    #[\Override]
    public static function events(): string
    {
        return 'request';
    }
}
