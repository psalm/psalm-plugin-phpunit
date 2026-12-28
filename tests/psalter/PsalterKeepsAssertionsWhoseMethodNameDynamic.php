<?php

// Psalter keeps assertions whose method name is dynamic

namespace Assertions\PsalterKeepsAssertionsWhoseMethodNameDynamic;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function check(bool $first, bool $second, bool $third, ?int $value): void {
    $empty = 'assertEmpty';
    $this->{$empty}($first);
    $this->$empty($second);
    self::$empty($third);
    $same = 'assertSame';
    $this->{$same}(null, $value);
    $this->$same(null, $value);
  }
}
