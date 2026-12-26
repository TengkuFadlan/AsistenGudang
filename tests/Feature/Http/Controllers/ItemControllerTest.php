<?php

use App\Enums\ItemCondition;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\travelTo;

describe('dashboard index', function () {
    it('redirects unauthenticated guests to the login page', function () {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    });

    it('renders only items belonging to the authenticated user warehouse with clickable rows and exception-only badges', function () {
        $user = User::factory()->create(['name' => 'Fadlan']);
        $warehouse = Warehouse::factory()->for($user)->create(['name' => 'Gudang Fadlan']);
        $goodItem = Item::factory()->for($warehouse)->create([
            'code' => 'BRG-001',
            'name' => 'Rak Besi',
            'condition' => ItemCondition::Good,
            'entered_at' => '2026-12-10',
        ]);
        $damagedItem = Item::factory()->for($warehouse)->majorDamage()->create([
            'code' => 'BRG-002',
            'name' => 'Troli Lipat',
            'entered_at' => '2026-12-12',
        ]);

        $otherWarehouse = Warehouse::factory()->create();
        Item::factory()->for($otherWarehouse)->create([
            'code' => 'BRG-999',
            'name' => 'Barang Rahasia User Lain',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeText('Gudang Fadlan')
            ->assertSeeText('BRG-001')
            ->assertSeeText('Rak Besi')
            ->assertSeeText('Baik')
            ->assertSeeText('BRG-002')
            ->assertSeeText('Troli Lipat')
            ->assertSeeText('Rusak Berat')
            ->assertSee('data-href="'.route('items.show', $goodItem).'"', false)
            ->assertSee('data-href="'.route('items.show', $damagedItem).'"', false)
            ->assertSee('bg-orange-50', false)
            ->assertDontSee('bg-green-', false)
            ->assertDontSee('border-l-', false)
            ->assertDontSeeText('Barang Rahasia User Lain');
    });

    it('renders a plain empty state when the warehouse has no items', function () {
        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeText('Belum ada barang di gudang.');
    });

    it('sorts dashboard items alphabetically by name in ascending and descending order', function (
        string $direction,
        array $expectedOrder,
    ) {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        Item::factory()->for($warehouse)->create(['name' => 'Troli Barang']);
        Item::factory()->for($warehouse)->create(['name' => 'alat ukur']);
        Item::factory()->for($warehouse)->create(['name' => 'Meja Kerja']);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'sort' => 'name',
            'direction' => $direction,
        ]));

        $response->assertOk()
            ->assertSeeTextInOrder($expectedOrder);
    })->with([
        'alphabetical A to Z' => ['asc', ['alat ukur', 'Meja Kerja', 'Troli Barang']],
        'alphabetical Z to A' => ['desc', ['Troli Barang', 'Meja Kerja', 'alat ukur']],
    ]);

    it('sorts dashboard items by warehouse entry date in ascending and descending order', function (
        string $direction,
        array $expectedOrder,
    ) {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        Item::factory()->for($warehouse)->create(['name' => 'Barang Tengah', 'entered_at' => '2026-06-15']);
        Item::factory()->for($warehouse)->create(['name' => 'Barang Terlama', 'entered_at' => '2026-01-10']);
        Item::factory()->for($warehouse)->create(['name' => 'Barang Terbaru', 'entered_at' => '2026-12-20']);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'sort' => 'entered_at',
            'direction' => $direction,
        ]));

        $response->assertOk()
            ->assertSeeTextInOrder($expectedOrder);
    })->with([
        'oldest entry date first' => ['asc', ['Barang Terlama', 'Barang Tengah', 'Barang Terbaru']],
        'newest entry date first' => ['desc', ['Barang Terbaru', 'Barang Tengah', 'Barang Terlama']],
    ]);

    it('sorts dashboard items by condition severity from Baik to Rusak Total and in reverse', function (
        string $direction,
        array $expectedOrder,
    ) {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        Item::factory()->for($warehouse)->majorDamage()->create(['name' => 'Item Rusak Berat']);
        Item::factory()->for($warehouse)->create(['name' => 'Item Baik', 'condition' => ItemCondition::Good]);
        Item::factory()->for($warehouse)->totalDamage()->create(['name' => 'Item Rusak Total']);
        Item::factory()->for($warehouse)->minorDamage()->create(['name' => 'Item Rusak Ringan']);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'sort' => 'condition',
            'direction' => $direction,
        ]));

        $response->assertOk()
            ->assertSeeTextInOrder($expectedOrder);
    })->with([
        'Baik to Rusak Total' => ['asc', ['Item Baik', 'Item Rusak Ringan', 'Item Rusak Berat', 'Item Rusak Total']],
        'Rusak Total to Baik' => ['desc', ['Item Rusak Total', 'Item Rusak Berat', 'Item Rusak Ringan', 'Item Baik']],
    ]);

    it('ignores invalid or injected sort and direction query parameters', function () {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        travelTo('2026-12-01 08:00:00');
        Item::factory()->for($warehouse)->create(['name' => 'Barang Pertama']);
        travelTo('2026-12-02 08:00:00');
        Item::factory()->for($warehouse)->create(['name' => 'Barang Kedua']);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'sort' => 'name; DROP TABLE items;--',
            'direction' => 'ASC; DROP TABLE items;--',
        ]));

        $response->assertOk()
            ->assertSeeTextInOrder(['Barang Kedua', 'Barang Pertama']);
        $this->assertDatabaseCount('items', 2);
    });
});

describe('create and store item', function () {
    it('renders the create item form for authenticated users', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('items.create'));

        $response->assertOk()
            ->assertSeeText('Tambah Barang');
    });

    it('stores a new item with multiple images into the user warehouse and sets created_at automatically', function () {
        Storage::fake('public');
        travelTo('2026-12-25 14:30:00');

        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $otherWarehouse = Warehouse::factory()->create();

        $firstPhoto = UploadedFile::fake()->image('depan.jpg', 800, 600);
        $secondPhoto = UploadedFile::fake()->image('samping.png', 800, 600);

        $response = $this->actingAs($user)->post(route('items.store'), [
            'name' => 'Timbangan Digital 100kg',
            'code' => ' BRG-101 ',
            'description' => 'Timbangan area penerimaan paket.',
            'condition' => ItemCondition::MinorDamage->value,
            'entered_at' => '2026-11-20',
            'warehouse_id' => $otherWarehouse->id,
            'created_at' => '2020-01-01 00:00:00',
            'images' => [$firstPhoto, $secondPhoto],
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Barang berhasil ditambahkan.');

        $item = Item::where('warehouse_id', $warehouse->id)->where('code', 'BRG-101')->firstOrFail();

        expect($item->name)->toBe('Timbangan Digital 100kg');
        expect($item->description)->toBe('Timbangan area penerimaan paket.');
        expect($item->condition)->toBe(ItemCondition::MinorDamage);
        expect($item->entered_at->toDateString())->toBe('2026-11-20');
        expect($item->created_at->format('Y-m-d H:i:s'))->toBe('2026-12-25 14:30:00');
        expect($item->warehouse_id)->toBe($warehouse->id);

        $images = $item->images()->get();
        expect($images)->toHaveCount(2);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->image_path);
        }
    });

    it('rejects empty item payloads with Indonesian validation messages', function () {
        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        $response = $this->actingAs($user)
            ->from(route('items.create'))
            ->post(route('items.store'), []);

        $response->assertRedirect(route('items.create'))
            ->assertSessionHasErrors([
                'name' => 'Nama barang wajib diisi.',
                'code' => 'Kode barang wajib diisi.',
                'condition' => 'Kondisi barang wajib dipilih.',
                'entered_at' => 'Tanggal masuk gudang wajib diisi.',
            ]);
        $this->assertDatabaseCount('items', 0);
    });

    it('rejects duplicate item codes within the same warehouse while allowing the same code in another user warehouse', function () {
        $firstUser = User::factory()->create();
        $firstWarehouse = Warehouse::factory()->for($firstUser)->create();
        Item::factory()->for($firstWarehouse)->create(['code' => 'BRG-001']);

        $secondUser = User::factory()->create();
        $secondWarehouse = Warehouse::factory()->for($secondUser)->create();

        $duplicateResponse = $this->actingAs($firstUser)
            ->from(route('items.create'))
            ->post(route('items.store'), [
                'name' => 'Barang Duplikat',
                'code' => 'BRG-001',
                'condition' => ItemCondition::Good->value,
                'entered_at' => '2026-12-01',
            ]);

        $duplicateResponse->assertRedirect(route('items.create'))
            ->assertSessionHasErrors([
                'code' => 'Kode barang sudah digunakan di gudang ini.',
            ]);

        $allowedOtherWarehouseResponse = $this->actingAs($secondUser)
            ->post(route('items.store'), [
                'name' => 'Barang User Kedua',
                'code' => 'BRG-001',
                'condition' => ItemCondition::Good->value,
                'entered_at' => '2026-12-01',
            ]);

        $allowedOtherWarehouseResponse->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('items', [
            'warehouse_id' => $secondWarehouse->id,
            'code' => 'BRG-001',
        ]);
    });

    it('rejects invalid condition values and non-image uploads', function () {
        Storage::fake('public');
        $user = User::factory()->create();
        Warehouse::factory()->for($user)->create();

        $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)
            ->from(route('items.create'))
            ->post(route('items.store'), [
                'name' => 'Scanner Barcode',
                'code' => 'BRG-202',
                'condition' => 'hilang',
                'entered_at' => '2026-12-01',
                'images' => [$invalidFile],
            ]);

        $response->assertRedirect(route('items.create'))
            ->assertSessionHasErrors([
                'condition' => 'Kondisi barang tidak valid.',
                'images.0' => 'File yang diunggah harus berupa gambar.',
            ]);
        $this->assertDatabaseCount('items', 0);
    });
});

describe('show item detail', function () {
    it('renders full item details including both dates and all item images', function () {
        travelTo('2026-12-20 09:15:00');

        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $item = Item::factory()->for($warehouse)->totalDamage()->create([
            'name' => 'Forklift Manual',
            'code' => 'FL-009',
            'description' => 'Hidrolik bocor total.',
            'entered_at' => '2025-08-14',
        ]);
        $image = ItemImage::factory()->for($item)->create([
            'image_path' => 'item-images/forklift-1.jpg',
        ]);

        $response = $this->actingAs($user)->get(route('items.show', $item));

        $response->assertOk()
            ->assertSeeText('Forklift Manual')
            ->assertSeeText('FL-009')
            ->assertSeeText('Rusak Total')
            ->assertSeeText('Hidrolik bocor total.')
            ->assertSeeText('14 Agt 2025')
            ->assertSeeText('20 Des 2026, 09:15')
            ->assertSee($image->image_path, false);
    });

    it('escapes dangerous HTML in rendered item fields', function () {
        $user = User::factory()->create([
            'name' => "User <script>alert('user')</script>",
        ]);
        $warehouse = Warehouse::factory()->for($user)->create([
            'name' => "Gudang <script>alert('gudang')</script>",
        ]);
        $item = Item::factory()->for($warehouse)->create([
            'name' => "Rak <script>alert('nama')</script>",
            'code' => "BRG-<script>alert('kode')</script>",
            'description' => "Catatan <script>alert('deskripsi')</script>",
        ]);

        $response = $this->actingAs($user)->get(route('items.show', $item));

        $response->assertOk();
        expect($response->getContent())
            ->toContain('&lt;script&gt;')
            ->not->toContain("<script>alert('user')</script>")
            ->not->toContain("<script>alert('gudang')</script>")
            ->not->toContain("<script>alert('nama')</script>")
            ->not->toContain("<script>alert('kode')</script>")
            ->not->toContain("<script>alert('deskripsi')</script>");
    });

    it('returns 404 when a user requests an item belonging to another user warehouse', function () {
        $owner = User::factory()->create();
        $ownerWarehouse = Warehouse::factory()->for($owner)->create();
        $item = Item::factory()->for($ownerWarehouse)->create();

        $intruder = User::factory()->create();
        Warehouse::factory()->for($intruder)->create();

        $response = $this->actingAs($intruder)->get(route('items.show', $item));

        $response->assertNotFound();
    });
});

describe('edit and update item', function () {
    it('renders the edit form with read-only website creation timestamp', function () {
        travelTo('2026-12-01 08:00:00');

        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $item = Item::factory()->for($warehouse)->create(['name' => 'Palet Kayu']);

        $response = $this->actingAs($user)->get(route('items.edit', $item));

        $response->assertOk()
            ->assertSeeText('Edit Barang')
            ->assertSeeText('01 Des 2026, 08:00 (otomatis, tidak dapat diubah)');
    });

    it('updates editable item attributes, removes selected images, adds new images, and preserves created_at', function () {
        Storage::fake('public');
        travelTo('2026-10-10 10:00:00');

        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $item = Item::factory()->for($warehouse)->create([
            'name' => 'Nama Lama',
            'code' => 'BRG-LAMA',
            'description' => 'Deskripsi lama',
            'condition' => ItemCondition::Good,
            'entered_at' => '2026-10-01',
        ]);

        $oldPhotoToDeletePath = UploadedFile::fake()->image('hapus.jpg')->store('item-images', 'public');
        $oldPhotoToKeepPath = UploadedFile::fake()->image('simpan.jpg')->store('item-images', 'public');

        $imageToDelete = ItemImage::factory()->for($item)->create(['image_path' => $oldPhotoToDeletePath]);
        $imageToKeep = ItemImage::factory()->for($item)->create(['image_path' => $oldPhotoToKeepPath]);

        travelTo('2026-12-25 18:45:00');
        $newUploadedPhoto = UploadedFile::fake()->image('baru.webp', 640, 480);

        $response = $this->actingAs($user)->put(route('items.update', $item), [
            'name' => 'Nama Baru',
            'code' => 'BRG-BARU',
            'description' => 'Deskripsi diperbarui',
            'condition' => ItemCondition::MajorDamage->value,
            'entered_at' => '2026-10-05',
            'created_at' => '1999-01-01 00:00:00',
            'remove_image_ids' => [$imageToDelete->id],
            'images' => [$newUploadedPhoto],
        ]);

        $response->assertRedirect(route('items.show', $item))
            ->assertSessionHas('status', 'Barang berhasil diperbarui.');

        $item->refresh();

        expect($item->name)->toBe('Nama Baru');
        expect($item->code)->toBe('BRG-BARU');
        expect($item->description)->toBe('Deskripsi diperbarui');
        expect($item->condition)->toBe(ItemCondition::MajorDamage);
        expect($item->entered_at->toDateString())->toBe('2026-10-05');
        expect($item->created_at->format('Y-m-d H:i:s'))->toBe('2026-10-10 10:00:00');

        $this->assertDatabaseMissing('item_images', ['id' => $imageToDelete->id]);
        $this->assertModelExists($imageToKeep);
        Storage::disk('public')->assertMissing($oldPhotoToDeletePath);
        Storage::disk('public')->assertExists($oldPhotoToKeepPath);
        expect($item->images()->count())->toBe(2);
    });

    it('allows updating item details while keeping its existing code', function () {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $item = Item::factory()->for($warehouse)->create([
            'name' => 'Rak Lama',
            'code' => 'BRG-TETAP',
            'condition' => ItemCondition::Good,
            'entered_at' => '2026-10-01',
        ]);

        $response = $this->actingAs($user)->put(route('items.update', $item), [
            'name' => 'Rak Diperbarui',
            'code' => 'BRG-TETAP',
            'description' => 'Kondisi berubah ringan',
            'condition' => ItemCondition::MinorDamage->value,
            'entered_at' => '2026-10-01',
        ]);

        $response->assertRedirect(route('items.show', $item));
        expect($item->fresh()->name)->toBe('Rak Diperbarui');
        expect($item->fresh()->condition)->toBe(ItemCondition::MinorDamage);
    });

    it('rejects removing an image that belongs to a different item', function () {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $firstItem = Item::factory()->for($warehouse)->create(['code' => 'BRG-A']);
        $secondItem = Item::factory()->for($warehouse)->create(['code' => 'BRG-B']);
        $secondItemImage = ItemImage::factory()->for($secondItem)->create();

        $response = $this->actingAs($user)
            ->from(route('items.edit', $firstItem))
            ->put(route('items.update', $firstItem), [
                'name' => $firstItem->name,
                'code' => $firstItem->code,
                'condition' => $firstItem->condition->value,
                'entered_at' => $firstItem->entered_at->format('Y-m-d'),
                'remove_image_ids' => [$secondItemImage->id],
            ]);

        $response->assertRedirect(route('items.edit', $firstItem))
            ->assertSessionHasErrors([
                'remove_image_ids.0' => 'Foto yang dipilih tidak ditemukan pada barang ini.',
            ]);
        $this->assertModelExists($secondItemImage);
    });

    it('returns 404 before validation when another user attempts to edit or update an item', function () {
        $owner = User::factory()->create();
        $ownerWarehouse = Warehouse::factory()->for($owner)->create();
        $item = Item::factory()->for($ownerWarehouse)->create(['name' => 'Barang Asli']);

        $intruder = User::factory()->create();
        Warehouse::factory()->for($intruder)->create();

        $editResponse = $this->actingAs($intruder)->get(route('items.edit', $item));
        $updateResponse = $this->actingAs($intruder)->put(route('items.update', $item), []);

        $editResponse->assertNotFound();
        $updateResponse->assertNotFound();
        expect($item->fresh()->name)->toBe('Barang Asli');
    });
});

describe('delete item', function () {
    it('deletes the item and its stored image files from the warehouse', function () {
        Storage::fake('public');

        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->for($user)->create();
        $item = Item::factory()->for($warehouse)->create();
        $storedPath = UploadedFile::fake()->image('foto.jpg')->store('item-images', 'public');
        $image = ItemImage::factory()->for($item)->create(['image_path' => $storedPath]);

        $response = $this->actingAs($user)->delete(route('items.destroy', $item));

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Barang berhasil dihapus.');

        $this->assertModelMissing($item);
        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($storedPath);
    });

    it('returns 404 and leaves the record intact when another user attempts to delete an item', function () {
        $owner = User::factory()->create();
        $ownerWarehouse = Warehouse::factory()->for($owner)->create();
        $item = Item::factory()->for($ownerWarehouse)->create();

        $intruder = User::factory()->create();
        Warehouse::factory()->for($intruder)->create();

        $response = $this->actingAs($intruder)->delete(route('items.destroy', $item));

        $response->assertNotFound();
        $this->assertModelExists($item);
    });
});
