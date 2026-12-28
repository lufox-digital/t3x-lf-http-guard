# SPDX-License-Identifier: GPL-2.0-or-later
# SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
"""README and SECURITY link to the published manual. When a page or a label gets another name, such a link fails only online."""
import json
from pathlib import Path
import re
import unittest

ROOT = Path(__file__).resolve().parents[2]
SOURCES = {'en-us': ROOT / 'Documentation', 'de-de': ROOT / 'Documentation/Localization.de_DE'}
PUBLISHED = f"https://docs.typo3.org/p/{json.loads((ROOT / 'composer.json').read_text())['name']}/"
TARGET = re.compile(r'main/(en-us|de-de)/(?:([\w/]+)\.html(?:#([\w-]+))?)?')


def dead_links(text, language):
    """The links into the manual without a target in its sources. Only the two start pages may be in the other language."""
    dead = []
    for link in re.findall(re.escape(PUBLISHED) + r'[^\s)>"\'`]*', text):
        target = TARGET.fullmatch(link.removeprefix(PUBLISHED))
        page = target and SOURCES[target[1]] / f"{target[2] or 'Index'}.rst"
        if not page or not page.is_file() or target[2] and target[1] != language \
                or target[3] and f'\n.. _{target[3]}:\n' not in page.read_text(encoding='utf-8'):
            dead.append(link.removeprefix(PUBLISHED))
    return dead


class ManualLinksTest(unittest.TestCase):
    def test_every_link_into_the_published_manual_has_a_target(self):
        for name, language in (('README.md', 'en-us'), ('README.de.md', 'de-de'), ('SECURITY.md', 'en-us'), ('SECURITY.de.md', 'de-de')):
            text = (ROOT / name).read_text(encoding='utf-8')
            with self.subTest(document=name):
                self.assertGreater(text.count(f'{PUBLISHED}main/{language}/'), 5)
                self.assertEqual([], dead_links(text, language))

    def test_a_dead_link_is_found(self):
        good = ('main/en-us/', 'main/de-de/', 'main/en-us/Security/Index.html', 'main/en-us/Security/Index.html#security-versions')
        dead = ('', 'main/', 'main/en-us/Security/', 'main/en-us/Security/Index.rst', 'main/en-us/Security/Former.html',
                'main/en-us/Security/Index.html#former-label', 'main/de-de/Security/Index.html', '0.3/en-us/Security/Index.html')
        self.assertEqual(list(dead), dead_links(' '.join(f'[page]({PUBLISHED}{link}).' for link in (*good, *dead)), 'en-us'))


if __name__ == '__main__':
    unittest.main()
