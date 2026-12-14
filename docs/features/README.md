# Feature Documentation

Create one Markdown document for each substantial feature. Do not create a feature document for minor maintenance changes.

## Feature records

- [Web authentication pages](web-authentication-pages.md) — responsive login and registration with session-based authentication and a home-page logout.
- [Role-based home screen routing and access control](role-based-home-routing.md) — guest welcome screen, personalized user home, and a permission-gated dashboard using the `dashboard` permission and `superuser` role bypass.
- [Exercise management](exercise-management.md) — reusable exercise catalog with typed vocabulary (bodyweight/weighted/assisted type, a single cardio/stretching/strength category, primary and secondary muscles, a many-to-many equipment catalog), a Livewire 4 dashboard CRUD, and read-only Sanctum API.
- [Routine management](routine-management.md) — ordered system routines with public paginated read APIs, staff Livewire CRUD, and exercise likes (Completed).
- [Custom exercise management](custom-exercise-management.md) — user-owned custom exercises managed through the authenticated `/api/custom-exercises` endpoints, separate from system exercises; the web UI was removed (Completed).
- [Custom routine management](custom-routine-management.md) — user-owned custom routines with `custom-routines` routes, separate from system routines (Completed).

## Lifecycle

- **Before implementation:** review the relevant project documentation, then record the feature's motivation, objectives, requirements, expected behavior, acceptance criteria, dependencies, and proposed API/database changes. Mark the status `Planned`.
- **During implementation:** update meaningful technical decisions, progress, and deviations. Keep planned work separate from completed work.
- **After implementation:** verify details against the code and tests, update the implementation summary and status, and update shared documentation affected by the change.
- Do not claim tests passed unless they were actually executed successfully. Record verification performed and known gaps accurately.

## Feature template

Copy the template below to a descriptive filename such as `account-registration.md`. Remove or mark sections that do not apply; do not invent details for unimplemented work.

```markdown
# Feature Name

## Status
Planned / In Progress / Completed / On Hold

## Overview
What the feature does.

## Motivation
Why the feature is needed.

## Objectives
What we want to achieve.

## Requirements
Functional and non-functional requirements.

## Expected Behaviour
How the feature should behave.

## Acceptance Criteria
Conditions required for completion.

## Dependencies
Related features, modules or services.

## Implementation Plan
Proposed implementation approach.

## API Changes
Expected or actual endpoint changes.

## Database Changes
Expected or actual migrations, models and relationships.

## Technical Decisions
Important decisions and their reasoning.

## Implementation Summary
What was actually implemented.

## Testing
Tests written and verification performed.

## Known Limitations
Incomplete functionality or known issues.

## Future Improvements
Potential improvements outside the current scope.
```

## Planned versus implemented

Use **Implementation Plan** and **Expected Behaviour** for intentions. Use **Implementation Summary** for verified delivered behavior only. Note deviations under **Technical Decisions** or **Known Limitations**. Update status only when the implementation state is verified.
