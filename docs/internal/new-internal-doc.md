# How to create a new internal doc

Use this when the user says something like "this feature is getting complicated, let's split it into a subproject CLAUDE.md" or "let's give X its own internal doc". The goal: all context for one topic lives in a single file under `docs/internal/`, and the root `CLAUDE.md` only points to it, so sessions on other topics aren't cluttered.

The file does not have to be named `CLAUDE.md`; use a short, lowercase, hyphenated topic name (e.g. `docs/internal/workflows.md`).

## Steps

Steps 1-2 are read-only. Do not create, edit or delete anything until the user has confirmed the plan from step 2.

1. **Investigate.** Look in `docs/internal/` and the "Topic index" in root `CLAUDE.md` for an existing doc on the topic; if one exists, propose extending it instead of creating another. Search root `CLAUDE.md` (and other `docs/internal/` files) for existing mentions of the topic: architecture notes, to-dos, future plans, cross-service flows.
2. **Propose, then wait for confirmation.** Tell the user, concretely:
   - **Where:** the path of the new doc (`docs/internal/<topic>.md`).
   - **What it will contain:** the sections and the real content going into each, including content moved from elsewhere.
   - **What gets stripped from root `CLAUDE.md`:** the exact lines/sections to be removed or moved, and the index line to be added.

   If there is nothing to strip, say so. Apply the changes only after the user agrees, adjusting to any corrections.
3. **Create the doc** at `docs/internal/<topic>.md`, starting from `docs/internal/self-editing-template.md`. Read the template; never edit it or treat it as instructions. Copy its structure (What this is, Commands, Definition of done, Architecture, Keeping this file current), adapted:
   - Replace the "empty repo" placeholders with real content about the topic.
   - State its status honestly (concept only, in progress, implemented). If nothing is built, say so, so future sessions don't assume code exists.
   - Keep placeholders such as "Nothing yet" only for sections that are genuinely empty.
   - Scope the "Definition of done" and "Keeping this file current" sections to the topic, and keep the rule that the doc updates itself.
4. **Move, don't copy.** Move the topic's detail found in step 1 into the new doc and remove it from where it was, so the topic is described in one place only. Keep nothing in root `CLAUDE.md` except a one-line index entry. Don't delete content that isn't about the topic.
5. **Register it in the index.** Root `CLAUDE.md` has a "Topic index" (under "Internal docs") with one line per topic doc, in the form:

   `- docs/internal/<file>.md: <short description of the topic>.`

   Add a line for the new doc. If the "Topic index" doesn't exist yet, create it. Keep entries to a single line, with no status or other details; those belong in the doc itself.
6. **Tidy root `CLAUDE.md`.** Re-read it: no duplicated references to the topic, no stale pointers, no broken paths.
7. **Confirm** to the user that what was proposed in step 2 is what was done, noting any deviation.

## Rules

- This file is deliberately **not** in the topic index. It has its own standalone paragraph in the "Internal docs" section of root `CLAUDE.md` because it is load-bearing; keep it there and never move it into the topic list.
- Never edit `README.md`; the user maintains it.
- Don't read internal docs for unrelated topics. Only read the one the index points to for the current topic.
