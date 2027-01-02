<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('123456');

        // Institution (3FN multi-tenant root)
        DB::table('institutions')->upsert([
            [
                'id' => 'demo-school',
                'name' => 'Colegio Mi Lonchera',
                'ruc' => null,
                'address' => 'Ecuador',
                'currency_code' => 'USD',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['id'], ['name', 'currency_code', 'is_active', 'updated_at']);

        // Default Recess Slots (1FN)
        foreach ([
            ['code' => 'asap', 'label' => 'Lo antes posible', 'start_time' => null, 'end_time' => null],
            ['code' => 'recreo', 'label' => 'Recreo 10:30', 'start_time' => '10:30', 'end_time' => '11:00'],
            ['code' => 'almuerzo', 'label' => 'Almuerzo 12:45', 'start_time' => '12:45', 'end_time' => '13:30'],
        ] as $slot) {
            DB::table('recess_slots')->updateOrInsert(
                ['institution_id' => 'demo-school', 'code' => $slot['code']],
                [...$slot, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // Bars
        DB::table('bars')->upsert([
            [
                'id' => 'bar-central',
                'institution_id' => 'demo-school',
                'name' => 'Bar central',
                'currency_code' => 'USD',
                'is_open' => true,
                'next_pickup_slot_label' => 'Recreo 10:30',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'bar-primaria',
                'institution_id' => 'demo-school',
                'name' => 'Bar primaria',
                'currency_code' => 'USD',
                'is_open' => true,
                'next_pickup_slot_label' => 'Recreo 10:15',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['id'], ['institution_id', 'name', 'currency_code', 'is_open', 'next_pickup_slot_label', 'updated_at']);

        // Guardian
        $guardian = User::updateOrCreate(
            ['email' => 'tutor@milonchera.edu'],
            [
                'name' => 'Carolina Morales',
                'username' => 'tutor',
                'password' => $password,
                'role' => 'guardian',
                'available_balance' => 45.00,
                'daily_limit' => 25.00,
                'api_token' => 'ml-demo-guardian-token',
            ]
        );

        // Students
        $student1 = User::updateOrCreate(
            ['email' => 'estudiante@milonchera.edu'],
            [
                'name' => 'Daniel Morales',
                'username' => 'estudiante',
                'password' => $password,
                'role' => 'student',
                'course' => '7mo A',
                'parallel' => 'A',
                'shift' => 'Jornada mañana',
                'purchase_status' => 'enabled',
                'daily_limit' => 12.00,
                'available_balance' => 18.50,
                'restrictions' => ['Maní', 'Bebidas energéticas', 'Colorantes artificiales'],
                'allowed_slots' => ['asap', 'recreo', 'almuerzo'],
                'low_balance_threshold' => 5.00,
                'notify_on_purchase' => true,
                'guardian_id' => $guardian->id,
                'api_token' => 'ml-demo-student-token',
            ]
        );

        $student2 = User::updateOrCreate(
            ['email' => 'sofia@milonchera.edu'],
            [
                'name' => 'Sofía Morales',
                'username' => 'sofia',
                'password' => $password,
                'role' => 'student',
                'course' => '4to B',
                'parallel' => 'B',
                'shift' => 'Jornada mañana',
                'purchase_status' => 'paused',
                'daily_limit' => 10.00,
                'available_balance' => 15.00,
                'restrictions' => ['Dulces pausados', 'Lácteos'],
                'allowed_slots' => ['recreo'],
                'low_balance_threshold' => 5.00,
                'notify_on_purchase' => true,
                'guardian_id' => $guardian->id,
                'api_token' => 'ml-demo-sofia-token',
            ]
        );

        $student1->syncNormalizedStudentData($guardian->id);
        $student2->syncNormalizedStudentData($guardian->id);

        // Staff roles
        User::updateOrCreate(
            ['email' => 'cajero@milonchera.edu'],
            [
                'name' => 'Ana Gómez',
                'username' => 'cajero',
                'password' => $password,
                'role' => 'cashier',
                'bar_id' => 'bar-central',
                'is_active' => true,
                'api_token' => 'ml-demo-cashier-token',
            ]
        );

        User::updateOrCreate(
            ['email' => 'operador@milonchera.edu'],
            [
                'name' => 'Luis Herrera',
                'username' => 'operador',
                'password' => $password,
                'role' => 'operator',
                'bar_id' => 'bar-central',
                'is_active' => true,
                'api_token' => 'ml-demo-operator-token',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@milonchera.edu'],
            [
                'name' => 'Carlos Arias',
                'username' => 'admin',
                'password' => $password,
                'role' => 'bar_admin',
                'bar_id' => 'bar-central',
                'is_active' => true,
                'api_token' => 'ml-demo-admin-token',
            ]
        );

        User::updateOrCreate(
            ['email' => 'colegio@milonchera.edu'],
            [
                'name' => 'Rectora Elena Paredes',
                'username' => 'colegio',
                'password' => $password,
                'role' => 'school_admin',
                'api_token' => 'ml-demo-school-admin-token',
            ]
        );

        // SaaS Super Admin (Filament panel owner)
        $superAdminEmail = env('SUPER_ADMIN_EMAIL', 'superadmin@milonchera.app');
        $superAdminPassword = env('SUPER_ADMIN_PASSWORD', 'SuperAdmin2027!');
        User::updateOrCreate(
            ['email' => $superAdminEmail],
            [
                'name' => 'Administrador SaaS',
                'username' => 'superadmin',
                'password' => Hash::make($superAdminPassword),
                'role' => 'super_admin',
                'institution_id' => 'demo-school',
                'institution_name' => 'Mi Lonchera SaaS',
                'is_active' => true,
            ]
        );

        // Catalog products (base currency: USD)
        $products = [
            // Featured combo
            ['combo-destacado', 'Combos', 'Combo recreo saludable', 'Sánduche de pollo, fruta picada y agua para retirar en el bar central.', 5.50, true, true, ['recreo', 'balanceado']],
            ['combo-1', 'Combos', 'Combo almuerzo ligero', 'Bowl de pollo, ensalada fresca y jugo natural.', 4.90, false, false, ['almuerzo', 'proteina']],
            ['combo-2', 'Combos', 'Lonchera de frutas', 'Mix de frutas de temporada con yogur y granola.', 3.25, true, false, ['fresco', 'sin fritura']],
            ['combo-3', 'Combos', 'Combo energía escolar', 'Yogur bebible, granola artesanal y banano.', 4.50, true, false, ['yogur', 'granola']],
            ['combo-4', 'Combos', 'Combo vegetariano', 'Wrap de vegetales asados y limonada natural.', 4.75, true, false, ['vegetariano']],
            // Bebidas
            ['bebida-1', 'Bebidas', 'Agua sin gas', 'Botella 500 ml fría.', 1.00, false, false, ['hidratacion']],
            ['bebida-2', 'Bebidas', 'Jugo natural de naranja', 'Recién exprimido sin azúcar añadida.', 1.75, true, false, ['natural']],
            ['bebida-3', 'Bebidas', 'Yogur con granola', 'Yogur natural con miel y granola.', 2.25, false, false, ['lacteo']],
            ['bebida-4', 'Bebidas', 'Jugo de mango', 'Pulpa natural en agua.', 1.75, true, false, ['natural']],
            ['bebida-5', 'Bebidas', 'Avena fría', 'Avena casera con canela.', 1.60, false, false, ['energia']],
            ['bebida-6', 'Bebidas', 'Limonada suave', 'Limonada fresca baja en azúcar.', 1.50, false, false, ['refrescante']],
            // Frutas
            ['fruta-1', 'Frutas', 'Fruta picada', 'Porción mixta de manzana, melón y uvas.', 1.75, true, false, ['fresco']],
            ['fruta-2', 'Frutas', 'Banano', 'Unidad madura seleccionada.', 0.75, false, false, ['simple']],
            ['fruta-3', 'Frutas', 'Manzana roja', 'Lavada y lista para comer.', 1.00, false, false, ['fresco']],
            ['fruta-4', 'Frutas', 'Fresas con yogur', 'Fresas frescas con yogur griego.', 2.50, true, false, ['lacteo']],
            ['fruta-5', 'Frutas', 'Ensalada tropical', 'Mango, piña y sandía en cubos.', 2.25, true, false, ['mixto']],
            // Salados
            ['salado-1', 'Salados', 'Sánduche de pollo', 'Pan integral con pechuga desmechada y lechuga.', 3.25, true, false, ['proteina']],
            ['salado-2', 'Salados', 'Empanada horneada', 'Rellena de pollo y papa, sin fritura.', 1.60, false, false, ['horneado']],
            ['salado-3', 'Salados', 'Wrap de queso', 'Tortilla integral con queso mozzarella y tomate.', 3.50, false, false, ['integral']],
            ['salado-4', 'Salados', 'Arepa con queso', 'Arepa asada con queso campesino.', 2.00, true, false, ['clasico']],
            ['salado-5', 'Salados', 'Tostada de aguacate', 'Pan artesanal con aguacate fresco.', 3.75, true, false, ['vegetariano']],
            ['salado-6', 'Salados', 'Bowl de pollo y arroz', 'Almuerzo balanceado con vegetales.', 4.80, false, false, ['almuerzo']],
            // Dulces
            ['dulce-1', 'Dulces', 'Flan escolar', 'Porción individual baja en azúcar.', 1.75, false, false, ['postre']],
            ['dulce-2', 'Dulces', 'Chocobanano', 'Banano cubierto con cacao 70%.', 1.85, false, false, ['cacao']],
            ['dulce-3', 'Dulces', 'Pan de banano', 'Horneado artesanal sin conservantes.', 2.00, false, false, ['horneado']],
            ['dulce-4', 'Dulces', 'Granola dulce', 'Barras crocantes con miel natural.', 1.50, false, false, ['energia']],
        ];

        $foodImages = [
            'combo-destacado' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=600&q=80',
            'combo-1' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=600&q=80',
            'combo-2' => 'https://images.unsplash.com/photo-1490474418585-ba9bad8fd0ea?w=600&q=80',
            'combo-3' => 'https://images.unsplash.com/photo-1511690743698-d9d85f2fbf38?w=600&q=80',
            'combo-4' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=600&q=80',
            'bebida-1' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=600&q=80',
            'bebida-2' => 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=600&q=80',
            'bebida-3' => 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=600&q=80',
            'bebida-4' => 'https://images.unsplash.com/photo-1546173159-315724a31696?w=600&q=80',
            'bebida-5' => 'https://images.unsplash.com/photo-1553530666-ba11a7da3888?w=600&q=80',
            'bebida-6' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=600&q=80',
            'fruta-1' => 'https://images.unsplash.com/photo-1564093497595-593b96d80180?w=600&q=80',
            'fruta-2' => 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=600&q=80',
            'fruta-3' => 'https://images.unsplash.com/photo-1560806887-1e4cd0b6cbd6?w=600&q=80',
            'fruta-4' => 'https://images.unsplash.com/photo-1464305795204-6f5bbfc7fb81?w=600&q=80',
            'fruta-5' => 'https://images.unsplash.com/photo-1519996529931-28324d5a630e?w=600&q=80',
            'salado-1' => 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?w=600&q=80',
            'salado-2' => 'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=600&q=80',
            'salado-3' => 'https://images.unsplash.com/photo-1626700051175-6818013e1d4f?w=600&q=80',
            'salado-4' => 'https://images.unsplash.com/photo-1565299585323-38d6b0865b47?w=600&q=80',
            'salado-5' => 'https://images.unsplash.com/photo-1525351484163-7529414344d8?w=600&q=80',
            'salado-6' => 'https://images.unsplash.com/photo-1546069901-d5bfd2cbfb1f?w=600&q=80',
            'dulce-1' => 'https://images.unsplash.com/photo-1551024506-0bccd828d307?w=600&q=80',
            'dulce-2' => 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=600&q=80',
            'dulce-3' => 'https://images.unsplash.com/photo-1605090930601-1a9f7d6e625a?w=600&q=80',
            'dulce-4' => 'https://images.unsplash.com/photo-1517093157656-b9eccef91cb1?w=600&q=80',
        ];

        $productRows = array_map(fn ($p) => [
            'id' => $p[0],
            'bar_id' => 'bar-central',
            'category' => $p[1],
            'name' => $p[2],
            'subtitle' => $p[3],
            'price' => $p[4],
            'currency_code' => 'USD',
            'image_url' => $foodImages[$p[0]] ?? 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=600&q=80',
            'is_suggested' => $p[5],
            'is_featured_combo' => $p[6],
            'is_available' => true,
            'tags' => json_encode($p[7]),
            'preparation_minutes' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ], $products);

        DB::table('products')->upsert(
            $productRows,
            ['id'],
            ['category', 'name', 'subtitle', 'price', 'currency_code', 'image_url', 'is_suggested', 'is_featured_combo', 'is_available', 'tags', 'updated_at']
        );

        // Seed sample historical orders if empty
        if (DB::table('orders')->count() === 0) {
            $order1Id = DB::table('orders')->insertGetId([
                'code' => 'ML-2841',
                'bar_id' => 'bar-central',
                'bar_name' => 'Bar central',
                'student_id' => $student1->id,
                'student_name' => $student1->name,
                'status' => 'ready',
                'total_amount' => 5.00,
                'currency_code' => 'USD',
                'total_quantity' => 2,
                'payment_method' => 'monthly_charge',
                'pickup_slot' => 'recreo',
                'pickup_label' => 'Recreo 10:30',
                'qr_token' => 'QR-'.Str::upper(Str::random(10)),
                'channel' => 'app',
                'created_at' => now()->subMinutes(15),
                'updated_at' => now()->subMinutes(5),
            ]);

            DB::table('order_items')->insert([
                [
                    'order_id' => $order1Id,
                    'product_id' => 'salado-1',
                    'product_name' => 'Sánduche de pollo',
                    'unit_price' => 3.25,
                    'quantity' => 1,
                    'subtotal' => 3.25,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'order_id' => $order1Id,
                    'product_id' => 'bebida-2',
                    'product_name' => 'Jugo natural de naranja',
                    'unit_price' => 1.75,
                    'quantity' => 1,
                    'subtotal' => 1.75,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $order2Id = DB::table('orders')->insertGetId([
                'code' => 'ML-2710',
                'bar_id' => 'bar-central',
                'bar_name' => 'Bar central',
                'student_id' => $student1->id,
                'student_name' => $student1->name,
                'status' => 'delivered',
                'total_amount' => 4.90,
                'currency_code' => 'USD',
                'total_quantity' => 1,
                'payment_method' => 'cash',
                'pickup_slot' => 'almuerzo',
                'pickup_label' => 'Almuerzo 12:45',
                'qr_token' => 'QR-'.Str::upper(Str::random(10)),
                'channel' => 'app',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);

            DB::table('order_items')->insert([
                [
                    'order_id' => $order2Id,
                    'product_id' => 'combo-1',
                    'product_name' => 'Combo almuerzo ligero',
                    'unit_price' => 4.90,
                    'quantity' => 1,
                    'subtotal' => 4.90,
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
            ]);
        }

        if (DB::table('wallet_transactions')->count() === 0) {
            DB::table('wallet_transactions')->insert([
                [
                    'institution_id' => 'demo-school',
                    'student_id' => $student1->id,
                    'student_name' => $student1->name,
                    'guardian_id' => $guardian->id,
                    'actor_id' => $guardian->id,
                    'type' => 'topup',
                    'balance_before' => 0.00,
                    'amount' => 23.50,
                    'balance_after' => 23.50,
                    'currency_code' => 'USD',
                    'note' => 'Recarga semanal',
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'institution_id' => 'demo-school',
                    'student_id' => $student1->id,
                    'student_name' => $student1->name,
                    'guardian_id' => $guardian->id,
                    'actor_id' => $student1->id,
                    'type' => 'purchase',
                    'balance_before' => 23.50,
                    'amount' => -5.00,
                    'balance_after' => 18.50,
                    'currency_code' => 'USD',
                    'note' => 'Pedido #ML-2841',
                    'created_at' => now()->subMinutes(15),
                    'updated_at' => now()->subMinutes(15),
                ],
                [
                    'institution_id' => 'demo-school',
                    'student_id' => $student2->id,
                    'student_name' => $student2->name,
                    'guardian_id' => $guardian->id,
                    'actor_id' => $guardian->id,
                    'type' => 'topup',
                    'balance_before' => 0.00,
                    'amount' => 15.00,
                    'balance_after' => 15.00,
                    'currency_code' => 'USD',
                    'note' => 'Recarga lonchera escolar',
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
            ]);
        }
    }
}
