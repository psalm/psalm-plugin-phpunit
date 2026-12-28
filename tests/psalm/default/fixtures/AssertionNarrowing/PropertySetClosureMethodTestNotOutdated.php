<?php

// A property set by a closure or a method of the test is not outdated

namespace AssertionNarrowing\PropertySetClosureMethodTestNotOutdated;

use PHPUnit\Framework\TestCase;

final class Bus {
  /** @param \Closure(string): void $handler */
  public static function dispatch(\Closure $handler): void {
    $handler('x');
  }
}

final class MyTestCase extends TestCase {
  public function testClosure(): void {
    $o = new \stdClass();
    $o->result = null;
    Bus::dispatch(static function (string $value) use ($o): void {
      $o->result = $value;
    });
    self::assertSame('x', $o->result);
    self::show($o->result);
  }

  public function testMethod(): void {
    $o = new \stdClass();
    $o->result = null;
    self::fill($o);
    self::assertSame('x', $o->result);
    self::show($o->result);
  }

  private static function fill(\stdClass $o): void {
    $o->result = 'x';
  }

  private static function show(string $value): void {
    echo $value;
  }
}
