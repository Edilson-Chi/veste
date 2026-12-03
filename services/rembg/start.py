"""bg remover: set up (first time only) and start, with one command.

From the project root, on Windows, Mac or Linux:

    python services/rembg/start.py

The first run makes services/rembg/.venv and installs requirements.txt into
it, then server.py downloads the AI model. Later runs skip straight to
starting. If requirements.txt changes after a git pull, it installs again.
Uses only Python's standard library, so it works before anything is installed.
"""

import hashlib
import os
import subprocess
import sys
import venv

HERE = os.path.dirname(os.path.abspath(__file__))
VENV = os.path.join(HERE, ".venv")
REQUIREMENTS = os.path.join(HERE, "requirements.txt")
# Remembers which requirements.txt was installed, so a changed one installs again.
STAMP = os.path.join(VENV, "installed-requirements.sha1")


def venv_python(venv_dir=VENV, windows=os.name == "nt"):
    """Path to the Python inside the .venv folder."""
    if windows:
        return os.path.join(venv_dir, "Scripts", "python.exe")
    return os.path.join(venv_dir, "bin", "python")


def requirements_hash(path=REQUIREMENTS):
    with open(path, "rb") as f:
        return hashlib.sha1(f.read()).hexdigest()


def needs_install(stamp=STAMP, wanted=None):
    """True when nothing is installed yet, or requirements.txt changed since."""
    wanted = wanted or requirements_hash()
    try:
        with open(stamp, encoding="utf-8") as f:
            return f.read().strip() != wanted
    except FileNotFoundError:
        return True


def install():
    python = venv_python()
    if not os.path.exists(python):
        print("bg remover: first run, making services/rembg/.venv ...", flush=True)
        venv.create(VENV, with_pip=True)
    print("bg remover: installing packages (a few minutes the first time) ...", flush=True)
    subprocess.check_call([python, "-m", "pip", "install", "-q", "-r", REQUIREMENTS])
    with open(STAMP, "w", encoding="utf-8") as f:
        f.write(requirements_hash())


def main():
    if needs_install():
        install()
    server = os.path.join(HERE, "server.py")
    try:
        return subprocess.call([venv_python(), server])
    except KeyboardInterrupt:
        return 0


if __name__ == "__main__":
    sys.exit(main())
