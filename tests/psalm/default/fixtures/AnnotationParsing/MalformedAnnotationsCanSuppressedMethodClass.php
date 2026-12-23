<?php

// Malformed annotations can be suppressed on the method and on the class

namespace AnnotationParsing\MalformedAnnotationsCanSuppressedMethodClass;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-suppress InvalidPhpUnitAnnotation
 * @covers
 */
final class SuppressedClassTest extends TestCase
{
  public function testSomething(): void {
    $this->expectNotToPerformAssertions();
  }
}

final class SuppressedMethodTest extends TestCase
{
  /**
   * @psalm-suppress InvalidPhpUnitAnnotation
   * @depends
   */
  public function testSomething(): void {
    $this->expectNotToPerformAssertions();
  }
}
