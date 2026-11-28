<?php
/* Copyright (C) 2026 MDW <mdeweerd@users.noreply.github.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    test/phpunit/BankImportTabsTest.php
 * \ingroup test
 * \brief   Regression test of the deployed-directory tab URL bug: the
 *          statement tab URL registered in llx_const at the activation
 *          (MAIN_MODULE_BANKIMPORT_TABS_* by DolibarrModules::insert_tabs)
 *          must use the canonical module name 'bankimport' the way
 *          dol_buildpath resolves it under htdocs/custom, never a
 *          directory name derived from __DIR__ (a symlink named after
 *          the repository gives a 404 tab). The descriptor already
 *          declares the literal canonical URL; this file is the first
 *          instance test of PLAN.md Phase 1.
 * \remarks To run this script as CLI:
 *          phpunit --no-configuration --testdox test/phpunit/BankImportTabsTest.php
 */

global $conf, $db, $user, $langs, $mysoc;

$dolibarrHtdocs = getenv('DOLIBARR_HTDOCS');
if (!$dolibarrHtdocs) {
	// htdocs/custom/bankimport/test/phpunit -> htdocs (a deployed copy
	// of this repository; the CI checks the repository out and sets the
	// environment variable instead).
	$dolibarrHtdocs = dirname(__DIR__, 4);
}
if (!file_exists($dolibarrHtdocs . '/master.inc.php')) {
	throw new RuntimeException(
		'Could not locate master.inc.php under "' . $dolibarrHtdocs . '/". '
		. 'Set the environment variable (export DOLIBARR_HTDOCS=...) to the htdocs directory of the Dolibarr instance to test against.'
	);
}

require_once $dolibarrHtdocs . '/master.inc.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';

if (empty($user->id)) {
	print 'Load permissions for admin user nb 1' . "\n";
	$user->fetch(1);
	if (method_exists($user, 'loadRights')) {
		$user->loadRights();
	} else {
		$user->getrights();
	}
}

require_once __DIR__ . '/../../core/modules/modBankImport.class.php';

/**
 * Regression tests of the tab URLs of the bankimport module.
 */
final class BankImportTabsTest extends PHPUnit\Framework\TestCase
{
	/**
	 * Canonical module name: the name the module is deployed under in
	 * htdocs/custom, the one dol_buildpath resolves. Never a directory
	 * name read from the physical tree (__DIR__ follows symlinks).
	 */
	private const MODULE = 'bankimport';

	/**
	 * @var modBankImport the module descriptor under test
	 */
	private $module = null;

	protected function setUp(): void
	{
		global $db;
		$this->module = new modBankImport($db);
	}

	/**
	 * The URLs registered in llx_const at the activation use the
	 * canonical module name: whatever directory the module tree
	 * physically lives in (a symlink of htdocs/custom named after the
	 * repository would give basename(dirname(__DIR__, 2)) the
	 * repository name), the stored URLs must stay '/bankimport/...'.
	 */
	public function testTabConstantsRegisterTheCanonicalUrl(): void
	{
		global $db;

		$resql = $db->query(
			"SELECT name, value FROM " . MAIN_DB_PREFIX . "const"
			. " WHERE name LIKE 'MAIN_MODULE_" . strtoupper(self::MODULE) . "_TABS%'"
		);
		$this->assertNotFalse($resql, (string) $db->lasterror());

		$urlRows = 0;
		while ($obj = $db->fetch_object($resql)) {
			// The URL is the field after the last ':' of the tab string;
			// the label, lang and condition fields never end it.
			$url = strrchr((string) $obj->value, ':');
			$this->assertIsString($url, 'tab constant ' . $obj->name . ' has no field separator');
			if (!str_starts_with($url, ':/')) {
				continue; // the statement tab removal entry carries no URL
			}
			$urlRows++;
			$this->assertStringStartsWith(
				'/' . self::MODULE . '/',
				substr($url, 1),
				$obj->name . ' registers a URL outside the canonical module name: ' . $obj->value
			);
		}
		$this->assertGreaterThanOrEqual(1, $urlRows, 'no tab URL found in the ' . strtoupper(self::MODULE) . ' TABS constants');
	}

	/**
	 * dol_buildpath resolves the tab URL into htdocs/custom/<module>: the
	 * statement tab answers instead of 404 when the module is deployed
	 * through a symlink named 'bankimport', whatever the repository
	 * directory.
	 */
	public function testTabUrlResolvesThroughTheCustomTree(): void
	{
		$m = $this->module;
		$this->assertCount(2, $m->tabs);

		// The statement tab (FR-4): URL after the last ':' of the string.
		$url = substr((string) strrchr($m->tabs[0], ':'), 1);
		$this->assertSame('/bankimport/releve.php?account=__ID__', $url);

		$path = explode('?', $url)[0];
		$this->assertSame('/bankimport/releve.php', $path);

		$resolved = dol_buildpath($path, 1);
		$this->assertNotEmpty($resolved, 'dol_buildpath could not resolve the tab URL ' . $path);
		$this->assertStringContainsString('/custom/' . self::MODULE . '/releve.php', $resolved);
		$this->assertFileExists(DOL_DOCUMENT_ROOT . '/custom' . $path);
	}

	/**
	 * The descriptor declares its URLs literally: no path or module
	 * directory name derived from __DIR__, which follows the physical
	 * tree behind a symlink (a deployment named after the repository
	 * would poison the registered URLs with the repository name).
	 */
	public function testDescriptorDoesNotDerivePathsFromDirname(): void
	{
		$code = (string) file_get_contents(__DIR__ . '/../../core/modules/modBankImport.class.php');
		$this->assertDoesNotMatchRegularExpression(
			'/basename\s*\(\s*dirname\s*\(/',
			$code,
			'the descriptor derives a path from dirname(__DIR__): a symlink named after the repository would poison the registered URLs'
		);
	}
}
