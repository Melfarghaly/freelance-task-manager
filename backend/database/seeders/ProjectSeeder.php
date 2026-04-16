<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::all();

        foreach ($clients as $client) {
            Project::create([
                'client_id'   => $client->id,
                'name'        => 'موقع إلكتروني - ' . $client->name,
                'description' => 'تطوير موقع إلكتروني احترافي',
                'status'      => 'active',
                'color'       => $client->color,
                'start_date'  => now()->subMonths(2),
                'end_date'    => now()->addMonths(2),
            ]);

            Project::create([
                'client_id'   => $client->id,
                'name'        => 'تطبيق موبايل - ' . $client->name,
                'description' => 'تطوير تطبيق موبايل للإدارة',
                'status'      => 'active',
                'color'       => '#8b5cf6',
            ]);
        }
    }
}
