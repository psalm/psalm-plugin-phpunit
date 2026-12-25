Feature: FileReads

  Background:
    Given PHPUnit identifies as version "11.5.0"

  Scenario Outline: An overlay of a PHPUnit configuration is refused as a file the plugin reads
    Given I have the following code in "<file>"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
      }
      """
    When I run Psalm with an overlay of "<file>"
    Then the overlay is refused because "<file>" is read by the plugin

    Examples:
      | file             |
      | phpunit.xml      |
      | phpunit.dist.xml |
      | phpunit.xml.dist |
