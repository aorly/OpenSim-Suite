"""Package only reviewed suite-owned code. Never copy a live modules directory."""
import argparse
import hashlib
import json
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def build(output, full=False, module='OpenSimCore'):
    catalogue = json.loads((ROOT / 'suite.json').read_text())
    if full:
        raise ValueError('Full suite release blocked: remaining modules have not passed migration acceptance.')
    allowed = {'OpenSimCore', 'OpenSimCrewlink', 'OpenSimAcademy', 'OpenSimCabin', 'OpenSimLogbook', 'OpenSimAtlas', 'OpenSimStandplan', 'OpenSimLoadsheet', 'OpenSimHangar', 'OpenSimRoster', 'OpenSimDispatch', 'OpenSimDeadhead', 'OpenSimReposition', 'OpenSimCharter'}
    if module not in allowed:
        raise ValueError('Module is not in the reviewed development package allowlist.')
    packaged_catalogue = json.loads((ROOT / 'modules/OpenSimCore/Config/catalogue.json').read_text())
    if packaged_catalogue != catalogue:
        raise ValueError('Package catalogue differs from the suite manifest.')
    if output.exists():
        raise ValueError('Choose a new output file; existing artifacts are not overwritten.')
    files = {}
    for path in sorted((ROOT / 'modules' / module).rglob('*')):
        if not path.is_file():
            continue
        if path.is_symlink() or path.suffix not in {'.php', '.json'}:
            raise ValueError('Unexpected packaged file: ' + path.name)
        content = path.read_bytes()
        if b'Modules\\AiracManager' in content or b'navigraph.sqlite' in content.lower():
            raise ValueError('Excluded navigation integration in package.')
        files[path.relative_to(ROOT / 'modules').as_posix()] = content
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, 'x', zipfile.ZIP_DEFLATED) as archive:
        for name, content in files.items():
            archive.writestr(name, content)
    with zipfile.ZipFile(output) as archive:
        assert archive.testzip() is None
        assert all(archive.read(name) == content for name, content in files.items())
    return {'status': 'foundation-only' if module == 'OpenSimCore' else 'development-port', 'module': module, 'files': len(files),
            'sha256': hashlib.sha256(output.read_bytes()).hexdigest()}


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--full-suite', action='store_true')
    parser.add_argument('--module', default='OpenSimCore')
    args = parser.parse_args()
    print(json.dumps(build(args.output, args.full_suite, args.module)))
