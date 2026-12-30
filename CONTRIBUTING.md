# Contributing

## Pull requests

The PR title is a [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) header, because release notes are built from PR titles:

```text
<type>(<scope>): <description>
```

Example: `fix(mocks): report undefined methods on unions of mocks`

1. Pick the type by what the change does for plugin users. Take the first rule that matches:
    * `revert`: undoes an earlier change
    * `fix`: removes a false positive, a wrong inferred type or a crash
    * `feat`: adds a check, an option or a more precise type
    * `perf`: makes analysis faster without changing its results
    * otherwise the purpose: `refactor`, `test`, `docs`, `build` (dependencies), `ci` or `chore`
2. The scope is optional. Use the feature area: `providers`, `mocks`, `assertions`, `metadata`, `hooks`, `stubs`.
3. Mark a change that users must act on with `!`: `build!: drop support for PHPUnit 11`.
4. Write the description in the imperative mood, start it with a lowercase letter, and leave out the final period and the issue number. Reference the issue in the PR body (`Fixes #123`).

`feat` and `!` raise the minor version, everything else the patch version.

Three labels change the release notes: `release:removed` and `release:deprecation` move the PR to a section of that name, `release:skip-changelog` leaves it out.

## Ecosystem diff

A pull request that changes `src/`, `stubs/`, `composer.json` or the workflow of the check runs [psalm/ecosystem-diff](https://github.com/psalm/ecosystem-diff): Psalm analyses the tests of real projects with the plugin of the base and of the head. The projects are in `tests/ecosystem/apps.yml`, and the automatic run takes only the group `default`. The report shows the issues that were added, removed and changed. The job summary always includes it. For pull requests from forks or Dependabot, a maintainer can post it as a comment by writing `/ecosystem-diff`. Other pull requests get a comment automatically. A difference never fails the check, so read samples and decide whether each change is intended.

A member, owner or collaborator can run other projects with a comment on the pull request:

```text
/ecosystem-diff        the group `default` and the projects that fit the changed files
/ecosystem-diff mocks  also the group `mocks`
/ecosystem-diff all    every project
/ecosystem-diff help   lists all names
```

The same check runs on your machine. It needs git, PHP, Composer and [yq](https://github.com/mikefarah/yq) 4, and it measures committed changes only.

```bash
tests/ecosystem/run <branch>                 # the branch against its merge base with master
tests/ecosystem/run --apps default <branch>  # the selection of the automatic run
tests/ecosystem/run --self-check <ref>       # one commit as both sides, exit code 0 without a difference
```

No difference proves something only when a project uses the feature that you changed. When none does, only a fixture proves the change.
