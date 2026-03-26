<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\NodeServiceInterface;
use App\Models\AppSetting;
use RuntimeException;
use Symfony\Component\Process\Process;

final class NodeService implements NodeServiceInterface
{
    public function isInstalled(): bool
    {
        $process = new Process(['which', 'node']);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    public function isNvmInstalled(): bool
    {
        $home = getenv('HOME') ?: '/root';

        return file_exists($home.'/.nvm/nvm.sh');
    }

    public function getNvmVersion(): string
    {
        $process = $this->nvmCommand('nvm --version');
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        return trim($process->getOutput()) ?: 'Unknown';
    }

    public function getNodeVersion(): string
    {
        $process = new Process(['node', '--version']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        return ltrim(trim($process->getOutput()), 'v') ?: 'Unknown';
    }

    public function getNpmVersion(): string
    {
        $process = new Process(['npm', '--version']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        return trim($process->getOutput()) ?: 'Unknown';
    }

    public function isYarnInstalled(): bool
    {
        $process = new Process(['which', 'yarn']);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    public function getYarnVersion(): string
    {
        $process = new Process(['yarn', '--version']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        return trim($process->getOutput()) ?: 'Unknown';
    }

    /**
     * @return array<int, array{version: string, current: bool, lts: string|false}>
     */
    public function getInstalledVersions(): array
    {
        $home = getenv('HOME') ?: '/root';
        $versionsDir = $home.'/.nvm/versions/node';

        if (! is_dir($versionsDir)) {
            return [];
        }

        $aliasFile = $home.'/.nvm/alias/default';
        $current = file_exists($aliasFile)
            ? ltrim(trim((string) file_get_contents($aliasFile)), 'v')
            : '';

        $dirs = scandir($versionsDir);

        if ($dirs === false) {
            return [];
        }

        $versions = [];

        foreach ($dirs as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }

            $version = ltrim($dir, 'v');
            $versions[] = [
                'version' => $version,
                'current' => $version === $current,
                'lts' => false,
            ];
        }

        usort($versions, fn (array $a, array $b): int => version_compare($b['version'], $a['version']));

        return $versions;
    }

    public function setDefaultVersion(string $version): void
    {
        $escaped = escapeshellarg($version);
        $process = $this->nvmCommand("nvm alias default {$escaped}");
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to set default Node version: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function installVersion(string $version): void
    {
        $escaped = escapeshellarg($version);
        $process = $this->nvmCommand("nvm install {$escaped}");
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to install Node version: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function uninstallVersion(string $version): void
    {
        $escaped = escapeshellarg($version);
        $process = $this->nvmCommand("nvm uninstall {$escaped}");
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to uninstall Node version: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function getDefaultPackageManager(): string
    {
        return AppSetting::getValue('node_package_manager') ?? 'npm';
    }

    public function setDefaultPackageManager(string $manager): void
    {
        AppSetting::setValue('node_package_manager', $manager);
    }

    /**
     * @return array<int, array{name: string, version: string}>
     */
    public function listGlobalPackages(string $manager = 'npm'): array
    {
        if ($manager === 'yarn') {
            return $this->listYarnGlobalPackages();
        }

        return $this->listNpmGlobalPackages();
    }

    public function installGlobalPackage(string $package, string $manager): void
    {
        $args = $manager === 'yarn'
            ? ['yarn', 'global', 'add', $package]
            : ['npm', 'install', '-g', $package];

        $process = new Process($args);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to install package: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function uninstallGlobalPackage(string $package, string $manager): void
    {
        $args = $manager === 'yarn'
            ? ['yarn', 'global', 'remove', $package]
            : ['npm', 'uninstall', '-g', $package];

        $process = new Process($args);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to uninstall package: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function installYarn(): void
    {
        $process = new Process(['npm', 'install', '-g', 'yarn']);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to install Yarn: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function installNvm(): void
    {
        $installScript = 'curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.0/install.sh | bash';
        $process = Process::fromShellCommandline($installScript);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to install NVM: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    private function nvmCommand(string $cmd): Process
    {
        $home = getenv('HOME') ?: '/root';

        return Process::fromShellCommandline(
            "bash -c \"source {$home}/.nvm/nvm.sh 2>/dev/null && {$cmd}\""
        );
    }

    /**
     * @return array<int, array{name: string, version: string}>
     */
    private function listNpmGlobalPackages(): array
    {
        $process = new Process(['npm', 'list', '-g', '--depth=0', '--json']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $output = trim($process->getOutput());

        if ($output === '') {
            return [];
        }

        /** @var array{dependencies?: array<string, array{version?: string}>}|null $data */
        $data = json_decode($output, true);

        if (! is_array($data)) {
            return [];
        }

        $packages = [];

        foreach ($data['dependencies'] ?? [] as $name => $info) {
            if ($name === 'npm') {
                continue;
            }

            $packages[] = [
                'name' => $name,
                'version' => $info['version'] ?? '',
            ];
        }

        return $packages;
    }

    /**
     * @return array<int, array{name: string, version: string}>
     */
    private function listYarnGlobalPackages(): array
    {
        $process = new Process(['yarn', 'global', 'list', '--depth=0', '--json']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $packages = [];
        $lines = array_filter(explode("\n", trim($process->getOutput())));

        foreach ($lines as $line) {
            /** @var array{type?: string, data?: mixed}|null $entry */
            $entry = json_decode($line, true);

            if (! is_array($entry) || ($entry['type'] ?? '') !== 'list') {
                continue;
            }

            $rawData = $entry['data'] ?? null;
            /** @var array{type?: string, trees?: array<int, array{name?: string}>}|null $listData */
            $listData = is_array($rawData) ? $rawData : null;

            if ($listData === null) {
                continue;
            }

            foreach ($listData['trees'] ?? [] as $tree) {
                $raw = $tree['name'] ?? '';

                if ($raw === '') {
                    continue;
                }

                $atPos = mb_strrpos($raw, '@');

                if ($atPos !== false && $atPos > 0) {
                    $packages[] = [
                        'name' => mb_substr($raw, 0, $atPos),
                        'version' => mb_substr($raw, $atPos + 1),
                    ];
                } else {
                    $packages[] = ['name' => $raw, 'version' => ''];
                }
            }
        }

        return $packages;
    }
}
