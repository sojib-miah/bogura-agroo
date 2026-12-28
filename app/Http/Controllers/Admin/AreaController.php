<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Area;
use App\Models\Vendor;
use App\Services\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Divisions, districts, upazilas, unions, city corporations and pouroshovas. */
class AreaController extends Controller
{
    /** One level of the tree at a time, or the matches of a search through all of it. */
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'in' => 'nullable|integer', 'type' => ['nullable', Rule::in(array_keys(Area::TYPES))]]);

        if ($q = $request->query('q')) {
            $found = Area::with('parent.parent.parent')->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('bn_name', 'like', "%$q%"))
                ->orderByRaw('LENGTH(name)')->orderBy('name')->limit(60)->get();

            return $this->page($request, null, null, $found);
        }

        $at = $request->query('in') ? Area::with('parent.parent')->findOrFail($request->query('in')) : null;
        $kinds = array_keys(array_filter(Area::TYPES, fn ($t) => $t[0] === $at?->type));
        abort_unless($kinds, 404);
        $type = in_array($request->query('type'), $kinds, true) ? $request->query('type') : $kinds[0];

        return $this->page($request, $at, $type, Area::where('parent_id', $at?->id)->where('type', $type)->orderBy('name')->get(), $kinds);
    }

    private function page(Request $request, ?Area $at, ?string $type, $rows, array $kinds = [])
    {
        $inside = Area::whereIn('parent_id', $rows->pluck('id'))->selectRaw('parent_id, count(*) as n')->groupBy('parent_id')->pluck('n', 'parent_id');
        $column = $type ? Area::TYPES[$type][1] : null;
        $shops = $type ? Vendor::where($at?->path() ?? [])->whereNotNull($column)->selectRaw("$column as name, count(*) as n")->groupBy($column)->pluck('n', 'name') : collect();
        $parent = $type ? Area::TYPES[$type][0] : null;

        return Inertia::render('Admin/Areas', [
            'at' => $at?->only(['id', 'type', 'label']),
            'line' => collect($at?->line())->map->only(['id', 'label'])->values(),
            'type' => $type,
            'kinds' => $at ? Area::where('parent_id', $at->id)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type')->pipe(fn ($n) => array_map(fn ($k) => [$k, $n[$k] ?? 0], $kinds)) : [],
            'rows' => $rows->map(fn ($a) => [
                ...$a->only(['id', 'parent_id', 'type', 'name', 'bn_name', 'wards']),
                'inside' => $inside[$a->id] ?? 0,
                'shops' => $type ? ($shops[$a->name] ?? 0) : null,
                'where' => $type ? null : collect($a->parent?->line())->map->label->implode(' > '),
            ])->values(),
            'totals' => Area::selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
            // Where an area can be moved to: a union stays in its district, the rest can go anywhere
            'parents' => match ($parent) {
                'division' => Area::where('type', 'division')->orderBy('name')->get()->map(fn ($a) => [$a->id, $a->label]),
                'district' => Area::with('parent')->where('type', 'district')->orderBy('name')->get()->groupBy(fn ($a) => $a->parent->label)->map->map(fn ($a) => [$a->id, $a->label]),
                'upazila' => Area::where('type', 'upazila')->where('parent_id', $at->parent_id)->orderBy('name')->get()->map(fn ($a) => [$a->id, $a->label]),
                default => [],
            },
            'filters' => (object) $request->only('q'),
        ]);
    }

    public function save(Request $request, ?Area $area = null)
    {
        $area ??= new Area;
        $type = $area->type ?? $request->validate(['type' => ['required', Rule::in(array_keys(Area::TYPES))]])['type'];
        $parent = Area::TYPES[$type][0];
        // Shops and delivery fees go by the district's name, so that one is unique in the whole country
        $free = Rule::unique('areas')->ignore($area)->where('type', $type);
        if (! in_array($type, ['division', 'district'], true)) {
            $free->where('parent_id', (int) $request->input('parent_id'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $free],
            'bn_name' => ['required', 'string', 'max:100', $free],
            'parent_id' => $parent ? ['required', 'integer', Rule::exists('areas', 'id')->where('type', $parent)] : ['exclude'],
            'wards' => in_array($type, Area::WARDED, true) ? 'required|integer|min:1|max:255' : 'exclude',
        ]);

        $moved = DB::transaction(function () use ($area, $type, $data) {
            $old = $area->exists ? $area->path() : null;
            $area->fill([...$data, 'type' => $type])->save();
            $new = $area->unsetRelations()->path();

            if (! $old || $old === $new) {
                return 0;
            }
            // Shops and saved addresses keep names, so a new name or place has to reach them too
            if (in_array($type, ['division', 'district'], true)) {
                Address::where($old)->update($new);
            }

            return Vendor::where($old)->update($new);
        });

        return back()->with('status', $moved ? __('Saved. The address of :n shops changed with it.', ['n' => Text::num($moved)]) : __('Area saved.'));
    }

    public function delete(Area $area)
    {
        if (Area::where('parent_id', $area->id)->exists()) {
            throw ValidationException::withMessages(['area' => __('There are other areas inside this one. Move or delete those first.')]);
        }
        if ($n = Vendor::where($area->path())->count()) {
            throw ValidationException::withMessages(['area' => __(':n shops are here, so it cannot be deleted.', ['n' => Text::num($n)])]);
        }

        $area->delete();

        return back()->with('status', __('Area deleted.'));
    }
}
