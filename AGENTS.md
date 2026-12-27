# psalm-plugin-phpunit: working conventions

Only what the code doesn't show belongs here. Don't describe classes, hooks or directories.

- `master` is the development branch of 1.x. `0.22.x` maintains the last release line for Psalm 6 and PHP 8.1: bug
  fixes only, as PRs with `--base 0.22.x` (its own AGENTS.md describes its CI).
- PR branches go to your own fork's remote (`git remote -v`, `gh api user --jq .login`; add it if missing), never to
  `origin`.
- Load the skill before the task: `plugin-repro` (scratch repros, base vs branch, Psalm versions), `pr-description`
  (writing or reformatting a PR description).

## Supported versions

- PHPUnit 12 and newer, so attributes are the only metadata. Never add code, scenarios or fixtures for PHPUnit 11 and
  older, nor read `@test`, `@dataProvider` and other docblock tags as metadata.
- PHP 8.2 in `src/`: `psalm.phar`, which bundles the plugin, is built with it. CI starts at PHP 8.3, as PHPUnit 12
  requires it, so it doesn't catch PHP 8.3 syntax or functions.

### Psalm versions

CI runs the scenarios on the lowest supported Psalm release (low deps), the newest one (stable deps) and dev-master
(high deps). Run scenarios that are sensitive to the Psalm version (issue names, purity, stubs, hook events) on the
lowest release and dev-master.

## Fixing bugs and writing features

These come first, before every other rule here:

1. **Fix the root cause**, not the symptom or the one input that showed it. If the same mistake exists elsewhere
   (sibling hooks, other call sites, the stub), fix it there too.
2. **Think through every way the change could cause bugs**: other callers, traits and inherited test cases, other PHP,
   PHPUnit and Psalm versions, analysis of a single file.
3. **Add an explicit scenario for each of those cases**, not only for the reported bug.

A missed finding is acceptable, a false positive isn't. An issue without a fix is still reported, so a Psalter fix
refuses any code that isn't the plain case.

## No workarounds

Never hide an issue instead of fixing it:
- no `@psalm-suppress`, `issueHandlers` or baseline entries to dodge a problem, also not in a scenario's config or
  fixture;
- no suppressing purity issues (`Impure*`, `Missing*Annotation`, `ImmutableDependency`) from a hook: if Psalm's purity
  model is wrong for test code, fix it in vimeo/psalm;
- no `ignoreFiles` to dodge `DuplicateClass`, and no `BeforeAddIssue` filtering plugins;
- no changing a fixture to dodge a plugin bug, and no reading Psalm internals via reflection because an API is missing.

If a proper fix is out of reach, say so and ask. List any workaround explicitly in the report.

## Psalm pitfalls

- Files are analysed by several processes. State a hook keeps about a storage is only there while the same class is
  analysed, unless it is in `custom_metadata`, which is cached and only holds scalars and arrays (no null, no objects).
- The storage of a trait method is shared by all the classes using it.
- Put each docblock tag on its own line, in fixtures and in `src/`. `/** @psalm-pure @param ... */` silently drops
  every tag after the first.
- Never start a docblock line in `src/` with an example `@psalm-...` tag. Psalm parses it as a real annotation.
- STDERR of the analysis gets swallowed. Debug with `file_put_contents('/path', ..., FILE_APPEND)` in the hook.
- `--output-format=compact` prints `0 issues` or nothing for a clean run: judge it by the exit code.

## Validating changes: CI, then a single scenario locally

CI (`.github/workflows/ci.yml`) is the source of truth.

Locally:
- Install like CI: `COMPOSER_ROOT_VERSION=dev-master composer update --prefer-dist -n` at the root, and the same in
  `tools/behat`, a separate composer project. That rewrites its tracked lock file:
  `git checkout tools/behat/composer.lock` afterwards.
- Behat runs the **root** `vendor/bin/psalm`, so a stale root `vendor/` changes the results. Check
  `vendor/bin/psalm --version` before trusting one.
- Run single scenarios (~2 s) while iterating, from `tools/behat`:
  - `vendor/bin/behat ../../tests/acceptance/<Area>.feature:<line>`, with the line of the `Scenario:` header (any other
    line prints only Behat's usage);
  - `vendor/bin/behat --name 'Missing data provider is reported'`, a literal substring match. A regex needs delimiters.
    Check that the output says `1 scenario`.
- The full suite (`tools/behat/behat-parallel.sh`) at most once, right before pushing. No sweeps between iterations.
- `vendor/bin/php-cs-fixer check`, `vendor/bin/psalm --no-cache` and `php tools/behat/lint-features.php` are cheap and
  fine at any time.

## Tests

The Behat scenarios in `tests/acceptance/` are the only test suite. Add a scenario to the file of its area.

- **Tests must assert the change.** Every scenario for the bug or feature itself must fail on the base branch and pass
  on the PR. Prove it by running that single scenario on both. Scenarios that guard edge cases may pass on the base.
- Ways a scenario silently asserts nothing:
  - `I see no errors` for a missed issue: assert the issue with `I see these errors` and `I see no other errors`;
  - `I see these errors` without `I see no other errors`;
  - a `@psalm-suppress` in the fixture or a config step that hides the issue under test;
  - dead code behaviour with plain `When I run Psalm` (it needs `with dead code detection`).
- The step definitions, and the config and preamble of every scenario, are in `tools/behat/src/Context.php`.
- The Background pins PHPUnit `12.0.0`, the lowest supported version, whatever is installed. A scenario for a newer one
  overrides it. An attribute that the PHPUnit of the low deps job lacks needs a stub in `tools/behat/stubs/` and a
  `Given PHPUnit declares ...` step.
- Annotate fixtures for purity (#166): data providers `@psalm-pure`, mocked interfaces `@psalm-mutable` with
  `@psalm-impure` methods. Never suppress the `Missing*Annotation` issues instead.

## Code style

- Comments only explain what isn't obvious from the code. Don't mention approaches that were tried, replaced or
  removed. Prefer deleting an unnecessary comment over rewording it.
- Documentation (README, user-facing docblocks): more examples, less text. Show behaviour with code whose lines end in
  their result (`// UndefinedMethod`, `// no issue`), checked on the branch. No dashes as punctuation in prose.

## Pull requests

- Prefer a PR even when asked to fix something on master.
- The title is a Conventional Commits header (`CONTRIBUTING.md`), as the release notes are built from the titles.
- `gh run list --commit` needs a full SHA (a short one silently lists nothing), and `--branch` may return stale runs.
- Merge only with green CI, after reviewing the diff yourself. Never use `--admin` to bypass red required checks unless
  asked for that specific PR.

## Releasing

- Psalm bundles this plugin, so a release reaches `psalm.phar` users. Add an `export-ignore` line in `.gitattributes`
  for every new dev-only path.
- Tags have no `v` prefix. Release Drafter keeps a draft of the next 1.x release: review it and publish it.
- Releases from `0.22.x` have no draft:
  `gh release create <tag> --target 0.22.x --latest=false --generate-notes --repo psalm/psalm-plugin-phpunit`.

## Agents and subagents

- Do fixes, reviews and PR work in the main session. Spawn a subagent only when asked to or for a genuinely
  independent, bounded task, and say so first. To review several PRs, use one subagent with an ordered list.
- Give each subagent its own worktree, and spell out the testing rules ("single scenarios only, no full suite, no
  sweeps").
- Never use the Workflow tool unless explicitly asked for a workflow.

## Shell, worktrees and git

- All worktrees share one stash list. Never use `git stash`. To run a new scenario without the change, reverse only the
  source: `git diff "$(git merge-base origin/master HEAD)" -- src stubs > f.patch && git apply -R f.patch`, run, then
  `git apply f.patch`.
- A worktree needs its **own real `vendor/`** at the root and in `tools/behat`. With a symlinked one, Composer's
  autoloader loads the `src/` of the other checkout.
- Keep worktrees and scratch repros outside the repository directory.
- Commands must work in zsh and bash: quote globs meant for the tool, and brace variables before a colon
  (`"${b}:branch"`).
