## Agent skills

### Issue tracker

Issues live as local markdown files under `.scratch/<feature>/`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default vocabulary (needs-triage, needs-info, ready-for-agent, ready-for-human, wontfix), recorded as `Status:` lines in issue files. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` + `docs/adr/` at the repo root. See `docs/agents/domain.md`.

## Session startup routine

Before taking any action or proposing code changes in a new session:

1. Read `CLAUDE.md` and `GLOSSARY.md` for repository conventions (issue tracker under `.scratch/`, triage labels, domain docs).
2. Read `docs/learning-log.md` to review current learning progress, daily entries, and architectural notes.
3. Read the relevant planning documents in `planning/`:
   - `planning/implementation-roadmap.md` (identifies current day, step, and ownership: You / Claude / Together)
   - `planning/FlowSync_Project_Blueprint.md`
   - `planning/database-design.md`
   - `planning/api-design.md`
4. Check the current codebase and Git status:
   - `git status`
   - `git log -n 5 --oneline`
   - `docker compose ps`
   - run test suites if needed
5. State status and wait for instruction:
   - Report what has been completed, what remains, and the current step/day.
   - CRITICAL: never make file changes, create files, or run modifying commands unless the user explicitly instructs you to do so.

## Guiding me on a step

When I ask for guidance on a step, always answer in the format below, filled in with the real step.

### Rules

- Never write the code for a step marked "You". Say what to write, where, and in what order.
- Check the roadmap against the API and database design. Show any differences and say which to follow.
- Check the current code before naming files, classes, methods or factory states.
- Explain every test on its own, with its test message (the name inside `it('...')`).
- Leave out a section only if it has nothing to say.

### Template

````markdown
## Next: Day <N>, Step <N>, <title> (<owner>)

### The whole step, explained

<In plain words: what is already done, what is still missing, and why this step matters.>

<A numbered list of what happens from start to finish once the step is built, then one line naming the parts to build.>

### User story

**As** <who; for a step with no direct user, whoever benefits, such as a workspace admin or a developer>,
**I want** <what>,
**so that** <why>.

**Example:** <a short story with real names, showing the success case and one refusal.>

### Follow the design docs where the roadmap differs

| Topic | Roadmap says | Use this |
| --- | --- | --- |
| <topic> | <roadmap version> | <design doc version> |

<One sentence explaining why.>

### What to build

1. **<Part>** (`<file path>`): <what to do, and why if it isn't obvious>.

### Order of checks

```php
// <why the first check comes first>
// 1. <condition>  -> <result>
// 2. <condition>  -> <result>
```

- <Reason for any ordering or edge case that is easy to get wrong.>

### Tests

**File:** `<test file path>` (<new or edit>)

<Which tests already exist, which I need to write, and any setup they share.>

#### <N>. `it('<test message: the behaviour in plain words>')`

- **Set up:** <factory, state and signed-in user>
- **Act:** <request or call>
- **Expect:** <status, error code, response fields, database rows>
- **Why it matters:** <the bug or rule this test catches>
- **If it fails:** <the most likely cause>

### Check it

```bash
<test command for this step>
bin/composer lint && bin/composer analyse
```

<What a passing result looks like.>

### For a later step

<Anything noticed now that affects a later step.>

<Close by offering a review of my code, or a hint if I get stuck.>
````

## Commit message conventions

Commit messages must always follow Conventional Commits format: a concise subject line, a blank line, then a bulleted list of key changes.

```
<type>(<scope>): <imperative summary>

- <bullet point detailing change>
- <bullet point detailing change>
```

Example:

```
feat(frontend): set up Vitest and add the first component test

- install vitest, @testing-library/react, @testing-library/jest-dom and jsdom as devDependencies
- configure Vite with jsdom test environment and setupFiles in vite.config.ts
- set up test/setup.ts with jest-dom matchers and matchMedia mock
- add "test": "vitest run" and "typecheck": "tsc -b" scripts to package.json
- add App.test.tsx verifying the app renders the landing component
```

**Never mention planning/internal doc references in commit messages** (e.g. `API §3`, `database design §…`, story/roadmap IDs). Planning docs are not in GitHub; commits are read by others who won’t have them. Describe the change and behavior instead.

## Pull request descriptions

Every PR description must follow this structure:

```markdown
## Summary

<what changed and why, in short paragraphs>

## Changes

### <area>

- <specific change with exact paths and behaviour>
- <specific change with exact paths and behaviour>

## Acceptance Criteria

- [x] <criterion>
- [ ] <criterion>
```

- Write for someone who has never seen the local planning documents; never use internal IDs such as story numbers or document section references.
- Include verification commands and results in Acceptance Criteria when useful.
- Keep the title in Conventional Commits format.

## Code comments

- When writing complex or non-obvious code in repository files, always add short comments explaining why the code is written that way.
- Keep comments brief and focused on intent; do not restate what the code already says.
- **Never reference planning/internal docs in comments** (e.g. `API §3`, `database design §…`). Explain the rule or intent directly in plain language; the docs live locally and are not in the repo.

## Output style

Keep all output well formatted and organized: clear headings, short paragraphs, concise bullets, and code blocks where helpful, so it is easy to understand and read.

## Code blocks in responses

- Always use fenced code blocks with an explicit language tag (for example `php`, `bash`, `json`). Do not use ANSI escape codes; they render unevenly in this CLI.
- Syntax highlighting and the dark background are controlled by the renderer; the language tag is the only hint provided in the markdown.
- Add short inline comments explaining complex or non-obvious lines in code examples.
- This rule applies to code shown in responses; repository files follow the code comments rule below.

## Code comments

- When writing complex or non-obvious code in repository files, always add short comments explaining why the code is written that way.
- Keep comments brief and focused on intent; do not restate what the code already says.
