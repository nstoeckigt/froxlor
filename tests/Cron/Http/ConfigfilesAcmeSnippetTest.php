<?php

use PHPUnit\Framework\TestCase;

/**
 * GHSA-cvrp-8g95-qf62: Nginx::getWebroot() sets "disable_symlinks if_not_owner" on server
 * level, so the ACME challenge location of every distro config must switch it off again,
 * otherwise HTTP-01 challenges may be answered with 403. The fork-only distro files do not
 * get upstream's changes by merge, this test makes sure none of them is missed.
 *
 * @coversNothing
 */
class ConfigfilesAcmeSnippetTest extends TestCase
{
	public function testNginxAcmeSnippetDisablesSymlinkRestriction()
	{
		$files = glob(dirname(__DIR__, 3) . '/lib/configfiles/*.xml');
		$this->assertNotEmpty($files, 'no distro config files found');

		$found = 0;
		foreach ($files as $file) {
			$xml = simplexml_load_file($file);
			$this->assertNotFalse($xml, 'could not parse ' . basename($file));
			foreach ($xml->xpath('//file[contains(@name, "letsencryptacmeconf_nginx")]') as $node) {
				$found++;
				$this->assertStringContainsString(
					'disable_symlinks off;',
					(string)$node->content,
					'nginx ACME snippet in ' . basename($file) . ' lacks "disable_symlinks off;"'
				);
			}
		}
		$this->assertGreaterThan(0, $found, 'no nginx ACME snippet found in any distro config');
	}
}
