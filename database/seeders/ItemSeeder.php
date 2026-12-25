<?php

namespace Database\Seeders;

use App\Enums\ItemCondition;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $warehouse = Warehouse::first();

        if (! $warehouse) {
            return;
        }

        $sampleItems = [
            [
                'code' => 'BRG-001',
                'name' => 'Rak Besi 4 Susun',
                'description' => 'Rak penyimpanan komponen elektronik di baris A.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-11-10',
            ],
            [
                'code' => 'BRG-002',
                'name' => 'Troli Barang Lipat',
                'description' => 'Roda belakang kanan sedikit seret, masih bisa dipakai.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2026-11-18',
            ],
            [
                'code' => 'BRG-003',
                'name' => 'Timbangan Digital 100kg',
                'description' => 'Timbangan paket masuk di area penerimaan.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-12-02',
            ],
            [
                'code' => 'BRG-004',
                'name' => 'Scanner Barcode USB',
                'description' => 'Sensor laser mati saat jatuh, perlu diganti.',
                'condition' => ItemCondition::MajorDamage,
                'entered_at' => '2026-12-15',
            ],
        ];

        foreach ($sampleItems as $itemData) {
            Item::updateOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'code' => $itemData['code'],
                ],
                $itemData,
            );
        }
    }
}
