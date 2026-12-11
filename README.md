# OpenSim Suite — development foundation

Standard phpVMS first. React optional. No AIRAC module or navigation dataset bundled.

This is **not the full suite**. OpenSimCore and seven feature ports are available for development testing. The remaining 9 feature entries in `suite.json` still require migration. Production installation is not yet validated.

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

These ports use phpVMS's `app`/`admin.app` layouts. No JetsGo theme files, operator assets or core patches are required by these seven modules. Existing operational table names are retained; legacy modules must be disabled before enabling their replacements. Rollback deliberately preserves historical data. Academy configuration starts empty, and passing an exam only grants an explicitly linked, active type rating.

Install the updated Core before adding Standplan or Loadsheet. Run the module migrations. In Admin → Gate assignments, configure open gates at both airports. A booking with no known aircraft category can only use unrestricted gates. Standplan reserves both ends for up to 24 hours. Newly assigned gates stop blocking other bookings when their bid disappears. Existing legacy rows keep their original expiry rules.

Loadsheet works independently of Standplan and displays its gates when available. Choose an existing bid, enter the load and fuel in kilograms and calculate or save. Saving creates a historical snapshot with simulated freight details. Reference weights are estimates for simulation. Unknown types show payload only. The planner makes no changes to bids or pilot reports.

This repository is independent of the ACARS module. Architecture and migration instructions are intended for this repository's Wiki; the draft pages have not been published. `suite.json` records the feature migration status and `compatibility.json` contains the current source audit.

## Development checks

Run these commands from this repository, with the original airline source and a separate pristine phpVMS source tree available locally:

```text
python tools/audit.py --repo PATH_TO_AIRLINE_SOURCE --stock PATH_TO_STOCK_PHPVMS --output compatibility.json
php tests/core.php PATH_TO_STOCK_PHPVMS
php tests/features.php PATH_TO_STOCK_PHPVMS
python tools/test_packaging.py
python tools/build.py --output NEW_FOUNDATION_ZIP_PATH
python tools/build.py --module OpenSimCrewlink --output NEW_CREWLINK_ZIP_PATH
```

The PHP checks need the stock project's installed Composer dependencies and PDO SQLite. They cover provider boot, isolated database fixtures, feature migrations, route metadata, ownership, award rollback, cabin idempotency and Blade compilation. They do not prove a complete HTTP/MySQL installation or visual compatibility. Packages contain a single module directory compatible with the standard phpVMS uploader; install OpenSimCore first. The packaging command never overwrites existing archives. `--full-suite` remains intentionally rejected.

Preserve original source and asset notices. The migration inventory is not a blanket redistribution licence. Do not copy production data, credentials, navigation databases or unrelated modules into this package.
