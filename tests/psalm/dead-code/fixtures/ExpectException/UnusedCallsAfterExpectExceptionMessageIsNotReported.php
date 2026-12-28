<?php

// Unused calls after expectExceptionMessageIs and expectExceptionMessageIsOrContains are not reported

namespace ExpectException\UnusedCallsAfterExpectExceptionMessageIsNotReported;

use PHPUnit\Framework\TestCase;

final class ParserTest extends TestCase
{
    public function testIs(): void
    {
        $this->expectExceptionMessageIs('Syntax error');
        json_decode('', flags: JSON_THROW_ON_ERROR);
    }

    public function testIsOrContains(): void
    {
        $this->expectExceptionMessageIsOrContains('Syntax');
        json_decode('', flags: JSON_THROW_ON_ERROR);
    }
}
