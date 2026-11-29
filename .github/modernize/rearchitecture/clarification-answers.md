---
schema: clarification-answers/v1
status: submitted
generated_at: "2026-11-26T02:46:36.482Z"
scope: [frontend, backend, generic]
questions_file: clarification-questions.json
---

# Rearchitecture Clarification Answers

## 🖥️ Frontend

- **F1** Confirm the frontend rendering approach for the standalone app.
  - answer: Native PHP server-rendered templates with existing public CSS/JS assets as appropriate
  - source: user
- **F2** Should the rewrite use a UI component library, or keep the existing asset-based UI without introducing a new library?
  - answer: No new component library; reuse compatible existing UI assets
  - source: user
- **F3** What visual reference should guide the UI? You may provide screenshot paths or URLs, or confirm that source templates and styles are the reference.
  - answer: Use the existing source views and public assets as the behavior/UI reference; no screenshot files were supplied.
  - source: user
- **F4** What design-system or visual-fidelity requirement should the new templates follow?
  - answer: Preserve existing visual design using the source CSS/assets where compatible
  - source: user
- **F5** Which accessibility standard should the rewrite target?
  - answer: WCAG 2.1 AA
  - source: user
- **F6** Which browser compatibility target should the standalone UI support?
  - answer: modern evergreen (Chrome, Firefox, Safari, Edge — latest 2 major versions)
  - source: user
- **F7** Should the rewrite preserve the existing responsive behavior, and if so, which source breakpoints are authoritative?
  - answer: Preserve the current responsive behavior; derive breakpoints from source styles
  - source: user
- **F8** Which locales should remain in scope?
  - answer: preserve current locales; keep existing i18n library if present
  - source: user
- **F9** What client-side state approach should the rewritten server-rendered UI use?
  - answer: Native PHP sessions and minimal JavaScript as required by existing flows
  - source: user
- **F10** Confirm the routing strategy for browser pages.
  - answer: Native PHP front controller/router
  - source: user

## ⚙️ Backend

- **B1** Confirm the exact native PHP runtime target/version. The request excludes Laravel and other framework/Composer runtime dependencies.
  - answer: Native PHP only, no Composer/framework runtime; target PHP version is the locally installed XAMPP version
  - source: user
- **B2** How strictly must existing HTTP paths, request/response behavior, and status codes be preserved?
  - answer: Preserve the app's primary existing user-facing flows; exact API contract preservation was not specified
  - source: user
- **B3** How should the native PHP application use the existing database and schema?
  - answer: Use native PDO/database configuration; database strategy and whether any existing schema/data should be reused were not fully specified
  - source: user
- **B4** Confirm that authentication and authorization behavior should be reproduced using native PHP sessions rather than an external auth framework.
  - answer: Implement sessions/auth/CSRF as required using native PHP
  - source: user
- **B5** What performance or availability baseline should the standalone project meet?
  - answer: match current production baseline; no regression
  - source: default applied

## 📋 General

- **G1** Confirm the observable definition of success.
  - answer: A standalone native PHP project exists at the requested destination, has no Composer/framework runtime, preserves primary existing user-facing flows, passes PHP syntax validation, and starts locally.
  - source: user
- **G2** Confirm what must not be changed or copied into the new project.
  - answer: Do not modify source checkout or overwrite unrelated target files. Do not copy .env/secrets, vendor, node_modules, public/hot, generated caches, or database contents. No plans/docs unless needed.
  - source: user
- **G3** How should the source application's existing test suite be treated during the rewrite?
  - answer: must pass
  - source: user
- **G4** Confirm the output location for the standalone native PHP rewrite.
  - answer: C:\xampp\htdocs\rentease
  - source: user
- **G5** Any additional constraints, exclusions, dependencies, compliance requirements, or operational rules?
  - answer: No Composer/framework runtime; native PHP only. Keep all work in the new target folder and leave the source checkout unchanged. Validate syntax and local startup.
  - source: user
