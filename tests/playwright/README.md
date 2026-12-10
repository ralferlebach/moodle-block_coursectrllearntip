# block_coursectrllearntip — Playwright user stories

End-to-end user stories against a **live Moodle site**. GitHub runs them on demand and on
pushes to `main` and `development` (`.github/workflows/ci.yml`, job "Playwright") — never on a schedule.

| Spec | User story |
|---|---|
| `learntip.spec.js` | A learner is told honestly that Learn Tip is being prepared (no hub link); a teacher reaches Course Control Hub from the block with the keyboard; 360 px and axe |

## Run locally

```bash
make playwright                        # from the plugin root; installs Playwright on first run
# or manually, from tests/playwright:
npm ci && npx playwright install chromium
eval "$(php seed.php)"                 # creates a course, users and the block, exports COURSECTRL_*/LEARNTIP_*
npm test
```
