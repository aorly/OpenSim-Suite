![OpenSim Suite](docs/previews/banner.png)

# OpenSim Suite — development build

[Join OpenSim on Discord](https://discord.gg/gE32mte4E) for module setup, development testing and feature ideas.

Standard phpVMS first. React optional. No AIRAC module or navigation dataset bundled.

OpenSimCore and 17 features are available for development testing on phpVMS 7.0.13. The combined package passed a clean MySQL installation and default-theme browser checks. Production upgrades remain unverified.

Preview based on the admin template with sample data. Your phpVMS theme may look different.

![Optional connections between Suite modules](docs/previews/suite.png)

| Module | Development status |
| --- | --- |
| OpenSimCore | Shared services, capability registration and dependency diagnostics |
| OpenSimCrewlink | Shared cockpit pairing, stock Blade pages, migrations and ownership checks |
| OpenSimAcademy | Administrator-configured exams, certificates and transactional linked-qualification awards |
| OpenSimCabin | Estimated cabin feedback, stock Blade pages, private report access and repeatable generation |
| OpenSimLogbook | Accepted flight history, aircraft and monthly summaries; points are optional |
| OpenSimAtlas | Passport stamps from accepted reports and suggestions from today’s operating calendar |
| OpenSimStandplan | Administrator-managed gates, paired stand requests, release and expiry against stock bookings |
| OpenSimLoadsheet | Booking-based payload estimates, simulated consignments and private manifest history |
| OpenSimHangar | Fleet registry, airline selection, aircraft profiles, photo uploads and subfleet templates |
| OpenSimRoster | Connected monthly assignments with eligibility checks and accepted-report reconciliation |
| OpenSimDispatch | Private free-route bookings, local airport lookup, fare capacity and aircraft checks |
| OpenSimDeadhead | Pilot jumpseat quotes, passenger movement and receipts |
| OpenSimReposition | Aircraft positioning to the pilot’s station, with eligibility checks and configurable fares |
| OpenSimCharter | Pilot mission board, private bookings, operator-entered runway screening, generation and administration |
| OpenSimOperations | Points, retry queue, pilot defects, maintenance work orders and funded automation |
| OpenSimChallenges | Tours, group flights, hour and flight targets, awards and progress |
| OpenSimThemes | Pilot theme installation, layout selection and Horizon styles |
| OpenSimAcars | Desktop API, dispatch, telemetry, debrief, pilot scenery inventory, rules and branding |

These ports use phpVMS's `app`/`admin.app` layouts. No JetsGo theme files, operator assets or core patches are required by these modules. Existing operational table names are retained; legacy modules must be disabled before enabling their replacements. Rollback deliberately preserves historical data. Academy configuration starts empty, and passing an exam only grants an explicitly linked, active type rating.

Install the updated Core before adding Standplan or Loadsheet. Run the module migrations. In Admin → Gate assignments, configure open gates at both airports. A booking with no known aircraft category can only use unrestricted gates. Standplan reserves both ends for up to 24 hours. Newly assigned gates stop blocking other bookings when their bid disappears. Existing legacy rows keep their original expiry rules.

Loadsheet works independently of Standplan and displays its gates when available. Choose an existing bid, enter the load and fuel in kilograms and calculate or save. Saving creates a historical snapshot with simulated freight details. Reference weights are estimates for simulation. Unknown types show payload only. The planner makes no changes to bids or pilot reports.

Install the updated Core first and apply migrations before opening the new pages. Disable JetsGoFleet, JetsGoAssignments and JetsGoDispatch before enabling their respective replacements. Fleet Registry is in the admin menu. Select the owning airline, configure the subfleet and enter a registration or use the simulated OS prefix. Set opensimhangar.prefix to one or two alphanumeric characters in Laravel configuration to change automatic registrations. Loadsheet reads the saved cabin size when available.

My assignments uses eligible scheduled flights operating on the issue date. The roster links to the stock flight details page for booking. A private free-route booking cannot earn credit for a scheduled assignment. Completion and reversal run on report events and hourly recovery. Bonus points depend on OpenSimOperations. Free Route Dispatch uses phpVMS airport records only. It opens SimBrief preparation when configured and falls back to My bookings. Gates and loads are optional.

### Admin interface

Update OpenSimCore first. Every suite administration page extends `opensimcore::admin-layout` directly or through the Charter layout. The shared layout keeps the stock phpVMS sidebar, top bar and permissions. Use **Modules** above the page title to switch between enabled tools. The shared styles are scoped to suite administration.

When adding an admin screen, define `title`, `os_intro` and `os_body` sections. Use `os_actions` for header links or buttons. Wrap wide tables in `.os-scroll` and use `.os-panel` for related controls.

### Pilot themes

**Horizon** is a separate pilot layout for stock phpVMS 7.0.13. It provides its own navigation, dashboard, flight finder, bids, homepage and sign-in. Keep Seven installed for inherited forms and widgets. Neither Seven nor Beta is modified.

1. Install and enable OpenSimCore and OpenSimThemes. Run `php artisan cache:clear` if phpVMS has cached its module inventory. No new database tables are needed.
2. Open **OpenSim Suite → Pilot themes** at `/admin/opensim/themes`. Choose **Install Horizon**, then **Activate Horizon**. Installation requires write access to `resources/views/layouts` and the theme cache. To switch back, activate the previous layout here or in the standard phpVMS settings.
3. Choose a preset or edit the navigation, button and highlight colours, spacing and corner radius. Save a uniquely named copy, then apply it. The example uses sample data. The selection applies to all Horizon pilots. Each browser remembers its own light or dark preference.
4. Export the selected style as JSON. Import a style up to 8 KB with a unique name. No code, CSS or templates are accepted in style uploads. Keep `storage/app/opensim/themes` writable and backed up.

**Pilot tools**. Install matching OpenSimCore, OpenSimThemes and Horizon files for the integrated dashboard. The searchable Pilot tools menu uses the same registered routes as the standard OpenSim pilot page. Related pages link to each other. A booking or active report takes priority. A saved plan alone never resumes a flight.

The flight picker uses the current station, allowed local aircraft and the UTC operating calendar. Its 90-minute, three-hour and five-hour bands are separate, including 30 minutes on the ground. If a band is empty and Free Route Dispatch is enabled, the dashboard can suggest reversing an inbound sector. Those times are estimates. Check availability and performance in dispatch.

Enabled modules supply open assignments, charters at the station and accepted missions, events and tours, shared cockpit listings, points, travel, gate and cargo tools, flight history and telemetry links. The ACARS debrief link requires a recording for that pilot and report. This integration uses stock Blade and local module data. It requires no hosted AIRAC or React app.

**SimBrief**. Check Pilot themes for route and configuration status. Configure the API key in phpVMS settings. Never include a key in a theme or style export. Flight search respects the phpVMS booking requirement. On the dashboard the latest booking links to planning or to a saved briefing for the same pilot and flight. Check warnings for a different aircraft or an older plan. Configuration status does not verify the key with SimBrief.

**Pilot fleet and flight planning**

With OpenSimHangar enabled, signed-in pilots can open `/opensim/fleet` on stock phpVMS or use **Pilot tools → Fleet** in Horizon. Search by registration, type or station, limit results to the current station and review restrictions. Available aircraft link to a subfleet search. The dispatch controller still validates the route and reservation. All fleet changes remain in the admin registry.

Horizon groups SimBrief aircraft by departure station, using only the choices supplied by phpVMS. The planning page previews route edits. Briefings offer route copying on supported secure connections and a format filter for long FMS lists. Flight report forms and the account editor use phpVMS fields and submission routes. For pilots viewing their own reports, the debrief uses recorded ACARS measurements and separates simulated cabin satisfaction. Missing measurements are omitted and measured zeroes are retained.

**Career, activity and joining**

- Open Pilot tools → Pilot career (`/opensim/career`) to see credited time, the next automatic rank threshold, permitted subfleets and earned phpVMS awards. Transferred time follows the airline setting. Manual ranks and pilots placed above their credited hours display a review notice. The page never assigns a rank.
- Airline statistics (`/opensim/statistics`) covers 7, 30 or 90 calendar days including today in UTC. Counts use accepted reports and submission dates. The ten highest flight totals are anonymous except for the signed-in pilot. Equal totals share a position. Select a route to search the schedule.
- OpenSimAtlas stamps expand to reveal airport links. Filter by country, ICAO or airport name. OpenSimCharter searches the open board across all pages by station, mission, route, registration or type. Assigned flights stay visible. OpenSimRoster shows monthly completion and offers a jumpseat review when available.
- With OpenSimOperations available, OpenSimHangar shows the five most recent in-progress or completed maintenance jobs for each permitted aircraft on the current fleet page. Staff notes, costs and cancelled jobs are excluded.
- Horizon adds a guest checklist and optional rank preview on the homepage and registration page. Choose a country explicitly. The browser's detected time zone is applied only when selected. The native registration handler, validation, captcha and approval policy remain in place. New pilots without a booking or flights see setup and fleet access links on the dashboard.

**Flight operations**

- Flight search maps the current results page. Time-band recommendations have a separate map for local aircraft. Direct airport connections are illustrative. Dashed sectors are free route ideas. Opening the map requests OpenStreetMap tiles and does not send the flight record to the tile service.
- A progress strip follows bookings and tracked flights through planning, cargo, gates and the live map. Airport pages show up to six permitted aircraft with reasons for restrictions and a link to the fleet search.
- The live map uses the existing phpVMS refresh cycle. Filter the flight table by identifier, aircraft or station. Airport counts reflect matching flights. The map continues tracking all aircraft.
- SimBrief uses the native phpVMS generator. Horizon adds a live loading and fuel settings summary, saved fuel figures and briefing METARs. Actual generation requires the airline's SimBrief configuration.
- OpenSimAcars reads the named columns in each recording. Select a phase and play or scrub timed samples to inspect height, indicated airspeed and vertical speed. Lines break at missing values and intervals over five seconds. The owner report shows simulated cabin comments when a passenger review exists.

**Connected pilot pages**

- Open a station from the profile to see its weather, map, files and arriving and departing flights. Search scheduled departures or review a jumpseat fare and free route for that station. Navigation alone never books travel.
- Flight details use the same reservation and saved briefing checks as the dashboard. A booked leg links to its cargo planner and the gate board when available. SimBrief pages retain the phpVMS forms and link back to the flight.
- Open a report you own to see links to existing cabin reviews and ACARS recordings. Another pilot's profile and report omit these personal shortcuts.
- Filter downloads, pilots or reports on the current page. Use the live map in full screen when supported. Related tools follow the installed modules. The active exam screen omits these shortcuts.

When updating an existing installation, back up any Horizon customizations and update the Horizon Blade files along with OpenSimThemes. The phpVMS application and bundled themes require no edits.

**Logo and navigation**. In Pilot themes open **Logo & navigation**. Choose a sidebar or a horizontal top bar, enter the displayed airline name and upload a PNG, JPEG or WebP logo up to 256 KB and 2048 × 2048 pixels. The top bar moves overflow links into More. Both layouts use a collapsible menu on small screens. Leave the airline name blank for the site's configured name.

Use the arrows to reorder links, replace labels, hide entries or add shortcuts to local paths or HTTPS URLs. Choose guests, pilots or everyone for each shortcut. Save the menu separately from branding. Page and module visibility rules still apply. A hidden menu item does not restrict direct URL access. Administration, language selection and logout stay available. Restore original menu removes shortcuts and label changes while keeping the logo, colours and layout. Navigation settings stay local when sharing a colour preset.

**Upgrading an existing Horizon installation**. Back up your Horizon folder, update OpenSimThemes and copy the new Horizon templates over the matching files under `resources/views/layouts/horizon`. Merge any local template customizations and clear compiled views. Seven and Beta remain unchanged.

**Manual install**. Copy `modules/OpenSimThemes/Resources/themes/horizon` into `resources/views/layouts/horizon` or extract the Horizon ZIP into the phpVMS root. Open phpVMS settings to refresh the theme list. The standalone layout uses the default palette when the manager is disabled. Layout files are independent copies. Back them up and update them separately when upgrading the suite.

**Other layouts**. Stage only trusted, reviewed Blade templates in `storage/app/opensim/theme-packages/<name>/`. Use a matching lowercase theme name in `theme.json`, with `app.blade.php` beside it. Include only Blade files and theme.json. Install required assets separately. Refresh the manager, install and activate. Existing folders are protected against replacement. Third-party layouts retain their own styling.

### Cron health

Open **OpenSim Suite → Cron health** at `/admin/opensim/crons`. Configure one hosting job to run `php artisan schedule:run` every minute in the phpVMS root. Use a PHP CLI with the same extensions as the website, including for spawned commands. Use `php artisan schedule:list` to check registration.

The heartbeat becomes overdue after three minutes. Each stock command and enabled suite job has its own threshold, last start, success and failure in UTC. New jobs show **Not observed** until they run. A successful outer command does not guarantee its children or external services succeeded. Review failed or overdue jobs in the Laravel and hosting logs. The page observes stock Artisan tasks and registered suite jobs, excluding unrelated system jobs and standalone cron scripts. Keep `storage/app/opensim/health` writable by both CLI and web PHP and shared between nodes.

### Guided installation

Start from an installed phpVMS 7.0.13 site and back up the database, modules, layouts and private storage. Extract the combined suite into `modules/`, run `php artisan cache:clear`, then enable OpenSimCore and the features you need. Disable corresponding legacy providers before enabling replacements.

Open **Admin → OpenSim Suite → Setup guide** at `/admin/opensim/setup`. The five steps review the host, installed modules, database, layout and scheduler. The guide checks enabled dependencies, installed manifest versions and recorded file hashes. An optional module may be absent. Unmanaged sources require manual updates.

1. Run `php artisan opensim:setup` in the phpVMS root. Exit 0 means no pending suite migrations, 2 means migrations are pending and 1 indicates a blocker or error.
2. Review warnings, confirm the database backup and run `php artisan opensim:setup --apply`. This passes only enabled suite migration directories to Laravel. Recheck after completion. Stock migrations must already be complete.
3. In Pilot themes, check the Seven parent, install Horizon and activate it separately. The theme manager compares the installed files to the bundled layout and can restore missing files. It preserves existing templates including customized files. Review differences manually after upgrading or restoring a module.
4. Configure one minute scheduler, check Cron health and verify pilot access before enabling automatic patch installation.

### Managed updates

Open **OpenSim Suite → Updates** at `/admin/opensim/updates`. The update worker runs hourly at minute 17 and checks daily by default. **Check now** or `php artisan opensim:updates --check` checks without applying a patch. Automatic installation starts off. Queue an individual verified patch or opt into automatic installation. The worker defers installation during active flights.

Install from matching suite ZIP packages including each module's `opensim-package.json`. Enable PHP ZIP, trusted HTTPS certificates and write access to the installed modules and private `storage/app/opensim/updates` directory. Only use automatic installation on a single writable deployment. Keep independent backups. Enabling installs trusts the official GitHub repository and its release asset SHA-256 metadata, without a separate code signature.

The worker updates installed modules only. It rejects local edits to managed files, changed file lists, host target changes, provider, route or database changes, and upgrades outside the current major/minor line. Install those upgrades manually. The worker backs up changed files before replacing them and attempts rollback on write errors. For a successful patch with a restore receipt, select **Queue rollback**. Automatic installs turn off. The next worker run verifies the receipt, previous file hashes and installed versions of the changed files, and defers while a flight is active. Cancel the request from Updates before it runs. The restore covers the last managed module patch only. Database records, published layouts and unrelated files stay unchanged. Older backups without a receipt require manual restoration.

If interrupted, stop the worker and put the site into maintenance mode. Restore the matching `backup-*` directory contents over `modules/`, clear compiled views and restart long-lived PHP processes before reopening.

For maintainers, keep versions aligned in `suite.json` and `modules/OpenSimCore/Config/catalogue.json`. Publish the full build as `OpenSim-Suite.zip` on a stable GitHub release tagged `vX.Y.Z`. Source archives and prereleases cannot be installed by the worker.

### Optional integrations

Install the matching Core and feature versions together. Enable the partners you need and run their migrations. Go to **Admin → OpenSim Suite → Optional integrations** at `/admin/opensim`. Connected means the modules registered their services. It does not certify the availability of aircraft data, completed bookings or a working scheduler.

| Feature | Optional partner | Benefit |
| --- | --- | --- |
| Loadsheet | Hangar | Warn when a load exceeds the configured cabin size |
| Loadsheet | Standplan | Show the pilot's gate pair alongside the booking |
| Charter | Hangar | Cap passenger capacity by configured seats and use reference weight when stock weight is missing |
| Deadhead | Operations | Apply jumpseat points costs |
| Reposition | Operations | Apply aircraft transfer points costs |
| Roster | Operations | Reconcile assignment points on completion and reversal |
| Challenges | Operations | Reconcile event points when progress changes |
| Logbook | Operations | Show points per accepted report |

Travel records its points event in the same transaction as the journal and movement. Operations reconciles after commit. Keep phpVMS hourly tasks running for retries. Trips taken without an active points connection are excluded from later deductions. Before updating, review older unsynced receipts with no recorded points event separately.

### Travel and charters

Install the matching Core before updating Dispatch or installing any of these three modules. Disable the corresponding legacy provider first. Each new module requires only Core. Apply the migrations before serving requests. Configure tariffs in JumpSeat Travel and Aircraft Transfers. Paid movements require funded pilot and airline journals in the configured currency. For new fleets without accepted fuel records, choose a fixed or free transfer policy. Quotes last five minutes. Each successful confirmation records one movement and its payment references. Install OpenSimOperations to enable points.

Under Charter management → Runways, enter runway directions from your own permitted simulator data at two or more phpVMS airports. The package ships no airport or runway dataset. Configure active subfleet fares, check the aircraft range and screening profiles and use Generate or Create mission. The aircraft must be parked at the origin. Automatic replenishment uses the phpVMS hourly event and requires an administrator account. Set the target to zero to stop it. The screening rules are simulation estimates. Charter contract values are descriptive and do not post a payout. The pilot reservation uses stock bids, and completion requires an accepted report matching the pilot, assigned aircraft, flight and airports.

### Final feature ports

Back up the database and storage before testing an upgrade. Install Core first. Disable JetsGoTheme, VAEvents and JetsGoAcars before enabling their respective replacements, and select the default theme. The names of legacy database tables are retained. Run migrations before opening the boards or enabling the scheduler. Do not run both versions of a feature together.

* **Operations** uses /operations and /admin/opensim-operations. Automatic starts are off on fresh installations. Review inherited settings and aircraft programs before authorizing airline charges. Hourly processing signs off elapsed work, checks aircraft and retries pending points. Manual cancellation refunds the original journal. Imported bases and programs are retained. The new board covers common decisions and does not reproduce every legacy configuration screen or the old points appeal UI.
* **Challenges** uses /challenges and /admin/opensim-challenges. Enter an ordered sequence of phpVMS airport codes for a tour or a single pair for a group flight. Progress counts accepted submissions within the UTC window after registration. Rejected reports reverse progress. Review already granted stock awards manually, since an award might have another source. Archive and recreate to change a published itinerary.
* **ACARS** uses /admin/opensim-acars and preserves /api/v1/acars and /acars/debrief/{id}. Adapted from OpenSim-ACARS-phpVMS revision cbdd3b2. The standalone updater is excluded to avoid installing the other package over this port. Carry over the branding settings through the new admin screen. Seed templates and explicitly enable the intended rules. Tracking requires a matching booking and an eligible aircraft. The compatibility airport pack contains the operator's phpVMS airport records only. Use records authorized for distribution. No hosted AIRAC, procedures or scenery files are supplied. Pilot scenery inventory and an optional geometry provider are separate. Verify a desktop flight from start through debrief on staging before switching pilots.

The combined development ZIP is for manual extraction into the phpVMS modules directory. Use individual ZIPs for the uploader. Generate the [Wiki](https://github.com/aorly/OpenSim-Suite/wiki) guides, module index and complete Blade reference from a committed revision with `python tools/build_wiki.py NEW_EMPTY_DIRECTORY`. Review the output before publishing. The installed modules still require their original Blade files. `suite.json` records the feature migration status and `compatibility.json` contains the current source audit.

## Development checks

Run these commands from this repository, with the original airline source and a separate pristine phpVMS source tree available locally:

```text
python tools/audit.py --repo PATH_TO_AIRLINE_SOURCE --stock PATH_TO_STOCK_PHPVMS --output compatibility.json
php tests/core.php PATH_TO_STOCK_PHPVMS
php tests/features.php PATH_TO_STOCK_PHPVMS
php tests/integrations.php PATH_TO_STOCK_PHPVMS
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimDeadhead
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimReposition
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimCharter
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimOperations
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimChallenges
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimAcars
python tools/test_packaging.py
python tools/build.py --output NEW_FOUNDATION_ZIP_PATH
python tools/build.py --module OpenSimCrewlink --output NEW_CREWLINK_ZIP_PATH
```

The PHP checks need the stock project's installed Composer dependencies and PDO SQLite. They cover provider boot, isolated database fixtures, feature migrations, route metadata, ownership, award rollback, cabin idempotency, ledger failure rollback, charter booking, runway checks and Blade compilation. They do not prove a complete HTTP/MySQL installation or visual compatibility. Packages contain a single module directory compatible with the standard phpVMS uploader; install OpenSimCore first. The packaging command never overwrites existing archives. Use python tools/build.py --full-suite --output NEW_SUITE_ZIP_PATH for the combined development archive.

Preserve original source and asset notices. The migration inventory is not a blanket redistribution licence. Do not copy production data, credentials, navigation databases or unrelated modules into this package.


## Stock installation check (12 December 2026)

Tested with unmodified phpVMS 7.0.13, the default Blade theme, PHP 8.3 and a separate MySQL 8.0.44 database. The test used seeded demo data and synthetic flight records.

1. Install the stock application and run its migrations. Extract the combined archive into modules, clear the application cache, enable OpenSimCore first and enable the feature modules. Run `php artisan migrate --force` and check that a second run has no pending migrations. The test schema grew from 60 to 121 tables.
2. Sign in and open **OpenSim** in the pilot menu. This single link groups enabled tools at `/opensim`. Edge checks passed on 41 pages at 1366 px and 21 pilot pages at 390 px. A pilot could not access the 20 tested admin pages.
3. Create and join a challenge. Submit and retry a synthetic ACARS flight, then approve, reject and reapprove it. One report and trace remained. Points and challenge progress moved from 212 and 100% to zero and back without duplication.
4. Exercise hourly jobs and charter generation. Missing runway data prevented generation. Synthetic runway and aircraft records enabled ten charters.
5. Reinstall the package over the populated test site and rerun migrations. The report, trace, challenge and points survived.

These checks cover the CLI installation and selected workflows. The browser installer, live simulator flight, production schema upgrade and remaining feature-specific forms still need separate testing. External weather requests failed certificate validation on the test host. TLS verification stayed enabled.
