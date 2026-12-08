# Spec Kit adoption — independent governance

Issue [#157](https://github.com/fusumivietnam/student-perks-laravel/issues/157) records owner approval to separate governance from M4. M4 #4 remains open and public launch HOLD; production stays on the accepted runtime revision a013be60b2ba10a0a022881d280058e31d32b533.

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

## Workflow

The upstream skills are agent invocations, not shell commands. For an approved substantive change use speckit-specify, clarify if needed, plan, tasks, analyze, implement and converge; use checklist for requirements quality where appropriate. Start from the committed constitution; do not regenerate it casually. For a small verified bug use the existing targeted fix/regression-test workflow.

Link feature artifacts to the canonical GitHub Issue; the Project #5 board remains the single roadmap. Retain accepted feature specifications when they add lasting requirements; do not mirror task statuses in a second backlog. The [MVP baseline](specifications/mvp-baseline.md) points to existing contracts and evidence, not a new feature or a retroactive implementation plan.

## CI and release boundary

Existing required app check is unchanged. New .specify/ or agent paths are not currently allowlisted as documentation-only, so full CI may run; preview may rebuild. Do not modify the classifier or runtime to avoid this. Review generated files for unintended application or packaging effects. No production deploy, indexing change, launch approval or closure of M4 follows from this PR. Merge only after exact-head mandatory CI and the integration acceptance in #157.
