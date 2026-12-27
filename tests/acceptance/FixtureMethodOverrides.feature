Feature: Override attribute on fixture methods

  Background:
    Given PHPUnit identifies as version "11.5.0"

  Scenario: Fixture methods that call the parent don't need the Override attribute when the option is off
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "false"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        protected function setUp(): void {
          parent::setUp();
        }

        protected function tearDown(): void {
          parent::tearDown();
        }

        public static function setUpBeforeClass(): void {
          parent::setUpBeforeClass();
        }

        public static function tearDownAfterClass(): void {
          parent::tearDownAfterClass();
        }

        protected function assertPreConditions(): void {
          parent::assertPreConditions();
        }

        protected function assertPostConditions(): void {
          parent::assertPostConditions();
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario Outline: Fixture methods need the Override attribute by default
    Given <config>
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        protected function setUp(): void {
          parent::setUp();
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                                        |
      | MissingOverrideAttribute | Method NS\MyTestCase::setUp should have the "Override" attribute |
    And I see no other errors

    Examples:
      | config                                                                   |
      | the error level is 1                                                     |
      | the plugin option "ensureOverrideAttributeOnFixtureMethods" is "true"    |

  Scenario: Indirect test cases with initialized properties don't need the Override attribute when the option is off
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "false"
    And I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        protected \DateTimeImmutable $now;

        protected function setUp(): void {
          parent::setUp();
          $this->now = new \DateTimeImmutable();
        }
      }

      final class MyTestCase extends BaseTestCase {
        private \DateTimeImmutable $later;

        protected function setUp(): void {
          parent::setUp();
          $this->later = $this->now->modify('+1 day');
        }

        public function testLater(): void {
          $this->assertNotEquals($this->now, $this->later);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Methods that don't call their parent method need the Override attribute when the option is off
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "false"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        /** @psalm-capabilities read-props */
        protected function setUp(): void {
        }

        protected function tearDown(): void {
          parent::setUp();
        }

        protected function assertPreConditions(): void {
          (function (): void { parent::assertPreConditions(); })();
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                                                       |
      | MissingOverrideAttribute | Method NS\MyTestCase::setUp should have the "Override" attribute               |
      | MissingOverrideAttribute | Method NS\MyTestCase::tearDown should have the "Override" attribute            |
      | MissingOverrideAttribute | Method NS\MyTestCase::assertPreConditions should have the "Override" attribute |
    And I see no other errors

  Scenario: Other methods and classes need the Override attribute when the option is off
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "false"
    And I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        /** @psalm-pure */
        protected function timeout(): int {
          return 1;
        }
      }

      final class MyTestCase extends BaseTestCase {
        /** @psalm-pure */
        protected function timeout(): int {
          return parent::timeout() + 1;
        }
      }

      class Service {
        /** @psalm-pure */
        protected function setUp(): int {
          return 1;
        }
      }

      final class ChildService extends Service {
        /** @psalm-pure */
        protected function setUp(): int {
          return parent::setUp() + 1;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                                              |
      | MissingOverrideAttribute | Method NS\MyTestCase::timeout should have the "Override" attribute  |
      | MissingOverrideAttribute | Method NS\ChildService::setUp should have the "Override" attribute   |
    And I see no other errors

  Scenario: Fixture methods of traits and anonymous test cases when the option is off
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "false"
    And I have the following code
      """
      trait RefreshesDatabase {
        protected function setUp(): void {
          parent::setUp();
        }
      }

      final class MyTestCase extends TestCase {
        use RefreshesDatabase;

        public function testAnonymous(): void {
          $test = new class ('name') extends TestCase {
            protected function tearDown(): void {
              parent::tearDown();
            }
          };
          $this->assertSame('name', $test->name());
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type           | Message                                                                                                          |
      | InternalMethod | Constructor PHPUnit\Framework\TestCase::__construct is internal to PHPUnit but called from NS\MyTestCase::testAnonymous |
      | InternalMethod | The method PHPUnit\Framework\TestCase::name is internal to PHPUnit but called from NS\MyTestCase::testAnonymous         |
    And I see no other errors

  Scenario: Psalter adds the Override attribute only to fixture methods without a parent call when the option is off
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "false"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        protected function setUp(): void {
          parent::setUp();
        }

        protected function tearDown(): void {
        }
      }
      """
    When I run Psalter with the issues "MissingOverrideAttribute"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        protected function setUp(): void {
          parent::setUp();
        }

        #[\Override]
        protected function tearDown(): void {
        }
      }
      """

  Scenario: An invalid value of a plugin option is refused
    Given the plugin option "ensureOverrideAttributeOnFixtureMethods" is "no"
    And I have the following code
      """
      final class MyTestCase extends TestCase {}
      """
    Then Psalm refuses the config because "Invalid value 'no' of <ensureOverrideAttributeOnFixtureMethods>. Valid values: 'true', 'false'."
