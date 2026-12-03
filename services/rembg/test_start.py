"""Tests for start.py (no packages needed)."""

import os
import tempfile
import unittest

import start


class VenvPythonTest(unittest.TestCase):
    def test_windows_uses_scripts_folder(self):
        self.assertEqual(start.venv_python("v", windows=True), os.path.join("v", "Scripts", "python.exe"))

    def test_mac_and_linux_use_bin_folder(self):
        self.assertEqual(start.venv_python("v", windows=False), os.path.join("v", "bin", "python"))


class NeedsInstallTest(unittest.TestCase):
    def setUp(self):
        self.folder = tempfile.TemporaryDirectory()
        self.stamp = os.path.join(self.folder.name, "stamp")

    def tearDown(self):
        self.folder.cleanup()

    def test_installs_when_nothing_was_installed(self):
        self.assertTrue(start.needs_install(self.stamp, wanted="abc"))

    def test_skips_when_requirements_are_unchanged(self):
        with open(self.stamp, "w", encoding="utf-8") as f:
            f.write("abc\n")
        self.assertFalse(start.needs_install(self.stamp, wanted="abc"))

    def test_installs_again_when_requirements_changed(self):
        with open(self.stamp, "w", encoding="utf-8") as f:
            f.write("old")
        self.assertTrue(start.needs_install(self.stamp, wanted="abc"))


if __name__ == "__main__":
    unittest.main()
