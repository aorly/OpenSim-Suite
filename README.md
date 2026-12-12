# OpenSim Suite — development foundation

Standard phpVMS first. React optional. No AIRAC module or navigation dataset bundled.

This is **not the full suite**. OpenSimCore and thirteen feature ports are available for development testing. The remaining 3 feature entries in `suite.json` still require migration. Production installation is not yet validated.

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

These ports use phpVMS's `app`/`admin.app` layouts. No JetsGo theme files, operator assets or core patches are required by these thirteen modules. Existing operational table names are retained; legacy modules must be disabled before enabling their replacements. Rollback deliberately preserves historical data. Academy configuration starts empty, and passing an exam only grants an explicitly linked, active type rating.

Install the updated Core before adding Standplan or Loadsheet. Run the module migrations. In Admin → Gate assignments, configure open gates at both airports. A booking with no known aircraft category can only use unrestricted gates. Standplan reserves both ends for up to 24 hours. Newly assigned gates stop blocking other bookings when their bid disappears. Existing legacy rows keep their original expiry rules.

Loadsheet works independently of Standplan and displays its gates when available. Choose an existing bid, enter the load and fuel in kilograms and calculate or save. Saving creates a historical snapshot with simulated freight details. Reference weights are estimates for simulation. Unknown types show payload only. The planner makes no changes to bids or pilot reports.

Install the updated Core first and apply migrations before opening the new pages. Disable JetsGoFleet, JetsGoAssignments and JetsGoDispatch before enabling their respective replacements. Fleet Registry is in the admin menu. Select the owning airline, configure the subfleet and enter a registration or use the simulated OS prefix. Set opensimhangar.prefix to one or two alphanumeric characters in Laravel configuration to change automatic registrations. Loadsheet reads the saved cabin size when available.

My assignments uses eligible scheduled flights operating on the issue date. The roster links to the stock flight details page for booking. A private free-route booking cannot earn credit for a scheduled assignment. Completion and reversal run on report events and hourly recovery. Bonus points depend on a future points provider. Free Route Dispatch uses phpVMS airport records only. It opens SimBrief preparation when configured and falls back to My bookings. Gates and loads are optional.

### Travel and charters

Install the matching Core before updating Dispatch or installing any of these three modules. Disable the corresponding legacy provider first. Each new module requires only Core. Apply the migrations before serving requests. Configure tariffs in JumpSeat Travel and Aircraft Transfers. Paid movements require funded pilot and airline journals in the configured currency. For new fleets without accepted fuel records, choose a fixed or free transfer policy. Quotes last five minutes. Each successful confirmation records one movement and its payment references. Points require an optional provider.

Under Charter management → Runways, enter runway directions from your own permitted simulator data at two or more phpVMS airports. The package ships no airport or runway dataset. Configure active subfleet fares, check the aircraft range and screening profiles and use Generate or Create mission. The aircraft must be parked at the origin. Automatic replenishment uses the phpVMS hourly event and requires an administrator account. Set the target to zero to stop it. The screening rules are simulation estimates. Charter contract values are descriptive and do not post a payout. The pilot reservation uses stock bids, and completion requires an accepted report matching the pilot, assigned aircraft, flight and airports.

This repository is independent of the ACARS module. Architecture and migration instructions are intended for this repository's Wiki; the draft pages have not been published. `suite.json` records the feature migration status and `compatibility.json` contains the current source audit.

## Development checks

Run these commands from this repository, with the original airline source and a separate pristine phpVMS source tree available locally:

```text
python tools/audit.py --repo PATH_TO_AIRLINE_SOURCE --stock PATH_TO_STOCK_PHPVMS --output compatibility.json
php tests/core.php PATH_TO_STOCK_PHPVMS
php tests/features.php PATH_TO_STOCK_PHPVMS
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimDeadhead
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimReposition
php tests/features.php PATH_TO_STOCK_PHPVMS OpenSimCharter
python tools/test_packaging.py
python tools/build.py --output NEW_FOUNDATION_ZIP_PATH
python tools/build.py --module OpenSimCrewlink --output NEW_CREWLINK_ZIP_PATH
```

The PHP checks need the stock project's installed Composer dependencies and PDO SQLite. They cover provider boot, isolated database fixtures, feature migrations, route metadata, ownership, award rollback, cabin idempotency, ledger failure rollback, charter booking, runway checks and Blade compilation. They do not prove a complete HTTP/MySQL installation or visual compatibility. Packages contain a single module directory compatible with the standard phpVMS uploader; install OpenSimCore first. The packaging command never overwrites existing archives. `--full-suite` remains intentionally rejected.

Preserve original source and asset notices. The migration inventory is not a blanket redistribution licence. Do not copy production data, credentials, navigation databases or unrelated modules into this package.
