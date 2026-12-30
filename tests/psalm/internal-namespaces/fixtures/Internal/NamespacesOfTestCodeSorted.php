<?php

// The namespaces of test code are named in alphabetical order, not in the order Psalm scanned them

namespace Zeta {
    final class SupportTest extends \PHPUnit\Framework\TestCase
    {
        public static function help(): void {}
    }
}

namespace Alpha {
    final class UnitTest extends \PHPUnit\Framework\TestCase {}
}

namespace Mid {
    final class IntegrationTest extends \PHPUnit\Framework\TestCase {}
}

namespace Internal\NamespacesOfTestCodeSorted {
    /** @psalm-cli-only */
    function run(): void
    {
        \Zeta\SupportTest::help(); // error: InternalClass "Zeta\SupportTest is internal to Alpha, Mid, and Zeta but called from Internal\NamespacesOfTestCodeSorted\run"
    }
}
