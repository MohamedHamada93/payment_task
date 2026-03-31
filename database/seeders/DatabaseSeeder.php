<?php

namespace Database\Seeders;

use App\Models\PaymentGatewayConfig;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        PaymentGatewayConfig::query()->upsert([
            [
                'gateway_name' => 'credit_card',
                'display_name' => 'Credit Card',
                'is_active' => true,
                'config' => json_encode(['merchant_id' => 'cc-demo']),
            ],
            [
                'gateway_name' => 'paypal',
                'display_name' => 'PayPal',
                'is_active' => true,
                'config' => json_encode(['merchant_id' => 'paypal-demo']),
            ],
        ], ['gateway_name'], ['display_name', 'is_active', 'config']);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
