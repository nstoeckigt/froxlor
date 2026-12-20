<?php
use PHPUnit\Framework\TestCase;

use Froxlor\Cron\Http\Nginx;
use Froxlor\Settings;

/**
 * regression test: with service separation (customers on apache, panel on nginx) nginx
 * wrote its global files (05_froxlor_default_errorhandler.conf, 02_froxlor_logfiles_format.conf)
 * into system.apacheconf_vhost. Apache runs first, so nginx overwrote apache's error handler
 * of the same name with nginx syntax and the next apache reload failed.
 *
 * @covers \Froxlor\Cron\Http\Nginx
 */
class NginxGlobalFilesDirTest extends TestCase
{
	private const SETTINGS = [
		'system.webserver',
		'system.enable_service_ports',
		'system.panel_webserver',
		'system.panel_http_port',
		'system.panel_https_port',
		'system.apacheconf_vhost',
		'system.nginxconf_vhost',
		'system.logfiles_format',
		'defaultwebsrverrhandler.enabled',
		'defaultwebsrverrhandler.err401',
		'defaultwebsrverrhandler.err403',
		'defaultwebsrverrhandler.err404',
		'defaultwebsrverrhandler.err500'
	];

	private const APACHE_ERRORHANDLER = 'ErrorDocument 404 /errors/404.html' . "\n";

	private $base;

	private $saved = [];

	protected function setUp(): void
	{
		$this->base = sys_get_temp_dir() . '/frx_nginxglobal_' . uniqid();
		mkdir($this->base . '/apache', 0777, true);
		mkdir($this->base . '/nginx', 0777, true);
		// what apache wrote before nginx runs
		file_put_contents($this->base . '/apache/05_froxlor_default_errorhandler.conf', self::APACHE_ERRORHANDLER);

		foreach (self::SETTINGS as $setting) {
			$this->saved[$setting] = Settings::Get($setting);
		}
		Settings::Set('system.apacheconf_vhost', $this->base . '/apache/', false);
		Settings::Set('system.nginxconf_vhost', $this->base . '/nginx/', false);
		Settings::Set('system.logfiles_format', '\'$remote_addr - $remote_user\'', false);
		Settings::Set('defaultwebsrverrhandler.enabled', '1', false);
		Settings::Set('defaultwebsrverrhandler.err401', '', false);
		Settings::Set('defaultwebsrverrhandler.err403', '', false);
		Settings::Set('defaultwebsrverrhandler.err404', '/errors/404.html', false);
		Settings::Set('defaultwebsrverrhandler.err500', '', false);
	}

	protected function tearDown(): void
	{
		foreach ($this->saved as $setting => $value) {
			Settings::Set($setting, $value, false);
		}
		exec('rm -rf ' . escapeshellarg($this->base));
	}

	private function separate(string $customerWebserver, string $panelWebserver): void
	{
		Settings::Set('system.webserver', $customerWebserver, false);
		Settings::Set('system.enable_service_ports', '1', false);
		Settings::Set('system.panel_webserver', $panelWebserver, false);
		Settings::Set('system.panel_http_port', '8080', false);
		Settings::Set('system.panel_https_port', '8043', false);
	}

	/**
	 * generate and write the global nginx files only
	 */
	private function writeNginxGlobalFiles(): void
	{
		$nginx = $this->getMockBuilder(Nginx::class)
			->disableOriginalConstructor()
			->onlyMethods([])
			->getMock();
		foreach (['createLogformatEntry', 'createStandardErrorHandler'] as $name) {
			$method = new ReflectionMethod(Nginx::class, $name);
			// setAccessible() is needed before PHP 8.1 and deprecated as of PHP 8.5
			if (PHP_VERSION_ID < 80100) {
				$method->setAccessible(true);
			}
			$method->invoke($nginx);
		}
		$nginx->writeConfigs('nginx');
	}

	public function testGlobalFilesGoToNginxDirWithServiceSeparation()
	{
		$this->separate('apache2', 'nginx');
		$this->writeNginxGlobalFiles();

		$this->assertStringContainsString('error_page 404 /errors/404.html;', (string)@file_get_contents($this->base . '/nginx/05_froxlor_default_errorhandler.conf'));
		$this->assertStringContainsString('log_format frx_custom', (string)@file_get_contents($this->base . '/nginx/02_froxlor_logfiles_format.conf'));
		// apache's directory is untouched
		$this->assertSame(self::APACHE_ERRORHANDLER, file_get_contents($this->base . '/apache/05_froxlor_default_errorhandler.conf'));
		$this->assertFileDoesNotExist($this->base . '/apache/02_froxlor_logfiles_format.conf');
	}

	public function testGlobalFilesGoToNginxDirWithInverseServiceSeparation()
	{
		// customers on nginx, panel on apache: apache's global files live in apacheconf_vhost too
		$this->separate('nginx', 'apache2');
		$this->writeNginxGlobalFiles();

		$this->assertFileExists($this->base . '/nginx/05_froxlor_default_errorhandler.conf');
		$this->assertFileExists($this->base . '/nginx/02_froxlor_logfiles_format.conf');
		$this->assertSame(self::APACHE_ERRORHANDLER, file_get_contents($this->base . '/apache/05_froxlor_default_errorhandler.conf'));
		$this->assertFileDoesNotExist($this->base . '/apache/02_froxlor_logfiles_format.conf');
	}

	public function testGlobalFilesStayInVhostDirWithoutServiceSeparation()
	{
		Settings::Set('system.webserver', 'nginx', false);
		Settings::Set('system.enable_service_ports', '0', false);
		$this->writeNginxGlobalFiles();

		// single webserver: nginx owns system.apacheconf_vhost, as before
		$this->assertStringContainsString('error_page 404 /errors/404.html;', file_get_contents($this->base . '/apache/05_froxlor_default_errorhandler.conf'));
		$this->assertFileExists($this->base . '/apache/02_froxlor_logfiles_format.conf');
		$this->assertFileDoesNotExist($this->base . '/nginx/05_froxlor_default_errorhandler.conf');
		$this->assertFileDoesNotExist($this->base . '/nginx/02_froxlor_logfiles_format.conf');
	}
}
