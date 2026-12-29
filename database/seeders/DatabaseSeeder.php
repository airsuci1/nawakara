<?php

namespace Database\Seeders;

use App\Models\ApprovalHistory;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@nawakara.test'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'role' => User::ROLE_SUPER_ADMIN,
            ]
        );

        $rina = User::firstOrCreate(
            ['email' => 'rina.wijaya@nawakara.test'],
            [
                'name' => 'Rina Wijaya',
                'password' => bcrypt('password'),
                'role' => User::ROLE_EMPLOYEE,
            ]
        );

        $budi = User::firstOrCreate(
            ['email' => 'budi.santoso@nawakara.test'],
            [
                'name' => 'Budi Santoso',
                'password' => bcrypt('password'),
                'role' => User::ROLE_MANAGER,
            ]
        );

        if (PurchaseRequest::where('request_number', 'PR-2026-8042')->doesntExist()) {
            $pr = PurchaseRequest::create([
                'request_number' => 'PR-2026-8042',
                'requester_id' => $rina->id,
                'title' => 'IT Equipment Q1',
                'status' => PurchaseRequest::STATUS_DRAFT,
                'grand_total' => 38100000,
            ]);

            $pr->items()->createMany([
                [
                    'name' => 'Laptop 14"',
                    'quantity' => 2,
                    'unit_price' => 15500000,
                    'line_total' => 31000000,
                ],
                [
                    'name' => 'USB-C Dock',
                    'quantity' => 2,
                    'unit_price' => 1850000,
                    'line_total' => 3700000,
                ],
                [
                    'name' => 'Monitor 27"',
                    'quantity' => 1,
                    'unit_price' => 3400000,
                    'line_total' => 3400000,
                ],
            ]);

            ApprovalHistory::create([
                'purchase_request_id' => $pr->id,
                'actor_id' => $rina->id,
                'action' => 'created',
                'comment' => null,
            ]);
        }
    }
}
