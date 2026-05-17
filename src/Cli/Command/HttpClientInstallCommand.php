<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Cli\Command;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Publishes http-client.mlc configuration into the application.
 *
 * Usage: php ml http-client:install
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class HttpClientInstallCommand
{
    public function handle(): int
    {
        $projectRoot = $this->resolveProjectRoot();
        $packageRoot = dirname(__DIR__, 3);
        $source = "{$packageRoot}/config/http-client.mlc";
        $target = "{$projectRoot}/config/http-client.mlc";

        echo "\n\033[36;1mMonkeysLegion HTTP Client Installer\033[0m\n";
        echo "\033[90mPublishing http-client.mlc to config/\033[0m\n\n";

        if (!file_exists($source)) {
            echo "\033[31m✗ Source config not found\033[0m\n";
            return 1;
        }

        if (file_exists($target)) {
            echo "\033[33m⚠ config/http-client.mlc already exists. Skipping.\033[0m\n";
            return 0;
        }

        $dir = dirname($target);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            echo "\033[31m✗ Cannot create config directory\033[0m\n";
            return 1;
        }

        if (copy($source, $target)) {
            echo "\033[32m✓ Published\033[0m \033[36mconfig/http-client.mlc\033[0m\n";
        } else {
            echo "\033[31m✗ Failed to copy config file\033[0m\n";
            return 1;
        }

        echo "\n\033[32m✓ HTTP Client installation complete!\033[0m\n";
        echo "\033[90mEdit config/http-client.mlc to customize settings.\033[0m\n";

        return 0;
    }

    private function resolveProjectRoot(): string
    {
        if (function_exists('base_path')) {
            return base_path();
        }

        return getcwd() ?: dirname(__DIR__, 5);
    }
}
