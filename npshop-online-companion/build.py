"""
Build script for NPShop Companion.

Usage:
    python build.py           # build for current platform
    python build.py --clean   # remove dist/ and build/ before building
"""

import os
import sys
import shutil
import argparse
import subprocess

DIST_DIR = os.path.join(os.path.dirname(__file__), 'dist')
BUILD_DIR = os.path.join(os.path.dirname(__file__), 'build')
SPEC_FILE = os.path.join(os.path.dirname(__file__), 'NPShopCompanion.spec')


def clean():
    for d in (DIST_DIR, BUILD_DIR):
        if os.path.exists(d):
            shutil.rmtree(d)
            print(f"Removed {d}")


def run_pyinstaller():
    cmd = [sys.executable, '-m', 'PyInstaller', '--noconfirm', SPEC_FILE]
    print("Running:", ' '.join(cmd))
    result = subprocess.run(cmd, cwd=os.path.dirname(__file__))
    if result.returncode != 0:
        print("PyInstaller failed.")
        sys.exit(result.returncode)


def package_linux():
    """Zip the dist folder for Linux."""
    out = os.path.join(DIST_DIR, 'NPShopCompanion-linux.zip')
    src = os.path.join(DIST_DIR, 'NPShopCompanion')
    if os.path.isdir(src):
        shutil.make_archive(src + '-linux', 'zip', DIST_DIR, 'NPShopCompanion')
        print(f"Linux archive: {out}")
    else:
        print("dist/NPShopCompanion not found — PyInstaller may have failed.")
        sys.exit(1)


def package_windows():
    """Zip the dist folder for Windows."""
    out = os.path.join(DIST_DIR, 'NPShopCompanion-windows.zip')
    src = os.path.join(DIST_DIR, 'NPShopCompanion')
    if os.path.isdir(src):
        shutil.make_archive(src + '-windows', 'zip', DIST_DIR, 'NPShopCompanion')
        print(f"Windows archive: {out}")
    else:
        print("dist/NPShopCompanion not found — PyInstaller may have failed.")
        sys.exit(1)


def package_macos():
    """Zip the .app bundle for macOS."""
    src = os.path.join(DIST_DIR, 'NPShopCompanion.app')
    if os.path.isdir(src):
        out_base = os.path.join(DIST_DIR, 'NPShopCompanion-macos')
        shutil.make_archive(out_base, 'zip', DIST_DIR, 'NPShopCompanion.app')
        print(f"macOS archive: {out_base}.zip")
    else:
        # fallback to directory build
        src = os.path.join(DIST_DIR, 'NPShopCompanion')
        if os.path.isdir(src):
            out_base = os.path.join(DIST_DIR, 'NPShopCompanion-macos')
            shutil.make_archive(out_base, 'zip', DIST_DIR, 'NPShopCompanion')
            print(f"macOS archive: {out_base}.zip")
        else:
            print("dist/NPShopCompanion(.app) not found — PyInstaller may have failed.")
            sys.exit(1)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--clean', action='store_true', help='Clean build artifacts before building')
    args = parser.parse_args()

    if args.clean:
        clean()

    run_pyinstaller()

    if sys.platform == 'win32':
        package_windows()
    elif sys.platform == 'darwin':
        package_macos()
    else:
        package_linux()

    print("\nBuild complete.")


if __name__ == '__main__':
    main()
