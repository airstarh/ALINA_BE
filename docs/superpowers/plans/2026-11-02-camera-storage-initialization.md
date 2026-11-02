# Camera Storage Initialization Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Immediately create configured camera storage when configuration loads, while surfacing failure as a non-fatal UI warning.

**Architecture:** `Config` owns storage initialization and warning state. The existing camera catalogue API carries the warning to application initialization, which uses the existing status panel.

**Tech Stack:** PHP 8, dependency-free PHP tests, browser ES modules, Node test runner

**Spec:** `docs/superpowers/specs/2026-11-02-camera-storage-initialization-design.md`

## Global Constraints

- Storage creation failure must never prevent configuration loading or stop the camera app.
- Create the exact configured absolute path recursively with mode `0775`, subject to umask.
- Preserve existing recording and snapshot behavior.
- Do not run a JavaScript SPA build.

## Review Focus

- Concurrent directory creation must be treated as success when the directory exists afterward.
- A regular file at the storage path must produce a warning without throwing.
- An existing non-writable directory must produce a warning without throwing.
- Missing nested parents must be created recursively.
- A warning must be visible at initialization without replacing the camera catalogue.

---

### Task 1: Storage initialization and warning state

**Files:**
- Modify: `server/var/www/zero.home/addon/cam/stuff/php/Config.php`
- Test: `server/var/www/zero.home/addon/cam/stuff/tests/Config.test.php`

**Interfaces:**
- Produces: `Config::storageWarning(): ?string`

- [ ] Add failing tests for recursive creation and non-fatal creation failure.
- [ ] Run `php server/var/www/zero.home/addon/cam/stuff/tests/run.php Config.test.php` and confirm the new tests fail for missing behavior.
- [ ] Implement immediate recursive creation and warning capture in `Config::load()`.
- [ ] Run the Config tests and confirm they pass.

### Task 2: API warning transport

**Files:**
- Modify: `server/var/www/zero.home/addon/cam/stuff/php/api.php`
- Test: `server/var/www/zero.home/addon/cam/stuff/tests/Api.test.php`

**Interfaces:**
- Consumes: `Config::storageWarning(): ?string`
- Produces: camera catalogue field `warning: ?string`

- [ ] Add a failing camera-list API test asserting the non-fatal warning and intact camera data.
- [ ] Run the targeted API test and confirm it fails.
- [ ] Add the warning to the `cameras` response.
- [ ] Run targeted PHP tests and confirm they pass.

### Task 3: UI notification

**Files:**
- Modify: `server/var/www/zero.home/addon/cam/stuff/js/app.js`
- Test: `server/var/www/zero.home/addon/cam/stuff/tests/ui.test.mjs`

**Interfaces:**
- Consumes: camera catalogue field `warning: ?string`

- [ ] Add a failing UI test for mapping a catalogue warning to non-fatal application status.
- [ ] Run the targeted Node test and confirm it fails.
- [ ] Show the warning after the home page loads while retaining normal initialization.
- [ ] Run the UI tests and confirm they pass.

### Task 4: Full verification

**Files:** No additional files.

- [ ] Run the complete PHP camera test suite.
- [ ] Run the complete Node UI test suite.
- [ ] Run PHP syntax checks, `git diff --check`, and inspect the final diff.
