<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhpVersionServiceInterface;
use App\Models\AppSetting;
use App\Support\Platform;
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
     * Get the current system CLI PHP version.
     *
     * Runs php --version inside a login shell so the result matches what the
     * user's interactive terminal would report (loads ~/.profile, /etc/profile,
     * etc.), rather than the PHP binary that launched the NativePHP process.
     */
    public function getCliVersion(): string
    {
        // Login shell replicates the user's interactive terminal PATH
        $loginShell = new Process(['bash', '-l', '-c', 'php --version 2>/dev/null']);
        $loginShell->setTimeout(5);
        $loginShell->run();

        if ($loginShell->isSuccessful()) {
            preg_match('/PHP (\d+\.\d+)/', $loginShell->getOutput(), $matches);

            if (isset($matches[1])) {
                return $matches[1];
            }
        }

        if (Platform::isMacos()) {
            // macOS fallback: resolve which php the login shell sees
            $which = new Process(['bash', '-l', '-c', 'which php 2>/dev/null']);
            $which->setTimeout(3);
            $which->run();
            $path = trim($which->getOutput());

            if ($path !== '' && file_exists($path)) {
                $ver = new Process([$path, '--version']);
                $ver->setTimeout(5);
                $ver->run();

                if ($ver->isSuccessful()) {
                    preg_match('/PHP (\d+\.\d+)/', $ver->getOutput(), $matches);

                    if (isset($matches[1])) {
                        return $matches[1];
                    }
                }
            }
        } else {
            // Linux fallback: update-alternatives (system-wide, not user-specific)
            $altProcess = new Process(['update-alternatives', '--query', 'php']);
            $altProcess->setTimeout(3);
            $altProcess->run();

            if ($altProcess->isSuccessful()) {
                preg_match('/^Value:\s+.*?php(\d+\.\d+)\s*$/m', $altProcess->getOutput(), $matches);

                if (isset($matches[1])) {
                    return $matches[1];
                }
            }
        }

        // Final fallback: bare php binary (may reflect NativePHP's own PHP)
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

        // Check which php-fpm service is active
        if (Platform::isMacos()) {
            $brewList = new Process(['brew', 'services', 'list']);
            $brewList->setTimeout(5);
            $brewList->run();

            if ($brewList->isSuccessful()) {
                $output = $brewList->getOutput();

                foreach (array_reverse(self::PROBE_VERSIONS) as $version) {
                    if (preg_match('/php@'.preg_quote($version, '/').'\s+started/i', $output)) {
                        return $version;
                    }
                }

                if (preg_match('/\bphp\s+started/i', $output)) {
                    return $this->getCliVersion();
                }
            }
        } else {
            // Linux systemd
            foreach (array_reverse(self::PROBE_VERSIONS) as $version) {
                $process = new Process(['systemctl', 'is-active', '--quiet', "php{$version}-fpm"]);
                $process->setTimeout(3);
                $process->run();

                if ($process->isSuccessful()) {
                    return $version;
                }
            }
        }

        // Fall back to CLI PHP version
        return $this->getCliVersion();
    }

    /**
     * Switch the default system CLI PHP version.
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

        if (Platform::isMacos()) {
            $this->switchViaBrewLink($version);
        } else {
            $this->switchViaUpdateAlternatives($version);
        }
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
     * Switch CLI PHP via Homebrew link on macOS.
     */
    private function switchViaBrewLink(string $version): void
    {
        // Unlink current php (ignore errors — nothing may be linked)
        $unlink = new Process(['brew', 'unlink', 'php']);
        $unlink->setTimeout(30);
        $unlink->run();

        // Unlink the target version if already linked as php@X.Y
        $unlinkVersion = new Process(['brew', 'unlink', "php@{$version}"]);
        $unlinkVersion->setTimeout(30);
        $unlinkVersion->run();

        // Link the target version
        $link = new Process(['brew', 'link', "php@{$version}", '--force']);
        $link->setTimeout(30);
        $link->run();

        if (! $link->isSuccessful()) {
            throw new RuntimeException(
                'Failed to link PHP '.$version.': '.$link->getErrorOutput()
            );
        }

        // Verify in login shell
        $verify = new Process(['bash', '-l', '-c', 'php --version 2>/dev/null']);
        $verify->setTimeout(5);
        $verify->run();

        preg_match('/PHP (\d+\.\d+)/', $verify->getOutput(), $matches);
        $newVersion = $matches[1] ?? 'unknown';

        if ($newVersion !== $version) {
            throw new RuntimeException(
                "PHP switch ran but 'php' still reports {$newVersion} instead of {$version}."
            );
        }
    }

    /**
     * Switch CLI PHP via update-alternatives on Linux, also updating the symlink the
     * user's login shell resolves 'php' to if it differs from /usr/bin/php.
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

        $sudoPassword = $this->getSudoPassword();

        // 1) Standard Debian/Ubuntu approach
        $this->runWithSudoFallback(['update-alternatives', '--set', 'php', $binary], $sudoPassword);

        // 2) Find where 'php' actually resolves in the user's login shell
        $loginPhpPath = $this->resolveLoginShellPhpPath();

        // 3) If it's a different symlink, update it too (silent — best-effort)
        if (
            $loginPhpPath !== null
            && $loginPhpPath !== '/usr/bin/php'
            && is_link($loginPhpPath)
        ) {
            $lnProcess = new Process(['ln', '-sf', $binary, $loginPhpPath]);
            $lnProcess->setTimeout(5);
            $lnProcess->run();

            if (! $lnProcess->isSuccessful() && $sudoPassword !== null) {
                $sudoLn = new Process(['sudo', '-S', 'ln', '-sf', $binary, $loginPhpPath]);
                $sudoLn->setInput($sudoPassword."\n");
                $sudoLn->setTimeout(5);
                $sudoLn->run();
            }
        }

        // 4) Verify the change is visible in the login shell
        $verifyProcess = new Process(['bash', '-l', '-c', 'php --version 2>/dev/null']);
        $verifyProcess->setTimeout(5);
        $verifyProcess->run();

        preg_match('/PHP (\d+\.\d+)/', $verifyProcess->getOutput(), $vMatches);
        $newVersion = $vMatches[1] ?? 'unknown';

        if ($newVersion !== $version) {
            throw new RuntimeException(
                "PHP switch ran but 'php' still reports {$newVersion} instead of {$version}. "
                .'The PHP binary may be managed outside update-alternatives on this system.'
            );
        }
    }

    /**
     * Run a command, retrying with sudo -S (stdin password) on failure.
     *
     * @param  array<int, string>  $command
     */
    private function runWithSudoFallback(array $command, ?string $sudoPassword): void
    {
        $process = new Process($command);
        $process->setTimeout(5);
        $process->run();

        if ($process->isSuccessful()) {
            return;
        }

        if ($sudoPassword !== null) {
            $sudoProcess = new Process(array_merge(['sudo', '-S'], $command));
            $sudoProcess->setInput($sudoPassword."\n");
            $sudoProcess->setTimeout(5);
            $sudoProcess->run();

            if ($sudoProcess->isSuccessful()) {
                return;
            }

            throw new RuntimeException(
                'Command failed with sudo. Check your password in Settings → System.'
            );
        }

        throw new RuntimeException(
            'Requires sudo. Save your system password in Settings → System, or run manually: sudo '
            .implode(' ', $command)
        );
    }

    /**
     * Return the path of 'php' as resolved by the user's login shell,
     * or null if it cannot be determined.
     */
    private function resolveLoginShellPhpPath(): ?string
    {
        $process = new Process(['bash', '-l', '-c', 'which php 2>/dev/null']);
        $process->setTimeout(3);
        $process->run();
        $path = trim($process->getOutput());

        return $path !== '' ? $path : null;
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
        $process->setTimeout(30);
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
