---
name: dear-you-specs
description: "Spec workflow for Dear You on GitHub Projects: create, refine, plan and track feature specs as `spec` issues in the \"Dear You\" project (sahdoio, #9) with the gh CLI. Use before starting any feature or behavior change, and when asked to write, update or look up a spec."
---

# Dear You — specs on GitHub Projects

Specs live in GitHub, not in the repository. Every feature is one issue labeled `spec` in
[sahdoio/dear-you](https://github.com/sahdoio/dear-you), tracked in the **Dear You** project
(<https://github.com/users/sahdoio/projects/9>). Binding rule: `docs/constitution.md`, principle I.
Everything is written in English.

## Flow

1. **Specify** — open an issue from the *Feature spec* template (`.github/ISSUE_TEMPLATE/spec.yml`):
   summary, user stories with Given/When/Then, testable requirements (FR-###), success criteria (SC-###).
   Title `Spec ###: <name>`, numbered after the highest existing spec. Labels: `spec` + `backend`/`frontend`.
2. **Plan** — fill *Implementation plan*: approach, affected modules/files, contract changes in
   `docs/openapi.yaml`, migrations, constitution check, complexity tracking.
3. **Tasks** — fill *Tasks* as an ordered checklist (T001…), tests first.
4. **Implement** — branch `###-short-name`; set the project Status to *In Progress*; tick tasks as they land;
   the PR body says `Closes #<issue>`. Merging moves the item to *Done*.
5. **Change behavior later** — edit the spec issue in the same PR cycle (or open a new spec issue that
   links the old one). Never let the issue and the code disagree.

## gh commands

```bash
# Next spec number
gh issue list --label spec --state all --json title -q '.[].title' | sort | tail -1

# Create (body from a file written in English, following the template's sections)
gh issue create --title "Spec 005: <name>" --label spec --label backend \
  --body-file /path/to/body.md --project "Dear You"

# Read / update
gh issue view <n>
gh issue edit <n> --body-file /path/to/body.md

# Move on the board (Status: Todo | In Progress | Done)
gh project item-list 9 --owner sahdoio --format json   # item ids
gh project field-list 9 --owner sahdoio --format json  # Status field + option ids
gh project item-edit --project-id <project-id> --id <item-id> --field-id <status-field-id> \
  --single-select-option-id <option-id>
```

`gh` needs the `project` scope (`gh auth refresh -s project`).

## Rules

- No spec, no feature code on `main`. Chores and fixes without behavior change may skip the spec, but their
  PR still explains why.
- The API contract stays in the repository (`docs/openapi.yaml`); the spec issue links to it and the PR
  that changes behavior updates both.
- Specs `001`, `003` and `004` were migrated from GitHub Spec Kit (issues #6, #7, #8) and are *Done*.
