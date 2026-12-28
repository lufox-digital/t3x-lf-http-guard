# SPDX-License-Identifier: GPL-2.0-or-later
# SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
"""README, SECURITY and CONTRIBUTING link to the published manual. When a page, a label or an option gets another name, such a link fails only online."""
import json
from pathlib import Path
import re
import unittest

ROOT = Path(__file__).resolve().parents[2]
SOURCES = {'en-us': ROOT / 'Documentation', 'de-de': ROOT / 'Documentation/Localization.de_DE'}
ENGLISH = [page for page in SOURCES['en-us'].rglob('*.rst') if SOURCES['de-de'] not in page.parents]
PACKAGE = json.loads((ROOT / 'composer.json').read_text())['name']
PUBLISHED = f'https://docs.typo3.org/p/{PACKAGE}/'
PERMANENT = f'https://docs.typo3.org/permalink/{PACKAGE}:'
# An apostrophe ends an address only where it closes a quotation, as in href='...'.
ADDRESS = r'((?:[^\s)>"\'`]|\'(?=[^\s>]))*)'
TARGET = re.compile(r'main/(en-us|de-de)/(?:([\w/-]+)\.html)?(?:#([\w-]+))?')


def anchors(page):
    """The labels of a page and the names of its options. The anchor of a mere heading changes with its text and does not count."""
    source = page.read_text(encoding='utf-8')
    return {*re.findall(r'(?m)^\.\. _([\w-]+):$', source), *(f'confval-{name.lower()}' for name in re.findall(r'(?m)^ +:name: ([\w-]+)$', source))}


def dead_links(text, language):
    """The links into the manual without a target in its sources. Only the two start pages may be in the other language."""
    dead = []
    for link in re.findall(re.escape(PUBLISHED) + ADDRESS, text):
        target = TARGET.fullmatch(link)
        name = target and (target[2] or 'Index')
        page = target and SOURCES[target[1]] / f'{name}.rst'
        if not page or not page.is_file() or name != 'Index' and target[1] != language or target[3] and target[3] not in anchors(page):
            dead.append(link)
    for label in re.findall(re.escape(PERMANENT) + ADDRESS, text):
        # A permanent link names no page and always leads to the English manual.
        if language != 'en-us' or not any(label in anchors(page) for page in ENGLISH):
            dead.append(label)
    return dead


def source_links(text):
    """The links to the sources of the manual: inline, by reference, in HTML or as an absolute address. A file name without a link does not count."""
    return re.findall(r'(?:\]\(\s*<?|\]:\s*<?|href=["\']?|https?://)([^\s)>"]*Documentation/[^\s)>"]*\.rst)', text)


class ManualLinksTest(unittest.TestCase):
    def test_every_link_into_the_published_manual_has_a_target(self):
        for document in ('README', 'SECURITY', 'CONTRIBUTING'):
            for name, language in ((f'{document}.md', 'en-us'), (f'{document}.de.md', 'de-de')):
                text = (ROOT / name).read_text(encoding='utf-8')
                with self.subTest(document=name):
                    self.assertIn(f'{PUBLISHED}main/{language}/', text)
                    self.assertEqual([], dead_links(text, language))

    def test_readme_and_security_do_not_lead_to_the_sources(self):
        """GitHub prints their option lists, included examples and cross-references as source text. The README only names the folder."""
        for name in ('README.md', 'README.de.md', 'SECURITY.md', 'SECURITY.de.md'):
            with self.subTest(document=name):
                sources = source_links((ROOT / name).read_text(encoding='utf-8'))
                self.assertLessEqual(set(sources), {'Documentation/Index.rst', 'Documentation/Localization.de_DE/Index.rst'})

    def test_a_dead_link_is_found(self):
        good = ('main/en-us/', 'main/en-us/#http-guard-start', 'main/de-de/', 'main/de-de/Index.html', 'main/en-us/Security/Index.html',
                'main/en-us/Security/Index.html#security-versions', 'main/en-us/Security/Index.html#security',
                'main/en-us/Adr/ADR-0022-LufoxNames.html#adr-0022-consequences', 'main/en-us/Configuration/Options.html#confval-resolver-statichosts')
        dead = ('', 'main/', 'main/en-us/#former-label', 'main/en-us/Security/', 'main/en-us/Security/Index.rst', 'main/en-us/Security/Former.html',
                'main/en-us/Security/Index.html#former-label', "main/en-us/Security/Index.html#security-versions'",
                'main/en-us/Configuration/Options.html#confval-former',
                'main/de-de/Security/Index.html', '0.3/en-us/Security/Index.html')
        self.assertEqual(list(dead), dead_links(' '.join(f'[page]({PUBLISHED}{link}).' for link in (*good, *dead)), 'en-us'))
        for quote in ('"', "'"):
            with self.subTest(quote=quote):
                text = ' '.join(f'<a href={quote}{PUBLISHED}main/en-us/Security/{page}.html{quote}>page</a>' for page in ('Index', 'Former'))
                self.assertEqual(['main/en-us/Security/Former.html'], dead_links(text, 'en-us'))

    def test_a_dead_permanent_link_is_found(self):
        text = ' '.join(f'[page]({PERMANENT}{label}).' for label in ('security-versions', 'confval-mode', 'former-label'))
        self.assertEqual(['former-label'], dead_links(text, 'en-us'))
        self.assertEqual(['security-versions', 'confval-mode', 'former-label'], dead_links(text, 'de-de'))

    def test_a_link_to_the_sources_is_found_in_every_form(self):
        file = 'Documentation/Security/Index.rst'
        for link in (f'[page]({file}#security)', f'[page](./{file})', f'[page](<{file}>)', f'[page](\n{file})', f'[page]: {file}', f'[page]:\n  {file}',
                     f'<a href="{file}">', f"<a href='{file}'>", f'<a href={file}>',
                     f'[page](https://github.com/lufox-digital/t3x-lf-http-guard/blob/main/{file})', f'https://example.org/{file}'):
            with self.subTest(link=link):
                self.assertEqual(1, len(source_links(link)))
        self.assertEqual([], source_links(f'The file `{file}` and {file} (without a link).'))


if __name__ == '__main__':
    unittest.main()
