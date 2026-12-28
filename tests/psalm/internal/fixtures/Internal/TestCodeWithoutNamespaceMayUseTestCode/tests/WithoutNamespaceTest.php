<?php

use Tests\TestCodeWithoutNamespaceMayUseTestCode\DatabaseTestCase;
use Tests\TestCodeWithoutNamespaceMayUseTestCode\Resets;
use Tests\TestCodeWithoutNamespaceMayUseTestCode\Resettable;

final class WithoutNamespaceTest extends DatabaseTestCase implements Resettable
{
  use Resets;
}
