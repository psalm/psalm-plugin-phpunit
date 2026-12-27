Feature: Mocked method names

  Background:
    Given PHPUnit identifies as version "11.5.0"

  Scenario: Mocking an undefined method is reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      final class MyTestCase extends TestCase {
        public function testMethods(): void {
          $mock = $this->createMock(Mailer::class);
          $mock->expects($this->once())->method('sendInvoce')->willReturn(true);
          $mock->method('sendInvoce')->willReturn(true);
          $mock->method('sendInvoice')->willReturn(true);

          $stub = $this->createStub(Mailer::class);
          $stub->method('sendInvoce')->willReturn(true);

          $configured = $this->createConfiguredMock(Mailer::class, ['sendInvoice' => true]);
          $configured->method('sendInvoce')->willReturn(true);

          $built = $this->getMockBuilder(Mailer::class)->getMock();
          $built->method('sendInvoce')->willReturn(true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                    | Line |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 14   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 15   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 19   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 22   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 25   |
    And I see no other errors

  Scenario: Mocking an undefined method is reported on typed properties and for every literal name
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      final class MyTestCase extends TestCase {
        private const TYPO = 'sendInvoce';

        /** @var Mailer&\PHPUnit\Framework\MockObject\Stub */
        private $docblockStub;

        private \PHPUnit\Framework\MockObject\MockObject&Mailer $nativeMock;

        #[\Override]
        public function setUp(): void {
          $this->docblockStub = $this->createStub(Mailer::class);
          $this->nativeMock = $this->createMock(Mailer::class);
        }

        public function testProperties(): void {
          $this->docblockStub->method('sendInvoce')->willReturn(true);
          $this->nativeMock->method(self::TYPO)->willReturn(true);
        }

        public function testUnion(): void {
          $mailer = $this->createStub(Mailer::class);
          $mailer->method(random_int(0, 1) ? 'sendInvoice' : 'sendInvoce')->willReturn(true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                    | Line |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 26   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 27   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce() | 32   |
    And I see no other errors

  Scenario: Mocking a method PHPUnit adds to a Traversable double is not reported
    Given I have the following code
      """
      /**
       * @psalm-mutable
       * @extends \Traversable<int, int>
       */
      interface Numbers extends \Traversable {}

      /**
       * @psalm-mutable
       * @extends \IteratorAggregate<int, string>
       */
      interface Letters extends \IteratorAggregate {}

      final class MyTestCase extends TestCase {
        public function testTraversable(): void {
          $traversable = $this->createMock(\Traversable::class);
          $traversable->method('current')->willReturn(1);
          $traversable->method('nope')->willReturn(1);
        }

        public function testDerivedInterface(): void {
          $numbers = $this->createStub(Numbers::class);
          $numbers->method('current')->willReturn(1);
          $numbers->method('nope')->willReturn(1);
        }

        public function testAggregate(): void {
          $letters = $this->createStub(Letters::class);
          $letters->method('getIterator')->willReturn(new \ArrayIterator([]));
          $letters->method('current')->willReturn(1);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                           | Line |
      | UndefinedMethod | Trying to mock an undefined method Traversable::nope()            | 21   |
      | UndefinedMethod | Trying to mock an undefined method NS\Numbers::nope()             | 27   |
      | UndefinedMethod | Trying to mock an undefined method NS\Letters::current()          | 33   |
    And I see no other errors

  Scenario: Mocking a property hook by name is not reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      final class MyTestCase extends TestCase {
        public function testHooks(): void {
          $mailer = $this->createMock(Mailer::class);
          $mailer->method('$value::get')->willReturn(true);
          $mailer->method('$value::set')->willReturn(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Mocking an undefined method can be suppressed per call
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      final class MyTestCase extends TestCase {
        public function testSuppressed(): void {
          $mailer = $this->createStub(Mailer::class);
          /** @psalm-suppress UndefinedMethod */
          $mailer->method('sendInvoce')->willReturn(true);
          $mailer->method('sendInvoise')->willReturn(true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                     |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoise() |
    And I see no other errors

  Scenario: Mocking an existing method is not reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Sender {
        /** @psalm-impure */
        public function send(): bool;
      }

      /** @psalm-mutable */
      interface Mailer extends Sender {}

      /** @psalm-immutable */
      trait Logs {
        /** @psalm-pure */
        public function log(): int { return 1; }
      }

      /** @psalm-mutable */
      class Base {
        /** @psalm-impure */
        public function fromBase(): void {}
      }

      /**
       * @psalm-mutable
       * @method int magic()
       */
      final class Child extends Base {
        use Logs;

        /** @psalm-impure */
        final public function finalMethod(): void {}

        /** @psalm-impure */
        private function hidden(): void {}

        /** @psalm-impure */
        public static function make(): void {}
      }

      /**
       * @psalm-mutable
       * @method int magicInterface()
       */
      interface Magic {}

      /** @psalm-mutable */
      final class Dynamic {
        /** @psalm-impure */
        public function __call(string $name, array $arguments): mixed { return null; }
      }

      final class MyTestCase extends TestCase {
        public function testExisting(): void {
          $mailer = $this->createStub(Mailer::class);
          $mailer->method('send')->willReturn(true);
          $mailer->method('SEND')->willReturn(true);

          $child = $this->createMock(Child::class);
          $child->method('fromBase');
          $child->method('log')->willReturn(1);
          $child->method('hidden');
          $child->method('finalMethod');
          $child->method('make');
          $child->method('magic')->willReturn(1);

          $this->createStub(Magic::class)->method('magicInterface')->willReturn(1);
          $this->createStub(Dynamic::class)->method('anything')->willReturn(1);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Mock method calls Psalm cannot check are not reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      /** @psalm-mutable */
      interface Auditor {
        /** @psalm-impure */
        public function expects(): Rule;
      }

      /** @psalm-mutable */
      interface Dispatcher {
        /** @psalm-impure */
        public function expects(): \PHPUnit\Framework\MockObject\Stub&Mailer;
      }

      /** @psalm-mutable */
      final class Rule {
        /** @psalm-impure */
        public function method(string $name): self { return $this; }
      }

      /** @psalm-mutable */
      final class Configurable {
        /** @psalm-impure */
        public function method(string $name): bool { return true; }
      }

      final class MyTestCase extends TestCase {
        /** @psalm-pure */
        private static function typoName(): string {
          return 'typo';
        }

        public function testUnchecked(string $name): void {
          $mailer = $this->createMock(Mailer::class);
          $mailer->method($name)->willReturn(true);
          $mailer->method(self::typoName())->willReturn(true);
          $mailer->method($this->logicalOr('typo', 'sendInvoice'))->willReturn(true);

          $expectation = $mailer->expects($this->once());
          $expectation->method('typo')->willReturn(true);

          /** @psalm-suppress UndefinedClass */
          $this->createStub(MissingClass::class)->method('typo')->willReturn(true);

          $this->createStub(Configurable::class)->method('typo');
          $this->createStub(Auditor::class)->expects()->method('typo');
          $this->createStub(Dispatcher::class)->expects()->method('sendInvoice');

          $this->assertSame(1, 1);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A method that is only mocked by name is still reported as unused
    Given I have the following code
      """
      /** @psalm-mutable */
      abstract class Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool { return true; }
      }

      final class MyTestCase extends TestCase {
        public function testMocked(): void {
          $mailer = $this->createMock(Mailer::class);
          $mailer->method('sendInvoice')->willReturn(true);
          $this->createPartialMock(Mailer::class, ['sendInvoice']);
          $this->getMockBuilder(Mailer::class)->onlyMethods(['sendInvoice']);
          $this->createConfiguredMock(Mailer::class, ['sendInvoice' => true]);
          self::createConfiguredStub(Mailer::class, ['sendInvoice' => true]);
          $this->assertSame(1, 1);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\Mailer::sendInvoice |
    And I see no other errors

  Scenario: Mocking an undefined method on a union of mocks is reported for each type lacking it
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function send(): bool;

        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      /** @psalm-mutable */
      interface Notifier {
        /** @psalm-impure */
        public function send(): bool;
      }

      final class MyTestCase extends TestCase {
        public function testMissingOnOneType(bool $flag): void {
          $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
          $mock->method('sendInvoice')->willReturn(true);
        }

        public function testMissingOnEveryType(bool $flag): void {
          $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
          $mock->method('sendInvoce')->willReturn(true);
        }

        public function testDefinedOnEveryType(bool $flag): void {
          $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
          $mock->method('send')->willReturn(true);
        }

        public function testExpects(bool $flag): void {
          $mock = $flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class);
          $mock->expects($this->once())->method('sendInvoice')->willReturn(true);
        }

        public function testInlineUnion(bool $flag): void {
          ($flag ? $this->createMock(Mailer::class) : $this->createMock(Notifier::class))->method('sendInvoice');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                        | Line |
      | UndefinedMethod | Trying to mock an undefined method NS\Notifier::sendInvoice() | 23   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::sendInvoce()    | 28   |
      | UndefinedMethod | Trying to mock an undefined method NS\Notifier::sendInvoce()  | 28   |
      | UndefinedMethod | Trying to mock an undefined method NS\Notifier::sendInvoice() | 38   |
      | UndefinedMethod | Trying to mock an undefined method NS\Notifier::sendInvoice() | 42   |
    And I see no other errors

  Scenario: Mocking an undefined method on a union of stubs and mocks is reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      /** @psalm-mutable */
      interface Notifier {
        /** @psalm-impure */
        public function send(): bool;
      }

      final class MyTestCase extends TestCase {
        public function testStubAndMock(bool $flag): void {
          $double = $flag ? $this->createStub(Mailer::class) : $this->createMock(Notifier::class);
          $double->method('sendInvoice')->willReturn(true);
        }

        public function testStubs(bool $flag): void {
          $double = $flag ? $this->createStub(Mailer::class) : $this->createStub(Notifier::class);
          $double->method('send')->willReturn(true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                        | Line |
      | UndefinedMethod | Trying to mock an undefined method NS\Notifier::sendInvoice() | 20   |
      | UndefinedMethod | Trying to mock an undefined method NS\Mailer::send()          | 25   |
    And I see no other errors

  Scenario: Union members Psalm cannot check do not hide the checked ones
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Mailer {
        /** @psalm-impure */
        public function sendInvoice(): bool;
      }

      /** @psalm-mutable */
      final class Configurable {
        /** @psalm-impure */
        public function method(string $name): bool { return true; }
      }

      final class MyTestCase extends TestCase {
        public function testOwnMethod(bool $flag): void {
          $double = $flag ? $this->createMock(Mailer::class) : new Configurable();
          $double->method('typo');
        }

        public function testNotADouble(bool $flag): void {
          $double = $flag ? $this->createMock(Mailer::class) : null;
          $double->method('typo');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                  | Message                                              | Line |
      | UndefinedMethod       | Trying to mock an undefined method NS\Mailer::typo() | 20   |
      | PossiblyNullReference | Cannot call method method on possibly null value     | 25   |
      | UndefinedMethod       | Trying to mock an undefined method NS\Mailer::typo() | 25   |
    And I see no other errors

  Scenario: An undefined method name of a partial mock is reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Finds {
        /** @psalm-impure */
        public function find(): int;
      }

      /** @psalm-mutable */
      class Base {
        /** @psalm-pure */
        private function parentPrivate(): int { return 1; }
      }

      /**
       * @psalm-mutable
       * @method int magic()
       */
      final class Repo extends Base {
        public function __construct() {}

        /** @psalm-pure */
        private function hidden(): int { return 1; }

        /** @psalm-pure */
        protected function guarded(): int { return 1; }

        /** @psalm-pure */
        final public function sealed(): int { return 1; }

        /** @psalm-pure */
        public static function make(): int { return 1; }
      }

      /** @psalm-mutable */
      abstract class Finder implements Finds {}

      /** @psalm-mutable */
      final class Dynamic {
        /** @psalm-impure */
        public function __call(string $name, array $arguments): mixed { return null; }
      }

      /**
       * @psalm-mutable
       * @extends \Traversable<int, int>
       */
      interface Numbers extends \Traversable {}

      /** @psalm-mutable */
      final class OwnBuilder {
        /**
         * @psalm-pure
         * @param list<string> $methods
         */
        public function onlyMethods(array $methods): self { return new self(); }

        /**
         * @psalm-pure
         * @param list<string> $methods
         */
        public function createPartialMock(string $class, array $methods): self { return new self(); }
      }

      final class MyTestCase extends TestCase {
        /**
         * @param class-string<Repo> $class
         * @param non-empty-string $name
         */
        public function testNames(string $class, string $name): void {
          $this->createPartialMock(Repo::class, ['typo', 'magic']);
          $this->createPartialMock(Repo::class, ['parentPrivate', 'hidden', 'guarded', 'sealed', 'make', '__construct', 'MAKE', '$value::get']);
          $this->createPartialMock(Finder::class, ['find']);
          $this->createPartialMock(Dynamic::class, ['anything']);
          $this->createPartialMock(random_int(0, 1) ? Finder::class : Dynamic::class, ['find']);
          $this->createPartialMock(Numbers::class, ['current']);
          $this->getMockBuilder(Repo::class)->disableOriginalConstructor()->onlyMethods(['sealed', 'built'])->getMock();
          $list = ['listed'];
          $this->createPartialMock(Repo::class, $list);
          $this->createPartialMock(Repo::class, [$name, 'mixedIn']);
          /** @psalm-suppress UndefinedMethod */
          $this->createPartialMock(Repo::class, ['suppressed']);

          // the builder or the class string may stand for a child class
          $builder = $this->getMockBuilder(Repo::class);
          $builder->onlyMethods(['childOnly']);
          $this->getMockBuilder($class)->onlyMethods(['childOnly']);
          $this->createPartialMock($class, ['childOnly']);

          (new OwnBuilder())->onlyMethods(['typo']);
          (new OwnBuilder())->createPartialMock(Repo::class, ['typo']);

          $optional = ['sealed'];
          if (random_int(0, 1)) {
            $optional[] = 'optional';
          }
          $this->createPartialMock(Repo::class, $optional);

          // the chain leaves the builder of Factory
          $this->getMockBuilder(Factory::class)->getMock()->builder()->onlyMethods(['childOnly']);
        }
      }

      /** @psalm-mutable */
      interface Factory {
        /**
         * @psalm-impure
         * @return \PHPUnit\Framework\MockObject\MockBuilder<Finder>
         */
        public function builder(): \PHPUnit\Framework\MockObject\MockBuilder;
      }

      /** @psalm-require-extends TestCase */
      trait BuildsRepo {
        private function buildRepo(): void {
          $this->getMockBuilder(Repo::class)->disableOriginalConstructor()->onlyMethods(['inTrait']);
        }
      }

      final class TraitTest extends TestCase {
        use BuildsRepo;
      }

      /** @psalm-mutable */
      trait OwnBuilds {
        /** @psalm-impure */
        public function build(): void {
          $this->getMockBuilder(Repo::class)->onlyMethods(['childOnly']);
        }
      }

      /** @psalm-mutable */
      final class Helper {
        use OwnBuilds;

        /** @param \PHPUnit\Framework\MockObject\MockBuilder<Finder> $inner */
        public function __construct(private \PHPUnit\Framework\MockObject\MockBuilder $inner) {}

        /**
         * @psalm-mutation-free
         * @param class-string $class
         * @return \PHPUnit\Framework\MockObject\MockBuilder<Finder>
         */
        private function getMockBuilder(string $class): \PHPUnit\Framework\MockObject\MockBuilder { return $this->inner; }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                  | Line |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::typo()       | 73   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::magic()      | 73   |
      | UndefinedMethod | Trying to mock an undefined method NS\Dynamic::anything() | 76   |
      | UndefinedMethod | Trying to mock an undefined method NS\Dynamic::find()    | 77   |
      | UndefinedMethod | Trying to mock an undefined method NS\Numbers::current() | 78   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::built()      | 79   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::listed()     | 81   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::mixedIn()    | 82   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::inTrait()    | 118   |
    And I see no other errors

  Scenario: An undefined method name of a configured mock or stub is reported
    Given I have the following code
      """
      /** @psalm-mutable */
      class Base {
        /** @psalm-pure */
        private function parentPrivate(): int { return 1; }
      }

      /**
       * @psalm-mutable
       * @method int magic()
       */
      final class Repo extends Base {
        /** @psalm-pure */
        final public function sealed(): int { return 1; }

        /** @psalm-pure */
        public static function make(): int { return 1; }
      }

      /**
       * @psalm-mutable
       * @extends \Traversable<int, int>
       */
      interface Numbers extends \Traversable {}

      #[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
      final class MyTestCase extends TestCase {
        /** @param non-empty-string $name */
        public function testNames(string $name): void {
          $this->createConfiguredMock(Repo::class, [
            'typo' => 1,
            'magic' => 1,
            'parentPrivate' => 1,
            'SEALED' => 1,
            'make' => 1,
            '$value::get' => 1,
            $name => 1,
          ]);
          $config = ['configured' => 1];
          self::createConfiguredStub(Repo::class, $config);
          $this->createConfiguredStub(Numbers::class, ['current' => 1, 'nope' => 1]);
          /** @psalm-suppress UndefinedMethod */
          self::createConfiguredStub(Repo::class, ['suppressed' => 1]);

          $optional = ['sealed' => 1];
          if (random_int(0, 1)) {
            $optional['optional'] = 1;
          }
          self::createConfiguredStub(Repo::class, $optional);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                 | Line |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::typo()       | 34   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::magic()      | 35   |
      | UndefinedMethod | Trying to mock an undefined method NS\Repo::configured() | 43   |
      | UndefinedMethod | Trying to mock an undefined method NS\Numbers::nope()    | 44   |
    And I see no other errors

  Scenario: A willReturn() value the method can never return is reported
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Repo {
        /** @psalm-impure */
        public function find(): string;

        /** @psalm-impure */
        public function clear(): void;

        /** @psalm-impure */
        public function abort(): never;

        /** @psalm-impure */
        public function ratio(): float;
      }

      /** @psalm-mutable */
      interface Counter {
        /** @psalm-impure */
        public function find(): ?int;
      }

      /** @psalm-immutable */
      trait Copies {
        /** @psalm-pure */
        public function copy(): self { return new static(); }
      }

      /** @psalm-immutable */
      final class Money {
        use Copies;

        /** @psalm-pure */
        public function __construct() {}

        /** @psalm-pure */
        public function zero(): static { return new static(); }
      }

      /** @psalm-mutable */
      interface Named {}

      final class Unrelated {}

      #[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
      final class MyTestCase extends TestCase {
        /**
         * @template T of int
         * @param T $number
         */
        public function testValues(bool $flag, mixed $mixed, int $number): void {
          $repo = $this->createMock(Repo::class);
          $repo->method('find')->willReturn(42);
          $repo->expects($this->once())->method('find')->willReturn(null);
          $repo->expects($this->once())->method('find')->with()->willReturn(true);
          $repo->method('clear')->willReturn(null);
          $repo->method('abort')->willReturn(null);
          $repo->method('ratio')->willReturn(1);
          $repo->method('FIND')->willReturn('ok', 7, 'ok', 8);
          $repo->method('find')->willReturn($flag ? 1 : false);
          $repo->method('clear')->willReturn($mixed);
          $repo->method('find')->willReturn($number);

          $intersection = $this->createStubForIntersectionOfInterfaces([Repo::class, Named::class]);
          $intersection->method('find')->willReturn(4);

          $either = $flag ? $this->createStub(Repo::class) : $this->createStub(Counter::class);
          $either->method('find')->willReturn([]);
          $either->method('find')->willReturn(1);
          $either->method('find')->willReturn('one');

          $money = $this->createStub(Money::class);
          $money->method('zero')->willReturn(new Unrelated());
          $money->method('copy')->willReturn(new Unrelated());

          /** @psalm-suppress InvalidArgument */
          $repo->method('find')->willReturn(2);
          $repo->method('find')->willReturn(3);

          $gaps = $this->createStub(Gaps::class);
          $gaps->method('twin')->willReturn(new Unrelated());
          $gaps->method('up')->willReturn(new Unrelated());
          $gaps->method('yes')->willReturn(false);
          $gaps->method('no')->willReturn(true);
          $gaps->method('dnf')->willReturn('one');
          $gaps->method('primitive')->willReturn([]);
        }
      }

      /** @psalm-immutable */
      trait Twins {
        /** @psalm-pure */
        public function twin(): static { return new static(); }
      }

      /** @psalm-immutable */
      class Root {}

      /** @psalm-immutable */
      final class Gaps extends Root {
        use Twins;

        public function __construct() {}

        /** @psalm-pure */
        public function up(): parent { return new parent(); }

        /** @psalm-pure */
        public function yes(): true { return true; }

        /** @psalm-pure */
        public function no(): false { return false; }

        /** @psalm-pure */
        public function dnf(): (Named&Tagged)|int { return 1; }

        /** @psalm-pure */
        public function primitive(): int|float|string|bool { return 1; }
      }

      /** @psalm-mutable */
      interface Tagged {}
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                             | Line |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return 42                                    | 56   |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return null                                  | 57   |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return true                                  | 58   |
      | InvalidArgument | Mocked method NS\Repo::clear() has the return type void and can never return null                                   | 59   |
      | InvalidArgument | Mocked method NS\Repo::abort() has the return type never and can never return null                                  | 60   |
      | InvalidArgument | Mocked method NS\Repo::ratio() has the return type float and can never return 1                                     | 61   |
      | InvalidArgument | Mocked method NS\Repo::FIND() has the return type string and can never return 7                                     | 62   |
      | InvalidArgument | Mocked method NS\Repo::FIND() has the return type string and can never return 8                                     | 62   |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return 1\|false                              | 63   |
      | InvalidArgument | Mocked method NS\Repo::clear() has the return type void and can never return mixed                                  | 64   |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return T:fn-ns\mytestcase::testvalues as int | 65   |
      | InvalidArgument | Mocked method NS\Repo&NS\Named::find() has the return type string and can never return 4                            | 68   |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return array<never, never>                   | 71   |
      | InvalidArgument | Mocked method NS\Money::zero() has the return type NS\Money&static and can never return NS\Unrelated                | 76   |
      | InvalidArgument | Mocked method NS\Money::copy() has the return type NS\Money and can never return NS\Unrelated                       | 77   |
      | InvalidArgument | Mocked method NS\Repo::find() has the return type string and can never return 3                                     | 81   |
      | InvalidArgument | Mocked method NS\Gaps::twin() has the return type NS\Gaps and can never return NS\Unrelated                         | 84   |
      | InvalidArgument | Mocked method NS\Gaps::up() has the return type NS\Root and can never return NS\Unrelated                           | 85   |
      | InvalidArgument | Mocked method NS\Gaps::yes() has the return type true and can never return false                                    | 86   |
      | InvalidArgument | Mocked method NS\Gaps::no() has the return type false and can never return true                                     | 87   |
      | InvalidArgument | Mocked method NS\Gaps::dnf() has the return type NS\Named&NS\Tagged\|int and can never return 'one'                 | 88   |
      | InvalidArgument | Mocked method NS\Gaps::primitive() has the return type scalar and can never return array<never, never>              | 89   |
    And I see no other errors

  Scenario: A willReturn() value the method may return is not reported
    Given I have the following code
      """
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

      \class_alias(Original::class, 'NS\\Alias');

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

          // the other double of the union takes any value
          $magic = $flag ? $this->createStub(Magic::class) : $this->createStub(Other::class);
          $magic->method('number')->willReturn([]);

          // the stored builder no longer says which method it configures
          $builder = $repo->method('number');
          $builder->willReturn('one');
        }
      }
      """
    When I run Psalm
    Then I see no errors
