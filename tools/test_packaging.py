import importlib.util
import tempfile
import unittest
import zipfile
from pathlib import Path

spec = importlib.util.spec_from_file_location('suite_build', Path(__file__).with_name('build.py'))
builder = importlib.util.module_from_spec(spec)
spec.loader.exec_module(builder)


class PackagingTests(unittest.TestCase):
    def test_foundation_only(self):
        with tempfile.TemporaryDirectory() as directory:
            target = Path(directory) / 'core.zip'
            result = builder.build(target)
            self.assertEqual('foundation-only', result['status'])
            with zipfile.ZipFile(target) as archive:
                self.assertTrue(all(n.startswith('modules/OpenSimCore/') for n in archive.namelist()))
                self.assertFalse(any(n.endswith(('.sqlite', '.db', '.env')) for n in archive.namelist()))
            with self.assertRaises(ValueError):
                builder.build(target)

    def test_incomplete_suite_cannot_release(self):
        with tempfile.TemporaryDirectory() as directory:
            target = Path(directory) / 'suite.zip'
            with self.assertRaises(ValueError):
                builder.build(target, full=True)
            self.assertFalse(target.exists())


if __name__ == '__main__':
    unittest.main()
