<?php

// MissingThrowsDocblock is not reported after expectExceptionMessageIs and expectExceptionMessageIsOrContains

namespace ExpectException\MissingThrowsDocblockNotReportedAfterExpectExceptionMessageIs;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
    public function testIs(): void
    {
        $this->expectExceptionMessageIs('boom');
        throw new \InvalidArgumentException('boom');
    }

    public function testIsOrContains(): void
    {
        $this->expectExceptionMessageIsOrContains('boom');
        throw new \InvalidArgumentException('boom');
    }
}
