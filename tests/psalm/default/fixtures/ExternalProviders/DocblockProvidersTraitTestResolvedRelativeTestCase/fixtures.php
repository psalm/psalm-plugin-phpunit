<?php

/** @psalm-pure */
final class Fixtures {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
}
