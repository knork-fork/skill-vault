# Workflows (internal guidance)

This file provides guidance to Claude Code (claude.ai/code) when working on anything related to the **Workflows** feature of Skill Vault. It is referenced from the root `CLAUDE.md`; all workflow-related context lives here so it doesn't clutter unrelated sessions.

## What this is

Workflows are a **planned** new resource type alongside skills. **Only a placeholder shell exists so far** (sidebar entry, "Coming soon" page, dashboard counter, stub summary endpoint; see "Architecture"). The product-level decisions below (behavior, UI/UX) are made; the technical design (storage, execution, MCP exposure) is undecided. Don't assume tables, MCP tool names or a workflow model exist, and don't invent them without asking the user.

Background: the idea comes from combining deterministic, phase-based AI workflows with the centralized collection of reusable skills. A skill defines how to perform one activity; a workflow defines how several activities are combined into a structured, repeatable process.

Decided behavior:

- A workflow consists of multiple phases or reusable skills, with a defined execution order and conditional branching.
- Progression between phases is determined **programmatically**, not left to the AI's discretion.
- Skills stay independently usable and can be reused across multiple workflows.
- Enabled workflows are exposed through MCP similarly to regular skills, so users invoke a whole process instead of invoking skills one by one.
- Skills and workflows can coexist within Domain Groups.

This extends Skill Vault from managing individual AI capabilities to also defining repeatable processes built from them.

Which service is affected (`skill-vault-ui`, `skill-vault-mcp-server`, or both) is part of the undecided technical design. The UI part is management; the MCP part is exposure and execution. Ask if a task is unclear about which one it concerns.

## UI/UX (decided)

- A dedicated **Workflows** sidebar entry between Skills and Tools.
- A separate interface for creating, editing, enabling and disabling workflows (currently only a "Coming soon" page).
- An **Enabled Workflows** dashboard counter ("N out of M total", styled like Enabled Skills) that replaces Connected Integrations, placed right after Enabled Skills (before Domain Groups).

## Commands

None yet. Add build/run/test commands here if workflow-specific ones appear.

## Definition of done

A workflow task is done only when:

1. Tests/linters of the touched service pass, with new or changed behavior covered by tests.
2. The feature works in the running app (check it, don't just assume).
3. This file is updated for anything a future session needs to know (see "Keeping this file current"). Do not touch `README.md`.
4. No secrets committed. If a secret is needed, ask the user where it should live.

## Architecture

Placeholder shell only, all in `skill-vault-ui`:

- `src/Workflow/WorkflowService.php`: `summary()` returns `{enabled, total}`, hardcoded to 0/0. This is the single source for both the dashboard card (`HomeController` renders it server-side) and `GET /api/workflows/summary`; put the real logic here when workflows exist.
- `src/Controller/WorkflowController.php`: `/workflows` ("Coming soon" page, `templates/workflows/index.html.twig`), the summary endpoint and `GET /api/workflows/ungrouped` (always `[]`; the Domain Groups page fetches it and shows "No workflows yet"). `WorkflowService::inGroup()` likewise feeds the (empty) Workflows list in each expanded domain group.

Nothing in `skill-vault-mcp-server`, `db/schema.sql` or on disk yet.

## Keeping this file current

**This file is a jumpstart for future sessions, not documentation or version control.** Update it in the same change whenever you add or change workflow behavior, so the next session doesn't have to re-explore.

- When the concept turns into code, replace the "Nothing is implemented yet" statement and the "Nothing yet" placeholders with real content.
- Record decisions made in discussion, as they are made.
- Remove or correct anything that is no longer true.
- Keep it concise; don't duplicate what the code makes obvious, and don't log history or per-task details (that's what git is for).
- **Default to adding nothing.** Only add what a fresh session would get wrong or waste time rediscovering: gotchas, cross-file invariants, non-obvious *why*.
- Before finishing any task, re-read this file and ask: would a fresh session be misled by anything here, or missing something it can't cheaply discover? Fix it.
- Never edit `README.md`; the user maintains it.
- Do not edit `self-editing-template.md`.
