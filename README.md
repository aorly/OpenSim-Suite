# OpenSim Suite — development foundation

Standard phpVMS first. React optional. No AIRAC module or navigation dataset bundled.

This is **not the full suite**. Only OpenSimCore is packaged. The 16 feature modules in `suite.json` are a migration inventory and remain unported; installation on a production airline is not yet validated.

This repository is independent of the ACARS module. Architecture and migration instructions are intended for this repository's Wiki; the draft pages have not been published. `suite.json` records the feature migration status and `compatibility.json` contains the current source audit.

## Development checks

Run these commands from this repository, with the original airline source and a separate pristine phpVMS source tree available locally:

```text
python tools/audit.py --repo PATH_TO_AIRLINE_SOURCE --stock PATH_TO_STOCK_PHPVMS --output compatibility.json
php tests/core.php PATH_TO_STOCK_PHPVMS
python tools/test_packaging.py
python tools/build.py --output NEW_FOUNDATION_ZIP_PATH
```

The PHP check needs the stock project's installed Composer dependencies. It verifies provider boot and focused contracts, not a database-backed installation. The packaging command never overwrites existing archives. `--full-suite` is intentionally rejected.

Preserve original source and asset notices. The migration inventory is not a blanket redistribution licence. Do not copy production data, credentials, navigation databases or unrelated modules into this package.
