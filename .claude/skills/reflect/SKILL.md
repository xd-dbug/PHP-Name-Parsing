---
name: reflect
description: End-of-session review. Lists what went wrong or took too long this session, proposes the smallest edit to a skill, agent or CLAUDE.md that would have prevented each one, and waits for the user's OK before changing anything. Use at the end of every session.
---

# Reflect

1. Look back over this session and list what went wrong or took too long. For example:
   - a worker check that failed, especially the same check twice
   - a brief that was unclear and had to be sent again
   - a job given to the wrong worker
   - something that had to be looked up more than once
   - a gotcha that cost time

   For each one, give the evidence: what happened, and the command, output or message that shows it.

2. For each item, propose the smallest edit that would have prevented it, in one of:
   - CLAUDE.md
   - .claude/agents/*.md
   - .claude/skills/*/SKILL.md

   Give the file and the exact text to add or change. Prefer one added line over a new section. Skip items that no edit would have prevented.

3. Show the list and wait for the user's OK. Don't edit any file until the user approves, and apply only the edits they approve.

If nothing went wrong, say so in one line and propose nothing.
