<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MyciInitialSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@myci.test'],
            [
                'name' => 'Admin MYCI',
                'phone' => '082335952330',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('users')->updateOrInsert(
            ['email' => 'kasir@myci.test'],
            [
                'name' => 'Kasir MYCI',
                'phone' => '082335952330',
                'password' => Hash::make('password'),
                'role' => 'kasir',
                'is_active' => true,
                'email_verified_at' => now(),
                'remember_token' => Str::random(10),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('restaurant_settings')->updateOrInsert(
            ['id' => 1],
            [
                'restaurant_name' => 'MYCI',
                'tagline' => 'Kedai Receh',
                'phone' => '082335952330',
                'whatsapp_number' => '6282335952330',
                'address' => 'Jl. Sriwijaya No.11, Paal Satu, Kec. Tj. Pandan, Kabupaten Belitung, Kepulauan Bangka Belitung 33411',
                'google_maps_embed_url' => 'https://www.google.com/maps?q=-2.7359355,107.644299&z=17&output=embed',
                'dp_percentage' => 30,
                'minimum_dp_amount' => 25000,
                'payment_timeout_minutes' => 30,
                'cancellation_cutoff_hours' => 3,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $menus = [
            [
                'name' => 'Nasi Ayam',
                'slug' => 'nasi-ayam',
                'description' => 'Nasi dengan ayam berbumbu khas, cocok untuk makan siang maupun makan malam.',
                'price' => 20000,
                'image' => 'assets/images/menu/nasi-ayam.png',
                'is_featured' => true,
                'is_available' => true,
            ],
            [
                'name' => 'Nasi Paru',
                'slug' => 'nasi-paru',
                'description' => 'Nasi dengan paru gurih untuk pelanggan yang menyukai rasa lebih kuat.',
                'price' => 25000,
                'image' => 'assets/images/menu/nasi-paru.png',
                'is_featured' => true,
                'is_available' => true,
            ],
            [
                'name' => 'Sate Taichan',
                'slug' => 'sate-taichan',
                'description' => 'Sate dengan rasa gurih dan pedas, cocok untuk makan santai bersama teman.',
                'price' => 22000,
                'image' => 'assets/images/menu/sate-taichan.png',
                'is_featured' => true,
                'is_available' => true,
            ],
        ];

        foreach ($menus as $menu) {
            DB::table('menus')->updateOrInsert(
                ['slug' => $menu['slug']],
                array_merge($menu, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }

        for ($number = 1; $number <= 10; $number++) {
            DB::table('restaurant_tables')->updateOrInsert(
                ['table_number' => $number],
                [
                    'capacity' => $number <= 6 ? 4 : 6,
                    'status' => 'available',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        DB::table('promos')->updateOrInsert(
            ['name' => 'Promo Upload Instagram'],
            [
                'description' => 'Promo diberikan oleh Admin atau Kasir kepada pelanggan yang mengunggah foto atau video saat makan di MYCI ke Instagram.',
                'type' => 'fixed',
                'value' => 5000,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
