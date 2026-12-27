Feature: Coverage targets

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: Missing methods and functions in #[CoversMethod], #[UsesMethod], #[CoversFunction] and #[UsesFunction] are reported
    Given the config suppresses the issue "NamedArgumentNotAllowed"
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\CoversFunction;
      use PHPUnit\Framework\Attributes\CoversMethod;
      use PHPUnit\Framework\Attributes\UsesFunction;
      use PHPUnit\Framework\Attributes\UsesMethod;

      /** @psalm-pure */
      final class Subject {
        /** @psalm-pure */
        public function run(): int {
          return 1;
        }
      }

      /** @psalm-pure */
      function helper(): int {
        return 1;
      }

      #[CoversMethod(Subject::class, 'nope')]
      #[UsesMethod(methodName: 'gone', className: Subject::class)]
      #[CoversFunction('NS\missing')]
      #[UsesFunction('\NS\absent')]
      #[CoversMethod(Missing::class, 'run')]
      final class MyTestCase extends TestCase {
        /** @psalm-capabilities read-props */
        public function testSomething(): void {}
      }
      """
    When I run Psalm
    Then I see these errors
      | Type              | Message                                                  | Line |
      | UndefinedMethod   | #[CoversMethod] target NS\Subject::nope is not defined   | 23   |
      | UndefinedMethod   | #[UsesMethod] target NS\Subject::gone is not defined     | 24   |
      | UndefinedFunction | #[CoversFunction] target NS\missing is not defined       | 25   |
      | UndefinedFunction | #[UsesFunction] target NS\absent is not defined          | 26   |
      | UndefinedClass    | Class, interface or enum named NS\Missing does not exist | 27   |
    And I see no other errors

  Scenario: Existing targets of #[CoversMethod] and #[CoversFunction] are not reported
    Given the config suppresses the issue "NamedArgumentNotAllowed"
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\CoversFunction;
      use PHPUnit\Framework\Attributes\CoversMethod;

      /** @psalm-pure */
      abstract class Base {
        /** @psalm-pure */
        public function inherited(): int {
          return 1;
        }
      }

      /** @psalm-pure */
      trait Helper {
        /** @psalm-pure */
        public function fromTrait(): int {
          return 2;
        }
      }

      /** @psalm-pure */
      interface Contract {
        /** @psalm-pure */
        public function declared(): int;
      }

      /** @psalm-pure */
      final class Subject extends Base implements Contract {
        use Helper;

        /** @psalm-pure */
        #[\Override]
        public function declared(): int {
          return 3;
        }

        /** @psalm-pure */
        protected function hidden(): int {
          return 4;
        }

        /** @psalm-pure */
        public function MixedCase(): int {
          return 5;
        }
      }

      /** @psalm-pure */
      function helper(): int {
        return 1;
      }

      #[CoversMethod(Subject::class, 'inherited')]
      #[CoversMethod(Subject::class, 'fromTrait')]
      #[CoversMethod(Contract::class, 'declared')]
      #[CoversMethod(Subject::class, 'hidden')]
      #[CoversMethod(Subject::class, 'mixedcase')]
      #[CoversMethod(methodName: 'declared', className: Subject::class)]
      #[CoversFunction('NS\helper')]
      #[CoversFunction('\NS\helper')]
      final class MyTestCase extends TestCase {
        /** @psalm-capabilities read-props */
        public function testSomething(): void {}
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Covers targets can be suppressed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\CoversFunction;
      use PHPUnit\Framework\Attributes\CoversMethod;

      /** @psalm-pure */
      final class Subject {
      }

      /**
       * @psalm-suppress UndefinedMethod
       */
      #[CoversMethod(Subject::class, 'nope')]
      final class MyTestCase extends TestCase {
        /** @psalm-capabilities read-props */
        public function testSomething(): void {}
      }

      /**
       * @psalm-suppress UndefinedFunction
       */
      #[CoversFunction('NS\missing')]
      final class OtherTestCase extends TestCase {
        /** @psalm-capabilities read-props */
        public function testSomething(): void {}
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: PHPUnit 12 reports ignored @covers tags instead of validating their targets
    Given PHPUnit identifies as version "12.5.43"
    And I have the following code
      """
      /**
       * @covers \NS\Missing
       */
      final class MyTestCase extends TestCase {
        /**
         * @covers ::nope
         * @psalm-capabilities read-props
         */
        public function testSomething(): void {}
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                    | Message                                                                                                    | Line |
      | IgnoredDocblockMetadata | PHPUnit 12 ignores the @covers docblock tag, use #[CoversClass], #[CoversMethod] or #[CoversFunction] instead | 6    |
      | IgnoredDocblockMetadata | PHPUnit 12 ignores the @covers docblock tag, use #[CoversClass], #[CoversMethod] or #[CoversFunction] instead | 10   |
    And I see no other errors
