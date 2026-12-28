<?php

// A hook that calls the parent through a helper inherited from another file is not reported

namespace MissingParentCall\InheritedHelperAnotherFileCallsParentNotReported;

final class MyTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    $this->boot();
  }
}
