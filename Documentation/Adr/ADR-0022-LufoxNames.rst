.. _adr-0022:

===============================================
ADR-0022: Lufox names for package, key and code
===============================================

:Status: Accepted
:Date: 2026-12-24
:Relation: Replaces the names in ADR-0002 and ADR-0015. Their decisions stay.

.. _adr-0022-context:

Context
=======

Lufox Digital GmbH is the former Netresearch DTT GmbH. Release 0.1.5 names
Lufox as author, but package, extension key and PHP namespaces still have
the former name.

Composer, Packagist and the TYPO3 Extension Repository (TER) identify an
extension by its name. For them a renamed extension is another one, and every
installation has to change its configuration and code once. The effort grows
with the number of installations. HTTP Guard is an alpha release. On 24 December
2026 Packagist counted seven downloads and no package that requires it, and on
the next day TER counted 107 downloads.

.. _adr-0022-decision:

Decision
========

The extension has the names of Lufox in every place where it chooses the name:

.. list-table:: Names
    :header-rows: 1
    :widths: 34 33 33

    * - Name
      - Before
      - Now
    * - Composer package
      - :literal:`netresearch/nr-http-guard`
      - :literal:`lufox/lf-http-guard`
    * - Extension key
      - :literal:`nr_http_guard`
      - :literal:`lf_http_guard`
    * - Namespace of the TYPO3 adapter
      - :php:`Netresearch\NrHttpGuard`
      - :php:`Lufox\LfHttpGuard`
    * - Namespace of the security core
      - :php:`Netresearch\HttpGuard`
      - :php:`Lufox\HttpGuard`
    * - Component in the decision log
      - :literal:`Netresearch.HttpGuard`
      - :literal:`Lufox.HttpGuard`
    * - Keys in :literal:`HTTP.handler`
      - :literal:`nr/http-guard-…`
      - :literal:`lf/http-guard-…`

*   The first release with these names is version 0.3.0. The 0.1 and 0.2 releases
    keep the former ones, so a version number always stands for one name.
*   Commands, options of the policy, reason codes and the fields of a decision
    event stay the same. They contain no company name.
*   The guard refuses with :literal:`configuration_invalid` while the former key
    holds an option that the policy lacks or sets differently, and when the new
    key has no value. It uses neither the rest of the policy nor its default
    policy instead, because rules of the project would then be lost, and nobody
    would notice. :ref:`rename-lufox-refusal` names four rare cases that it does
    not recognize.
*   :file:`composer.json` and :file:`ext_emconf.php` declare a conflict with
    the former package, because two guards in one installation register
    themselves for the same requests, and TYPO3 then no longer starts. Composer
    respects the entry. TYPO3 without Composer does not, so the manual gives the
    order for the exchange.
*   The package has no class aliases and does not declare that it replaces the
    former package.
*   Records keep the names of their time: ADR-0001 to ADR-0018, the dated
    evidence in this manual, below :file:`Build/Reports/` and in the folder
    :file:`evidence` of the security corpus, and the changelog of the published
    releases.

:ref:`rename-lufox` describes the switch for an existing installation.

.. _adr-0022-alternatives:

Alternatives considered
=======================

*   **Keep the former names:** no effort for existing installations, but package
    and extension key would contain the name of a company that is no longer
    called so, and a later switch would affect more installations.
*   **Rename the Composer package only:** configuration, namespaces and TER
    would keep a second name for the same product.
*   **Ship class aliases for the former namespaces:** old code would continue to
    work, but every type of the security core would have two names, which need
    tests with and without Composer. No known package depends on the extension,
    so the benefit is too small.
*   **Replace the former package with** :literal:`replace`\ **:** Composer would
    accept the new package where code requires the former one, and this code
    would fail at runtime because its classes are missing.
*   **Read the former key as well:** the policy would continue to work, but
    nothing would show that it still has the old name. When the support ends,
    the policy would be lost.

.. _adr-0022-consequences:

Consequences
============

The first release with the new names is a breaking change. TER never announces it
to an installation of :literal:`nr_http_guard`. Composer names the new package
once the former one is marked as abandoned, in step 5 below. Settings that
nothing checks, such as a log writer for the former component, lose their effect
without a message. The page about the switch names them.

The names also decide an order. TYPO3 sorts extensions without a dependency by
their key and event listeners by their identifier, so HTTP Guard now comes before
names such as :literal:`mask` or :literal:`news`. The page about the switch names
the code that this affects.

Packagist lists every tag and branch of a repository under each package that
points to it, whatever name :file:`composer.json` contains. The two packages
must therefore not both point to this repository: otherwise
:literal:`netresearch/nr-http-guard` would offer the new code under the former
name. The new package lists the 0.1 and 0.2 releases with the former code, so
the manual names the constraint :literal:`^0.3`.

The first release therefore needs these steps, which no workflow does:

1.  Publish the last release with the former names, version 0.2.1. It already
    names the new package: the description in TER belongs to an uploaded version, and
    docs.typo3.org renders a manual under the package name in
    :file:`composer.json`. Neither can change later without another release.
2.  Then, and before the new names reach the branch :literal:`main`, let
    :literal:`netresearch/nr-http-guard` on Packagist point to
    `typo3_http_guard-0.2 <https://github.com/lufox-digital/typo3_http_guard-0.2>`_,
    a repository of its own that ends with this release. Switch GitHub Actions
    off there before the first push, otherwise the copied workflows start. Before
    you change Packagist, the new repository needs all tags up to this release,
    because Packagist hides each version whose tag it lacks. Its
    :file:`composer.json` must not contain the entry :literal:`abandoned` yet;
    step 5 sets it. Packagist offers a later release with the former names under
    the former package name only if the new repository has its tag.

    If this repository has published a security advisory for the former package,
    check that the GitHub Advisory Database lists it, and otherwise publish it in
    the new repository too. According to its source code, Packagist drops an
    advisory in step 4 that comes only from this repository, because no package of
    the affected vendor points to it any more. Publish a later advisory for the
    former package in the new repository too, and choose "Fetch advisories" on the
    Packagist page of that package.
3.  Register the key :literal:`lf_http_guard` in TER; done on 26 December 2026.
    This needs no upload, but it has to come before step 4: TER imports TYPO3
    packages from Packagist by itself and does not let anybody register the key
    of such a package.
4.  Merge the new names only shortly before the tag. From the merge until the
    release, README and manual name a package that has no usable version yet.
    Prepare the change that sets version 0.3.0 and the conflict with
    :literal:`netresearch/nr-http-guard` in :file:`composer.json`, and merge it
    directly afterwards. Do not push its branch before step 2 is done: Packagist
    gives each branch the package name of :literal:`main`, so until then the
    entry is a conflict of the package with itself. Between the merge and the
    tag, submit :literal:`lufox/lf-http-guard` to Packagist, which takes the name
    from :literal:`main`. If the key or the package is missing at the tag, the
    job for that registry fails after the release on GitHub is public.
5.  As soon as Packagist offers version 0.3.0, mark the former package as
    abandoned, with :literal:`lufox/lf-http-guard` as the replacement, in the
    :file:`composer.json` on the default branch of its repository. Before that,
    Composer would name a package that cannot be installed, and
    :literal:`composer audit` would report an error that no project can solve.
    Then choose "Update" and "Fetch advisories" on the Packagist page of the
    former package, and check that it names the replacement and still lists every
    published advisory. After a change of the address, Packagist sets up no
    webhook and may otherwise read the entry only weeks later. It never reads an
    abandoned package by itself, so choose "Update" after every later release
    there as well.
6.  After the upload to TER, request the approval of the manual on
    docs.typo3.org. Until then, the links to it in :file:`README.md` and
    :file:`SECURITY.md` lead nowhere.
7.  Then change the links to package and manual in :file:`.bestpractices.json`,
    which lead to a release with the former names.
