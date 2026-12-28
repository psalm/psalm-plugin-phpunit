<?php

namespace DeadCode\TestCodeNamedWithoutNamespaceIsntPartAPILibrary\Tests;

final class Helper
{
  public function forgotten(): void {} // error: PossiblyUnusedMethod "TestCodeNamedWithoutNamespaceIsntPartAPILibrary\Tests\Helper::forgotten"
}
