<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\GitServiceInterface;
use App\Models\AppSetting;
use App\Models\GitProfile;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\Process\Process;

class GitService implements GitServiceInterface
{
    private const SSH_DIR = '%s/.ssh';

    private const DEFAULT_SSH_KEY_TYPE = 'ed25519';

    public function __construct()
    {
        // Ensure SSH directory exists
        $sshDir = $this->getSshDir();
        if (! is_dir($sshDir)) {
            mkdir($sshDir, 0o700, true);
        }
    }

    public function isInstalled(): bool
    {
        $process = new Process(['which', 'git']);
        $process->run();

        return $process->isSuccessful();
    }

    public function getVersion(): string
    {
        $process = new Process(['git', '--version']);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $output = $process->getOutput();
        preg_match('/git version ([\d.]+)/', $output, $matches);

        return $matches[1] ?? 'Unknown';
    }

    public function getBinaryPath(): string
    {
        $process = new Process(['which', 'git']);
        $process->run();

        if (! $process->isSuccessful()) {
            return '/usr/bin/git';
        }

        return trim($process->getOutput());
    }

    public function getGlobalConfig(): array
    {
        $process = new Process(['git', 'config', '--global', '--list']);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $config = [];
        $lines = explode("\n", trim($process->getOutput()));

        foreach ($lines as $line) {
            if (empty($line)) {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) < 2) {
                continue;
            }

            [$key, $value] = $parts;
            $config[$key] = $value;
        }

        return $config;
    }

    public function setGlobalConfig(array $config): void
    {
        foreach ($config as $key => $value) {
            $process = new Process(['git', 'config', '--global', $key, $value]);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException("Failed to set git config {$key}: {$process->getErrorOutput()}");
            }
        }
    }

    public function getGlobalUserName(): ?string
    {
        $config = $this->getGlobalConfig();

        return $config['user.name'] ?? null;
    }

    public function getGlobalUserEmail(): ?string
    {
        $config = $this->getGlobalConfig();

        return $config['user.email'] ?? null;
    }

    public function setGlobalUserName(string $name): void
    {
        $this->setGlobalConfig(['user.name' => $name]);
    }

    public function setGlobalUserEmail(string $email): void
    {
        $this->setGlobalConfig(['user.email' => $email]);
    }

    public function getDefaultBranch(): string
    {
        $config = $this->getGlobalConfig();

        return $config['init.defaultBranch'] ?? 'main';
    }

    public function setDefaultBranch(string $branch): void
    {
        $this->setGlobalConfig(['init.defaultBranch' => $branch]);
    }

    public function listSshKeys(): array
    {
        $sshDir = $this->getSshDir();
        $files = scandir($sshDir) ?: [];
        $keys = [];

        foreach ($files as $file) {
            if (str_starts_with($file, '.')) {
                continue;
            }

            $fullPath = $sshDir.'/'.$file;
            if (! is_file($fullPath)) {
                continue;
            }

            $type = $this->detectKeyType($file);

            $keys[] = [
                'name' => $file,
                'path' => $fullPath,
                'type' => $type,
                'hasPubKey' => file_exists($fullPath.'.pub'),
            ];
        }

        return $keys;
    }

    public function generateSshKey(array $options): array
    {
        $email = $options['email'] ?? 'user@example.com';
        $passphrase = $options['passphrase'] ?? '';
        $type = $options['type'] ?? self::DEFAULT_SSH_KEY_TYPE;
        $comment = $options['comment'] ?? 'tunnel-manager';

        $keyPath = $this->getSshDir().'/id_'.$type;
        $pubKeyPath = $keyPath.'.pub';

        if (file_exists($keyPath)) {
            throw new RuntimeException("SSH key already exists: {$keyPath}");
        }

        $command = [
            'ssh-keygen',
            '-t', $type,
            '-C', $comment,
            '-f', $keyPath,
        ];

        if ($passphrase !== '') {
            $command[] = '-N';
            $command[] = $passphrase;
        } else {
            $command[] = '-N';
            $command[] = '';
        }

        $process = new Process($command);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException("Failed to generate SSH key: {$process->getErrorOutput()}");
        }

        return [
            'privateKey' => $keyPath,
            'publicKey' => $pubKeyPath,
            'path' => $keyPath,
        ];
    }

    public function getPublicKeyContent(string $keyPath): string
    {
        $pubKeyPath = str_ends_with($keyPath, '.pub') ? $keyPath : $keyPath.'.pub';

        if (! file_exists($pubKeyPath)) {
            return '';
        }

        $content = file_get_contents($pubKeyPath);
        if ($content === false) {
            return '';
        }

        return trim($content);
    }

    public function testSshConnection(array $options): array
    {
        $host = $options['host'] ?? 'github.com';
        $port = $options['port'] ?? 22;
        $keyPath = $options['keyPath'] ?? null;

        $command = ['ssh', '-p', (string) $port, '-o', 'ConnectTimeout=5', '-o', 'BatchMode=yes'];

        if ($keyPath !== null) {
            $command[] = '-i';
            $command[] = $keyPath;
        }

        $command[] = $host;
        $command[] = 'echo';

        $process = new Process($command);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    public function scanRepositories(array $paths): array
    {
        $repos = [];

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $item) {
                if (! $item->isDir()) {
                    continue;
                }

                $gitDir = $item->getPathName().'/.git';
                if (! is_dir($gitDir)) {
                    continue;
                }

                $repoPath = $item->getPathName();
                $status = $this->getRepositoryStatus($repoPath);

                $repos[] = [
                    'name' => basename($repoPath),
                    'path' => $repoPath,
                    'branch' => $status['branch'],
                    'remote' => $status['remote'],
                    'commit' => $status['commit'] ?? '',
                    'commitDate' => $status['commitDate'] ?? '',
                ];
            }
        }

        return $repos;
    }

    public function cloneRepository(array $options): array
    {
        $url = $options['url'];
        $destination = $options['destination'];
        $branch = $options['branch'] ?? null;
        $depth = $options['depth'] ?? null;

        if (! is_dir($destination)) {
            mkdir($destination, 0o755, true);
        }

        $command = ['git', 'clone'];

        if ($branch !== null) {
            $command[] = '--branch';
            $command[] = $branch;
        }

        if ($depth !== null) {
            $command[] = '--depth';
            $command[] = (string) $depth;
        }

        $command[] = $url;
        $command[] = $destination;

        $process = new Process($command);
        $process->run();

        return [
            'success' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    public function getRepositoryStatus(string $path): array
    {
        if (! is_dir($path.'/.git')) {
            return [
                'branch' => 'N/A',
                'remote' => 'N/A',
                'ahead' => 0,
                'behind' => 0,
                'dirty' => false,
            ];
        }

        // Get current branch
        $branchProcess = new Process(['git', '-C', $path, 'rev-parse', '--abbrev-ref', 'HEAD']);
        $branchProcess->run();
        $branch = trim($branchProcess->getOutput()) ?: 'N/A';

        // Get remote
        $remoteProcess = new Process(['git', '-C', $path, 'config', '--get', 'remote.origin.url']);
        $remoteProcess->run();
        $remote = trim($remoteProcess->getOutput()) ?: 'N/A';

        // Get ahead/behind
        $aheadBehindProcess = new Process(['git', '-C', $path, 'rev-list', '--left-right', '--count', 'origin/'.$branch.'...HEAD']);
        $aheadBehindProcess->run();
        $count = trim($aheadBehindProcess->getOutput());
        [$behind, $ahead] = explode("\t", $count."\t0");

        // Get dirty status
        $statusProcess = new Process(['git', '-C', $path, 'status', '--porcelain']);
        $statusProcess->run();
        $dirty = trim($statusProcess->getOutput()) !== '';

        // Get last commit
        $commitProcess = new Process(['git', '-C', $path, 'log', '-1', '--format=%H|%ci']);
        $commitProcess->run();
        $commitOutput = trim($commitProcess->getOutput());

        if ($commitOutput !== '') {
            [$commit, $commitDate] = explode('|', $commitOutput, 2);
        } else {
            $commit = 'N/A';
            $commitDate = 'N/A';
        }

        return [
            'branch' => $branch,
            'remote' => $remote,
            'ahead' => (int) $ahead,
            'behind' => (int) $behind,
            'dirty' => $dirty,
            'commit' => $commit,
            'commitDate' => $commitDate,
        ];
    }

    public function detectPackageManager(): string
    {
        // Check for apt (Debian/Ubuntu)
        if (file_exists('/usr/bin/apt')) {
            return 'apt';
        }

        // Check for brew (macOS)
        if ($this->commandExists('brew')) {
            return 'brew';
        }

        // Check for yum/dnf (RHEL/Fedora)
        if (file_exists('/usr/bin/yum')) {
            return 'yum';
        }

        if (file_exists('/usr/bin/dnf')) {
            return 'dnf';
        }

        return 'unknown';
    }

    public function installGit(): void
    {
        $manager = $this->detectPackageManager();
        $sudoPassword = AppSetting::getValue('sudo_password');

        if ($sudoPassword === null) {
            throw new RuntimeException('Sudo password not configured. Please set it in System Settings.');
        }

        $command = match ($manager) {
            'apt' => 'apt install -y git',
            'brew' => 'brew install git',
            'yum' => 'yum install -y git',
            'dnf' => 'dnf install -y git',
            default => throw new RuntimeException('Unsupported package manager: '.$manager.'. Please install Git manually.'),
        };

        $escapedPassword = escapeshellarg($sudoPassword);
        $process = Process::fromShellCommandline(
            "echo {$escapedPassword} | sudo -S {$command}"
        );
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to install Git: '.($process->getErrorOutput() ?: $process->getOutput()));
        }
    }

    public function getProfiles(int $userId): array
    {
        $profiles = GitProfile::query()->where('user_id', $userId)
            ->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->get();

        return $profiles->map(fn (GitProfile $profile) => [
            'id' => $profile->id,
            'name' => $profile->name,
            'user_name' => $profile->user_name,
            'user_email' => $profile->user_email,
            'default_branch' => $profile->default_branch,
            'ssh_key_path' => $profile->ssh_key_path,
            'is_default' => $profile->is_default,
        ])->toArray();
    }

    public function createProfile(int $userId, array $data): array
    {
        $profile = GitProfile::create([
            'user_id' => $userId,
            'name' => $data['name'],
            'user_name' => $data['user_name'],
            'user_email' => $data['user_email'],
            'default_branch' => $data['default_branch'] ?? 'main',
            'ssh_key_path' => $data['ssh_key_path'] ?? null,
            'is_default' => false,
        ]);

        return [
            'id' => $profile->id,
            'name' => $profile->name,
            'user_name' => $profile->user_name,
            'user_email' => $profile->user_email,
            'default_branch' => $profile->default_branch,
            'ssh_key_path' => $profile->ssh_key_path,
            'is_default' => $profile->is_default,
        ];
    }

    public function updateProfile(int $id, array $data): void
    {
        $profile = GitProfile::findOrFail($id);
        $profile->update([
            'name' => $data['name'],
            'user_name' => $data['user_name'],
            'user_email' => $data['user_email'],
            'default_branch' => $data['default_branch'] ?? 'main',
            'ssh_key_path' => $data['ssh_key_path'] ?? null,
        ]);
    }

    public function deleteProfile(int $id): void
    {
        $profile = GitProfile::findOrFail($id);

        if ($profile->is_default) {
            throw new RuntimeException('Cannot delete the active profile');
        }

        $profile->delete();
    }

    public function setActiveProfile(int $id): void
    {
        $profile = GitProfile::findOrFail($id);

        // Update global Git config
        $this->setGlobalUserName($profile->user_name);
        $this->setGlobalUserEmail($profile->user_email);
        $this->setDefaultBranch($profile->default_branch);

        // Mark all profiles as non-default
        GitProfile::query()->where('user_id', $profile->user_id)
            ->update(['is_default' => false]);

        // Set this profile as default
        $profile->is_default = true;
        $profile->save();
    }

    public function getActiveProfile(int $userId): ?array
    {
        $profile = GitProfile::query()->where('user_id', $userId)
            ->where('is_default', true)
            ->first();

        if ($profile === null) {
            return null;
        }

        return [
            'id' => $profile->id,
            'name' => $profile->name,
            'user_name' => $profile->user_name,
            'user_email' => $profile->user_email,
            'default_branch' => $profile->default_branch,
            'ssh_key_path' => $profile->ssh_key_path,
            'is_default' => $profile->is_default,
        ];
    }

    private function getSshDir(): string
    {
        $home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '/root');

        return sprintf(self::SSH_DIR, $home);
    }

    private function detectKeyType(string $filename): string
    {
        if (str_starts_with($filename, 'id_rsa')) {
            return 'RSA';
        }

        if (str_starts_with($filename, 'id_ed25519') || str_starts_with($filename, 'id_ed25519_')) {
            return 'ED25519';
        }

        if (str_starts_with($filename, 'id_ecdsa')) {
            return 'ECDSA';
        }

        if (str_starts_with($filename, 'id_dsa')) {
            return 'DSA';
        }

        return 'Unknown';
    }

    private function commandExists(string $command): bool
    {
        $process = new Process(['which', $command]);
        $process->run();

        return $process->isSuccessful();
    }
}
