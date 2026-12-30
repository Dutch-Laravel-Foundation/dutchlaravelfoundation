# Dependency update: evidence

Results for the dependency update in `6c89a1eed1be264b8d1a40f1d8a407950de23697`, compared with its base on main, `c1ae4ccc50dd1a49267d6bad744c5837418df6a7`. Recorded on 2026-12-30. Later commits on the branch change only this folder and `tests/Feature/StagebankFeedbackTest.php`, so these results still apply to the application and both lockfiles.

- [Version changes](versions.md): every changed Composer and npm package.
- [Advisories](advisories.md): every advisory the update fixes.
- [Browser comparison](browser/comparison.txt), with full results for [main](browser/main.json) and the [update](browser/updated.json).

## Clean installs, builds and tests

Each commit was extracted with `git archive` into an empty directory with `.env.example` as `.env`, as in CI. Tests use in-memory SQLite and array drivers. PHP 8.5.13, Node 24.24.0, npm 11.21.3, Bun 1.4.2. Each log starts with the commit, the SHA-256 of both lockfiles and the command, and ends with the exit code.

| Command | Main | Update |
| --- | --- | --- |
| `composer install --prefer-dist --no-interaction --no-progress` | [exit 0](logs/main/composer-install.txt) | [exit 0](logs/updated/composer-install.txt) |
| `npm ci --no-audit --no-fund` | [exit 0](logs/main/npm-ci.txt) | [exit 0](logs/updated/npm-ci.txt) |
| `bun run build` (client, then SSR) | [exit 0](logs/main/build.txt) | [exit 0](logs/updated/build.txt) |
| `vendor/bin/pest` on ReactHomePageTest and AgendaPageTest | [2 passed](logs/main/pest-home-agenda.txt) | [2 passed](logs/updated/pest-home-agenda.txt) |
| `vendor/bin/pest --filter=…` (targeted tests) | [114 passed](logs/main/pest-targeted.txt) | [114 passed](logs/updated/pest-targeted.txt) |
| `bun run test` | [53 passed](logs/main/bun-test.txt) | [53 passed](logs/updated/bun-test.txt) |
| `bun run typecheck` | [exit 0](logs/main/typecheck.txt) | [exit 0](logs/updated/typecheck.txt) |
| `composer analyse` | [exit 0](logs/main/phpstan.txt) | [exit 0](logs/updated/phpstan.txt) |
| `composer lint` | [exit 0](logs/main/pint.txt) | [exit 0](logs/updated/pint.txt) |
| `composer audit:dependencies` | exit 1, [advisories](advisories.md) | [exit 0](logs/updated/audit.txt) |

### Full Pest suite

The task policy does not allow a local full run, so the unfiltered result comes from the `tests` job in GitHub Actions. The requester supplied the results below. They could not be opened from the task instance, where `gh` is disabled.

| Tree | Passed | Failed | Job |
| --- | --- | --- | --- |
| Test merge of `f7dd809cd199a9f8961aae7f2026b0c453c20097` with main `c1ae4ccc50dd1a49267d6bad744c5837418df6a7` | 300 | 2 | [163476466011](https://github.com/Dutch-Laravel-Foundation/dutchlaravelfoundation/actions/runs/52812174755/job/163476466011) |
| Main `c1ae4ccc50dd1a49267d6bad744c5837418df6a7` | 300 | 2 | [161913955534](https://github.com/Dutch-Laravel-Foundation/dutchlaravelfoundation/actions/runs/52349715978/job/161913955534) |

The same two tests fail on both, so the dependency update caused no failure in the full suite. The `quality` and `audit` jobs passed on both.

Both failures are in StagebankFeedbackTest: "stagebank overview renders member logos" and "internship detail renders the member logo". They expected `ux-logo.svg`, but the UX member entry declares `favicon-ios.svg`. That asset exists and the page serves it, so the tests were wrong and the application was right.

Commit `04b0f041b3bfff15ae28f44d96a117d79b1a04b6` fixes them. Both tests now use two synthetic members with different logos in an isolated copy of the content, and check the exact member and logo in the list and on the detail page. They fail when the mapper drops the logo or a member has the wrong one. No editorial content changed.

| Clean checkout | Result |
| --- | --- |
| Main, StagebankFeedbackTest | [2 failed, 4 passed](logs/stagebank-fix/main.txt) |
| `04b0f04`, StagebankFeedbackTest and the related internship, community, isolation and performance tests, run sequentially | [34 passed](logs/stagebank-fix/fixed.txt) |
| `04b0f04`, `composer lint` and `composer analyse` | [exit 0](logs/stagebank-fix/pint.txt), [exit 0](logs/stagebank-fix/phpstan.txt) |

**Final result with the fix: 303 passed, 0 failed (3482 assertions).** The [`tests` job 163655895010](https://github.com/Dutch-Laravel-Foundation/dutchlaravelfoundation/actions/runs/52865015117/job/163655895010) in GitHub Actions ran the unfiltered `vendor/bin/pest --parallel --processes=4 --compact` on `82a497c`, the test merge of `8c7da747f32141fe4ab21caff42eaae6a109170a` into main `c1ae4ccc50dd1a49267d6bad744c5837418df6a7`. The `quality` and `audit` jobs in the same run also succeeded. Main had 300 passed and 2 failed. Both failures are fixed, and the extra test comes from checking the detail page for two members instead of one. The coordinator verified this result in GitHub Actions. The commit that adds this paragraph changes only this file, so the application, tests, configuration and both lockfiles are the ones CI tested.

### Differences from main

- **Regression, fixed in the update.** `spatie/laravel-responsecache` 8.7 excludes `X-Inertia` requests from the cache by default. With main's config, two PublicResponseCacheTest tests [fail](logs/updated/regression-without-config-fix.txt). `config/responsecache.php` now sets `excluded_request_headers`, and all seven tests in that file pass.
- **Two fewer assertions** (1611 instead of 1613). One cache test asserts once per nonce. The new bundler merges the `DlfButton` chunk, so each of the two pages it loads has one `modulepreload` tag less.

## Security updates inside the seven-day hold

`docs/dependency-policy.md` lets a security fix skip the hold for one run. These had no fixed release older than seven days. No permanent exclusion was added.

| Package | Fixed version | Advisories |
| --- | --- | --- |
| egulias/email-validator | 4.0.6 | [GHSA-gqww-hx7q-rvqm](https://github.com/egulias/EmailValidator/security/advisories/GHSA-gqww-hx7q-rvqm), [GHSA-8fc8-4g95-gg3h](https://github.com/egulias/EmailValidator/security/advisories/GHSA-8fc8-4g95-gg3h) |
| league/commonmark | 2.12.0 | [GHSA-5gh6-chcf-gvwv](https://github.com/thephpleague/commonmark/security/advisories/GHSA-5gh6-chcf-gvwv) |
| nesbot/carbon | 3.17.0 | [GHSA-5cvh-686p-h46c](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5cvh-686p-h46c), [GHSA-3hfg-7jjg-93f8](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-3hfg-7jjg-93f8) |
| nette/utils | 4.1.7 | [GHSA-hccp-p4jh-xqp3](https://github.com/nette/utils/security/advisories/GHSA-hccp-p4jh-xqp3) |
| rhukster/dom-sanitizer | 1.0.24 | [GHSA-v56f-mw87-w87w](https://github.com/rhukster/dom-sanitizer/security/advisories/GHSA-v56f-mw87-w87w) |
| minimatch (npm) | 11.0.25 | [GHSA-cf2h-pxjq-68xw](https://github.com/advisories/GHSA-cf2h-pxjq-68xw), [GHSA-c859-jr93-m5j4](https://github.com/advisories/GHSA-c859-jr93-m5j4), [GHSA-p9q2-3w37-w9wr](https://github.com/advisories/GHSA-p9q2-3w37-w9wr) |

`@isaacs/nonrecursive-glob-match` 1.1.14 was also inside the hold. It has no advisory, but the fixed `minimatch` requires `^1.1.13`. Both have the same maintainer and signed provenance.

## Blocked upgrades

| Package | Locked | Not taken | Reason |
| --- | --- | --- | --- |
| cboxdk/statamic-mcp | 3.7.0 | 4.0.3 | New major version, outside `^3.6` |
| phpunit/phpunit | 13.4.7 | 13.5.5 | pestphp/pest 5.5.0 conflicts with versions above 13.4.7 |
| brianium/paratest | 7.29.0 | 7.31.0 | Requires phpunit `^13.5.1` |
| iamcal/sql-parser | 0.7 | 0.8 | larastan/larastan 3.16.0 requires `^0.7.0` |
| jetbrains/phpstorm-stubs | 2026.2 | 2026.3.1 | roave/better-reflection 6.75.0 requires 2026.2 |
| rebing/graphql-laravel | 9.17.0 | 10.3.0 | statamic/cms 6.45.0 requires `^9.15` |
| web-auth/webauthn-lib | 5.3.19 | 6.0.0 | statamic/cms 6.45.0 requires `^5.3` |
| voku/portable-ascii | 2.1.1 | 3.1.6 | laravel/framework and statamic/cms require `^2.0.2` |

Newer releases such as laravel/framework 13.50.0 and the Symfony 8.2.3 packages were still inside the hold.

## Browser check

Headless Chrome 157 opened both commits on the task instance's own server, with built assets, SSR and the enforced CSP header. Desktop is 1440×900. Mobile is 390×844 with touch. Requests to other hosts were answered locally: the only one was the Cloudflare Turnstile script, replaced by a synthetic stub. No form was submitted.

| Route | Size | Status, CSP, hydrated | Overflow | Local requests that succeeded | Errors | Screenshot |
| --- | --- | --- | --- | --- | --- | --- |
| `/` | desktop | 200, yes, yes | 0px | 4/4, 2/2, 3/3, 42/42 | 0 | [desktop-home](screenshots/desktop-home.jpg) |
| `/` | mobile | 200, yes, yes | 0px | 4/4, 2/2, 3/3, 43/43 | 0 | [mobile-home](screenshots/mobile-home.jpg) |
| `/agenda` | desktop | 200, yes, yes | 0px | 8/8, 2/2, 2/2, 27/27 | 0 | [desktop-agenda](screenshots/desktop-agenda.jpg) |
| `/agenda` | mobile | 200, yes, yes | 0px | 8/8, 2/2, 2/2, 27/27 | 0 | [mobile-agenda](screenshots/mobile-agenda.jpg) |
| `/lid-worden` | desktop | 200, yes, yes | 0px | 11/11, 2/2, 2/2, 18/18 | 0 | [desktop-lid-worden](screenshots/desktop-lid-worden.jpg) |
| `/lid-worden` | mobile | 200, yes, yes | 0px | 11/11, 2/2, 2/2, 18/18 | 0 | [mobile-lid-worden](screenshots/mobile-lid-worden.jpg) |

Local requests are listed as scripts, styles, fonts and images. Errors counts console errors and warnings, exceptions (which include React hydration errors), CSP violations, failed local requests, broken images and font errors.

**Compared with main:** visible text, element geometry, colours and fonts are identical on all three routes at both sizes. All 14 lossless captures are pixel-identical, so only the update's screenshots are stored, as JPEG. The [comparison](browser/comparison.txt) lists the hashes of both sets. Full-page screenshots were taken after closing the consent banner.

| Interaction | Desktop | Mobile |
| --- | --- | --- |
| Consent banner shows and can be rejected | Yes | Yes |
| Menu | Dropdown opens on hover and closes on Escape ([screenshot](screenshots/desktop-dropdown.jpg)) | Opens, moves focus and makes the page inert; Escape closes it and restores focus ([screenshot](screenshots/mobile-menu.jpg)) |
| Menu to `/wat-is-laravel`, `/agenda` and `/lid-worden` | Client-side visits, correct page, no overflow | Same, and the menu closes |
| Browser back to `/agenda` | Works | Works |
| Header hides on scroll down and returns on scroll up | Yes | Yes |
| Empty `/lid-worden` form | Blocked by validation, no request sent | Same |
| `/become-member` | 301 to `/lid-worden`, which returns 200 | Same |

Every interaction gave the same result on main, without console, CSP or network errors.

Not covered: Vite dev mode in the browser. On this instance its address, `0.0.0.0:5173`, refuses the `localhost:8080` origin on main as well.
