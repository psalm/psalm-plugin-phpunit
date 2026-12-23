<?php

namespace ExternalProviders\ExternalProvidersAvailableEvenPsalmAskedAnalyzeSingle;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<string, array<int,int>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => [1];
  }
}
