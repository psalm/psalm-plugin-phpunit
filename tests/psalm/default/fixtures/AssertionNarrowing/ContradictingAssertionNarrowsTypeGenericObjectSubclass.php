<?php

// A contradicting assertion narrows the type a generic object or a subclass gives a property

namespace AssertionNarrowing\ContradictingAssertionNarrowsTypeGenericObjectSubclass;

use PHPUnit\Framework\TestCase;

/** @template T */
class Node {
  /** @var list<T> */
  public array $values = [];
  /** @var list<static> */
  public array $children = [];

  public static function change(): void {
    echo 'changes a node';
  }
}

/** @extends Node<string> */
final class Leaf extends Node {
  public string $name = '';
}

final class MyTestCase extends TestCase {
  public function testChange(Leaf $leaf): void {
    self::assertCount(1, $leaf->values);
    self::assertCount(1, $leaf->children);
    Node::change();
    self::assertCount(2, $leaf->values);
    self::assertCount(2, $leaf->children);
    echo $leaf->values[1], $leaf->children[1]->name;
  }
}
