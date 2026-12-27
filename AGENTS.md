# psalm-plugin-phpunit: working conventions

`master` is the development branch of 1.x and the base of feature PRs. `0.22.x` maintains
0.22, the last release line for Psalm 6 and PHP 8.1: bug fixes only, as PRs with
`--base 0.22.x` (its own AGENTS.md describes its CI).
Remotes: `origin` = psalm/psalm-plugin-phpunit. PR branches go to your own fork's remote
(find it with `git remote -v` and `gh api user --jq .login`; add it if missing). Never push
PR branches to `origin`.

Layout (a class goes to the directory of its role, only the entry point and its options are at the root of `src/`):
- `src/Hooks/` listens to Psalm and decides what to report, `src/Issue/` has the issues and what suppresses them,
  `src/Fix/` builds the Psalter edits, `src/Dataset/` matches datasets to parameters, and `src/PhpUnit/` describes how
  PHPUnit itself behaves.
- `src/Plugin.php`: entry point. Registers `stubs/TestCase.phpstub` and the hooks.
- `src/Hooks/TestCaseHandler.php`: all the hooks (`AfterClassLikeVisit`,
  `AfterClassLikeAnalysis`, `AfterCodebasePopulated`, `AfterMethodCallAnalysis`).
- `src/Hooks/TestSuiteFileHandler.php`: the `BeforeFileAnalysis` hook that marks the files of the `phpunit.xml`
  test suites CLI-only (their top-level code and closures, such as Pest tests bound to a `TestCase`), the
  files `TestCaseHandler::getTestSuitePaths()` returns. The classes and functions they declare are not marked:
  library code may use `@api` test helpers. `TestCaseHandler` marks their interfaces that aren't `@api`, as the
  test cases implementing them only run from the command line.
- `src/Hooks/AssertSameSuggestionHandler.php` and `src/Issue/Unspecific*Assertion.php`: the
  `AfterMethodCallAnalysis` hook and plugin issues that suggest `assertNull()`, `assertTrue()` /
  `assertFalse()` and `assertCount()` over `assertSame()`, and `assertSame()` over `assertEquals()`
  for two arguments of one scalar type. Psalter fixes them, a count comparison only in the usual argument order.
- `src/Hooks/AssertionNarrowingHandler.php`: the `AfterMethodCallAnalysis` hook that narrows the arguments of
  `assertArrayHasKey()`, `assertCount()`, `assertContains()`, `assertGreaterThan()` and the like, whose effect
  depends on an argument's value. It passes `Psalm\Storage\Assertion` objects to Psalm's `Reconciler` without a
  code location, so it never reports. Its `AfterCodebasePopulated` hook clears the assertions that PHPUnit's own
  docblocks declare for `assertEmpty()`, `assertContains()` and `assertContainsEquals()`.
- `src/Hooks/EmptyAssertionSuggestionHandler.php` and `src/Issue/UnspecificEmptyAssertion.php`: the hook and issue
  that suggest a precise assertion over `assertEmpty()` and `assertNotEmpty()`.
- `src/Fix/`: the classes that build the Psalter edits (a `FileManipulation`, or null when the code is not the plain
  case), while the hooks decide what to report. `Plugin` declares every fixable issue with
  `PluginFixableIssuesInterface`. `DataProviderFix` makes a provider `public static`, `AssertCountFix` writes
  `assertCount()`, `EmptyAssertionFix` replaces `assertEmpty()` and `assertNotEmpty()`, and `ParentCallFix` adds the
  `parent::` call. An unfixed issue is still reported, so a fix refuses whatever would need a long proof that the code
  keeps its meaning.
- `src/Hooks/DatasetTypeHandler.php`: the `AfterExpressionAnalysis` hook that keeps the types of `#[TestWith]`
  and `#[TestWithJson]` data and of `#[DataProviderClosure]` return values, which Psalm throws away after analysing the attribute.
- `src/Dataset/TestWithDatasets.php`: what the `#[TestWith]` and `#[TestWithJson]` attributes of a test pass, without
  literal values, for `DataProviderNarrowingHandler`. It reads them from the method storage, as Psalm analyses the
  method body before its attributes.
- `src/Dataset/DatasetChecker.php`: checks the datasets of one source (`ProvidedDatasets`) against the parameters of a
  test, and reports them like the arguments of a call. `TestCaseHandler` collects the sources.
- `src/Dataset/FreshObjects.php`: lets the objects of a dataset fit a parameter with wider type arguments, as a
  `new` expression does in a direct call.
- `src/Hooks/ProviderReturnTypeHandler.php`: the `AfterFunctionLikeAnalysis` hook that keeps the type Psalm
  infers for each dataset of a static provider with only a native return type (never the merged type of all
  datasets), of a provider with a `@return` type whose body provides no datasets, and of one with only a native
  return type whose inherited `@return` type contains `mixed`. `TestCaseHandler` checks the datasets against it
  only for providers of the analysed class or its traits (other storages may be analysed by another process).
  Providers of inherited tests are checked on the class overriding them.
- `src/PhpUnit/PhpUnitAttribute.php`: the attributes of a method or class with their arguments, by name or position.
- `src/PhpUnit/AssertCall.php`: which assertion a call reaches, and whether Psalter may edit it.
- `src/Issue/FixableIssue.php`: fixes an issue in the analysed file when Psalter runs, reports it otherwise.
- `src/PhpUnit/TestMethod.php`: which methods PHPUnit runs as tests. Every hook that needs to know asks it.
- `src/Hooks/MockMethodHandler.php`: the `AfterExpressionAnalysis` hook that reports
  `->method('typo')` on mocks and stubs as `UndefinedMethod`, and the `AfterMethodCallAnalysis` hook that does the
  same for the names given to `createPartialMock()`, `onlyMethods()` and the `createConfigured*()` factories.
  The latter also reports a `willReturn()` value that the native return type of the method rejects, which
  `src/PhpUnit/MockedReturnType.php` compares the way PHPUnit does.
- `src/Hooks/IntersectionMockReturnTypeProvider.php`: the `MethodReturnTypeProviderInterface` hook that types
  `createMockForIntersectionOfInterfaces()` and `createStubForIntersectionOfInterfaces()`.
- `src/Hooks/DocblockMetadataHandler.php`, `src/Issue/IgnoredDocblockMetadata.php` and
  `src/PhpUnit/DocblockSpecials.php`: PHPUnit ignores docblock metadata, so the plugin only reports it.
- `src/Issue/IgnoredTestWith.php`: reported by `TestCaseHandler` for `#[TestWith]` datasets next to a data provider.
- `src/PhpUnit/PhpUnitVersion.php`: the behaviour that differs between the supported versions of PHPUnit.
- `src/Hooks/ReflectionUseHandler.php`: the hooks that mark what PHPUnit reaches through reflection as used: the
  method `assertObjectEquals()` calls and the extensions of `phpunit.xml`. `TestCaseHandler` does it for the metadata
  of tests (hooks, providers, TestDox formatters).
- `src/Hooks/MissingParentCallHandler.php` and `src/Issue/MissingParentCall.php`: the
  `AfterClassLikeAnalysis` hook and plugin issue for `setUp()`-style overrides without a `parent::` call.
- `src/Hooks/FixtureMethodOverrideHandler.php`: registered only for the plugin option
  `ensureOverrideAttributeOnFixtureMethods` = `false`. Suppresses `MissingOverrideAttribute` on `setUp()`-style
  overrides that call `parent::`. `src/PluginConfig.php` reads the options, `src/PhpUnit/FixtureMethods.php` lists the
  methods.
- `stubs/TestCase.phpstub`: declares the constructor of `TestCase` (see the stub) and makes `assertNotEmpty()`
  narrow its argument.
- `tests/acceptance/*.feature`: the Behat scenarios, the only test suite that CI runs. One file per area
  (`DataProviders`, `NamedDatasets`, `Narrowing`, `AssertionNarrowing`, `MockMethod`, ...): add a scenario to the
  file of the area it tests. Every file except `Prophecy.feature` has the same Background, which pins the PHPUnit version.
- `tools/behat/`: a separate composer project (Behat, Symfony Process and Filesystem, and Psalm ^6 used only to
  analyse `tools/behat/src/Context.php`). `Context` writes each scenario to
  `tools/behat/run/<random>/` and runs the **root** `vendor/bin/psalm` there.

Domain skills (load them before touching the area):
- `plugin-repro`: scratch-project repros, base vs branch, comparing Psalm versions
- `pr-description`: the PR description format, and reformatting existing descriptions

## Supported PHPUnit versions

PHPUnit 12 and newer (`conflict` in `composer.json`), so attributes are the only metadata. Never add code, scenarios
or fixtures for PHPUnit 11 and older, nor read `@test`, `@dataProvider` and other docblock tags as metadata:
`DocblockMetadataHandler` reports them as `IgnoredDocblockMetadata`.

`composer.json` still allows PHP 8.2, because `psalm.phar`, which bundles the plugin, is built with it. PHPUnit 12
requires PHP 8.3, so CI starts there: don't use PHP 8.3 syntax or functions in `src/`.

## Fixing bugs and writing features

These come first, before every other rule here:

1. **Fix the root cause.** Find why the bug happens and fix that, not the symptom or the
   one input that showed it. If the same mistake exists elsewhere (sibling hooks, other
   call sites, the stub), fix it there too.
2. **Think through every way the change could cause bugs**, in edge cases and ordinary
   ones: other callers of the changed code, traits and inherited test cases, other PHP and
   supported PHPUnit versions, other Psalm versions (see "Psalm versions"), analysis of a
   single file. Check each one by adding a scenario.
3. **Add an explicit scenario for each of those cases**, not only for the reported bug.

## Validating changes: CI, then a single scenario locally

CI (`.github/workflows/ci.yml`) is the source of truth:
- `psalm` (PHP 8.3): `COMPOSER_ROOT_VERSION=dev-master composer update --prefer-dist`, then
  `vendor/bin/psalm --output-format=github --shepherd` on `src/`.
- `php-cs-fixer`: `vendor/bin/php-cs-fixer check --diff`. `composer check` runs PHP-CS-Fixer and Psalm.
- `test-static-analysis` (PHP 8.2): `cd tools/behat && composer install && vendor/bin/psalm`, then
  `php tools/behat/lint-features.php` (see "Tests").
- `tests`: deps high/low/stable × PHP 8.3 and 8.4 (8.4 low excluded). `composer update` (plus
  `--prefer-lowest` or `--prefer-stable`) at the root **and** in `tools/behat`, then
  `tools/behat/behat-parallel.sh`: one Behat process per scenario, one per CPU at a time,
  printing the output of failed scenarios only.

`gh` and the logs show the job names ("Static analysis", "Code style", "Test on 8.3 - high
deps"), not these YAML ids.

Locally:
- Install like CI: `COMPOSER_ROOT_VERSION=dev-master composer update --prefer-dist -n` at the
  root, and the same in `tools/behat`. That rewrites the tracked `tools/behat/composer.lock`:
  `git checkout tools/behat/composer.lock` afterwards.
- **Running a single scenario is fine, and recommended** (~2 s) for reproducing an issue or
  showing that a new scenario fails on the base and passes on the branch:
  - by line of the `Scenario:` header:
    `cd tools/behat && vendor/bin/behat ../../tests/acceptance/<Area>.feature:<line>`
    (a line that isn't a `Scenario:` header prints only Behat's usage, no error);
  - by title: `cd tools/behat && vendor/bin/behat --name 'Missing data provider is reported'`
    is a literal substring match. A regex needs delimiters:
    `--name '/^Missing data provider is reported$/'`. Without them, `.*` etc. match
    nothing ("No scenarios"). Check that the output says `1 scenario`.
- The full suite (a few minutes) at most once, right before pushing. Never between
  iterations, and never sweeps (re-running batches of scenarios, looping over fixtures).
- `vendor/bin/php-cs-fixer check`, `vendor/bin/psalm --no-cache` (~2 s) and
  `php tools/behat/lint-features.php` are cheap and fine at any time.
- Also fine: a scratch-project repro (skill `plugin-repro`).
- When briefing a subagent, spell all of this out ("single scenarios only, no full suite,
  no sweeps"); a vague "don't run the tests" is not enough.

### Psalm versions

`composer.json` requires `psalm/psalm-plugin-api: ^0.4.2` (Psalter fixes through
`PluginFixableIssuesInterface`) next to Psalm `^7.2 || dev-master`. Only Psalm dev-master
requires that API version for now: Psalm 7.2.0 and 7.2.1 pin 0.4.1. So every CI job (low,
stable, high) installs dev-master until a Psalm release ships 0.4.2, and Psalm 7.2 users stay
on the previous plugin release. Once such a release exists, raise `vimeo/psalm` to it.
Psalm 7.0 and 7.1 require `psalm/plugin-phpunit: ^0.21` and never install 1.x.
- Always check `vendor/bin/psalm --version` before trusting a result.
- For a change that is sensitive to the Psalm version (issue names, purity, stubs, hook
  events), run the relevant scenarios on both once a released Psalm satisfies the
  requirement (skill `plugin-repro`).

## Pull requests

- Push the branch to your fork, then
  `gh pr create --repo psalm/psalm-plugin-phpunit --base master`.
- Then poll `gh pr checks <n> --repo psalm/psalm-plugin-phpunit`. For `gh run list`,
  `--commit "$(git rev-parse <sha>)"` is reliable (a short SHA silently lists nothing);
  `--branch` sometimes returns stale runs. A failed job:
  `gh run view <id> --log-failed`.
- Prefer a PR even when asked to fix something on master.
- **Title:** a Conventional Commits header (`CONTRIBUTING.md`), as the release notes are built from the titles.
  The "PR title" workflow checks it.
- **Description:** follow skill `pr-description` (one-line bug + Before/After code blocks
  from a scenario of the PR that asserts the fix, nothing else). Use it to write new
  descriptions and to reformat existing ones when asked.

## Merging and releasing (maintainers with merge rights)

- Review the diff yourself, wait for green CI, then merge.
- Tags have no `v` prefix (`1.4.0`, `0.22.1`). Release Drafter keeps a draft of the next 1.x release up to date
  on every merge to `master` (`.github/config/release_drafter.yml`): review it and publish it. A one-line summary
  above the notes is welcome for bigger releases (as in 0.21.0).
- Releases from `0.22.x` have no draft:
  `gh release create <tag> --target 0.22.x --latest=false --generate-notes --repo psalm/psalm-plugin-phpunit`.
- Psalm 7.2 and later list `psalm/plugin-phpunit: ^0.21 || ^0.22 || ^1.0` in `require`: this
  plugin is bundled, so a release of it reaches `psalm.phar` users. Keep dev-only files out
  of the dist archive with `export-ignore` in `.gitattributes` (`tools/` was added in #168),
  and add a line there for every new dev-only path.
- Never use `--admin` to bypass red required checks unless asked for that specific PR.

## Agents and subagents

- Do fixes, reviews and PR work in the main session. Spawn a subagent only when asked to
  or for a genuinely independent, bounded task, and say so first.
- To review several PRs, use one subagent with an ordered target list (most urgent first,
  saying which to drop if time runs short), not one subagent per PR.
- Never use the Workflow tool unless explicitly asked for a workflow.
- Tell subagents the testing rules above explicitly. Give each subagent its own worktree.

## No workarounds

Never hide an issue instead of fixing it:
- no `@psalm-suppress`, `issueHandlers` or baseline entries added to dodge a problem, and no
  suppression in a scenario's config or fixture that hides the issue under test;
- no suppressing purity issues (`Impure*`, `Missing*Annotation`, `ImmutableDependency`) from a
  hook: if Psalm's purity model is wrong for test code, fix it in vimeo/psalm;
- no `ignoreFiles` to dodge `DuplicateClass`, and no `BeforeAddIssue` filtering plugins;
- no changing a fixture to dodge a plugin bug, and no reading Psalm internals via reflection
  because an API is missing. (Annotating fixtures for purity is not a workaround: it is the
  settled approach, #166.)

Fix the root cause in the plugin, its stub, or Psalm itself (report upstream bugs upstream), or
add the missing plugin API. If a proper fix is out of reach, say so and ask. List any
workaround explicitly in the report.

## Analysing this repo (instead of self-analysis)

- `vendor/bin/psalm --no-cache` analyses `src/` per `psalm.xml.dist` (errorLevel 1,
  `findUnusedPsalmSuppress`) with this plugin loaded from the checkout. ~2 s. The Behat
  helper is analysed separately: `cd tools/behat && vendor/bin/psalm` (Psalm ^6).
- With `--output-format=compact` a clean run prints **nothing** and exits 0. Judge compact
  runs by the exit code. The default format prints a "Checks took" summary. Empty output with
  a non-zero exit, or no summary in the default format, means Psalm didn't run.
- `vendor/bin/psalm` decides which checkout's plugin is loaded: use the worktree's own.

## Tests

- **Tests must assert the change.** Every scenario a PR adds or changes for the bug or
  feature itself must fail on the base branch and pass on the PR, because it checks the
  exact behaviour being fixed or added. Prove it by running that single scenario on both
  (see above). Edge-case scenarios that guard the change may pass on the base.
- Step semantics (`tools/behat/src/Context.php`):
  - `Context` writes the config: errorLevel 1, `findUnusedCode="false"`,
    `findUnusedPsalmSuppress="true"` (so a `@psalm-suppress` in a fixture fails the scenario unless the
    issue is raised), and `MissingClassConstType` and `DeprecatedMethod` suppressed. It prepends
    `<?php namespace NS; use PHPUnit\Framework\TestCase;` to the code
    (`Given I have the following code preamble` replaces it);
  - config steps: `Given the error level is 2`, `Given Psalm checks for throws docblocks`,
    `Given the config uses the autoloader "autoload.php"`, `Given the config suppresses the issue "X"`,
    `Given the config suppresses the plugin issue "X"`, `Given the plugin option "X" is "false"`, `Given Psalm ignores the exception "X"`,
    `Given Psalm ignores the vendor package "phpspec/prophecy-phpunit"`;
  - `Then Psalm refuses the config because "X"` runs Psalm itself and needs no `When`;
  - `Then I see no errors`: the Psalm process exited 0;
  - `Then I see these errors` (table `| Type | Message |`): each row must match an issue's
    exact type **and** exact full message. Matched issues are removed;
  - `And I see no other errors`: nothing is left over. Without it, extra issues pass silently;
  - `Given PHPUnit identifies as version "12.5.0"` loads a fake `PHPUnit\Runner\Version` through the
    config's `autoloader` (the file is deleted after the scenario). The feature files pin `12.0.0`,
    the lowest supported version, in their Background; scenarios for the behaviour of a newer one override it;
  - `Given PHPUnit declares the DataProviderClosure attribute` adds `tools/behat/stubs/DataProviderClosure.phpstub`
    to the config, as the real attribute only exists since PHPUnit 13.1 (use it with version `13.1.0`);
  - `Given PHPUnit declares the DataProvider flags` adds `tools/behat/stubs/DataProviderFlags.phpstub`: the
    `validateArgumentCount` and `skipWhenEmpty` parameters of `#[DataProvider]` and `#[DataProviderExternal]`,
    which older PHPUnit releases don't declare;
  - `Given PHPUnit declares the TestDox formatter attributes` adds `tools/behat/stubs/TestDoxFormatter.phpstub`, as
    the real attributes only exist since PHPUnit 12.3;
  - `When I run Psalm with dead code detection` adds `--find-dead-code`;
    `When I run Psalm on "<file>"` and `Then I see exit code N` also exist.
  - `When I run Psalter with the issues "X"` runs `vendor/bin/psalter --issues=X` in the scenario
    directory and fails unless Psalter exits 0 (the failure shows the exit code and the output);
    `Then the code is` (a PyString) compares `code.php` with the preamble plus the given code.
    `Then the code in "<file>" is` compares another file, without the preamble.
  - `When I run Psalm with an overlay of "<file>"` records the references first, so it takes two runs;
    `Then the overlay is refused because "<file>" is read by the plugin` covers `Plugin::getFileReads()`.
- Ways a scenario silently asserts nothing:
  - `I see no errors` for a missed-issue fix (it passes on the base): assert the issue with
    `I see these errors` + `I see no other errors`;
  - `I see these errors` without `I see no other errors` (extra issues are ignored).
    `tools/behat/lint-features.php` reports it, along with duplicate scenario titles and
    single-line docblocks with several tags;
  - a fixture `@psalm-suppress` or `issueHandlers` hiding the issue under test;
  - dead-code behaviour tested with plain `When I run Psalm` (needs
    `with dead code detection`).
- A failing scenario prints the issues Psalm found as JSON: `Psalm failures encountered:`
  (`I see no errors`), `Some errors didn't match expected ones.` (`I see these errors`) or
  `No further errors expected, found:` (`I see no other errors`). Copy the exact type and
  message from it.
- Fixtures must pass on the lowest and the newest Psalm: annotate them for purity (#166):
  data providers `@psalm-pure`, mocked interfaces `@psalm-mutable` with `@psalm-impure`
  methods. Never suppress the `Missing*Annotation` issues instead.
- Put each docblock tag on its own line, in fixtures and in `src/`. `/** @psalm-pure @param
  ... */` silently drops every tag after the first.
- Never start a docblock line in `src/` with an example `@psalm-...` tag; Psalm parses it as
  a real annotation.

## Code style

- PHP-CS-Fixer (`.php-cs-fixer.php`): PER-CS 3.0, applied to `src/` and `tools/behat/`. Run
  `vendor/bin/php-cs-fixer check --diff` (`vendor/bin/php-cs-fixer fix` fixes).
- Match the surrounding code: comment density, naming, idiom.
- Comments are concise and only explain what isn't obvious from the code:
  - don't restate the code in prose;
  - don't mention approaches that were tried, considered, replaced or removed, or
    anything that only makes sense in the context of an agent's iteration history;
  - prefer deleting an unnecessary comment over expanding or rewording it;
  - document an idea once, where it naturally belongs.
- Documentation (README, user-facing docblocks): more examples, less text. Show behaviour
  with a code example whose lines end in their result (`// UndefinedMethod`,
  `// no issue`), and keep the prose around it to a sentence. Check each line's result on the
  branch before writing it. No dashes as punctuation in prose: use periods, commas or
  parentheses.

## Debugging pitfalls

- STDERR from analysis gets swallowed: Behat parses Psalm's `--output-format=json` output and
  `--output-format=compact` is usually piped through grep. Debug with
  `file_put_contents('/path', ..., FILE_APPEND)` in the hook.
- Compact output that is empty with exit 0 is clean. Empty output with a non-zero exit, or
  no "Checks took" summary in the default format, means Psalm didn't run (wrong cwd, missing
  `vendor/`, crash). Watch for crashes (exit 11, segfault).
- Behat runs the **root** `vendor/bin/psalm`, so a stale root `vendor/` (or the wrong Psalm
  version) changes scenario results. Check `vendor/bin/psalm --version`.

## Shell, worktrees and git

- Write commands that work in both zsh (macOS default) and bash (usual on Linux); check
  with `echo $0` if unsure:
  - Quote globs meant for the tool, not the shell (`grep --include='*.php'`). In zsh an
    unmatched glob aborts the whole `&&` chain ("no matches found"); in bash it is passed
    on literally, so the command quietly acts on a path that doesn't exist. `ls` repro files
    before concluding anything from an absent issue.
  - Brace variables next to a colon: `"${b}:branch"`. In zsh `$b:l`, `$r:t`, … are history
    modifiers and mangle refspecs; braces are harmless in bash.
  - Word-splitting a variable of args: zsh needs `${=args}`, bash splits unquoted `$args`.
    Prefer an array (`args=(a b); cmd "${args[@]}"`), which behaves the same in both.
- The working directory resets between Bash calls. Start every command that edits,
  commits or runs Psalm in a worktree with `cd <worktree> &&` (or use absolute paths),
  and check `git status` in the intended worktree before committing.
- All worktrees of this repository share one stash list. Never use `git stash`, and never
  pop or drop entries you didn't create. To compare with and without a change to `src/` or
  `stubs/`, reverse only the source change (a new scenario is kept):
  `git diff "$(git merge-base origin/master HEAD)" -- src stubs > f.patch && git apply -R f.patch`,
  run, then restore with `git apply f.patch`. Or use a second worktree on `origin/master` with
  the scenario copied in.
- Keep worktrees outside the repository directory, and scratch repros and probe dirs under
  `/tmp` or the session scratchpad. `/tmp` may be wiped on reboot, so don't keep anything
  there that must survive.
- A worktree needs its **own real `vendor/`** at the root and in `tools/behat`
  (`composer update` as above, or `cp -R`). A symlinked `vendor/` makes Composer's autoloader
  resolve `Psalm\PhpUnitPlugin\` through the real path and load the other checkout's `src/`.
- `composer.lock` at the root is gitignored; `tools/behat/composer.lock` is tracked. A
  `composer update` there rewrites it: don't commit that by accident.

## Platform differences

The instructions here and in `.agents/skills/` target macOS and Linux. Where a command
differs, use the right column for the current OS (`uname` prints `Darwin` or `Linux`):

| Task | macOS | Linux |
|---|---|---|
| Time limit | `timeout` from Homebrew coreutils (`gtimeout` if only that is on PATH) | `timeout` (coreutils, preinstalled) |
| In-place sed | `sed -i '' ...` | `sed -i ...` (or use a short PHP script on both) |
| Temp dir | `/tmp` (= `/private/tmp`) | `/tmp` |
