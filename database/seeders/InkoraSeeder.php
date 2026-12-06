<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InkoraSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create([
            'name'      => 'Owner INKORA',
            'email'     => 'owner@inkora.test',
            'password'  => Hash::make('password'),
            'role'      => 'owner',
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Admin Operasional',
            'email'     => 'admin@inkora.test',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        CompanySetting::create([
            'company_name'        => 'INKORA Digital Printing',
            'address'             => 'Jl. Jenderal Sudirman No. 88, Palembang',
            'phone'               => '0812-3456-7890',
            'email'               => 'halo@inkora.id',
            'invoice_footer_note' => 'Terima kasih telah mempercayakan kebutuhan cetak Anda kepada INKORA Digital Printing.',
        ]);

        $cust1 = Customer::create([
            'customer_name' => 'CV Maju Bersama',
            'phone'         => '081377889900',
            'email'         => 'procurement@majubersama.co.id',
            'address'       => 'Jl. Demang Lebar Daun No. 12, Palembang',
        ]);

        $cust2 = Customer::create([
            'customer_name' => 'Kopi Senja Nusantara',
            'phone'         => '082199887766',
            'email'         => 'kopisenja@gmail.com',
            'address'       => 'Jl. Kambang Iwak No. 5, Palembang',
        ]);

        $prod1 = Product::create([
            'product_name' => 'Spanduk Flexi China 280gr',
            'description'  => 'Cetak outdoor high resolution + mata ayam',
            'unit'         => 'meter',
            'price'        => 25000,
            'is_active'    => true,
        ]);

        $prod2 = Product::create([
            'product_name' => 'Kartu Nama Art Carton 260gr (1 Box)',
            'description'  => 'Isi 100 lembar + laminasi doff',
            'unit'         => 'box',
            'price'        => 45000,
            'is_active'    => true,
        ]);

        // Contoh Order 1 + Invoice DP
        $order1 = Order::create([
            'customer_id'  => $cust1->id,
            'order_number' => 'ORD-202612-001',
            'order_date'   => now()->subDays(2),
            'total_amount' => 340000,
            'notes'        => 'Harap selesai sebelum acara grand opening.',
            'order_status' => 'in_production',
            'created_by'   => $owner->id,
        ]);

        OrderItem::create([
            'order_id'     => $order1->id,
            'product_id'   => $prod1->id,
            'product_name' => $prod1->product_name,
            'unit'         => $prod1->unit,
            'quantity'     => 10,
            'unit_price'   => 25000,
            'subtotal'     => 250000,
            'item_notes'   => 'Ukuran 5x2 meter, file siap cetak',
        ]);

        OrderItem::create([
            'order_id'     => $order1->id,
            'product_id'   => $prod2->id,
            'product_name' => $prod2->product_name,
            'unit'         => $prod2->unit,
            'quantity'     => 2,
            'unit_price'   => 45000,
            'subtotal'     => 90000,
            'item_notes'   => '2 nama berbeda',
        ]);

        $inv1 = Invoice::create([
            'order_id'       => $order1->id,
            'invoice_number' => 'INV-202612-001',
            'invoice_date'   => now()->subDays(2),
            'due_date'       => now()->addDays(5),
            'total_amount'   => 340000,
            'payment_status' => 'dp',
        ]);

        Payment::create([
            'invoice_id'     => $inv1->id,
            'payment_date'   => now()->subDays(2),
            'amount'         => 150000,
            'payment_method' => 'transfer',
            'payment_type'   => 'dp',
            'status'         => 'valid',
            'notes'          => 'DP awal via BCA',
            'created_by'     => $owner->id,
        ]);

        // Contoh Order 2 (Belum ada invoice, siap dibuatkan invoice)
        $order2 = Order::create([
            'customer_id'  => $cust2->id,
            'order_number' => 'ORD-202612-002',
            'order_date'   => now(),
            'total_amount' => 135000,
            'notes'        => 'Cetak menu & kartu member kafe',
            'order_status' => 'received',
            'created_by'   => $owner->id,
        ]);

        OrderItem::create([
            'order_id'     => $order2->id,
            'product_id'   => $prod2->id,
            'product_name' => $prod2->product_name,
            'unit'         => $prod2->unit,
            'quantity'     => 3,
            'unit_price'   => 45000,
            'subtotal'     => 135000,
        ]);
    }
}