"""Build the Suite wiki in a fresh directory from a committed revision."""
import json
from pathlib import Path
import re
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
REPO = "https://github.com/aorly/OpenSim-Suite"
WIKI = REPO + "/wiki/"


def git(*args):
    return subprocess.check_output(["git", *args], cwd=ROOT).decode("utf-8")


def link(label, page):
    return f"[{label}]({WIKI}{page})"


def main(out):
    rev = git("rev-parse", "HEAD").strip()
    blob = f"{REPO}/blob/{rev}/"
    paths = git("ls-tree", "-r", "--name-only", rev).splitlines()

    def source(path):
        return git("show", rev + ":" + path).replace("\r\n", "\n")

    pages = {}

    def add(name, body):
        if name.casefold() in {key.casefold() for key in pages}:
            raise ValueError(name)
        pages[name] = body.strip() + "\n"

    readme = source("README.md")
    overview, checks = readme.split("## Development checks", 1)
    checks, results = checks.split("## Stock installation check", 1)
    table, guide = overview.split("These ports use", 1)
    summaries = dict(re.findall(r"^\| (OpenSim\w+) \| (.+) \|$", table, re.M))
    catalog = json.loads(source("suite.json"))
    features = {item["module"]: item for item in catalog["modules"]}
    if set(features) | {"OpenSimCore"} != set(summaries):
        raise ValueError("Update the module descriptions in README.md")
    guide, rest = guide.split("### Optional integrations", 1)
    optional, travel = rest.split("### Travel and charters", 1)
    add("Optional-integrations", optional)
    guide += link("Optional integrations", "Optional-integrations") + "\n\n### Travel and charters" + travel
    add("Installation", f"""
## Install on stock phpVMS 7.0.13

1. Start on a staging copy. Back up the database, module files and storage together.
2. Use the individual ZIPs with the module uploader or extract the combined ZIP into `modules/`. Check that `modules/OpenSimCore/module.json` exists.
3. Disable each legacy counterpart before enabling its replacement. See the [migration guide]({WIKI}Migration).
4. Run `php artisan cache:clear`, enable OpenSimCore first, then enable the features you need. Run `php artisan migrate --force` from the phpVMS root.
5. Check `/admin/opensim` as an administrator. Sign in as a pilot and open **OpenSim** at `/opensim`. Check the expected tools before inviting pilots.
6. Verify scheduled work, permissions and a representative flight against the [test results]({WIKI}Stock-tests).

## Configure the modules

These ports use""" + guide.split("The combined development ZIP")[0].rstrip())
    add("Development", checks.strip() + f"""

### Refresh the Wiki

Run `python tools/build_wiki.py NEW_EMPTY_DIRECTORY` after committing source changes. Review the generated Markdown before copying it into the Wiki checkout. Preserve unrelated pages. Review renamed or retired templates separately.

[Full README]({blob}README.md) · [Compatibility audit]({blob}compatibility.json)
""")
    add("Stock-tests", "## Stock installation check" + results)
    migration = [
        "## Migration checklist",
        "Restore a backup into staging first. Disable old providers before enabling replacements to avoid duplicate routes, jobs and writes. Compare bookings, balances, awards and report counts before and after the switch. Rollback preserves historical rows. Restore the matching backup for a full reversal.",
        "The table describes source ports. A successful fresh installation does not establish compatibility with every existing database.",
        "| Previous module | Replacement | Scope |\n|---|---|---|",
    ]
    for name, item in features.items():
        migration[-1] += f"\n| `{item['legacy_id']}` | {link(name,name)} | {item.get('migration_note') or summaries[name]} |"
    add("Migration", "\n\n".join(migration) + f"\n\n[Pending checks by module]({blob}suite.json)")
    add("Architecture", f"""
## Stock phpVMS first

OpenSimCore registers shared services and exposes the pilot menu and administrator diagnostics. Feature providers load their own routes, migrations and Blade namespaces. The menu checks registered routes. Keep authorization in the route middleware and controller.

* [Core services]({REPO}/tree/{rev}/modules/OpenSimCore/Services) cover the operating calendar, bookings, pilot fleet, current flight, private flights, station distances and travel ledger.
* [Capability registry]({blob}modules/OpenSimCore/Services/CapabilityRegistry.php) connects optional providers. Check for a missing provider before using it.
* [Airport reference]({blob}modules/OpenSimCore/Services/HostAirportReference.php) uses host airport records. The suite ships without AIRAC data. Charter operators supply their own permitted runway records.

## Pilot scenery

Add this link to a signed-in pilot profile where `$user` is the displayed pilot. The partial checks ownership and route availability.

```blade
@includeIf('opensimacars::partials.scenery-link', ['profileUser' => $user])
```

[Scenery inventory]({WIKI}Blade-OpenSimAcars-partials-scenery-tab) represents a pilot's simulator scan. [Nearest stand lookup]({blob}modules/OpenSimAcars/Services/AcarsAirportGeometryService.php) uses an optional `airport.geometry` provider. Inventory alone supplies no airport shapes.

## Optional React integration

Keep stock Blade pages available. Use authenticated server endpoints for personal data and apply the same ownership checks as the Blade page. Never embed a pilot API key in browser code.
""")
    blades = [p for p in paths if p.endswith(".blade.php")]
    rows = ["| Module | Views | Purpose |", "|---|---:|---|"]
    count = 0
    for name, desc in [*summaries.items(), ("Test-layouts", "Test fixtures only. Do not install these layouts.")]:
        fixture = name == "Test-layouts"
        prefix = "tests/views/" if fixture else f"modules/{name}/Resources/views/"
        theme = "modules/OpenSimThemes/Resources/themes/horizon/"
        files = [p for p in blades if p.startswith(prefix) or (name=="OpenSimThemes" and p.startswith(theme))]
        if not files:
            raise ValueError(name)
        count += len(files)
        rows.append(f"| {link(name,name)} | {len(files)} | {desc} |")
        lines = [desc, "", link("All modules", "Blade"), ""]
        if not fixture:
            code = "\n".join(source(p) for p in paths if p.startswith(f"modules/{name}/Providers/") and p.endswith(".php"))
            ns = re.search(r"""loadViewsFrom\([^;]+,\s*['"]([\w-]+)['"]\s*\)""", code)[1]
            lines += [f"View namespace **{ns}** · [Module source]({REPO}/tree/{rev}/modules/{name})", ""]
        for path in files:
            short = ("horizon/" + path[len(theme):] if path.startswith(theme) else path[len(prefix):])[:-len(".blade.php")]
            page = "Blade-" + name + "-" + short.replace("/", "-")
            ref = short if fixture else ns + "::" + short.replace("/", ".")
            if path.startswith(theme):
                ref = "Horizon / " + short.removeprefix("horizon/").replace("/", ".")
            lines.append("- " + link(ref, page))
            body = source(path)
            fence = "`" * max([3] + [len(s)+1 for s in re.findall(r"`+",body)])
            add(page, f"""{link(name,name)} · {link("All templates","Blade")} · [Original file]({blob}{path})

`{path}`

View reference `{ref}`

{fence}blade
{body.rstrip(chr(10))}
{fence}
""")
            sample = pages[page].partition(f"{fence}blade\n")[2].rpartition(f"\n{fence}\n")[0]
            if sample != body.rstrip("\n"):
                raise ValueError(f"Code sample mismatch in {page}")
        add(name, "\n".join(lines))
    if count != len(blades):
        raise ValueError("Unclassified Blade template")
    add("Blade", f"""## Blade reference

Browse the full template source by module. The final row contains test fixtures. The application still loads its templates from each module's **Resources/views** directory. Edit the repository and regenerate these pages when templates change.

Revision [{rev[:8]}]({REPO}/commit/{rev})

""" + "\n".join(rows))
    nav = [("Home","OpenSim Suite"), ("Installation","Installation and configuration"), ("Optional-integrations","Optional integrations"), ("Migration","Migration checklist"), ("Architecture","Architecture and scenery"), ("Blade","Blade library"), ("Development","Build and test"), ("Stock-tests","Stock installation results")]
    add("_Sidebar","\n".join("- "+link(label,page) for page,label in nav))
    add("Home", table.split("| Module |")[0] + "\n" + pages["_Sidebar"].split("\n",1)[1] + "\n## Module guides and source\n\n" + "\n".join(rows[:-1]) + f"\n\n[Source repository]({REPO})")
    for page, body in pages.items():
        for target in re.findall(r"\]\("+re.escape(WIKI)+r"([^)]+)\)",body):
            if target not in pages:
                raise ValueError((page,target))
    out.mkdir(parents=True, exist_ok=True)
    if any(out.iterdir()):
        raise ValueError("Use an empty output directory")
    for page, body in pages.items():
        (out / (page+".md")).write_bytes(body.encode("utf-8"))
    print(f"{len(pages)} pages, {count} templates, {len(summaries)} modules at {rev[:8]}")


if __name__ == "__main__":
    main(Path(sys.argv[1]))
