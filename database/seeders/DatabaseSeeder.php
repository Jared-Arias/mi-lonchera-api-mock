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

        // Bars
        DB::table('bars')->upsert([
            [
                'id' => 'bar-central',
                'name' => 'Bar central',
                'is_open' => true,
                'next_pickup_slot_label' => 'Recreo 10:30',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'bar-primaria',
                'name' => 'Bar primaria',
                'is_open' => true,
                'next_pickup_slot_label' => 'Recreo 10:15',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['id'], ['name', 'is_open', 'next_pickup_slot_label', 'updated_at']);

        // Guardian
        $guardian = User::updateOrCreate(
            ['email' => 'tutor@milonchera.edu'],
            [
                'name' => 'Carolina Morales',
                'username' => 'tutor',
                'password' => $password,
                'role' => 'guardian',
                'available_balance' => 24800,
                'daily_limit' => 30000,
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
                'daily_limit' => 15000,
                'available_balance' => 12400,
                'restrictions' => ['Maní', 'Bebidas energéticas', 'Colorantes artificiales'],
                'guardian_id' => $guardian->id,
                'api_token' => 'ml-demo-student-token',
            ]
        );

        User::updateOrCreate(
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
                'daily_limit' => 12000,
                'available_balance' => 12400,
                'restrictions' => ['Dulces pausados', 'Lácteos'],
                'guardian_id' => $guardian->id,
                'api_token' => 'ml-demo-sofia-token',
            ]
        );

        // Staff roles
        User::updateOrCreate(
            ['email' => 'cajero@milonchera.edu'],
            [
                'name' => 'Ana Gómez',
                'username' => 'cajero',
                'password' => $password,
                'role' => 'cashier',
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
                'api_token' => 'ml-demo-admin-token',
            ]
        );

        // Catalog products
        $products = [
            // Featured combo
            ['combo-destacado', 'Combos', 'Combo recreo saludable', 'Sánduche de pollo, fruta picada y agua para retirar en el bar central.', 15900, true, true, ['recreo', 'balanceado']],
            ['combo-1', 'Combos', 'Combo almuerzo ligero', 'Bowl de pollo, ensalada fresca y jugo natural.', 12900, false, false, ['almuerzo', 'proteina']],
            ['combo-2', 'Combos', 'Lonchera de frutas', 'Mix de frutas de temporada con yogur y granola.', 7800, true, false, ['fresco', 'sin fritura']],
            ['combo-3', 'Combos', 'Combo energía escolar', 'Yogur bebible, granola artesanal y banano.', 11800, true, false, ['yogur', 'granola']],
            ['combo-4', 'Combos', 'Combo vegetariano', 'Wrap de vegetales asados y limonada natural.', 12500, true, false, ['vegetariano']],
            // Bebidas
            ['bebida-1', 'Bebidas', 'Agua sin gas', 'Botella 500 ml fría.', 2500, false, false, ['hidratacion']],
            ['bebida-2', 'Bebidas', 'Jugo natural de naranja', 'Recién exprimido sin azúcar añadida.', 4200, true, false, ['natural']],
            ['bebida-3', 'Bebidas', 'Yogur con granola', 'Yogur natural con miel y granola.', 4800, false, false, ['lacteo']],
            ['bebida-4', 'Bebidas', 'Jugo de mango', 'Pulpa natural en agua.', 4100, true, false, ['natural']],
            ['bebida-5', 'Bebidas', 'Avena fría', 'Avena casera con canela.', 3900, false, false, ['energia']],
            ['bebida-6', 'Bebidas', 'Limonada suave', 'Limonada fresca baja en azúcar.', 3600, false, false, ['refrescante']],
            // Frutas
            ['fruta-1', 'Frutas', 'Fruta picada', 'Porción mixta de manzana, melón y uvas.', 3900, true, false, ['fresco']],
            ['fruta-2', 'Frutas', 'Banano', 'Unidad madura seleccionada.', 1800, false, false, ['simple']],
            ['fruta-3', 'Frutas', 'Manzana roja', 'Lavada y lista para comer.', 2400, false, false, ['fresco']],
            ['fruta-4', 'Frutas', 'Fresas con yogur', 'Fresas frescas con yogur griego.', 5600, true, false, ['lacteo']],
            ['fruta-5', 'Frutas', 'Ensalada tropical', 'Mango, piña y sandía en cubos.', 5200, true, false, ['mixto']],
            // Salados
            ['salado-1', 'Salados', 'Sánduche de pollo', 'Pan integral con pechuga desmechada y lechuga.', 6900, true, false, ['proteina']],
            ['salado-2', 'Salados', 'Empanada horneada', 'Rellena de pollo y papa, sin fritura.', 3800, false, false, ['horneado']],
            ['salado-3', 'Salados', 'Wrap de queso', 'Tortilla integral con queso mozzarella y tomate.', 7200, false, false, ['integral']],
            ['salado-4', 'Salados', 'Arepa con queso', 'Arepa asada con queso campesino.', 4600, true, false, ['clasico']],
            ['salado-5', 'Salados', 'Tostada de aguacate', 'Pan artesanal con aguacate fresco.', 8400, true, false, ['vegetariano']],
            ['salado-6', 'Salados', 'Bowl de pollo y arroz', 'Almuerzo balanceado con vegetales.', 11800, false, false, ['almuerzo']],
            // Dulces
            ['dulce-1', 'Dulces', 'Flan escolar', 'Porción individual baja en azúcar.', 3900, false, false, ['postre']],
            ['dulce-2', 'Dulces', 'Chocobanano', 'Banano cubierto con cacao 70%.', 4300, false, false, ['cacao']],
            ['dulce-3', 'Dulces', 'Pan de banano', 'Horneado artesanal sin conservantes.', 4600, false, false, ['horneado']],
            ['dulce-4', 'Dulces', 'Granola dulce', 'Barras crocantes con miel natural.', 3700, false, false, ['energia']],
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
            ['category', 'name', 'subtitle', 'price', 'image_url', 'is_suggested', 'is_featured_combo', 'is_available', 'tags', 'updated_at']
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
                'total_amount' => 11100,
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
                    'unit_price' => 6900,
                    'quantity' => 1,
                    'subtotal' => 6900,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'order_id' => $order1Id,
                    'product_id' => 'bebida-2',
                    'product_name' => 'Jugo natural de naranja',
                    'unit_price' => 4200,
                    'quantity' => 1,
                    'subtotal' => 4200,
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
                'total_amount' => 12900,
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
                    'unit_price' => 12900,
                    'quantity' => 1,
                    'subtotal' => 12900,
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
            ]);
        }
    }
}
