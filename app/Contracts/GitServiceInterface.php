<?php

declare(strict_types=1);

namespace App\Contracts;

interface GitServiceInterface
{
    /**
     * Check if Git is installed.
     */
    public function isInstalled(): bool;

    /**
     * Get the installed Git version.
     */
    public function getVersion(): string;

    /**
     * Get the Git binary path.
     */
    public function getBinaryPath(): string;

    /**
     * Get global Git configuration.
     *
     * @return array<string, string>
     */
    public function getGlobalConfig(): array;

    /**
     * Set global Git configuration values.
     *
     * @param  array<string, string>  $config
     */
    public function setGlobalConfig(array $config): void;

    /**
     * Get the current user name from global config.
     */
    public function getGlobalUserName(): ?string;

    /**
     * Get the current user email from global config.
     */
    public function getGlobalUserEmail(): ?string;

    /**
     * Set global user name.
     */
    public function setGlobalUserName(string $name): void;

    /**
     * Set global user email.
     */
    public function setGlobalUserEmail(string $email): void;

    /**
     * Get default branch name.
     */
    public function getDefaultBranch(): string;

    /**
     * Set default branch name.
     */
    public function setDefaultBranch(string $branch): void;

    /**
     * List all SSH keys in ~/.ssh directory.
     *
     * @return array<int, array{name: string, path: string, type: string, hasPubKey: bool}>
     */
    public function listSshKeys(): array;

    /**
     * Generate a new SSH key pair.
     *
     * @param  array{email: string, passphrase: string, type: string, comment: string}  $options
     * @return array{privateKey: string, publicKey: string, path: string}
     */
    public function generateSshKey(array $options): array;

    /**
     * Get the public key content.
     */
    public function getPublicKeyContent(string $keyPath): string;

    /**
     * Test SSH connection to a host.
     *
     * @param  array{host: string, port: int, keyPath: string}  $options
     * @return array{success: bool, output: string, error: string}
     */
    public function testSshConnection(array $options): array;

    /**
     * Scan a directory for Git repositories.
     *
     * @param  array<string>  $paths
     * @return array<int, array{name: string, path: string, branch: string, remote: string, commit: string, commitDate: string}>
     */
    public function scanRepositories(array $paths): array;

    /**
     * Clone a Git repository.
     *
     * @param  array{url: string, destination: string, branch: string, depth: int}  $options
     * @return array{success: bool, output: string, error: string}
     */
    public function cloneRepository(array $options): array;

    /**
     * Get repository status.
     *
     * @return array{branch: string, remote: string, ahead: int, behind: int, dirty: bool}
     */
    public function getRepositoryStatus(string $path): array;

    /**
     * Detect the available system package manager.
     *
     * @return string One of: apt, brew, yum, dnf, unknown
     */
    public function detectPackageManager(): string;

    /**
     * Install Git using the system's package manager.
     */
    public function installGit(): void;

    /**
     * Get all Git profiles for a user.
     *
     * @return array<int, array{id: int, name: string, user_name: string, user_email: string, default_branch: string, ssh_key_path: string|null, is_default: bool}>
     */
    public function getProfiles(int $userId): array;

    /**
     * Create a new Git profile.
     *
     * @param  array{name: string, user_name: string, user_email: string, default_branch: string, ssh_key_path: string|null}  $data
     * @return array{id: int, name: string, user_name: string, user_email: string, default_branch: string, ssh_key_path: string|null, is_default: bool}
     */
    public function createProfile(int $userId, array $data): array;

    /**
     * Update an existing Git profile.
     *
     * @param  array{name: string, user_name: string, user_email: string, default_branch: string, ssh_key_path: string|null}  $data
     */
    public function updateProfile(int $id, array $data): void;

    /**
     * Delete a Git profile.
     */
    public function deleteProfile(int $id): void;

    /**
     * Set a profile as the active profile.
     */
    public function setActiveProfile(int $id): void;

    /**
     * Get the active/default profile for a user.
     *
     * @return array{id: int, name: string, user_name: string, user_email: string, default_branch: string, ssh_key_path: string|null, is_default: bool}|null
     */
    public function getActiveProfile(int $userId): ?array;
}
