<?php

namespace CliOnly\TestCaseTestSuitesImplementsStaticMethodInterface;

use PHPUnit\Framework\TestCase;

final class SubscriberTest extends TestCase implements Subscriber
{
    #[\Override]
    public static function events(): string
    {
        return 'request';
    }
}
