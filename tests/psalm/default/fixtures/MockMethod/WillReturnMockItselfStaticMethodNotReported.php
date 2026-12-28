<?php

// willReturn() with the mock itself is not reported for a method that returns static

namespace MockMethod\WillReturnMockItselfStaticMethodNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
class Query {
  /** @psalm-mutation-free */
  public function where(): static { return $this; }

  /** @psalm-mutation-free */
  public function optional(): ?static { return $this; }

  /** @psalm-mutation-free */
  public function either(): static|int { return $this; }
}

/** @psalm-immutable */
abstract class SubQuery extends Query {}

/**
 * @template T
 * @psalm-immutable
 */
abstract class Collection {
  /**
   * @psalm-mutation-free
   * @return static<T>
   */
  public function filter(): static { return $this; }
}

final class MyTestCase extends TestCase {
  public function testWhere(): void {
    $query = $this->createMock(Query::class);
    $query->expects($this->once())->method('where')->willReturn($query);

    self::assertSame($query, $query->where());
  }

  public function testOtherDoubles(): void {
    $stub = $this->createStub(Query::class);
    $stub->method('where')->willReturn($this->createStub(Query::class));
    $stub->method('optional')->willReturn($stub);
    $stub->method('either')->willReturn($stub);

    $partial = $this->getMockBuilder(Query::class)->onlyMethods(['where'])->getMock();
    $partial->method('where')->willReturn($partial);

    // the method is inherited
    $inherited = $this->createStub(SubQuery::class);
    $inherited->method('where')->willReturn($inherited);

    $collection = $this->createStub(Collection::class);
    $collection->method('filter')->willReturn($collection);
  }
}
