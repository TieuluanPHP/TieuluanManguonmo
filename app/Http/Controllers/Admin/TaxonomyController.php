<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaxonomyController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('events')->get();
        $venues = Venue::withCount('events')->get();
        $artists = Artist::withCount('events')->get();

        return view('admin.taxonomies.index', compact('categories', 'venues', 'artists'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->whereNull('deleted_at')],
        ], [
            'name.unique' => 'Thể loại này đã tồn tại trong hệ thống.',
        ]);

        $name = trim((string) $request->name);
        $slug = Str::slug($name);

        if (Category::where('slug', $slug)->exists()) {
            return redirect()->back()->withErrors(['name' => 'Thể loại này đã tồn tại trong hệ thống.'])->withInput();
        }

        $trashed = Category::onlyTrashed()
            ->where(function ($q) use ($name, $slug) {
                $q->where('slug', $slug)->orWhere('name', $name);
            })
            ->first();

        if ($trashed) {
            $trashed->restore();
            $trashed->update([
                'name' => $name,
                'slug' => $slug,
            ]);

            return redirect()->back()->with('success', "Đã khôi phục Thể loại '{$trashed->name}' thành công!");
        }

        Category::create([
            'name' => $name,
            'slug' => $slug,
        ]);

        return redirect()->back()->with('success', 'Đã thêm Thể loại mới thành công!');
    }

    public function destroyCategory(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        return $this->softDeleteTaxonomy($category, 'thể loại', (string) $category->name);
    }

    public function storeVenue(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
        ]);
        Venue::create($request->only('name', 'address', 'city'));

        return redirect()->back()->with('success', 'Đã thêm Địa điểm mới thành công!');
    }

    public function destroyVenue(int $id): RedirectResponse
    {
        $venue = Venue::findOrFail($id);

        return $this->softDeleteTaxonomy($venue, 'địa điểm', (string) $venue->name);
    }

    public function storeArtist(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'bio' => ['nullable', 'string'],
            'image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'image_file.image' => 'File tải lên phải là hình ảnh hợp lệ (jpg, jpeg, png, webp).',
            'image_file.max' => 'Kích thước ảnh đại diện không được vượt quá 5MB.',
        ]);

        $imagePath = null;
        if ($request->hasFile('image_file')) {
            $imagePath = $request->file('image_file')->store('artists', 'public');
        }

        Artist::create([
            'name' => $request->name,
            'bio' => $request->bio,
            'image' => $imagePath,
        ]);

        return redirect()->back()->with('success', 'Đã thêm Nghệ sĩ mới thành công!');
    }

    public function destroyArtist(int $id): RedirectResponse
    {
        $artist = Artist::findOrFail($id);

        return $this->softDeleteTaxonomy($artist, 'nghệ sĩ', (string) $artist->name);
    }

    private function softDeleteTaxonomy(Model $model, string $label, string $name): RedirectResponse
    {
        $model->delete();

        return redirect()->back()->with(
            'success',
            "Đã xóa {$label} '{$name}'. Các sự kiện đang mở bán vẫn hoạt động bình thường, chỉ không thể tạo sự kiện mới với {$label} này."
        );
    }
}
