# SPDX-License-Identifier: GPL-2.0-or-later
# SPDX-FileCopyrightText: 2026 Lufox Digital GmbH
"""The security corpus records the hash of each derived file in three places."""
import hashlib
import json
from pathlib import Path
import unittest

CORPUS = Path(__file__).resolve().parents[2] / 'Resources/Private/HttpGuard/data/security-corpus'


class SecurityCorpusTest(unittest.TestCase):
    def test_every_record_has_the_hash_of_its_file(self):
        """A script that changes a name in a derived file has to update all of them."""
        records = {
            'sources.json': {entry['file']: entry['sha256'] for entry in json.loads((CORPUS / 'sources.json').read_text())['derived_files']},
            'derived-hashes.json': {entry['file']: entry['sha256'] for entry in json.loads((CORPUS / 'derived-hashes.json').read_text())},
            'checksums.sha256': {name: digest for digest, name in (line.split() for line in (CORPUS / 'checksums.sha256').read_text().splitlines())},
        }
        self.assertEqual(records['derived-hashes.json'].keys(), records['sources.json'].keys())
        self.assertLessEqual(records['derived-hashes.json'].keys(), records['checksums.sha256'].keys())
        for record, files in records.items():
            for name, digest in files.items():
                with self.subTest(record=record, file=name):
                    self.assertEqual(hashlib.sha256((CORPUS / name).read_bytes()).hexdigest(), digest)


if __name__ == '__main__':
    unittest.main()
