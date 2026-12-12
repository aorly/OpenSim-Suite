import importlib.util
import tempfile
import unittest
import zipfile
from pathlib import Path

spec = importlib.util.spec_from_file_location('suite_build', Path(__file__).with_name('build.py'))
builder = importlib.util.module_from_spec(spec)
spec.loader.exec_module(builder)


class PackagingTests(unittest.TestCase):
    def test_horizon(self):
        with tempfile.TemporaryDirectory() as directory:
            target = Path(directory) / 'Horizon.zip'
            builder.build_horizon(target)
            with zipfile.ZipFile(target) as archive:
                prefix = 'resources/views/layouts/horizon/'
                self.assertIn(prefix+'theme.json', archive.namelist())
                self.assertIn(prefix+'app.blade.php', archive.namelist())
                self.assertTrue(all(name.startswith(prefix) for name in archive.namelist()))

    def test_foundation_only(self):
        with tempfile.TemporaryDirectory() as directory:
            target = Path(directory) / 'core.zip'
            result = builder.build(target)
            self.assertEqual('foundation-only', result['status'])
            with zipfile.ZipFile(target) as archive:
                self.assertTrue(all(n.startswith('OpenSimCore/') for n in archive.namelist()))
                self.assertIn('OpenSimCore/module.json', archive.namelist())
                self.assertFalse(any(n.endswith(('.sqlite', '.db', '.env')) for n in archive.namelist()))
            with self.assertRaises(ValueError):
                builder.build(target)

    def test_complete_development_bundle(self):
        with tempfile.TemporaryDirectory() as directory:
            target = Path(directory) / 'suite.zip'
            result = builder.build(target, full=True)
            self.assertEqual('development-suite', result['status'])
            with zipfile.ZipFile(target) as archive:
                self.assertEqual(18, sum(n.endswith('/module.json') for n in archive.namelist()))
                self.assertFalse(any('AiracManager/' in n or n.endswith(('.sqlite','.db','.env')) for n in archive.namelist()))

    def test_feature_packages_and_path_guard(self):
        with tempfile.TemporaryDirectory() as directory:
            for name in ['OpenSimCrewlink','OpenSimAcademy','OpenSimCabin','OpenSimLogbook','OpenSimAtlas', 'OpenSimStandplan', 'OpenSimLoadsheet', 'OpenSimHangar', 'OpenSimRoster', 'OpenSimDispatch', 'OpenSimDeadhead', 'OpenSimReposition', 'OpenSimCharter', 'OpenSimOperations', 'OpenSimChallenges', 'OpenSimAcars', 'OpenSimThemes']:
                target=Path(directory)/(name+'.zip')
                result=builder.build(target,module=name)
                self.assertEqual('development-port',result['status'])
                with zipfile.ZipFile(target) as archive:
                    self.assertIn(name+'/module.json',archive.namelist())
                    self.assertTrue(all(p.startswith(name+'/') for p in archive.namelist()))
            with self.assertRaises(ValueError):
                builder.build(Path(directory)/'invalid.zip',module='../JetsGoTheme')


if __name__ == '__main__':
    unittest.main()
