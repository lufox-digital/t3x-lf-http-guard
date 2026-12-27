.. _release-provenance:

===============================
Release-Provenance und Integrität
===============================

.. _release-provenance-existing:

Veröffentlichtes und geprüftes Alpha-Release
==========================================

`v0.1.1
<https://github.com/lufox-digital/t3x-lf-http-guard/releases/tag/v0.1.1>`_
gehört zum signierten Tag und Quellcommit
:literal:`3997089a259b6b919eed4e6c3bf7f6715b948ad1`. Die zehn Assets bestehen
aus zwei Quellarchiven, zwei SBOMs, :file:`checksums.txt` und den fünf
passenden Sigstore-Bundles. TER und Packagist führen Version 0.1.1.

Der ursprüngliche Publisher erzeugt Release und Registry-Pakete, endet aber
mit einer fehlerhaften Verifikationsanweisung. Der korrigierte
`Verifikationslauf 37964411091
<https://github.com/lufox-digital/t3x-lf-http-guard/actions/runs/37964411091>`_
besteht gegen den ursprünglichen Publisher. Seine Veröffentlichungsjobs
werden übersprungen; kein vorhandenes Asset wird ersetzt. Daraus wird
kein erfolgreicher Abschluss des ursprünglichen Gesamtworkflows abgeleitet.

Der Lauf prüft fünf Keyless-Blob-Signaturen, die vier Ziele des signierten
Checksum-Manifests und die Provenance beider Archive. Die regulären Dateien
werden nach Entfernung des bekannten :file:`nr-http-guard/`-Präfixes mit
dem kanonischen Quellmanifest verglichen. Der dokumentierte Release-Nachweis
enthält 131 übereinstimmende Dateien in ZIP, TAR und TER-Paket.

.. _release-provenance-commands:

Vorhandenes Release prüfen
=========================

Die Signatur wird geprüft, bevor dem Checksum-Manifest vertraut wird.
Cosign und GitHub CLI sind externe Prüfwerkzeuge. Die folgenden Befehle
installieren und starten keine Extension-Dateien. Die Dateinamen der Versionen
vor 0.3.0 beginnen mit :literal:`nr-http-guard`, die der späteren mit
:literal:`lf-http-guard`.

.. code-block:: bash
    :caption: Die Assets der Version 0.2.1 herunterladen

    gh release download v0.2.1 \
        --repo lufox-digital/t3x-lf-http-guard \
        --dir http-guard-0.2.1
    cd http-guard-0.2.1

Releases vor der Umbenennung der Organisation am 2026-12-04, etwa v0.1.1, tragen die alte Signatur-Identität ``https://github.com/netresearch/...``; die Identität unten lehnt sie ab. Nicht auf den alten Namen erweitern: ``netresearch`` gehört jetzt einer anderen Organisation. Die Attestations eines solchen Release mit ``gh attestation download <datei> --owner lufox-digital`` herunterladen, es mit ``gh attestation verify <datei> --bundle <heruntergeladene Datei>.jsonl --owner netresearch --format json`` prüfen und kontrollieren, dass ``.[].verificationResult.signature.certificate.sourceRepositoryOwnerIdentifier`` gleich ``151247`` ist, die unveränderliche ID unserer Organisation.

.. code-block:: bash
    :caption: ZIP-Signatur und signiertes Checksum-Manifest prüfen

    cosign verify-blob \
        --bundle nr-http-guard-0.2.1.zip.sigstore.json \
        --certificate-identity "https://github.com/lufox-digital/typo3-ci-workflows/.github/workflows/release-typo3-extension.yml@refs/heads/main" \
        --certificate-oidc-issuer "https://token.actions.githubusercontent.com" \
        nr-http-guard-0.2.1.zip
    cosign verify-blob \
        --bundle checksums.txt.sigstore.json \
        --certificate-identity "https://github.com/lufox-digital/typo3-ci-workflows/.github/workflows/release-typo3-extension.yml@refs/heads/main" \
        --certificate-oidc-issuer "https://token.actions.githubusercontent.com" \
        checksums.txt
    sha256sum --strict --check checksums.txt

Für TAR und jede SBOM wird die Blob-Prüfung mit ihrem eigenen Dateinamen
und passenden Bundle wiederholt. Eine passende Checksum allein bestätigt
nicht die Identität des Signierenden.

Die Attestations der Versionen 0.1.5 bis 0.2.1 nennen die frühere Adresse des
Repositorys, :literal:`lufox-digital/typo3_http_guard`. Sie deshalb mit
:literal:`--owner lufox-digital` prüfen, denn :literal:`--repo` lehnt sie ab:

.. code-block:: bash
    :caption: Attestation der Version 0.2.1 prüfen

    gh attestation verify nr-http-guard-0.2.1.zip \
        --owner lufox-digital \
        --cert-identity "https://github.com/lufox-digital/typo3-ci-workflows/.github/workflows/release-typo3-extension.yml@refs/heads/main" \
        --source-ref refs/tags/v0.2.1

Der Workflow bindet die Archiv-Attestations zusätzlich an Quelldigest,
Tag, Zertifikatsidentität und den tatsächlich aufgelösten Digest des
ursprünglichen wiederverwendeten Signierworkflows. Selbst gehostete Runner
werden abgelehnt. Vertrauenswürdiger Verifier-Code liest die alte
Releasequelle nur als Paketdaten. Die genaue Prüfung steht in
`release.yml
<https://github.com/lufox-digital/t3x-lf-http-guard/blob/main/.github/workflows/release.yml>`_.
Wiederholen lässt sie sich für Version 0.1.5 und spätere. Die Versionen 0.1.1 bis
0.1.4 lehnt der Workflow inzwischen ab, weil ihre Läufe und Signaturen die frühere
Organisation nennen.

.. _release-provenance-scope:

Umfang von Provenance und SBOM
=============================

Das signierte SLSA-v1-Statement bindet **die beiden Quellarchive** an Quelle,
Tag und Builder. Es attestiert nicht die SBOMs. Eine projektgesteuerte
Ausführung mit signierter Provenance belegt für sich keinen isolierten
SLSA-Level-3-Build und keine entsprechende Zertifizierung.

Die Release-SBOMs in SPDX und CycloneDX entstehen aus einem Scan des
Checkouts. Sie nennen die GitHub Actions und wiederverwendbaren Workflows der
Workflow-Dateien. Weder die Extension noch TYPO3, Guzzle oder ein anderes
PHP-Paket steht darin: Welche Versionen dieser Pakete laufen, entscheidet die
Installation, daher kann nur eine SBOM der Installation sie nennen. Separat
löst der Security-Workflow je Core-Major einen tatsächlichen
Produktionsgraphen auf und prüft ihn. Lock, Audit und CycloneDX-SBOM jedes
Graphen sind Artefakte des Laufs, die GitHub nach 14 Tagen löscht; siehe
:ref:`dependency-report-current`.

Eine gültige Signatur belegt weder TER-/Packagist-Veröffentlichung noch
ein freigegebenes Onlinehandbuch. Die Registries sind für 0.1.1 separat
bestätigt, und auch der Stand des Onlinehandbuchs ist getrennt festgehalten, siehe
:ref:`reconciliation-alpha`; die EN-/DE-Quellen liegen bereits im Paket.
Menschliches Security-Review, Betreiberpilot und OpenSSF-Stufen werden nicht aus
Signaturen abgeleitet.
