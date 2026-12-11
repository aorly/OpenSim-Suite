"""Read-only portability inventory. No source, secrets or datasets are copied."""
import argparse
import hashlib
import json
import re
from pathlib import Path


def audit(root, stock, manifest):
    result = {'schema': 1, 'target': manifest['target'], 'modules': [],
              'limits': 'Static source references only; not a runtime or license certification.'}
    for module in manifest['modules']:
        base = root / 'modules' / module['legacy_id']
        if not base.is_dir():
            raise ValueError('Module source missing: ' + module['legacy_id'])
        findings, sources = [], {}
        references = set()
        for path in sorted(base.rglob('*')):
            if not path.is_file() or path.suffix not in {'.php', '.json', '.js'}:
                continue
            data = path.read_bytes()
            relative = path.relative_to(root).as_posix()
            sources[relative] = hashlib.sha256(data).hexdigest()
            source = data.decode('utf-8-sig', errors='replace')
            # PHP grouped imports may span lines; resolve members before the line scan.
            for group in re.finditer(r'use\s+(App\\(?:Services|Support|Models)\\[A-Za-z0-9_\\]*)\{([^}]+)\}', source):
                for member in group.group(2).split(','):
                    service = group.group(1) + re.split(r'\s+as\s+', member.strip())[0]
                    candidate = stock / (service.replace('App\\', 'app/', 1).replace('\\', '/') + '.php')
                    if not candidate.is_file():
                        findings.append({'file': relative, 'line': source.count('\n', 0, group.start()) + 1,
                                         'kind': 'non-stock-class', 'target': service})
            for number, line in enumerate(data.decode('utf-8-sig', errors='replace').splitlines(), 1):
                for dep in re.findall(r'Modules\\([A-Za-z0-9_]+)\\', line):
                    if dep != module['legacy_id']:
                        references.add(dep)
                        findings.append({'file': relative, 'line': number, 'kind': 'module-reference', 'target': dep})
                for service in re.findall(r'App\\(?:Services|Support|Models)\\[A-Za-z0-9_\\]+', line):
                    if service.endswith('\\'):
                        continue
                    candidate = stock / (service.replace('App\\', 'app/', 1).replace('\\', '/') + '.php')
                    if not candidate.is_file():
                        findings.append({'file': relative, 'line': number, 'kind': 'non-stock-class', 'target': service})
                if re.search(r"route\(['\"]jetsgo\.", line):
                    findings.append({'file': relative, 'line': number, 'kind': 'operator-route'})
                if 'jetsgotheme::' in line or 'Theme::' in line or re.search(r'\bDT_[A-Za-z_]+\(', line):
                    findings.append({'file': relative, 'line': number, 'kind': 'theme-coupling'})
                if re.search(r'jetsgoportugal\.pt|/home/jetsgo', line, re.I):
                    findings.append({'file': relative, 'line': number, 'kind': 'operator-specific-location'})
        result['modules'].append({**module, 'source_files': len(sources),
                                  'source_fingerprint': hashlib.sha256(json.dumps(sources, sort_keys=True).encode()).hexdigest(),
                                  'detected_modules': sorted(references), 'findings': findings})
    return result


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--repo', required=True, type=Path)
    parser.add_argument('--stock', required=True, type=Path)
    parser.add_argument('--output', required=True, type=Path)
    args = parser.parse_args()
    if not (args.stock / 'composer.json').is_file():
        raise SystemExit('A stock phpVMS source tree is required.')
    manifest = json.loads((Path(__file__).parents[1] / 'suite.json').read_text())
    report = audit(args.repo, args.stock, manifest)
    args.output.parent.mkdir(parents=True, exist_ok=True)
    args.output.write_text(json.dumps(report, indent=2) + '\n', encoding='utf-8')
    for module in report['modules']:
        print(module['legacy_id'], module['source_files'], 'files;', len(module['findings']), 'review findings')
