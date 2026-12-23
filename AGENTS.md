# psalm-plugin-phpunit: working conventions

`master` is the development branch of 1.x and the base of feature PRs. `0.22.x` maintains
0.22, the last release line for Psalm 6 and PHP 8.1: bug fixes only, as PRs with
`--base 0.22.x` (its own AGENTS.md describes its CI).
Remotes: `origin` = psalm/psalm-plugin-phpunit. PR branches go to your own fork's remote
(find it with `git remote -v` and `gh api user --jq .login`; add it if missing). Never push
PR branches to `origin`.

Layout:
- `src/Plugin.php`: entry point. Registers `stubs/TestCase.phpstub` and `Hooks\TestCaseHandler`.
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
  for two arguments of one scalar type. Psalter fixes the null, boolean and equals suggestions
  (`Plugin` declares them with `PluginFixableIssuesInterface`), not the count ones.
- `src/Hooks/ProviderReturnTypeHandler.php`: the `AfterFunctionLikeAnalysis` hook that keeps the type Psalm
  infers for each dataset of a static provider with only a native return type (never the merged type of all
  datasets). `TestCaseHandler` checks the datasets against it only for providers of the analysed class or its
  traits (other storages may be analysed by another process).
- `src/Hooks/MockMethodHandler.php`: the `AfterExpressionAnalysis` hook that reports
  `->method('typo')` on mocks and stubs as `UndefinedMethod`.
- `src/Hooks/IntersectionMockReturnTypeProvider.php`: the `MethodReturnTypeProviderInterface` hook that types
  `createMockForIntersectionOfInterfaces()` and `createStubForIntersectionOfInterfaces()`.
- `src/Hooks/DocblockMetadataHandler.php`, `src/Issue/IgnoredDocblockMetadata.php` and
  `src/PhpUnitVersion.php`: on PHPUnit 12 and newer (`PHPUnit\Runner\Version::majorVersionNumber()`) docblock
  metadata is ignored by PHPUnit, so the plugin reports it and stops honouring it in `TestCaseHandler`.
- `src/Hooks/MissingParentCallHandler.php` and `src/Issue/MissingParentCall.php`: the
  `AfterClassLikeAnalysis` hook and plugin issue for `setUp()`-style overrides without a `parent::` call.
- `stubs/TestCase.phpstub`: declares the constructor of `TestCase` (see the stub) and makes `assertNotEmpty()`
  narrow its argument.
- `tests/psalm/<suite>/`: the psalm-tester suites, one Psalm run each. `fixtures/<Area>/` has one file per test
  (`DataProviders`, `NamedDatasets`, `Narrowing`, `MockMethod`, ...): add a fixture to the area it tests. Most
  suites pin the PHPUnit version. `tests/README.md` lists the suites and how to write a fixture.
- `tests/PhptTest.php` and `tests/phpt/`: issues on docblock lines no marker can address.
  `tests/PsalterTest.php` and `tests/psalter/`: the fixes Psalter applies. `tests/FixtureTest.php`: a lint.

Domain skills (load them before touching the area):
- `plugin-repro`: scratch-project repros, base vs branch, comparing Psalm versions
- `pr-description`: the PR description format, and reformatting existing descriptions

## Fixing bugs and writing features

These come first, before every other rule here:

1. **Fix the root cause.** Find why the bug happens and fix that, not the symptom or the
   one input that showed it. If the same mistake exists elsewhere (sibling hooks, other
   call sites, the stub), fix it there too.
2. **Think through every way the change could cause bugs**, in edge cases and ordinary
   ones: other callers of the changed code, traits and inherited test cases, PHPUnit
   `#[Attribute]` vs docblock annotations, other PHP and PHPUnit versions, other Psalm
   versions (see "Psalm versions"), analysis of a single file. Check each one by adding
   a fixture.
3. **Add an explicit fixture for each of those cases**, not only for the reported bug.

## Validating changes

CI (`.github/workflows/ci.yml`) is the source of truth:
- `psalm` (PHP 8.2): `COMPOSER_ROOT_VERSION=dev-master composer update --prefer-dist`, then
  `vendor/bin/psalm --output-format=github --shepherd` on `src/`.
- `php-cs-fixer`: `vendor/bin/php-cs-fixer check --diff`. `composer check` runs PHP-CS-Fixer and Psalm.
- `tests`: deps high/low/stable × PHP 8.2 and 8.4 on pull requests, PHP 8.2 to 8.4 on pushes,
  the weekly schedule and manual runs (8.4 low excluded). `composer update` (plus
  `--prefer-lowest` or `--prefer-stable`), then `vendor/bin/psalm-tester run` and `vendor/bin/phpunit`.

`gh` and the logs show the job names ("Static analysis", "Code style", "Test on 8.2 - high
deps"), not these YAML ids.

Locally:
- Install like CI: `COMPOSER_ROOT_VERSION=dev-master composer update --prefer-dist -n`.
- `composer test` runs everything in a few seconds: run it after each change. One fixture:
  `composer test:psalm -- tests/psalm/<suite>/fixtures/<Area>/<Fixture>.php`.
- `vendor/bin/php-cs-fixer check` and `vendor/bin/psalm --no-cache` (~2 s) are cheap too.
- Also fine: a scratch-project repro (skill `plugin-repro`).

### Psalm versions

`composer.json` requires `psalm/psalm-plugin-api: ^0.4.2` (Psalter fixes through
`PluginFixableIssuesInterface`) next to Psalm `^7.2 || dev-master`. Only Psalm dev-master
requires that API version for now: Psalm 7.2.0 and 7.2.1 pin 0.4.1. So every CI job (low,
stable, high) installs dev-master until a Psalm release ships 0.4.2, and Psalm 7.2 users stay
on the previous plugin release. Once such a release exists, raise `vimeo/psalm` to it.
Psalm 7.0 and 7.1 require `psalm/plugin-phpunit: ^0.21` and never install 1.x.
- Always check `vendor/bin/psalm --version` before trusting a result.
- For a change that is sensitive to the Psalm version (issue names, purity, stubs, hook
  events), run the relevant fixtures on both once a released Psalm satisfies the
  requirement (skill `plugin-repro`).

## Pull requests

- Push the branch to your fork, then
  `gh pr create --repo psalm/psalm-plugin-phpunit --base master`.
- Then poll `gh pr checks <n> --repo psalm/psalm-plugin-phpunit`. For `gh run list`,
  `--commit "$(git rev-parse <sha>)"` is reliable (a short SHA silently lists nothing);
  `--branch` sometimes returns stale runs. A failed job:
  `gh run view <id> --log-failed`.
- Prefer a PR even when asked to fix something on master.
- **Description:** follow skill `pr-description` (one-line bug + Before/After code blocks
  from a fixture of the PR that asserts the fix, nothing else). Use it to write new
  descriptions and to reformat existing ones when asked.

## Merging and releasing (maintainers with merge rights)

- Review the diff yourself, wait for green CI, then merge.
- Tags have no `v` prefix (`0.21.1`, `0.21.0`, `0.20.4`). Create a release with
  `gh release create <tag> --generate-notes --repo psalm/psalm-plugin-phpunit`; a one-line
  summary above the generated notes is welcome for bigger releases (as in 0.21.0).
- Psalm 7.2 and later list `psalm/plugin-phpunit: ^0.21 || ^0.22 || ^1.0` in `require`: this
  plugin is bundled, so a release of it reaches `psalm.phar` users. Keep dev-only files out
  of the dist archive with `export-ignore` in `.gitattributes`,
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
  suppression in a suite's config or a fixture that hides the issue under test;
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
  `findUnusedPsalmSuppress`) with this plugin loaded from the checkout. ~2 s.
- With `--output-format=compact` a clean run prints **nothing** and exits 0. Judge compact
  runs by the exit code. The default format prints a "Checks took" summary. Empty output with
  a non-zero exit, or no summary in the default format, means Psalm didn't run.
- `vendor/bin/psalm` decides which checkout's plugin is loaded: use the worktree's own.

## Tests

- **Tests must assert the change.** Every fixture a PR adds or changes for the bug or
  feature itself must fail on the base branch and pass on the PR, because it checks the
  exact behaviour being fixed or added. Prove it by running that fixture on both
  (see "Shell, worktrees and git"). Edge-case fixtures that guard the change may pass on the base.
- `tests/README.md` has the suites, the markers and the commands. The suites set errorLevel 1 and
  `findUnusedPsalmSuppress="true"`, and suppress `MissingClassConstType` and `DeprecatedMethod`.
- Ways a fixture silently asserts nothing:
  - no marker in a fixture for a missed issue (it passes on the base);
  - a marker without a text: any issue of that type on the line matches;
  - a fixture `@psalm-suppress` or `<issueHandlers>` hiding the issue under test;
  - a behaviour of dead code, a PHPUnit version or a config in a suite without it.
- Exit code 2 is a mismatch, 255 means that something was not checked. A failure prints the line, type and message
  of each issue, and `vendor/bin/psalm-tester run --format=json` prints all of them.
- Fixtures must pass on the lowest and the newest Psalm: annotate them for purity (#166):
  data providers `@psalm-pure`, mocked interfaces `@psalm-mutable` with `@psalm-impure`
  methods. Never suppress the `Missing*Annotation` issues instead.
- Put each docblock tag on its own line, in fixtures and in `src/`. `/** @psalm-pure @param
  ... */` silently drops every tag after the first.
- Never start a docblock line in `src/` with an example `@psalm-...` tag; Psalm parses it as
  a real annotation.

## Code style

- PHP-CS-Fixer (`.php-cs-fixer.php`): PER-CS 3.0, applied to `src/` and `tests/` (not to fixtures). Run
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

- STDERR from analysis gets swallowed: psalm-tester parses Psalm's `--output-format=json` output and
  `--output-format=compact` is usually piped through grep. Debug with
  `file_put_contents('/path', ..., FILE_APPEND)` in the hook.
- Compact output that is empty with exit 0 is clean. Empty output with a non-zero exit, or
  no "Checks took" summary in the default format, means Psalm didn't run (wrong cwd, missing
  `vendor/`, crash). Watch for crashes (exit 11, segfault).
- A stale `vendor/` (or the wrong Psalm version) changes the results of the fixtures. Check `vendor/bin/psalm --version`.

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
  `stubs/`, reverse only the source change (a new fixture is kept):
  `git diff "$(git merge-base origin/master HEAD)" -- src stubs > f.patch && git apply -R f.patch`,
  run, then restore with `git apply f.patch`. Or use a second worktree on `origin/master` with
  the fixture copied in.
- Keep worktrees outside the repository directory, and scratch repros and probe dirs under
  `/tmp` or the session scratchpad. `/tmp` may be wiped on reboot, so don't keep anything
  there that must survive.
- A worktree needs its **own real `vendor/`** (`composer update` as above, or `cp -R`). A symlinked
  `vendor/` makes Composer's autoloader resolve `Psalm\PhpUnitPlugin\` through the real path and load the
  other checkout's `src/`.
- `composer.lock` is gitignored.

## Platform differences

The instructions here and in `.agents/skills/` target macOS and Linux. Where a command
differs, use the right column for the current OS (`uname` prints `Darwin` or `Linux`):

| Task | macOS | Linux |
|---|---|---|
| Time limit | `timeout` from Homebrew coreutils (`gtimeout` if only that is on PATH) | `timeout` (coreutils, preinstalled) |
| In-place sed | `sed -i '' ...` | `sed -i ...` (or use a short PHP script on both) |
| Temp dir | `/tmp` (= `/private/tmp`) | `/tmp` |
