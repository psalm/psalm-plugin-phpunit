<?php

// A method of MockBuilder::addMethods() may be configured

namespace MockMethod\AddedMethodMayBeConfigured;

use PHPUnit\Framework\TestCase;

abstract class Mailer
{
    abstract public function send(): int;
}

final class MyTestCase extends TestCase
{
    public function testAdded(): void
    {
        $mailer = $this->getMockBuilder(Mailer::class)->addMethods(['queue'])->getMock();
        $mailer->method('queue')->willReturn(1);
        $mailer->expects($this->once())->method('queue')->willReturn(1);

        $this->assertSame(0, $mailer->send());
    }
}
