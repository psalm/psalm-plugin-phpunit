Feature: Property initialization in stateful test cases

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: Stateful test case with setUp produces no MissingConstructor
    Given I have the following code
      """
      /** @psalm-mutable */
      interface I {
        /** @psalm-impure */
        public function work(): int;
      }

      final class MyTestCase extends TestCase
      {
        /** @var I&\PHPUnit\Framework\MockObject\Stub */
        private $i;

        /** @return void */
        #[\Override]
        public function setUp(): void {
          $this->i = $this->createStub(I::class);
        }

        /** @return void */
        public function testSomething() {
          $this->i->method('work')->willReturn(1);

          $this->assertSame(1, $this->i->work());
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Stateful test case with #[Before] produces no MissingConstructor
    Given I have the following code
      """
      /** @psalm-mutable */
      interface I {
        /** @psalm-impure */
        public function work(): int;
      }

      final class MyTestCase extends TestCase
      {
        /** @var I&\PHPUnit\Framework\MockObject\Stub */
        private $i;

        #[\PHPUnit\Framework\Attributes\Before]
        public function myInit(): void {
          $this->i = $this->createStub(I::class);
        }

        /** @return void */
        public function testSomething() {
          $this->i->method('work')->willReturn(1);

          $this->assertSame(1, $this->i->work());
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A mixed-case #[Before] method produces no MissingConstructor
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
        private int $cents;

        #[\PHPUnit\Framework\Attributes\Before]
        public function InitCents(): void {
          $this->cents = 100;
        }

        public function testCents(): void {
          $this->assertSame(100, $this->cents);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Stateful test case without #[Before] or setUp produces PropertyNotSetInConstructor
    Given I have the following code
      """
      /** @psalm-mutable */
      interface I {
        /** @psalm-impure */
        public function work(): int;
      }

      final class MyTestCase extends TestCase
      {
        /** @var I&\PHPUnit\Framework\MockObject\Stub */
        private $i;

        /** @return void */
        public function myInit(): void {
          $this->i = $this->createStub(I::class);
        }

        /** @return void */
        public function testSomething() {
          $this->i->method('work')->willReturn(1);

          $this->assertSame(1, $this->i->work());
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type               | Message                                                                                                        |
      | PropertyNotSetInConstructor | Property NS\MyTestCase::$i is not defined in constructor of NS\MyTestCase or in any private or final methods called in the constructor |
    And I see no other errors

  Scenario: Stateful grandchild test case with setUp produces no MissingConstructor
    Given I have the following code
      """
      class BaseTestCase extends TestCase {}

      /** @psalm-mutable */
      interface I {
        /** @psalm-impure */
        public function work(): int;
      }

      final class MyTestCase extends BaseTestCase
      {
        /** @var I&\PHPUnit\Framework\MockObject\Stub */
        private $i;

        /** @return void */
        #[\Override]
        public function setUp(): void {
          $this->i = $this->createStub(I::class);
        }

        /** @return void */
        public function testSomething() {
          $this->i->method('work')->willReturn(1);

          $this->assertSame(1, $this->i->work());
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Descendant of a test that has setUp produces no MissingConstructor
    Given I have the following code
      """
      /** @psalm-mutable */
      interface I {
        /** @psalm-impure */
        public function work(): int;
      }

      class BaseTestCase extends TestCase {
        /** @var I&\PHPUnit\Framework\MockObject\Stub */
        protected $i;

        /** @return void */
        #[\Override]
        public function setUp(): void {
          $this->i = $this->createStub(I::class);
        }
      }

      class Intermediate extends BaseTestCase {}

      final class MyTestCase extends Intermediate
      {
        /** @return void */
        public function testSomething() {
          $this->i->method('work')->willReturn(1);

          $this->assertSame(1, $this->i->work());
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Descendant of a test that has #[Before] produces no MissingConstructor
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-mutable */
      interface I {
        /** @psalm-impure */
        public function work(): int;
      }

      class BaseTestCase extends TestCase {
        /** @var I&\PHPUnit\Framework\MockObject\Stub */
        protected $i;

        #[Attributes\Before]
        public function myInit(): void {
          $this->i = $this->createStub(I::class);
        }
      }

      class Intermediate extends BaseTestCase {}

      final class MyTestCase extends Intermediate
      {
        public function testSomething(): void {
          $this->i->method('work')->willReturn(1);

          $this->assertSame(1, $this->i->work());
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait providing setUp produces no MissingConstructor
    Given I have the following code
      """
      trait Init {
        private int $x;

        protected function setUp(): void {
          $this->x = 1;
        }
      }

      final class MyTestCase extends TestCase {
        use Init;

        public function testSomething(): void {
          $this->assertSame(1, $this->x);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait providing a #[Before] method produces no MissingConstructor
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\Before;

      trait Init {
        private int $x;

        #[Before]
        protected function init(): void {
          $this->x = 1;
        }
      }

      final class MyTestCase extends TestCase {
        use Init;

        public function testSomething(): void {
          $this->assertSame(1, $this->x);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait used by a trait providing setUp produces no MissingConstructor
    Given I have the following code
      """
      trait Init {
        private int $x;

        protected function setUp(): void {
          $this->x = 1;
        }
      }

      trait Wrapper {
        use Init;
      }

      final class MyTestCase extends TestCase {
        use Wrapper;

        public function testSomething(): void {
          $this->assertSame(1, $this->x);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait method aliased as setUp produces no MissingConstructor
    Given I have the following code
      """
      trait Init {
        private int $x;

        protected function init(): void {
          $this->x = 1;
        }
      }

      final class MyTestCase extends TestCase {
        use Init {
          init as protected setUp;
        }

        public function testSomething(): void {
          $this->assertSame(1, $this->x);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Descendant of a test case whose trait provides setUp produces no MissingConstructor
    Given I have the following code
      """
      trait Init {
        protected int $x;

        protected function setUp(): void {
          $this->x = 1;
        }
      }

      abstract class BaseTestCase extends TestCase {
        use Init;
      }

      final class MyTestCase extends BaseTestCase {
        public function testSomething(): void {
          $this->assertSame(1, $this->x);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait without initializers still produces PropertyNotSetInConstructor
    Given I have the following code
      """
      trait State {
        private int $x;
      }

      final class MyTestCase extends TestCase {
        use State;
      }
      """
    When I run Psalm
    Then I see these errors
      | Type               | Message |
      | PropertyNotSetInConstructor | Property NS\MyTestCase::$x is not defined in constructor of NS\MyTestCase or in any private or final methods called in the constructor |
    And I see no other errors

  Scenario: A property a test case initializes lazily needs its isset() check
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      final class BoxTest extends TestCase {
        private Box $box;

        #[\Override]
        protected function setUp(): void {
          parent::setUp();
        }

        public function testLazy(): void {
          $this->assertSame('', $this->box()->name);
        }

        private function box(): Box {
          if (!isset($this->box)) {
            $this->box = new Box();
          }

          return $this->box;
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Every way to check a lazily initialized property of a test case is allowed
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      final class BoxTest extends TestCase {
        private Box $box;
        private static Box $shared;

        #[\Override]
        protected function setUp(): void {
          parent::setUp();
        }

        #[\Override]
        protected function tearDown(): void {
          if (isset($this->box)) {
            $this->box->name = '';
          }
        }

        public function testAssignment(): void {
          $this->box ??= new Box();
          $this->assertSame('', $this->box->name);
        }

        public function testFallback(): void {
          $box = $this->box ?? null;
          if ($box === null) {
            $box = new Box();
          }
          $this->assertSame('', $box->name);
        }

        public function testStatic(): void {
          self::$shared ??= new Box();
          $this->assertSame('', self::$shared->name);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A lazily initialized property of a test case without setUp only produces PropertyNotSetInConstructor
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      final class BoxTest extends TestCase {
        private Box $box;

        public function testLazy(): void {
          if (!isset($this->box)) {
            $this->box = new Box();
          }
          $this->assertSame('', $this->box->name);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type | Message |
      | PropertyNotSetInConstructor | Property NS\BoxTest::$box is not defined in constructor of NS\BoxTest or in any private or final methods called in the constructor |
    And I see no other errors

  Scenario: An inherited property may be initialized lazily by the abstract test case and its descendants
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      abstract class BoxTestCase extends TestCase {
        protected Box $box;

        #[\Override]
        protected function setUp(): void {
          parent::setUp();
        }

        protected function box(): Box {
          if (!isset($this->box)) {
            $this->box = new Box();
          }

          return $this->box;
        }
      }

      final class BoxTest extends BoxTestCase {
        public function testInherited(): void {
          $this->assertSame('', $this->box()->name);
        }

        public function testOwnCheck(): void {
          if (!isset($this->box)) {
            $this->box = new Box();
          }
          $this->assertSame('', $this->box->name);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait used by a test case may initialize its property lazily
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      trait CreatesBox {
        private Box $box;

        /** @psalm-impure */
        private function box(): Box {
          if (!isset($this->box)) {
            $this->box = new Box();
          }

          return $this->box;
        }
      }

      final class BoxTest extends TestCase {
        use CreatesBox;

        #[\Override]
        protected function setUp(): void {
          parent::setUp();
        }

        public function testLazy(): void {
          $this->assertSame('', $this->box()->name);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A redundant isset() of a trait is still reported for a class that is not a test case
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      trait CreatesBox {
        private Box $box;

        /** @psalm-impure */
        private function box(): Box {
          if (!isset($this->box)) {
            $this->box = new Box();
          }

          return $this->box;
        }
      }

      final class BoxTest extends TestCase {
        use CreatesBox;

        #[\Override]
        protected function setUp(): void {
          parent::setUp();
        }

        public function testLazy(): void {
          $this->assertSame('', $this->box()->name);
        }
      }

      final class Shelf {
        use CreatesBox;

        public function __construct() {
          $this->box = new Box();
        }

        /** @psalm-impure */
        public function get(): Box {
          return $this->box();
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type | Message |
      | RedundantPropertyInitializationCheck | Property $this->box with type NS\Box should already be set in the constructor |
    And I see no other errors

  Scenario: A redundant isset() is still reported in a class that is not a test case
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      final class Shelf {
        private Box $box;

        public function __construct() {
          $this->box = new Box();
        }

        /** @psalm-impure */
        public function get(): Box {
          if (!isset($this->box)) {
            $this->box = new Box();
          }

          return $this->box;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type | Message |
      | RedundantPropertyInitializationCheck | Property $this->box with type NS\Box should already be set in the constructor |
    And I see no other errors

  Scenario: An anonymous test case may initialize its property lazily
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      final class BoxTest extends TestCase {
        public function testAnonymous(): void {
          $test = new class('testLazy') extends TestCase {
            private Box $box;

            #[\Override]
            protected function setUp(): void {
              parent::setUp();
            }

            public function testLazy(): void {
              if (!isset($this->box)) {
                $this->box = new Box();
              }
              $this->assertSame('', $this->box->name);
            }
          };
          $test->testLazy();
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type | Message |
      | InternalMethod | Constructor PHPUnit\Framework\TestCase::__construct is internal to PHPUnit but called from NS\BoxTest::testAnonymous |
    And I see no other errors

  Scenario: An existing suppression of the isset() check in a test case is not reported as unused
    Given I have the following code
      """
      final class Box {
        public string $name = '';
      }

      final class BoxTest extends TestCase {
        private Box $box;

        #[\Override]
        protected function setUp(): void {
          parent::setUp();
        }

        public function testLazy(): void {
          /** @psalm-suppress RedundantPropertyInitializationCheck */
          if (!isset($this->box)) {
            $this->box = new Box();
          }
          $this->assertSame('', $this->box->name);
        }
      }
      """
    When I run Psalm
    Then I see no errors
