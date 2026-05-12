<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\FileSystemHelper;
use App\Services\Native\NginxConfigManager;
use App\Services\Native\SupraConfigRepository;
use App\Services\Native\SystemService;
use PHPUnit\Framework\TestCase;

final class NginxConfigManagerTest extends TestCase
{
    private string $tmpHome;

    protected function setUp(): void
    {
        $this->tmpHome = sys_get_temp_dir().'/nginx_test_'.uniqid();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpHome)) {
            $this->removeDir($this->tmpHome);
        }
    }

    private function createManager(): NginxConfigManager
    {
        $config = new class($this->tmpHome) extends SupraConfigRepository
        {
            public function __construct(private readonly string $testHome)
            {
            }

            protected function homeDir(): string
            {
                return $this->testHome;
            }
        };

        $config->install();

        return new NginxConfigManager(
            new FileSystemHelper,
            new SystemService,
            $config,
        );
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

    // --- isInstalled ---

    public function test_is_installed_returns_bool(): void
    {
        $manager = $this->createManager();
        $result = $manager->isInstalled();

        $this->assertIsBool($result);
    }

    // --- version ---

    public function test_version_returns_string_or_null(): void
    {
        $manager = $this->createManager();
        $version = $manager->version();

        if ($version !== null) {
            $this->assertMatchesRegularExpression('/^\d+\.\d+/', $version);
        }
    }

    // --- sitesPath ---

    public function test_sites_path_contains_sites(): void
    {
        $manager = $this->createManager();
        $this->assertStringContainsString('sites', $manager->sitesPath());
    }

    // --- createSite ---

    public function test_create_site_generates_config_file(): void
    {
        $manager = $this->createManager();
        $path = $manager->createSite('myapp');

        $this->assertFileExists($path);
        $this->assertStringEndsWith('myapp.conf', $path);
    }

    public function test_create_site_config_has_essential_directives(): void
    {
        $manager = $this->createManager();
        $path = $manager->createSite('blogapp');
        $content = file_get_contents($path);

        $this->assertStringContainsString('server {', $content);
        $this->assertStringContainsString('listen', $content);
        $this->assertStringContainsString('server_name', $content);
        $this->assertStringContainsString('blogapp.test', $content);
        $this->assertStringContainsString('root', $content);
        $this->assertStringContainsString('location /', $content);
        $this->assertStringContainsString('fastcgi_pass', $content);
    }

    public function test_create_site_with_custom_params(): void
    {
        $manager = $this->createManager();
        $path = $manager->createSite('custom', [
            'port' => 8080,
            'domain' => 'custom.local',
            'php_version' => '8.2',
        ]);

        $content = file_get_contents($path);

        $this->assertStringContainsString('listen 8080', $content);
        $this->assertStringContainsString('server_name custom.local', $content);
        $this->assertStringContainsString('php8.2-fpm', $content);
    }

    public function test_create_site_throws_if_duplicate(): void
    {
        $manager = $this->createManager();
        $manager->createSite('dup');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('already exists');

        $manager->createSite('dup');
    }

    // --- siteExists ---

    public function test_site_exists_returns_true_after_create(): void
    {
        $manager = $this->createManager();
        $manager->createSite('check');

        $this->assertTrue($manager->siteExists('check'));
    }

    public function test_site_exists_returns_false_before_create(): void
    {
        $manager = $this->createManager();
        $this->assertFalse($manager->siteExists('nosite'));
    }

    // --- getSiteConfig ---

    public function test_get_site_config_returns_content(): void
    {
        $manager = $this->createManager();
        $manager->createSite('read');

        $config = $manager->getSiteConfig('read');

        $this->assertNotNull($config);
        $this->assertStringContainsString('server {', $config);
    }

    public function test_get_site_config_returns_null_for_missing(): void
    {
        $manager = $this->createManager();
        $this->assertNull($manager->getSiteConfig('missing'));
    }

    // --- updateSiteConfig ---

    public function test_update_site_config(): void
    {
        $manager = $this->createManager();
        $manager->createSite('update');

        $newContent = "server {\n    listen 9090;\n}\n";
        $manager->updateSiteConfig('update', $newContent);

        $this->assertSame($newContent, $manager->getSiteConfig('update'));
    }

    public function test_update_site_config_throws_for_missing(): void
    {
        $manager = $this->createManager();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('does not exist');

        $manager->updateSiteConfig('missing', 'content');
    }

    // --- removeSite ---

    public function test_remove_site_deletes_file(): void
    {
        $manager = $this->createManager();
        $manager->createSite('remove');

        $result = $manager->removeSite('remove');

        $this->assertTrue($result);
        $this->assertFalse($manager->siteExists('remove'));
    }

    public function test_remove_site_returns_false_for_missing(): void
    {
        $manager = $this->createManager();
        $this->assertFalse($manager->removeSite('missing'));
    }

    // --- listSites ---

    public function test_list_sites_returns_created_sites(): void
    {
        $manager = $this->createManager();
        $manager->createSite('app1');
        $manager->createSite('app2');

        $sites = $manager->listSites();

        $this->assertContains('app1', $sites);
        $this->assertContains('app2', $sites);
    }

    public function test_list_sites_empty_initially(): void
    {
        $manager = $this->createManager();
        $sites = $manager->listSites();

        $this->assertSame([], $sites);
    }

    // --- certificateExists ---

    public function test_certificate_exists_false_initially(): void
    {
        $manager = $this->createManager();
        $this->assertFalse($manager->certificateExists('myapp.test'));
    }

    // --- getSiteConfigPath ---

    public function test_get_site_config_path(): void
    {
        $manager = $this->createManager();
        $path = $manager->getSiteConfigPath('blog');

        $this->assertStringEndsWith('blog.conf', $path);
        $this->assertStringContainsString('sites', $path);
    }

    // --- testConfig ---

    public function test_config_test_returns_valid_structure(): void
    {
        $manager = $this->createManager();
        $result = $manager->testConfig();

        $this->assertArrayHasKey('valid', $result);
        $this->assertArrayHasKey('output', $result);
        $this->assertIsBool($result['valid']);
        $this->assertIsString($result['output']);
    }

    // --- isRunning ---

    public function test_is_running_returns_bool(): void
    {
        $manager = $this->createManager();
        $result = $manager->isRunning();

        $this->assertIsBool($result);
    }

    // --- includeDirective ---

    public function test_include_directive_contains_sites_path(): void
    {
        $manager = $this->createManager();
        $directive = $manager->includeDirective();

        $this->assertStringContainsString('include', $directive);
        $this->assertStringContainsString('sites', $directive);
        $this->assertStringContainsString('*.conf', $directive);
    }
}
