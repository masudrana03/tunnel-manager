<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;
use Symfony\Component\Process\Process;

class SetupService
{
    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly SystemService $system,
        private readonly NginxConfigManager $nginx,
        private readonly DnsMasqService $dnsMasq,
        private readonly PhpFpmService $phpFpm,
        private readonly CertificateService $certificate,
    ) {}

    public function install(): array
    {
        $results = [];
        $success = true;

        try {
            $domain = $this->config->getDomain();

            $results['nginx_base'] = $this->installNginxBaseConfig();
            if (! $results['nginx_base']['success']) {
                $success = false;
            }

            $results['nginx_server'] = $this->installNginxServerConfig();
            if (! $results['nginx_server']['success']) {
                $success = false;
            }

            $results['dnsmasq'] = $this->dnsMasq->install($domain);
            if (! $results['dnsmasq']['installed']) {
                $success = false;
            }

            $phpVersion = $this->detectSystemPhpVersion();
            if ($phpVersion === null) {
                $results['php_fpm'] = [
                    'success' => false,
                    'message' => 'No PHP-FPM version detected on system',
                ];
                $success = false;
            } else {
                $results['php_fpm'] = $this->phpFpm->install($phpVersion);
                if (! $results['php_fpm']['installed']) {
                    $success = false;
                }
            }

            $results['certificate'] = $this->certificate->createCA();
            if (! $results['certificate']['created']) {
                $results['certificate']['message'] = $results['certificate']['message'] ?? 'CA not created';
            }

            $this->config->install();
            $results['config'] = [
                'success' => true,
                'message' => 'Supra config initialized',
            ];
        } catch (RuntimeException $e) {
            $success = false;
            $results['error'] = $e->getMessage();
        }

        $results['success'] = $success;

        return $results;
    }

    public function uninstall(): array
    {
        $results = [];
        $success = true;

        try {
            // Removes our config files and restarts dnsmasq without them.
            // dnsmasq itself is NOT stopped — it remains running for DNS.
            $results['dnsmasq'] = $this->dnsMasq->uninstall();
            if (! $results['dnsmasq']['uninstalled']) {
                $success = false;
            }

            $nginxRemoved = $this->removeNginxConfigs();
            $results['nginx'] = [
                'success' => $nginxRemoved,
                'message' => $nginxRemoved ? 'Nginx configs removed' : 'Failed to remove nginx configs',
            ];
            if (! $nginxRemoved) {
                $success = false;
            }

            $this->config->uninstall();
            $results['config'] = [
                'success' => true,
                'message' => 'Supra config directory removed',
            ];
        } catch (RuntimeException $e) {
            $success = false;
            $results['error'] = $e->getMessage();
        }

        $results['success'] = $success;

        return $results;
    }

    public function checkRequirements(): array
    {
        return [
            'nginx' => [
                'name' => 'Nginx',
                'status' => $this->checkNginx() ? 'pass' : 'fail',
                'required' => 'Web server',
            ],
            'php_fpm' => [
                'name' => 'PHP-FPM',
                'status' => $this->checkPhpFpm() ? 'pass' : 'fail',
                'required' => 'PHP processing',
            ],
            'dnsmasq' => [
                'name' => 'Dnsmasq',
                'status' => $this->checkDnsmasq() ? 'pass' : 'fail',
                'required' => 'DNS resolution',
            ],
            'mysql' => [
                'name' => 'MySQL',
                'status' => $this->checkMysql() ? 'pass' : 'fail',
                'required' => 'Database',
            ],
            'sudo_access' => [
                'name' => 'Sudo access',
                'status' => $this->checkSudoAccess() ? 'pass' : 'fail',
                'required' => 'Service management',
            ],
        ];
    }

    public function isInstalled(): bool
    {
        return $this->config->exists();
    }

    private function installNginxBaseConfig(): array
    {
        try {
            if ($this->nginx->isIncludeRegistered()) {
                return [
                    'success' => true,
                    'message' => 'Nginx include already registered',
                ];
            }

            $this->nginx->registerInclude();

            return [
                'success' => true,
                'message' => 'Nginx base config installed',
            ];
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'message' => 'Failed to install nginx base config: '.$e->getMessage(),
            ];
        }
    }

    private function installNginxServerConfig(): array
    {
        try {
            $configDir = $this->config->nginxPath();
            $this->fs->ensureDir($configDir);

            return [
                'success' => true,
                'message' => 'Nginx server config directory created',
            ];
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'message' => 'Failed to install nginx server config: '.$e->getMessage(),
            ];
        }
    }

    private function removeNginxConfigs(): bool
    {
        $sitesEnabledDir = '/etc/nginx/sites-enabled';
        $removed = false;

        if (is_dir($sitesEnabledDir)) {
            $files = scandir($sitesEnabledDir);
            if ($files !== false) {
                foreach ($files as $file) {
                    if (str_starts_with($file, 'supra-')) {
                        $path = $sitesEnabledDir.'/'.$file;
                        exec("sudo rm -f {$path} 2>&1");
                        $removed = true;
                    }
                }
            }
        }

        return $removed || ! $this->nginx->isIncludeRegistered();
    }

    private function detectSystemPhpVersion(): ?string
    {
        $versions = $this->phpFpm->getInstalledVersions();

        return $versions[0] ?? null;
    }

    private function checkNginx(): bool
    {
        $process = new Process(['which', 'nginx']);
        $process->run();

        return $process->isSuccessful();
    }

    private function checkPhpFpm(): bool
    {
        $versions = $this->phpFpm->getInstalledVersions();

        return count($versions) > 0;
    }

    private function checkDnsmasq(): bool
    {
        $process = new Process(['which', 'dnsmasq']);
        $process->run();

        return $process->isSuccessful();
    }

    private function checkMysql(): bool
    {
        $process = new Process(['which', 'mysql']);
        $process->run();

        return $process->isSuccessful();
    }

    private function checkSudoAccess(): bool
    {
        $process = new Process(['sudo', '-n', 'true']);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }
}
