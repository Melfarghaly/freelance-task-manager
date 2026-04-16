<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $colors = ['#6366f1', '#8b5cf6', '#06b6d4', '#10b981', '#f59e0b'];

        $clientsInfo = [
            ['name' => 'أحمد محمد', 'company' => 'شركة التقنية', 'budget_limit' => 5000],
            ['name' => 'شركة النجم', 'company' => 'النجم للتطوير', 'budget_limit' => 10000],
            ['name' => 'سارة خالد', 'company' => 'ستوديو الإبداع', 'budget_limit' => 3000],
        ];

        foreach ($clientsInfo as $i => $info) {
            $user = User::where('role', 'client')->skip($i)->first();
            Client::create([
                ...$info,
                'user_id' => $user?->id,
                'color'   => $colors[$i % count($colors)],
            ]);
        }
    }
}
