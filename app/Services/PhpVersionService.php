<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhpVersionServiceInterface;
use App\Models\AppSetting;
use Exception;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;
use Symfony\Component\Process\Process;

final class PhpVersionService implements PhpVersionServiceInterface
{
    /** @var array<int, string> */
    private const PROBE_VERSIONS = ['7.4', '8.0', '8.1', '8.2', '8.3', '8.4'];

    /**
     * Get all installed PHP versions by probing system binaries.
     *
     * @return array<int, string> e.g. ['8.2', '8.3', '8.4']
     */
    public function getInstalledVersions(): array
    {
        // Prefer Valet's list when available (macOS Valet environment)
        $valetVersions = $this->getInstalledViaValet();

        if ($valetVersions !== []) {
            return $valetVersions;
        }

        return $this->getInstalledViaBinaryProbe();
    }

    /**
     * Get the current CLI PHP version (default `php` in PATH).
     */
    public function getCliVersion(): string
    {
        $process = new Process(['php', '--version']);
        $process->setTimeout(5);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        preg_match('/PHP (\d+\.\d+)/', $process->getOutput(), $matches);

        return $matches[1] ?? 'Unknown';
    }

    /**
     * Get the current web/FPM PHP version.
     * Tries Valet first, then active php-fpm, then falls back to CLI.
     */
    public function getWebVersion(): string
    {
        // Valet environment
        $valetVersion = $this->getWebVersionViaValet();

        if ($valetVersion !== null) {
            return $valetVersion;
        }

        // Check which php-fpm service is active (Linux systemd)
        foreach (array_reverse(self::PROBE_VERSIONS) as $version) {
            $process = new Process(['systemctl', 'is-active', '--quiet', "php{$version}-fpm"]);
            $process->setTimeout(3);
            $process->run();

            if ($process->isSuccessful()) {
                return $version;
            }
        }

        // Fall back to CLI PHP version
        return $this->getCliVersion();
    }

    /**
     * Switch the default system CLI PHP version via update-alternatives.
     */
    public function switchVersion(string $version): void
    {
        $version = trim($version);

        if ($version === '') {
            throw new RuntimeException('PHP version cannot be empty.');
        }

        if (! preg_match('/^\d+\.\d+$/', $version)) {
            throw new RuntimeException('Invalid PHP version format. Expected format: X.Y (e.g., 8.3)');
        }

        $this->switchViaUpdateAlternatives($version);
    }

    /**
     * Get Composer version.
     */
    public function getComposerVersion(): string
    {
        $process = new Process(['composer', '--version']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        preg_match('/Composer version (\d+\.\d+\.\d+)/', $process->getOutput(), $matches);

        return $matches[1] ?? 'Unknown';
    }

    /**
     * Switch CLI PHP via Linux update-alternatives.
     */
    private function switchViaUpdateAlternatives(string $version): void
    {
        $binary = null;

        foreach ($this->binaryCandidates($version) as $candidate) {
            if (file_exists($candidate)) {
                $binary = $candidate;
                break;
            }
        }

        if ($binary === null) {
            throw new RuntimeException("PHP {$version} binary not found on this system.");
        }

        // Try without sudo first (works if user owns the alternatives)
        $process = new Process(['update-alternatives', '--set', 'php', $binary]);
        $process->setTimeout(5);
        $process->run();

        if ($process->isSuccessful()) {
            return;
        }

        // Try with stored sudo password
        $sudoPassword = $this->getSudoPassword();

        if ($sudoPassword !== null) {
            $sudoProcess = new Process(['sudo', '-S', 'update-alternatives', '--set', 'php', $binary]);
            $sudoProcess->setInput($sudoPassword."\n");
            $sudoProcess->setTimeout(5);
            $sudoProcess->run();

            if ($sudoProcess->isSuccessful()) {
                return;
            }

            throw new RuntimeException(
                'sudo update-alternatives failed. Check your password in Settings → System.'
            );
        }

        throw new RuntimeException(
            "Requires sudo. Save your system password in Settings → System, or run manually: sudo update-alternatives --set php {$binary}"
        );
    }

    /**
     * Retrieve the stored sudo password (decrypted), or null if not set.
     */
    private function getSudoPassword(): ?string
    {
        $encrypted = AppSetting::getValue('sudo_password');

        if ($encrypted === null) {
            return null;
        }

        try {
            /** @var string */
            return Crypt::decrypt($encrypted);
        } catch (Exception) {
            return null;
        }
    }

    /**
     * Candidate binary paths to probe for a given version.
     * Covers Linux (apt), macOS (Homebrew/Valet), and PATH lookup.
     *
     * @return array<int, string>
     */
    private function binaryCandidates(string $version): array
    {
        return [
            "php{$version}",                                        // in PATH (Linux apt / any)
            "/usr/bin/php{$version}",                              // Linux apt default
            "/usr/local/bin/php{$version}",                        // compiled / manual install
            "/opt/homebrew/opt/php@{$version}/bin/php",            // macOS Apple Silicon Homebrew
            "/usr/local/opt/php@{$version}/bin/php",               // macOS Intel Homebrew
        ];
    }

    /**
     * Try to get installed versions via `valet installed`.
     *
     * @return array<int, string>
     */
    private function getInstalledViaValet(): array
    {
        $process = new Process(['valet', 'installed']);
        $process->setTimeout(5);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        preg_match_all('/php@(\d+\.\d+)/', $process->getOutput(), $matches);

        return count($matches[1]) > 0
            ? array_values(array_unique($matches[1]))
            : [];
    }

    /**
     * Probe each known version by attempting to run its binary.
     *
     * @return array<int, string>
     */
    private function getInstalledViaBinaryProbe(): array
    {
        $installed = [];

        foreach (self::PROBE_VERSIONS as $version) {
            foreach ($this->binaryCandidates($version) as $binary) {
                $process = new Process([$binary, '--version']);
                $process->setTimeout(3);
                $process->run();

                if ($process->isSuccessful()) {
                    $installed[] = $version;
                    break;
                }
            }
        }

        return $installed;
    }

    /**
     * Try to get the active web PHP version via Valet.
     */
    private function getWebVersionViaValet(): ?string
    {
        $process = new Process(['valet', 'which', 'php']);
        $process->setTimeout(5);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        $binaryPath = trim($process->getOutput());

        preg_match('/php@(\d+\.\d+)$/', $binaryPath, $matches);

        if (isset($matches[1])) {
            return $matches[1];
        }

        $versionProcess = new Process([$binaryPath, '--version']);
        $versionProcess->setTimeout(5);
        $versionProcess->run();

        if ($versionProcess->isSuccessful()) {
            preg_match('/PHP (\d+\.\d+)/', $versionProcess->getOutput(), $versionMatches);

            return $versionMatches[1] ?? null;
        }

        return null;
    }
}
