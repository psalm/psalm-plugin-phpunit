<?php

namespace MissingParentCall\ClassSuppressionDoesNotApplyTraitMethodAnotherFile;

/** @psalm-immutable */
trait MyTrait {
  /** @psalm-capabilities read-props */
  #[\Override]
  protected function tearDown(): void { // error: MissingParentCall "Missing call to parent::tearDown()"
  }
}
