#!/usr/bin/env python3
"""Creates the next version: raises VERSION by one and adds the CHANGELOG.md entry.

    python scripts/release.py "First change" "Second change"

Versions go 1.0.5, 1.0.6, ... 1.0.99, then 1.1.0. It changes the two files only;
review them, then commit and tag as printed.
"""
import datetime
import pathlib
import re
import sys


def next_version(version):
    major, minor, patch = (int(n) for n in version.split('.'))
    if patch < 99:
        return f'{major}.{minor}.{patch + 1}'
    return f'{major}.{minor + 1}.0'


def main(changes, root=pathlib.Path(__file__).resolve().parent.parent):
    changes = [c.strip() for c in changes if c.strip()]
    if not changes:
        sys.exit(__doc__)
    version_file, changelog_file = root / 'VERSION', root / 'CHANGELOG.md'
    version = next_version(version_file.read_text(encoding='utf-8').strip())
    changelog = changelog_file.read_text(encoding='utf-8')
    entry = f'## {version} · {datetime.date.today():%Y-%m-%d}\n' + ''.join(f'- {c}\n' for c in changes) + '\n'
    at = re.search(r'(?m)^## ', changelog)
    position = at.start() if at else len(changelog)

    version_file.write_text(version + '\n', encoding='utf-8', newline='\n')
    changelog_file.write_text(changelog[:position] + entry + changelog[position:], encoding='utf-8', newline='\n')
    print(f'Version {version}. Next:')
    print(f'  git commit -am "Version {version}" && git tag v{version} && git push origin main v{version}')


if __name__ == '__main__':
    main(sys.argv[1:])
