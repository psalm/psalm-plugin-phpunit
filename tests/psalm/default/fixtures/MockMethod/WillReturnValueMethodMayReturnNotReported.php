<?php

// A willReturn() value the method may return is not reported

namespace MockMethod\WillReturnValueMethodMayReturnNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Named {}

/** @psalm-mutable */
interface Tagged {}

/** @psalm-mutable */
class Base {}

final class Child extends Base implements \Stringable {
  #[\Override]
  public function __toString(): string { return ''; }
}

enum Unit { case A; }

enum Backed: string { case A = 'a'; }

final class Original {}

\class_alias(Original::class, 'MockMethod\\WillReturnValueMethodMayReturnNotReported\\Alias');

final class Sealed {}

/**
 * @psalm-mutable
 * @method int number()
 */
interface Magic {}

final class Printable {
  /** @psalm-pure */
  public function __toString(): string { return ''; }
}

/** @psalm-mutable */
interface Repo {
  /** @psalm-impure */
  public function anything(): mixed;

  /** @psalm-impure */
  public function scalar(): int|string|null;

  /** @psalm-impure */
  public function both(): Named&Tagged;

  /**
   * @psalm-impure
   * @return int
   */
  public function documented();

  /** @psalm-impure */
  public function base(): Base;

  /** @psalm-impure */
  public function named(): Named;

  /** @psalm-impure */
  public function text(): \Stringable;

  /** @psalm-impure */
  public function items(): iterable;

  /** @psalm-impure */
  public function handler(): callable;

  /** @psalm-impure */
  public function number(): int;

  /** @psalm-impure */
  public function unit(): \UnitEnum;

  /** @psalm-impure */
  public function backed(): \BackedEnum;

  /** @psalm-impure */
  public function closure(): \Closure;

  /**
   * @psalm-impure
   * @return \Traversable<mixed, mixed>
   */
  public function traversable(): \Traversable;

  /** @psalm-impure */
  public function original(): Original;

  /** @psalm-impure */
  public function mock(): \PHPUnit\Framework\MockObject\MockObject;

  /** @psalm-impure */
  public function primitive(): int|float|string|bool;

  /** @psalm-impure */
  public function optional(): int|float|string|bool|null;
}

/** @psalm-mutable */
interface Other {
  /** @psalm-impure */
  public function number(): string;
}

final class MyTestCase extends TestCase {
  /**
   * @template T of int|string
   * @param T $template
   * @param Sealed&\PHPUnit\Framework\MockObject\MockObject $bypassed a mock of a final class (bypass-finals)
   */
  public function testValues(bool $flag, mixed $mixed, mixed $template, object $bypassed): void {
    $repo = $this->createStub(Repo::class);
    $repo->method('anything')->willReturn(1);
    $repo->method('scalar')->willReturn([]);
    $repo->method('both')->willReturn(new Base());
    $repo->method('documented')->willReturn('1');
    $repo->method('number')->willReturn($mixed);
    $repo->method('number')->willReturn($template);
    $repo->method('number')->willReturn($flag ? 1 : 'one');
    $repo->method('base')->willReturn(new Child());
    $repo->method('base')->willReturn($this->createStub(Base::class));
    $repo->method('named')->willReturn(new Base());
    $repo->method('named')->willReturn($this->createStub(Named::class));
    $repo->method('text')->willReturn(new Child());
    $repo->method('text')->willReturn(new Printable());
    $repo->method('items')->willReturn([1]);
    $repo->method('items')->willReturn(new \ArrayIterator([1]));
    $repo->method('handler')->willReturn('strlen');

    /** @psalm-suppress UndefinedClass */
    $repo->method('base')->willReturn(new Missing());

    $either = $flag ? $this->createStub(Repo::class) : $this->createStub(Other::class);
    $either->method('number')->willReturn('one');

    $intersection = $this->createStubForIntersectionOfInterfaces([Named::class, Other::class]);
    $intersection->method('number')->willReturn('one');

    $repo->method('unit')->willReturn(Unit::A);
    $repo->method('backed')->willReturn(Backed::A);
    $repo->method('closure')->willReturn(\strlen(...));
    $repo->method('handler')->willReturn(static fn(): int => 1);
    $repo->method('traversable')->willReturn((static function () { yield 1; })());
    $repo->method('items')->willReturn((static function () { yield 1; })());
    $repo->method('original')->willReturn(new Alias());
    $repo->method('mock')->willReturn($bypassed);

    // Psalm merges these unions, and PHPUnit takes any value for a union of several types and null
    $repo->method('primitive')->willReturn(42);
    $repo->method('primitive')->willReturn(true);
    $repo->method('optional')->willReturn([]);

    // methods from @method have no native return type
    $this->createStub(Magic::class)->method('number')->willReturn([]);

    // the stored builder no longer says which method it configures
    $builder = $repo->method('number');
    $builder->willReturn('one');
  }
}
