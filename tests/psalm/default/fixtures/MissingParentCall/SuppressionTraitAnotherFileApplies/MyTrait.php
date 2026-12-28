<?php

namespace MissingParentCall\SuppressionTraitAnotherFileApplies;

/**
 * @psalm-immutable
 * @psalm-suppress MissingParentCall
 */
trait MyTrait {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void {
  }
}
