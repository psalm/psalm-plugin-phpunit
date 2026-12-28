<?php

// assertNotSame excludes a single literal, null or enum case

namespace AssertionNarrowing\AssertNotSameExcludesSingleLiteralNullEnumCase;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

enum Suit { case Hearts; case Spades; case Clubs; }
final class MyTestCase extends TestCase {
  /**
   * @param 'a'|'b'|1|null $value
   */
  public function testNotSame(string|int|null $value, ?string $name, Suit $suit, bool $flag, string|false $found): void {
    $null = null;
    $true = true;
    $false = false;
    self::assertNotSame('a', $value);
    self::assertNotSame(1, $value);
    self::assertNotSame($null, $name);
    self::assertNotSame(Suit::Hearts, $suit);
    self::assertNotSame($true, $flag);
    self::assertNotSame($false, $found);
    assertType('\'b\'|null', $value);
    assertType('string', $name);
    assertType('Suit::Spades|Suit::Clubs', $suit);
    assertType('false', $flag);
    assertType('string', $found);
  }
}
