<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\SupraConfigRepository;
use PHPUnit\Framework\TestCase;

final class SupraConfigRepositoryTest extends TestCase
{
    private string $tmpHome;

    private SupraConfigRepository $repo;

    protected function setUp(): void
    {
        $this->tmpHome = sys_get_temp_dir().'/supra_test_'.uniqid();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpHome)) {
            $this->removeDir($this->tmpHome);
        }
    }

    private function createRepo(): SupraConfigRepository
    {
        return new class($this->tmpHome) extends SupraConfigRepository
        {
            public function __construct(private readonly string $testHome)
            {
            }

            protected function homeDir(): string
            {
                return $this->testHome;
            }
        };
    }

    private function removeDir(string $dir): void
    {
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir.'/'.$item;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function test_config_does_not_exist_initially(): void
    {
        $repo = $this->createRepo();
        $this->assertFalse($repo->exists());
    }

    public function test_install_creates_config_structure(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $this->assertTrue($repo->exists());
        $this->assertTrue(is_dir($repo->sitesPath()));
        $this->assertTrue(is_dir($repo->certificatesPath()));
        $this->assertTrue(is_dir($repo->nginxPath()));
        $this->assertTrue(is_dir($repo->logPath()));
        $this->assertTrue(is_dir($repo->driversPath()));
    }

    public function test_default_config_has_expected_keys(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $config = $repo->read();

        $this->assertArrayHasKey('domain', $config);
        $this->assertArrayHasKey('paths', $config);
        $this->assertArrayHasKey('port', $config);
        $this->assertSame('test', $config['domain']);
        $this->assertSame(80, $config['port']);
        $this->assertSame([], $config['paths']);
    }

    public function test_set_and_get_domain(): void
    {
        $repo = $this->createRepo();
        $repo->install();
        $repo->setDomain('local');

        $this->assertSame('local', $repo->getDomain());
    }

    public function test_set_and_get_port(): void
    {
        $repo = $this->createRepo();
        $repo->install();
        $repo->setPort(8080);

        $this->assertSame(8080, $repo->getPort());
    }

    public function test_set_and_get_https_port(): void
    {
        $repo = $this->createRepo();
        $repo->install();
        $repo->setHttpsPort(8443);

        $this->assertSame(8443, $repo->getHttpsPort());
    }

    public function test_add_and_get_paths(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $repo->addPath('/home/user/projects');
        $repo->addPath('/var/www');

        $paths = $repo->getPaths();
        $this->assertCount(2, $paths);
        $this->assertContains('/home/user/projects', $paths);
        $this->assertContains('/var/www', $paths);
    }

    public function test_add_path_does_not_duplicate(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $repo->addPath('/home/user/projects');
        $repo->addPath('/home/user/projects');

        $this->assertCount(1, $repo->getPaths());
    }

    public function test_add_path_prepend(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $repo->addPath('/second');
        $repo->addPath('/first', prepend: true);

        $paths = $repo->getPaths();
        $this->assertSame('/first', $paths[0]);
        $this->assertSame('/second', $paths[1]);
    }

    public function test_remove_path(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $repo->addPath('/keep');
        $repo->addPath('/remove');
        $repo->removePath('/remove');

        $paths = $repo->getPaths();
        $this->assertCount(1, $paths);
        $this->assertContains('/keep', $paths);
    }

    public function test_parse_domain_appends_tld(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $this->assertSame('myapp.test', $repo->parseDomain('myapp'));
    }

    public function test_parse_domain_does_not_double_append(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $this->assertSame('myapp.test', $repo->parseDomain('myapp.test'));
    }

    public function test_php_version_get_set(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $this->assertNull($repo->getPhpVersion());

        $repo->setPhpVersion('8.3');
        $this->assertSame('8.3', $repo->getPhpVersion());
    }

    public function test_mysql_config_get_set(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $this->assertSame([], $repo->getMysqlConfig());

        $repo->setMysqlConfig(['user' => 'root', 'password' => 'secret']);
        $config = $repo->getMysqlConfig();

        $this->assertSame('root', $config['user']);
        $this->assertSame('secret', $config['password']);
    }

    public function test_uninstall_removes_everything(): void
    {
        $repo = $this->createRepo();
        $repo->install();
        $this->assertTrue(is_dir($this->tmpHome.'/.config/supra'));

        $repo->uninstall();
        $this->assertFalse(is_dir($this->tmpHome.'/.config/supra'));
    }

    public function test_get_returns_default_when_key_missing(): void
    {
        $repo = $this->createRepo();
        $repo->install();

        $this->assertNull($repo->get('nonexistent'));
        $this->assertSame('fallback', $repo->get('nonexistent', 'fallback'));
    }

    public function test_config_path_returns_expected_path(): void
    {
        $repo = $this->createRepo();

        $this->assertSame(
            $this->tmpHome.'/.config/supra/config.json',
            $repo->configPath()
        );
    }
}
