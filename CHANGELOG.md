# Changelog

All notable changes to `block_coursectrllearntip` are documented here.

## [0.2.3] – CI without pins (2026121000, alpha)

### Changed
- CI: `local_coursectrl` is fetched from the newest commit of `development` (else `main`) instead of a
  pinned commit; Moodle checks the dependency of `version.php` during the install. The separate
  verifier `.github/scripts/verify_family.php` is gone.

## [0.2.2] – Consolidated CI (2026120902, alpha)

### Changed
- One canonical CI workflow (`ci.yml`) replaces the dev, main and Playwright copies. `local_coursectrl`
  is installed at the exact pinned commit with `--extra-plugins` and verified before any test; the
  README test matrix is generated from `.github/ci-matrix.json` (#11, #13). `RELEASE-MANIFEST.json` removed.

## [0.2.1] – Re-audit follow-up (2026120901, alpha)

### Fixed
- The answer of the learner service is validated field by field (tip, alternative, counts,
  activities, reason/completion/grade/outcome values, links into this site); a malformed answer
  falls back to the honest error state instead of rendering partial data or failing. The
  renderer refuses an unchecked answer on its own; error logs carry class and code only (#12).

### Changed
- CI workflows on `main` (moodle-plugin-ci, Playwright, CodeQL, Scorecard) (#11, #13).
- README documents which tests run where for Moodle 4.5–5.3; tests for zero, one and several
  recommendations, hidden activities and other learners' data; Behat checks the block root (#11).

## [0.2.0] – Next step and activity matrix (2026102100, alpha)

### Added
- Next learning step with reason and one alternative from the learner service of
  `local_coursectrl` (#2).
- Activity matrix: outline = completion, fill = grade, dashed = not accessible; every tile has a
  text label; hidden grades are never revealed (#8).
- Honest fallbacks when the service is missing, incompatible, not permitted or failing.

### Changed
- The backend consumes a real, version-checked service answer instead of only checking that the
  external function is registered.
- Requires `local_coursectrl` 1.4.0 (2026102100).

## [0.1.0] – P0 scaffold (2026101800, alpha)

### Added
- Component `block_coursectrllearntip` built from moodle-plugintemplate (selectively merged):
  block class, capabilities `addinstance`/`view`, English and German strings, privacy provider
  (verified to store nothing), upgrade function with the core name, data generator.
- Status display: the block states honestly that the learner service of `local_coursectrl`
  (Local #61) is not available yet; teachers get a link to Course Control Hub.
- PHPUnit, Behat and Playwright user stories; CI from the plugin template, no time-based runs.

### Removed
- The copied `block_coursectrl` scaffold (`block_coursectrl.php`, its language files,
  `tests/stub_test.php`, `.github/workflows/moodle-ci.yml`); listed in `db/removed_files.txt`.
