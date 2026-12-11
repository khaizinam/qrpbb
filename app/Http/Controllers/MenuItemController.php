<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    /**
     * Store a new menu item (pure name + VND price, no image or discount).
     */
    public function store(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'price' => ['required', 'integer', 'min:0'],
        ], [
            'name.required' => 'Vui lòng nhập tên món.',
            'price.required' => 'Vui lòng nhập giá tiền VND.',
            'price.integer' => 'Giá tiền phải là số nguyên VND.',
            'price.min' => 'Giá tiền không được nhỏ hơn 0.',
        ]);

        $nextOrder = ((int) $menu->items()->max('sort_order')) + 1;

        $menu->items()->create([
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'is_available' => true,
            'sort_order' => $nextOrder,
        ]);

        return redirect()->route('menus.edit', $menu)
            ->with('success', 'Đã thêm món "' . trim($validated['name']) . '".');
    }

    /**
     * Bulk store menu items from newline-separated "Name | Price" text.
     */
    public function bulkStore(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        $validated = $request->validate([
            'bulk_items' => ['required', 'string', 'max:20000'],
        ], [
            'bulk_items.required' => 'Vui lòng nhập danh sách món theo dạng "Tên món | Giá".',
        ]);

        $parsedItems = MenuItem::parseBulkText($validated['bulk_items']);
        if (empty($parsedItems)) {
            return back()->withErrors(['bulk_items' => 'Không tìm thấy dòng món hợp lệ nào.']);
        }

        $nextOrder = ((int) $menu->items()->max('sort_order')) + 1;
        foreach ($parsedItems as $row) {
            $menu->items()->create([
                'name' => $row['name'],
                'price' => $row['price'],
                'is_available' => true,
                'sort_order' => $nextOrder++,
            ]);
        }

        return redirect()->route('menus.edit', $menu)
            ->with('success', 'Đã thêm nhanh ' . count($parsedItems) . ' món vào menu.');
    }

    /**
     * Update an existing menu item's name, price (VND), or availability.
     */
    public function update(Request $request, Menu $menu, MenuItem $item): RedirectResponse
    {
        $this->authorize('update', $menu);
        abort_unless($item->menu_id === $menu->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'price' => ['required', 'integer', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên món.',
            'price.required' => 'Vui lòng nhập giá tiền VND.',
            'price.integer' => 'Giá tiền phải là số nguyên VND.',
            'price.min' => 'Giá tiền không được nhỏ hơn 0.',
        ]);

        $item->update([
            'name' => trim($validated['name']),
            'price' => (int) $validated['price'],
            'is_available' => $request->boolean('is_available'),
        ]);

        return redirect()->route('menus.edit', $menu)
            ->with('success', 'Đã cập nhật món "' . $item->name . '".');
    }

    /**
     * Delete a menu item (historical order_items keep their snapshot).
     */
    public function destroy(Menu $menu, MenuItem $item): RedirectResponse
    {
        $this->authorize('update', $menu);
        abort_unless($item->menu_id === $menu->id, 404);

        $name = $item->name;
        $item->delete();

        return redirect()->route('menus.edit', $menu)
            ->with('success', 'Đã xóa món "' . $name . '".');
    }
}
