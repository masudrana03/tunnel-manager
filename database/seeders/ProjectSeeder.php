<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

final class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $projects = [
            [
                'name' => 'My Laravel App',
                'local_port' => 8000,
                'hostname' => 'laravel.yourdomain.com',
                'tunnel_name' => null,
                'auto_start' => false,
                'pinned' => true,
                'notes' => 'Main Laravel application.',
            ],
            [
                'name' => 'Next.js Frontend',
                'local_port' => 3000,
                'hostname' => 'nextjs.yourdomain.com',
                'tunnel_name' => null,
                'auto_start' => false,
                'pinned' => false,
                'notes' => 'React/Next.js frontend app.',
            ],
            [
                'name' => 'API Service',
                'local_port' => 5000,
                'hostname' => 'api.yourdomain.com',
                'tunnel_name' => null,
                'auto_start' => false,
                'pinned' => false,
                'notes' => 'Internal REST API service.',
            ],
        ];

        foreach ($projects as $project) {
            Project::query()->create($project);
        }
    }
}
