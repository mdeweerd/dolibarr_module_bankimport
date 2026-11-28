# Plan

## Phase 0 - CI baseline (this branch)

- [ ] CI files of the bootstrap commit: lint.yml (php -l, pre-commit),
      analyse.yml (phpstan, phan), test.yml (instance tests, page
      smoke), .ci/scripts, phpstan.neon.dist, .phan/config.php, the
      placeholder phpstan-baseline.neon, docs/SPECIFICATION.md, TODO.md
      and the project skill.
      Acceptance: every job starts; the analysers generate their
      baselines, commit them and pass from them.
      Done (bootstrap commit): the files landed; the whitespace and
      end-of-file cleanup of the existing files made the pre-commit
      fixers pass from the first run.
- [ ] Commit the generated baselines and re-run.
      The analyse workflow does it itself: its first run on a branch
      generates phpstan-baseline.neon and .phan/baseline.txt and
      pushes them to the branch with the workflow token (a commit
      made by that token never triggers another run, so there is no
      loop).
      Acceptance: analyse.yml green, failing only on new findings.
- [ ] Run the whole pipeline on the branch, fix what it reveals, then
      the CI set stays on the mdeweerd branch.
      Acceptance: lint and test green; analyse green from the
      baselines.
- [ ] Extend the page smoke with the statement page
      /custom/bankimport/releve.php?account=<id> once the banque rights
      of the CI user are verified on the demo instance.
      Acceptance: the page answers 200 with its marker.

## Phase 1 - First instance tests

- [ ] test/phpunit with the platform bootstrap (TARGET_HTDOCS resolved
      to the htdocs of the CI instance, master.inc.php, user 1 with the
      module rights): an activation replay test first (module off,
      module on, pages still open), then one test file per behaviour.
      Acceptance: one process per file, everything touched restored in
      tearDown, no assertion on hardcoded rowids of the reference
      dataset.
      Done (first file, this commit): BankImportTabsTest.php, the tab
      URL guard of the canonical module name (the llx_const TABS
      constants and the dol_buildpath resolution into
      htdocs/custom/bankimport); the activation replay test stays
      open.

## Phase 2 - Port backlog

- [ ] Lift the baselined findings by area (descriptor, class, pages,
      templates), regenerating the baselines as they shrink: the
      baseline size is the progress bar of the port.

## Later / on demand

- A matrix leg on another Dolibarr series, if the module must support
  one.
- Deeper smoke of the import flow itself (compare with a sample CSV of
  sample/), behind a dedicated instance fixture.
- A comparison pass against the ATM upstream if it becomes publicly
  fetchable again.
