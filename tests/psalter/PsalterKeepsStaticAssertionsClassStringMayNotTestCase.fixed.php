<?php

namespace Assertions\PsalterKeepsStaticAssertionsClassStringMayNotTestCase;

use PHPUnit\Framework\TestCase;

final class StaticHelper {
  public static function assertSame(mixed $expected, mixed $actual): void {
    if ($expected !== $actual) {
      throw new \RuntimeException('Not the same');
    }
  }
}

final class MyTestCase extends TestCase {
  /**
   * @param class-string<MyTestCase>|class-string<StaticHelper> $receiver
   */
  public static function check(string $receiver, ?int $value): void {
    $receiver::assertSame(null, $value);
  }

  public function testNull(): void {
    $value = random_int(0, 1) ? 1 : null;
    self::assertNull($value);
  }
}
