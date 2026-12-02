# Domain Groups (internal guidance)

This file provides guidance to Claude Code (claude.ai/code) when working on anything related to **Domain Groups** in Skill Vault: the `/domain-groups` page and the "My Domain Groups" dashboard card. It is referenced from the root `CLAUDE.md`; all domain-group context lives here so it doesn't clutter unrelated sessions.

## What this is

A domain group is a named container of **skills and workflows** (description, icon, color). All of it lives in `skill-vault-ui`; `skill-vault-mcp-server` has no group code of its own. Per-user enablement of a group (and of its contents) decides what is exposed through MCP.

Status: groups of skills work. Workflows inside groups are a placeholder (see `docs/internal/workflows.md`). **Access control is planned but not implemented**: everything is visible and editable by everyone.

Planned (product-level, technical design undecided; don't invent tables or fields without asking the user):

- Each group has an owner, and owners control who can **view** and who can **edit** the group's content (skills and workflows).
- Today every group is shown as Public / "All users (Writable)" by a hardcoded `access` array in `DomainGroupController::index()`; the UI for it is a stub.

## Commands

Tooling is in `skill-vault-ui/CLAUDE.md` (`docker/quality-check`). Nothing group-specific.

## Definition of done

A domain-group task is done only when:

1. `docker/quality-check` passes, with new or changed behavior covered by tests.
2. The feature works in the running app (check it, don't just assume).
3. This file is updated for anything a future session needs to know (see "Keeping this file current"). Do not touch `README.md`.
4. No secrets committed. If a secret is needed, ask the user where it should live.

## Architecture

- `src/Controller/DomainGroupController.php`: `GET /domain-groups`, `POST /domain-groups` (create), `GET /{name}` (detail page: description, skills, availability toggle, permissions stub, inline edit), `/{name}/edit`, `/{name}/rename`, `/{name}/state`, `/{name}/delete`, `/move-skill`. Templates: `templates/domain_groups/{index,show}.html.twig`.
- `src/Entity/DomainGroup.php` (`domain_groups`) and `UserDomainGroupState` (`user_domain_group_states`). Schema is in `db/schema.sql`; change it and the entities together (see `skill-vault-ui/CLAUDE.md`).
- **Membership is by name, not FK.** A skill file stores its group's name in its metadata (`SkillFileRepository`), so the name is the group's identity: renaming rewrites every member skill (`renameGroup()`, re-stamps author like delete), and a duplicate name on create/rename is silently ignored. Deleting a group rewrites every member skill with `group: null`, which also re-stamps the deleter as author.
- **Enablement model** (`src/Skill/SkillAccessContext.php`, `SkillAccessService.php`):
  - A skill's own saved state wins over its group's; otherwise it inherits the group's saved state; with neither it is disabled.
  - A group with no saved state is derived from its skills: enabled / disabled / mixed.
  - Toggling a group deletes its skills' own states; toggling one skill deletes the group's state after freezing the siblings' effective states into explicit entries.
- **Dashboard card:** `HomeController` builds `topGroups` (4 groups + skill counts, each row links to the detail page) for "My Domain Groups"; groups that are enabled or contain an enabled skill sort first, then name order. "My" is aspirational: it lists all groups, not just those the user owns (no owner concept yet). `totalGroups` feeds the Domain Groups stat tile.
- **Workflows in groups:** `WorkflowService::inGroup()` feeds each group's (empty) Workflows list. How a workflow joins a group is undecided.

## Keeping this file current

**This file is a jumpstart for future sessions, not documentation or version control.** Update it in the same change whenever you add or change domain-group behavior, so the next session doesn't have to re-explore.

- When access control or workflow membership turns into code, replace the "planned" / "placeholder" statements with real content.
- Record decisions made in discussion, as they are made.
- Remove or correct anything that is no longer true.
- Keep it concise; don't duplicate what the code makes obvious, and don't log history or per-task details (that's what git is for).
- **Default to adding nothing.** Only add what a fresh session would get wrong or waste time rediscovering: gotchas, cross-file invariants, non-obvious *why*.
- Before finishing any task, re-read this file and ask: would a fresh session be misled by anything here, or missing something it can't cheaply discover? Fix it.
- Never edit `README.md`; the user maintains it.
- Do not edit `self-editing-template.md`.
