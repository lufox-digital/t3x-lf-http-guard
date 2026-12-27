# SPDX-License-Identifier: GPL-2.0-or-later
# SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
"""What a release changes by hand in several files has to agree with composer.json."""
import json
from pathlib import Path
import re
import unittest

ROOT = Path(__file__).resolve().parents[2]
MANUALS = (ROOT / 'Documentation', ROOT / 'Documentation/Localization.de_DE')


class ReleaseTextsTest(unittest.TestCase):
    def setUp(self):
        self.manifest = json.loads((ROOT / 'composer.json').read_text())
        self.version = self.manifest['extra']['typo3/cms']['version']
        self.line = self.version.rpartition('.')[0]
        # The releases before 0.3 have another package name. Until 0.3.0 the pages therefore name a version that is still to come.
        self.constraint = '^' + '.'.join(map(str, max((0, 3, 0), tuple(map(int, self.version.split('.')))))).removesuffix('.0')

    def test_every_command_for_composer_permits_the_releases_with_this_name(self):
        """A caret below 1.0 permits one minor version only."""
        for manual in MANUALS:
            page = (manual / 'Installation/Index.rst').read_text()
            with self.subTest(manual=str(manual.relative_to(ROOT))):
                self.assertIn(f"composer require {self.manifest['name']}:{self.constraint}\n", page.partition('.. _installation-composer:')[2].partition('\n.. _')[0])
                self.assertIn(f':literal:`{self.constraint}`', page.partition('.. _installation-update:')[2].partition('\n.. _')[0])
                self.assert_the_switch_never_leaves_a_project_without_the_guard((manual / 'Installation/Renaming.rst').read_text())
        for page in [*ROOT.glob('*.md'), *(ROOT / 'Documentation').rglob('*.rst')]:
            with self.subTest(page=str(page.relative_to(ROOT))):
                self.assertLessEqual(set(re.findall(rf"{self.manifest['name']}:(\^[\d.]+)", page.read_text())), {self.constraint})

    def test_the_page_about_the_switch_names_the_requirement_of_an_extension_for_this_line(self):
        """An extension that requires another minor version conflicts with the commands on the same page."""
        line = '.'.join(map(str, max((0, 3), tuple(map(int, self.line.split('.'))))))
        key = self.manifest['extra']['typo3/cms']['extension-key']
        for manual in MANUALS:
            page = (manual / 'Installation/Renaming.rst').read_text()
            with self.subTest(manual=str(manual.relative_to(ROOT))):
                self.assertEqual({f'^{line}'}, set(re.findall(rf'"{self.manifest["name"]}": "([^"]+)"', page)))
                self.assertEqual({f'{line}.0-{line}.99'}, set(re.findall(rf"'{key}' => '([^']+)'", page)))

    def assert_the_switch_never_leaves_a_project_without_the_guard(self, page):
        """After a failed "composer require" without --no-update, composer.json names neither package, and the next update removes the guard."""
        name = self.manifest['name']
        self.assertIn('\n'.join((
            '        composer remove --no-update netresearch/nr-http-guard',
            f'        composer require --no-update {name}:{self.constraint}',
            f'        composer update {name}\n',
        )), page)
        self.assertIn(f':literal:`composer update {name} "guzzlehttp/*"`', page)

    def test_the_printed_commands_never_leave_a_former_version_in_place(self):
        """With an older Guzzle 8 in the lock file, Composer keeps or installs a version that the constraint still admits, and does not say so."""
        requirement = f"{self.manifest['name']}:{self.constraint}"
        pages = [ROOT / 'README.md', *(manual / page for manual in MANUALS for page in ('Index.rst', 'Installation/Index.rst'))]
        for page in pages:
            lines = [line.strip() for line in page.read_text().splitlines()]
            commands = [line for line in lines if line.startswith('composer require ')]
            with self.subTest(page=str(page.relative_to(ROOT))):
                self.assertTrue(commands)
                self.assertNotIn(f"composer update {self.manifest['name']}", lines)
                self.assertEqual([], [command for command in commands if command.split()[-1] != requirement])
                self.assertEqual([], [command for command in commands if '--with' in command], 'This can also change Guzzle 7 to 8, or fail because of TYPO3.')

    def test_the_manual_names_a_way_to_update_guzzle_together_with_the_extension(self):
        """Without the first command and its option, the second one ends without an error and changes nothing in a project that lacks the extension."""
        name = self.manifest['name']
        for manual in MANUALS:
            section = (manual / 'Installation/Index.rst').read_text().partition('.. _installation-composer:')[2].partition('\n.. _')[0]
            with self.subTest(manual=str(manual.relative_to(ROOT))):
                self.assertIn(f"    composer require --no-update {name}:{self.constraint}\n    composer update {name} \"guzzlehttp/*\" symfony/console\n", section)

    def test_the_changelogs_name_the_commands_for_the_last_release_with_the_former_name(self):
        """They print the commands themselves: with the next name, the installation page holds those for another package."""
        for page in (ROOT / 'CHANGELOG.md', *(manual / 'Changelog.rst' for manual in MANUALS)):
            section = re.search(r'\n(?:## \[|Version )0\.2\.1\b.+?(?=\n(?:## \[|Version )0\.2\.0\b)', page.read_text(), re.S)
            with self.subTest(page=str(page.relative_to(ROOT))):
                self.assertIsNotNone(section)
                self.assertEqual([
                    'composer require netresearch/nr-http-guard:^0.2.1',
                    'composer require --no-update netresearch/nr-http-guard:^0.2.1',
                    'composer update netresearch/nr-http-guard "guzzlehttp/*" symfony/console',
                    'composer update netresearch/nr-http-guard',
                ], re.findall(r'`(composer [^`]+)`', section.group()))

    def test_the_section_about_updates_names_the_option_that_blocks_the_way_back(self):
        """A version without connection profiles rejects the key, and then not even cache:flush works."""
        for manual in MANUALS:
            page = (manual / 'Installation/Index.rst').read_text()
            with self.subTest(manual=str(manual.relative_to(ROOT))):
                self.assertIn(':literal:`connections`', page.partition('.. _installation-update:')[2].partition('\n.. _')[0])

    def test_the_comment_for_the_extension_repository_names_the_breaking_changes(self):
        """The release workflow uploads the first 1900 characters of the section, and they cannot be corrected later."""
        section = (ROOT / 'CHANGELOG.md').read_text().partition(f'\n## [{self.version}] - ')[2].partition('\n## [')[0]
        self.assertTrue(section, self.version)
        introduction = section.partition('\n')[2].partition('\n### ')[0]
        self.assertLess(len(introduction), 1900)
        self.assertEqual('**Breaking:**' in section, 'Breaking changes' in introduction)

    def test_the_client_for_foreign_urls_names_the_release_line(self):
        client = (ROOT / 'Classes/HttpGuard/Client/PublicFetchClient.php').read_text()
        self.assertIn(f"'HTTP-Guard-PublicFetch/{self.line}'", client)

    def test_the_links_of_the_manual_lead_to_the_repository(self):
        for manual in MANUALS:
            guides = (manual / 'guides.xml').read_text()
            with self.subTest(manual=str(manual.relative_to(ROOT))):
                repository = re.search(r'project-repository="https://github\.com/([^"]+)"', guides)
                self.assertIsNotNone(repository)
                self.assertIn(f'edit-on-github="{repository.group(1)}"', guides)
                changelog = (manual / 'Changelog.rst').read_text()
                self.assertIn(f'<https://github.com/{repository.group(1)}/blob/main/CHANGELOG.md>', changelog)

    def test_the_release_waits_longer_than_the_longest_required_job(self):
        workflows = ROOT / '.github/workflows'
        gate = (workflows / 'release.yml').read_text().partition('\n  required-checks:\n')[2].partition('\n  release:\n')[0]
        names = re.search(r'required-workflows: (.+)', gate)
        self.assertIsNotNone(names)
        limits = [int(value)
                  for name in names.group(1).split()
                  for line in re.findall(r'timeout-minutes: (.+)', (workflows / name).read_text())
                  for value in re.findall(r'\b\d+\b', line)]
        self.assertGreater(int(re.search(r'timeout-minutes: (\d+)', gate).group(1)), max(limits))


if __name__ == '__main__':
    unittest.main()
