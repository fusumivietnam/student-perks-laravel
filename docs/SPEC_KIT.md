# Spec Kit adoption — independent governance

Issue [#157](https://github.com/fusumivietnam/student-perks-laravel/issues/157) records owner approval to separate governance from M4. M4 [#4](https://github.com/fusumivietnam/student-perks-laravel/issues/4) remains open for deferred recovery verification; public launch was accepted by the owner under an explicit recovery exception in December 2026. Production acceptance evidence identifies runtime revision `a013be60b2ba10a0a022881d280058e31d32b533`. Spec Kit adoption does not authorize a production deployment.

## Upstream and installation

Pin the official [v1.4.8 release](https://github.com/github/spec-kit/releases/tag/v1.4.8). See the upstream [existing-project guide](https://github.com/github/spec-kit/blob/v1.4.8/docs/how-to/existing-projects.md), [installation](https://github.com/github/spec-kit/blob/v1.4.8/docs/installation.md) and [quickstart](https://github.com/github/spec-kit/blob/v1.4.8/docs/quickstart.md). Python 3.11+ and uv are developer-only prerequisites. Do not install on production, modify Composer/npm lockfiles, or add an Actions workflow.

Official initialization was completed in Codespaces using Spec Kit v1.4.8, Codex integration and Bash scripts. Generated scaffold and agent skills are retained in Git. The following commands document the original setup procedure; do not reinitialize an existing checkout unnecessarily. In a clean, dedicated adoption branch in Codespaces/WSL, use:

```bash
uv tool install specify-cli --from git+https://github.com/github/spec-kit.git@v1.4.8
specify version
specify init --here --force --non-interactive --integration codex --script sh --ignore-agent-tools
git status --short
git diff --stat
git diff
```

The force flag acknowledges the existing-directory merge; initialization may replace managed files. Preserve the committed constitution and AGENTS.md: compare them against the pre-init commit and restore the approved versions if overwritten. Inspect all generated/untracked files before staging; do not commit local secrets, agent credentials or unrelated modifications. Use Codex as the first integration for this project; no additional agent, extension or git extension is needed without an approved requirement. Verify the generated skills in a compatible coding agent and record the version, changed paths and checks in the PR. Do not execute an implementation skill solely to test installation.

## Developer prerequisites and smoke check

The pinned upstream release resolves to commit `4ffb98d96e958f51492544e31a6edeee2f029cfd`. The upstream MIT notice is retained at [Spec Kit LICENSE](../.specify/LICENSE).

On Codespaces/WSL, the uv-installed CLI can have a working Python environment even when `python3` is not on PATH. For Bash scripts that need Python and PyYAML, use the official interpreter override with the existing tool environment, not a system-wide install:

```bash
export PATH="$HOME/.local/bin:$PATH"
export SPECKIT_PYTHON_EXECUTABLE="$(uv tool dir)/specify-cli/bin/python"
test -x "$SPECKIT_PYTHON_EXECUTABLE"
"$SPECKIT_PYTHON_EXECUTABLE" -c 'import sys, yaml; assert sys.version_info >= (3, 11)'
.specify/scripts/bash/resolve-template.sh constitution-template --json |
  "$SPECKIT_PYTHON_EXECUTABLE" -c 'import json, sys; assert json.load(sys.stdin)["TEMPLATE_CONTENT"].strip(); print("PASS: template resolver")'
```

This is a read-only resolver smoke check, not an agent invocation. Open a compatible Codex session from the repository root to confirm skill discovery. Ask Codex to identify the installed Spec Kit skills and summarize the existing constitution without changing files; do not regenerate the constitution or create a feature merely to test installation. Record actual agent discovery separately from CLI and Laravel CI.

## Workflow

The upstream skills are agent invocations, not shell commands. For an approved substantive change use speckit-specify, clarify if needed, plan, tasks, analyze, implement and converge; use checklist for requirements quality where appropriate. Start from the committed constitution; do not regenerate it casually. For a small verified bug use the existing targeted fix/regression-test workflow.

Link feature artifacts to the canonical GitHub Issue; the Project #5 board remains the single roadmap. Retain accepted feature specifications when they add lasting requirements; do not mirror task statuses in a second backlog. The [MVP baseline](specifications/mvp-baseline.md) points to existing contracts and evidence, not a new feature or a retroactive implementation plan.

## CI and release boundary

Existing required app check is unchanged. New .specify/ or agent paths are not currently allowlisted as documentation-only, so full CI may run; preview may rebuild. Do not modify the classifier or runtime to avoid this. The Docker build context excludes .agents/ and .specify/ to keep developer-only tooling out of the application image; the native release already uses an explicit runtime file allowlist. This packaging boundary does not authorize a production rebuild or deployment. No production deploy, indexing change, launch approval or closure of M4 follows from this PR. Adoption PR #158 was merged after exact-head mandatory CI. The remaining live Codex skill discovery/invocation is deferred to a real approved task under #157; no speculative feature is needed to test it.
