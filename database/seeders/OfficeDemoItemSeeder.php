<?php

namespace Database\Seeders;

use App\Enums\ItemCondition;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class OfficeDemoItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'fadlan.praditya02@gmail.com')->first();

        if (! $user) {
            $this->command?->error('User dengan email fadlan.praditya02@gmail.com tidak ditemukan.');

            return;
        }

        $warehouse = $user->getOrCreateWarehouse();

        $officeItems = [
            [
                'code' => 'KTR-001',
                'name' => 'Laptop Lenovo ThinkPad T14',
                'description' => 'Laptop operasional divisi IT, RAM 16GB, SSD 512GB, lengkap dengan charger asli.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-02-10',
            ],
            [
                'code' => 'KTR-002',
                'name' => 'Laptop ASUS Zenbook 14',
                'description' => 'Laptop inventaris presentasi pimpinan, tersimpan di rak elektronik A1.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-03-15',
            ],
            [
                'code' => 'KTR-003',
                'name' => 'Laptop Dell Latitude 5420',
                'description' => 'Laptop cadangan untuk staf keuangan, baterai masih normal.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-04-22',
            ],
            [
                'code' => 'KTR-004',
                'name' => 'Laptop HP ProBook 440 G8',
                'description' => 'Engsel layar sedikit longgar dan tombol spasi agak keras, masih bisa menyala normal.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2024-09-12',
            ],
            [
                'code' => 'KTR-005',
                'name' => 'Laptop Acer Aspire 5',
                'description' => 'Layar bergaris vertikal dan baterai bocor, hanya menyala saat dicolok listrik.',
                'condition' => ItemCondition::MajorDamage,
                'entered_at' => '2024-05-18',
            ],
            [
                'code' => 'KTR-006',
                'name' => 'Laptop Lenovo IdeaPad Slim 3',
                'description' => 'Motherboard mati total akibat terkena tumpahan air, menunggu penghapusan aset.',
                'condition' => ItemCondition::TotalDamage,
                'entered_at' => '2023-11-03',
            ],
            [
                'code' => 'KTR-007',
                'name' => 'Komputer Desktop Dell OptiPlex 7090',
                'description' => 'PC meja resepsionis, Intel Core i5, RAM 16GB, SSD 512GB.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-01-20',
            ],
            [
                'code' => 'KTR-008',
                'name' => 'Komputer Desktop HP ProDesk 400',
                'description' => 'PC administrasi ruang arsip, sudah terpasang sistem operasi standar kantor.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-05-07',
            ],
            [
                'code' => 'KTR-009',
                'name' => 'Komputer Desktop Lenovo ThinkCentre M70q',
                'description' => 'Port USB bagian depan longgar, port belakang masih berfungsi baik.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2024-08-19',
            ],
            [
                'code' => 'KTR-010',
                'name' => 'Komputer Desktop Rakitan Admin',
                'description' => 'Power supply sering mati mendadak dan kipas CPU berisik, perlu servis besar.',
                'condition' => ItemCondition::MajorDamage,
                'entered_at' => '2023-07-25',
            ],
            [
                'code' => 'KTR-011',
                'name' => 'Monitor Dell 24 Inch IPS',
                'description' => 'Monitor kerja utama lengkap dengan kabel HDMI dan stand asli.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-01-20',
            ],
            [
                'code' => 'KTR-012',
                'name' => 'Monitor LG 27 Inch UltraWide',
                'description' => 'Monitor untuk desain grafis dan pengolahan spreadsheet besar.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-06-11',
            ],
            [
                'code' => 'KTR-013',
                'name' => 'Monitor Samsung 22 Inch LED',
                'description' => 'Terdapat 2 dead pixel di sudut kanan atas, tidak mengganggu pemakaian.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2024-04-14',
            ],
            [
                'code' => 'KTR-014',
                'name' => 'Monitor BenQ 24 Inch',
                'description' => 'Panel layar retak saat pemindahan meja ruang rapat, tidak tampil gambar.',
                'condition' => ItemCondition::TotalDamage,
                'entered_at' => '2023-09-01',
            ],
            [
                'code' => 'KTR-015',
                'name' => 'Printer Epson EcoTank L3250',
                'description' => 'Printer warna multifungsi (print, scan, copy) dengan Wi-Fi, tinta penuh.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-07-03',
            ],
            [
                'code' => 'KTR-016',
                'name' => 'Printer HP LaserJet Pro M15w',
                'description' => 'Penarik kertas kadang menarik dua lembar sekaligus, hasil cetak masih tajam.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2024-10-28',
            ],
            [
                'code' => 'KTR-017',
                'name' => 'Scanner Dokumen Epson WorkForce DS-410',
                'description' => 'Scanner dokumen otomatis untuk digitalisasi surat masuk dan arsip.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-08-15',
            ],
            [
                'code' => 'KTR-018',
                'name' => 'Proyektor Epson EB-X500',
                'description' => 'Proyektor ruang rapat utama lengkap dengan tas, remote, dan kabel HDMI 5 meter.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-02-27',
            ],
            [
                'code' => 'KTR-019',
                'name' => 'Router Wi-Fi MikroTik hAP ac2',
                'description' => 'Perangkat router cadangan jaringan lantai 2, kondisi siap pakai.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-09-09',
            ],
            [
                'code' => 'KTR-020',
                'name' => 'UPS APC Back-UPS 650VA',
                'description' => 'Aki internal sudah drop total dan alarm berbunyi terus saat dinyalakan.',
                'condition' => ItemCondition::MajorDamage,
                'entered_at' => '2023-12-14',
            ],
            [
                'code' => 'KTR-021',
                'name' => 'Keyboard Logitech K120',
                'description' => 'Keyboard kabel USB cadangan di lemari perlengkapan IT (3 unit dalam dus).',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-01-12',
            ],
            [
                'code' => 'KTR-022',
                'name' => 'Mouse Wireless Logitech M331',
                'description' => 'Mouse silent wireless lengkap dengan dongle USB di rak elektronik B2.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-01-12',
            ],
            [
                'code' => 'KTR-023',
                'name' => 'Kertas HVS A4 80gsm (10 Rim)',
                'description' => 'ATK stok kertas cetak dokumen resmi merek Sinar Dunia di rak ATK 1.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-10-05',
            ],
            [
                'code' => 'KTR-024',
                'name' => 'Pulpen Gel Hitam 0.5mm (5 Kotak)',
                'description' => 'ATK pulpen standar kantor isi 12 pcs per kotak, tersimpan di laci ATK.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-10-05',
            ],
            [
                'code' => 'KTR-025',
                'name' => 'Map Ordner Bantex Folio (20 Buah)',
                'description' => 'ATK map arsip punggung 7cm warna biru untuk penyimpanan berkas tahunan.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-09-18',
            ],
            [
                'code' => 'KTR-026',
                'name' => 'Stapler Besar Heavy Duty Kangaro',
                'description' => 'ATK penjilid berkas tebal, per penekan agak seret namun masih dapat menjepit.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2024-06-30',
            ],
            [
                'code' => 'KTR-027',
                'name' => 'Papan Tulis Whiteboard 120x90 cm',
                'description' => 'ATK papan tulis magnetik lengkap dengan penghapus untuk ruang diskusi.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2025-04-02',
            ],
            [
                'code' => 'KTR-028',
                'name' => 'Spidol Whiteboard Snowman (3 Kotak)',
                'description' => 'ATK spidol papan tulis warna hitam, biru, dan merah di rak ATK 2.',
                'condition' => ItemCondition::Good,
                'entered_at' => '2026-11-01',
            ],
            [
                'code' => 'KTR-029',
                'name' => 'Mesin Penghancur Kertas Krisbow',
                'description' => 'Pisau pemotong sering macet dan motor cepat panas setelah 2 lembar kertas.',
                'condition' => ItemCondition::MajorDamage,
                'entered_at' => '2024-02-11',
            ],
            [
                'code' => 'KTR-030',
                'name' => 'Kursi Kantor Ergonomis Jaring',
                'description' => 'Hidrolik pengatur tinggi agak turun perlahan saat diduduki, roda masih lancar.',
                'condition' => ItemCondition::MinorDamage,
                'entered_at' => '2024-11-21',
            ],
        ];

        foreach ($officeItems as $itemData) {
            Item::updateOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'code' => $itemData['code'],
                ],
                $itemData,
            );
        }

        $this->command?->info('Berhasil menambahkan '.count($officeItems).' barang kantor ke '.$warehouse->name.'.');
    }
}
