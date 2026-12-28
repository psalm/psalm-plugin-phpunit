<?php

// A trait shared with a production class implements an interface for a test case

namespace CliOnly\TraitSharedProductionClassImplementsInterfaceTestCase;

use PHPUnit\Framework\TestCase;

/** @psalm-cli-only */
final class ImportCommand
{
    public function handle(): void {}
}

/** @psalm-mutable */
interface Publisher
{
    /** @psalm-impure */
    public function publish(): void;
}

/** @psalm-mutable */
interface Importer
{
    /** @psalm-impure */
    public function import(): void;
}

trait PublishesInput
{
    /** @psalm-impure */
    public function publish(): void
    {
        // error: CliOnlyCall "The class CliOnly\TraitSharedProductionClassImplementsInterfaceTestCase\ImportCommand only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
        // error: CliOnlyCall "The method CliOnly\TraitSharedProductionClassImplementsInterfaceTestCase\ImportCommand::handle() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first"
        (new ImportCommand())->handle();
        // error: TaintedHtml "Detected tainted HTML"
        // error: TaintedTextWithQuotes "Detected tainted text with possible quotes"
        print_r($_GET);
    }
}

trait ImportsInput
{
    /** @psalm-impure */
    public function import(): void
    {
        (new ImportCommand())->handle();
        print_r($_GET);
    }
}

final class HtmlPublisher implements Publisher
{
    use PublishesInput;
}

final class PublisherTest extends TestCase implements Publisher, Importer
{
    use PublishesInput;
    use ImportsInput;
}
