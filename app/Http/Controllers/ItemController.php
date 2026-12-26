<?php

namespace App\Http\Controllers;

use App\Enums\ItemCondition;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $warehouse = $request->user()->getOrCreateWarehouse();

        $allowedSorts = ['name', 'entered_at', 'condition'];
        $requestedSort = $request->query('sort');
        $sort = in_array($requestedSort, $allowedSorts, true) ? $requestedSort : null;

        $requestedDirection = $request->query('direction');
        $defaultDirection = $sort === 'entered_at' ? 'desc' : 'asc';
        $direction = in_array($requestedDirection, ['asc', 'desc'], true)
            ? $requestedDirection
            : ($sort !== null ? $defaultDirection : 'desc');

        $items = $warehouse->items()
            ->sortedBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('dashboard', [
            'warehouse' => $warehouse,
            'items' => $items,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(Request $request): View
    {
        $warehouse = $request->user()->getOrCreateWarehouse();

        return view('items.create', [
            'warehouse' => $warehouse,
            'conditions' => ItemCondition::cases(),
        ]);
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $warehouse = $request->user()->getOrCreateWarehouse();
        $storedImagePaths = $this->storeUploadedImages($request->file('images', []));

        try {
            DB::transaction(function () use ($warehouse, $request, $storedImagePaths): void {
                $item = $warehouse->items()->create(
                    $request->safe()->only(['name', 'code', 'description', 'condition', 'entered_at'])
                );

                if ($storedImagePaths !== []) {
                    $item->images()->createMany(
                        array_map(
                            fn (string $path): array => ['image_path' => $path],
                            $storedImagePaths,
                        )
                    );
                }
            });
        } catch (Throwable $exception) {
            if ($storedImagePaths !== []) {
                Storage::disk('public')->delete($storedImagePaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('dashboard')
            ->with('status', 'Barang berhasil ditambahkan.');
    }

    public function show(Request $request, Item $item): View
    {
        Gate::authorize('view', $item);

        $warehouse = $request->user()->getOrCreateWarehouse();
        $item->load('images');

        return view('items.show', [
            'warehouse' => $warehouse,
            'item' => $item,
        ]);
    }

    public function edit(Request $request, Item $item): View
    {
        Gate::authorize('update', $item);

        $warehouse = $request->user()->getOrCreateWarehouse();
        $item->load('images');

        return view('items.edit', [
            'warehouse' => $warehouse,
            'item' => $item,
            'conditions' => ItemCondition::cases(),
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $newImagePaths = $this->storeUploadedImages($request->file('images', []));
        $removedImagePaths = [];

        try {
            DB::transaction(function () use ($request, $item, $newImagePaths, &$removedImagePaths): void {
                $item->update(
                    $request->safe()->only(['name', 'code', 'description', 'condition', 'entered_at'])
                );

                /** @var array<int, int|string> $removeImageIds */
                $removeImageIds = $request->validated('remove_image_ids', []);

                if ($removeImageIds !== []) {
                    $imagesToRemove = $item->images()->whereIn('id', $removeImageIds)->get();
                    $removedImagePaths = $imagesToRemove->pluck('image_path')->all();

                    $item->images()->whereIn('id', $imagesToRemove->pluck('id'))->delete();
                }

                if ($newImagePaths !== []) {
                    $item->images()->createMany(
                        array_map(
                            fn (string $path): array => ['image_path' => $path],
                            $newImagePaths,
                        )
                    );
                }
            });
        } catch (Throwable $exception) {
            if ($newImagePaths !== []) {
                Storage::disk('public')->delete($newImagePaths);
            }

            throw $exception;
        }

        if ($removedImagePaths !== []) {
            Storage::disk('public')->delete($removedImagePaths);
        }

        return redirect()
            ->route('items.show', $item)
            ->with('status', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $imagePaths = $item->images()->pluck('image_path')->all();

        $item->delete();

        if ($imagePaths !== []) {
            Storage::disk('public')->delete($imagePaths);
        }

        return redirect()
            ->route('dashboard')
            ->with('status', 'Barang berhasil dihapus.');
    }

    /**
     * @param  array<int, UploadedFile>|null  $files
     * @return array<int, string>
     */
    private function storeUploadedImages(?array $files): array
    {
        if (empty($files)) {
            return [];
        }

        $paths = [];

        foreach ($files as $file) {
            $storedPath = $file->store('item-images', 'public');

            if ($storedPath !== false) {
                $paths[] = $storedPath;
            }
        }

        return $paths;
    }
}
