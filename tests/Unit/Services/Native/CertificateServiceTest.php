<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\CertificateService;
use App\Services\Native\FileSystemHelper;
use App\Services\Native\NginxConfigManager;
use App\Services\Native\SupraConfigRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class CertificateServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private FileSystemHelper&MockObject $fs;

    private NginxConfigManager&MockObject $nginx;

    private CertificateService $service;

    private string $certPath = '/home/test/.config/supra/Certificates';

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->fs = $this->createMock(FileSystemHelper::class);
        $this->nginx = $this->createMock(NginxConfigManager::class);

        $this->service = new CertificateService(
            $this->config,
            $this->fs,
            $this->nginx,
        );

        $this->config->method('certificatesPath')->willReturn($this->certPath);
        // parseDomain: 'myapp' → 'myapp.test', 'myapp.test' → 'myapp.test'
        $this->config->method('parseDomain')->willReturnCallback(function (string $site) {
            if (str_ends_with($site, '.test')) {
                return $site;
            }

            return $site.'.test';
        });
    }

    public function test_ca_exists_returns_true_when_files_present(): void
    {
        $this->fs->method('exists')->willReturnMap([
            [$this->certPath.'/ca.key', true],
            [$this->certPath.'/ca.crt', true],
        ]);

        $this->assertTrue($this->service->caExists());
    }

    public function test_ca_exists_returns_false_when_missing(): void
    {
        $this->fs->method('exists')->willReturnMap([
            [$this->certPath.'/ca.key', false],
            [$this->certPath.'/ca.crt', false],
        ]);

        $this->assertFalse($this->service->caExists());
    }

    public function test_ca_exists_returns_false_if_only_key(): void
    {
        $this->fs->method('exists')->willReturnMap([
            [$this->certPath.'/ca.key', true],
            [$this->certPath.'/ca.crt', false],
        ]);

        $this->assertFalse($this->service->caExists());
    }

    public function test_is_secured_returns_true_when_cert_and_key_exist(): void
    {
        $this->fs->method('exists')->willReturnMap([
            [$this->certPath.'/myapp.test.crt', true],
            [$this->certPath.'/myapp.test.key', true],
        ]);

        $this->assertTrue($this->service->isSecured('myapp.test'));
    }

    public function test_is_secured_returns_false_when_no_cert(): void
    {
        $this->fs->method('exists')->willReturnMap([
            [$this->certPath.'/myapp.test.crt', false],
            [$this->certPath.'/myapp.test.key', false],
        ]);

        $this->assertFalse($this->service->isSecured('myapp.test'));
    }

    public function test_create_ca_returns_early_if_exists(): void
    {
        $this->fs->method('exists')->willReturnMap([
            [$this->certPath.'/ca.key', true],
            [$this->certPath.'/ca.crt', true],
        ]);

        $result = $this->service->createCA();

        $this->assertFalse($result['created']);
        $this->assertStringContainsString('already exists', $result['message']);
    }

    public function test_remove_cert_deletes_all_extensions(): void
    {
        $this->fs->method('exists')->willReturnCallback(function (string $path) {
            return str_ends_with($path, '.crt') || str_ends_with($path, '.key');
        });

        $this->fs->expects($this->exactly(2))->method('removeFile');

        $result = $this->service->removeCert('myapp');

        $this->assertTrue($result);
    }

    public function test_remove_cert_returns_false_if_no_files(): void
    {
        $this->fs->method('exists')->willReturn(false);

        $result = $this->service->removeCert('myapp');

        $this->assertFalse($result);
    }

    public function test_get_certificate_info_returns_null_if_no_cert(): void
    {
        $this->fs->method('exists')->willReturn(false);

        $this->assertNull($this->service->getCertificateInfo('myapp.test'));
    }

    public function test_secure_site_returns_early_if_already_secured(): void
    {
        // isSecured returns true for myapp.test
        $this->fs->method('exists')->willReturn(true);

        $result = $this->service->secureSite('myapp');

        $this->assertFalse($result['secured']);
        $this->assertStringContainsString('already secured', $result['message']);
    }

    public function test_unsecure_site_returns_early_if_not_secured(): void
    {
        // isSecured returns false for myapp.test
        $this->fs->method('exists')->willReturn(false);

        $result = $this->service->unsecureSite('myapp');

        $this->assertFalse($result['unsecured']);
        $this->assertStringContainsString('not secured', $result['message']);
    }
}
