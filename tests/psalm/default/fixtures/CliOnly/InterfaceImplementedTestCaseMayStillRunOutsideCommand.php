<?php

// An interface implemented by a test case may still run outside of the command line

namespace CliOnly\InterfaceImplementedTestCaseMayStillRunOutsideCommand;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Publisher
{
    /** @psalm-impure */
    public function publish(): void;
}

final class PublisherTest extends TestCase implements Publisher
{
    #[\Override]
    public function publish(): void
    {
        print_r($_GET);
    }
}

final class HtmlPublisher implements Publisher
{
    /** @psalm-impure */
    #[\Override]
    public function publish(): void
    {
        // error: TaintedHtml "Detected tainted HTML"
        // error: TaintedTextWithQuotes "Detected tainted text with possible quotes"
        print_r($_GET);
    }
}

/** @psalm-impure */
function notify(Publisher $publisher): void
{
    $publisher->publish();
    // error: TaintedHtml "Detected tainted HTML"
    // error: TaintedTextWithQuotes "Detected tainted text with possible quotes"
    print_r($_GET);
}
