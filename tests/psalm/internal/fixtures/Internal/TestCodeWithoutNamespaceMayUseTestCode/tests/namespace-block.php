<?php

namespace Tests\TestCodeWithoutNamespaceMayUseTestCode\Block {
  final class Unrelated {}
}

namespace {
  new \Tests\TestCodeWithoutNamespaceMayUseTestCode\Clock();
}
