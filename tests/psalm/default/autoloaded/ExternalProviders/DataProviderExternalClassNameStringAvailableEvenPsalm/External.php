<?php

namespace ExternalProviders\DataProviderExternalClassNameStringAvailableEvenPsalm;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<string, array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield "dataset name" => [1];
  }
}
