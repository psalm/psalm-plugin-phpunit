<?php

// MissingThrowsDocblock is not reported for exceptions of PHPUnit's own API

namespace ExpectException\MissingThrowsDocblockNotReportedExceptionsPHPUnitsOwn;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Repository {
  /** @psalm-impure */
  public function find(): int;
}

final class MyTestCase extends TestCase {
  public function testMockBuilder(): void {
    $mock = $this->getMockBuilder(Repository::class)
      ->onlyMethods(['find'])
      ->disableOriginalConstructor()
      ->getMock();
    $mock->method('find')->willReturn(1);
    $this->assertJson('{}');
  }

  public function testAssertionsAndMocks(): void {
    $repository = $this->createMock(Repository::class);
    $stub = $this->createStub(Repository::class);
    $this->assertSame(100, 100);
    self::assertCount(1, [$repository, $stub]);
    $this->assertXmlStringEqualsXmlString('<a/>', '<a/>');
    $this->assertXmlFileNotEqualsXmlFile('a.xml', 'b.xml');
    $this->assertInstanceOf(Repository::class, $repository);
  }

  public function testPhpUnitExceptionsOutsideTestMethods(): void {
    $this->helper();
  }

  /** @psalm-pure */
  public function testOtherExceptionsAreStillReported(): void {
    // error: MissingThrowsDocblock "RuntimeException is thrown but not caught - please either catch or add a @throws annotation"
    throw new \RuntimeException('boom');
  }

  private function helper(): void {
    $this->assertTrue(true);
    $this->createMock(Repository::class);
    $this->fail('boom');
  }
}
