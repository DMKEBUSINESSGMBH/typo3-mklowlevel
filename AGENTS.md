# Project workflow preferences

- Before planning, implementing, or reviewing code, read every
  `openspec/rules/*.md` file relative to the repository root and apply the
  relevant rules. This applies both inside and outside OpenSpec workflows.
  OpenSpec forwards the rule-directory reference; it does not load these files
  automatically.
- Treat the rule statements as requirements and their examples as illustrations,
  not prescribed class structures or dependencies. Keep changes within the
  requested scope; report unresolved rule conflicts instead of silently choosing
  an interpretation.
- Respect the `.editorconfig`, especially for documentation and markdown.
- For OpenSpec work, also read `openspec/config.yaml`; retain the active
  schema's required structure and apply the configured artifact rules and
  operation guidance.
- For OpenSpec archiving, automatically choose "Sync now" or the equivalent spec
  synchronization option. The user has explicitly authorized this for this
  project; do not ask for this choice again.
