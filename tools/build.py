"""Package only reviewed suite-owned code. Never copy a live modules directory."""
import argparse
import hashlib
import json
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def build(output, full=False, module='OpenSimCore'):
    catalogue = json.loads((ROOT / 'suite.json').read_text())
    allowed = {'OpenSimCore', 'OpenSimCrewlink', 'OpenSimAcademy', 'OpenSimCabin', 'OpenSimLogbook', 'OpenSimAtlas', 'OpenSimStandplan', 'OpenSimLoadsheet', 'OpenSimHangar', 'OpenSimRoster', 'OpenSimDispatch', 'OpenSimDeadhead', 'OpenSimReposition', 'OpenSimCharter', 'OpenSimOperations', 'OpenSimChallenges', 'OpenSimAcars', 'OpenSimThemes'}
    if module not in allowed:
        raise ValueError('Module is not in the reviewed development package allowlist.')
    packaged_catalogue = json.loads((ROOT / 'modules/OpenSimCore/Config/catalogue.json').read_text())
    if packaged_catalogue != catalogue:
        raise ValueError('Package catalogue differs from the suite manifest.')
    if output.exists():
        raise ValueError('Choose a new output file; existing artifacts are not overwritten.')
    selection = [module]
    if full:
        selection = ['OpenSimCore'] + [item.get('module') for item in catalogue['modules']]
        if (set(selection) != allowed or len(selection) != len(allowed) or
                any(item['stage'] != 'ported-integration-tested' for item in catalogue['modules'])):
            raise ValueError('Unreviewed or incomplete module inventory.')
    files = {}
    for name in selection:
        directory = ROOT / 'modules' / name
        if directory.is_symlink() or not (directory / 'module.json').is_file():
            raise ValueError('Missing or linked module directory: ' + name)
        for path in sorted(directory.rglob('*')):
            if not path.is_file():
                continue
            if path.is_symlink() or path.suffix not in {'.php', '.json'}:
                raise ValueError('Unexpected packaged file: ' + path.name)
            content = path.read_bytes()
            if b'Modules\\AiracManager' in content or b'navigraph.sqlite' in content.lower():
                raise ValueError('Excluded navigation integration in package.')
            files[path.relative_to(ROOT / 'modules').as_posix()] = content
        # Record the exact reviewed files so updates can refuse local edits.
        prefix = name + '/'
        manifest = {key[len(prefix):]: hashlib.sha256(data).hexdigest()
                    for key, data in files.items() if key.startswith(prefix)}
        files[prefix + 'opensim-package.json'] = json.dumps({
            'version': catalogue['version'], 'files': manifest
        }, sort_keys=True).encode()
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, 'x', zipfile.ZIP_DEFLATED) as archive:
        for name, content in files.items():
            archive.writestr(name, content)
    with zipfile.ZipFile(output) as archive:
        assert archive.testzip() is None
        assert all(archive.read(name) == content for name, content in files.items())
    if full:
        return {'status':'development-suite', 'modules':len(selection), 'files':len(files),
                'sha256':hashlib.sha256(output.read_bytes()).hexdigest()}
    return {'status': 'foundation-only' if module == 'OpenSimCore' else 'development-port', 'module': module, 'files': len(files),
            'sha256': hashlib.sha256(output.read_bytes()).hexdigest()}


def build_horizon(output):
    root = ROOT / 'modules/OpenSimThemes/Resources/themes'
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, 'x', zipfile.ZIP_DEFLATED) as archive:
        for path in sorted((root / 'horizon').rglob('*')):
            if path.is_symlink():
                raise ValueError('Linked theme file')
            if path.is_file():
                if path.name != 'theme.json' and not path.name.endswith('.blade.php'):
                    raise ValueError('Unsupported theme file')
                archive.write(path, 'resources/views/layouts/' + path.relative_to(root).as_posix())
    return {'theme':'horizon', 'sha256':hashlib.sha256(output.read_bytes()).hexdigest()}


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--full-suite', action='store_true')
    parser.add_argument('--module', default='OpenSimCore')
    parser.add_argument('--horizon', action='store_true')
    args = parser.parse_args()
    print(json.dumps(build_horizon(args.output) if args.horizon else build(args.output, args.full_suite, args.module)))
