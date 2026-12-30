<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bangladesh: divisions, districts, upazilas, unions, city corporations and pouroshovas. Filled by AreaSeeder. */
class Area extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** The columns that say where a shop or a customer is. */
    public const COLUMNS = ['division', 'district', 'upozilla', 'union_name', 'city_corporation', 'pouroshova', 'word_number', 'address'];

    /** Which vendor column holds which kind of area inside the district. */
    private const PLACES = ['upozilla' => 'upazila', 'city_corporation' => 'city', 'pouroshova' => 'pouroshova'];

    /** Every kind of area: what it sits in, and the vendor column that holds its name. */
    public const TYPES = [
        'division' => [null, 'division'], 'district' => ['division', 'district'],
        'upazila' => ['district', 'upozilla'], 'city' => ['district', 'city_corporation'], 'pouroshova' => ['district', 'pouroshova'],
        'union' => ['upazila', 'union_name'],
    ];

    /** The kinds that are divided into numbered wards. */
    public const WARDED = ['union', 'city', 'pouroshova'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** The name in the language of the page. */
    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'bn' ? $this->bn_name : $this->name;
    }

    /** This area and everything it sits in, largest first. */
    public function line(): array
    {
        return [...($this->parent?->line() ?? []), $this];
    }

    /** How a shop's address says "here", such as ['division' => 'Dhaka', 'district' => 'Dhaka', 'upozilla' => 'Savar']. */
    public function path(): array
    {
        return collect($this->line())->mapWithKeys(fn ($a) => [self::TYPES[$a->type][1] => $a->name])->all();
    }

    /** Districts by division, for the address forms. The list in the config is only for a site without areas. */
    public static function districts(): array
    {
        $rows = static::whereIn('type', ['division', 'district'])->orderBy('name')->get();
        $districts = $rows->where('type', 'district')->groupBy('parent_id');

        return $rows->where('type', 'division')->mapWithKeys(fn ($d) => [$d->name => ($districts[$d->id] ?? collect())->pluck('name')->all()])->all()
            ?: config('marketplace.districts');
    }

    /** Bangla names of divisions and districts that an admin added or changed, so lang/bn.json does not know them. */
    public static function newNames(): array
    {
        return static::whereIn('type', ['division', 'district'])->orderByDesc('type')->pluck('bn_name', 'name')
            ->reject(fn ($bn, $name) => __($name) === $bn)->all();
    }

    public static function district(?string $name): ?self
    {
        return $name ? static::where('type', 'district')->where('name', $name)->first() : null;
    }

    public function children(string $type)
    {
        return static::where('parent_id', $this->id)->where('type', $type);
    }

    /** Everything that can be picked inside one district. */
    public static function inside(string $district): array
    {
        $rows = ($d = static::district($district)) ? static::where('parent_id', $d->id)->orderBy('name')->get() : collect();
        $unions = static::where('type', 'union')->whereIn('parent_id', $rows->where('type', 'upazila')->pluck('id'))->orderBy('name')->get()->groupBy('parent_id');
        $list = fn (string $type) => $rows->where('type', $type)->map->only(['name', 'bn_name', 'wards'])->values();

        return [
            'upazilas' => $rows->where('type', 'upazila')->map(fn ($u) => [
                'name' => $u->name, 'bn_name' => $u->bn_name,
                'unions' => ($unions[$u->id] ?? collect())->map->only(['name', 'bn_name', 'wards'])->values(),
            ])->values(),
            'cities' => $list('city'),
            'pouroshovas' => $list('pouroshova'),
        ];
    }

    /** Rules for a shop's address: a district, and in it one upazila, city corporation or pouroshova. */
    public static function rules(Request $request): array
    {
        $input = fn (string $key) => is_string($v = $request->input($key)) ? $v : '';
        $district = static::district($input('district'));
        $text = ['bail', 'nullable', 'string', 'max:100'];
        $districts = static::districts();
        $listed = $district && static::where('parent_id', $district->id)->exists();
        $known = fn (string $type) => function ($attribute, $value, Closure $fail) use ($district, $type, $listed) {
            if ($listed && ! $district->children($type)->where('name', $value)->exists()) {
                $fail(__('Choose one from the list.'));
            }
        };

        return [
            'division' => ['required', Rule::in(array_keys($districts))],
            'district' => ['required', Rule::in($districts[$input('division')] ?? [])],
            'upozilla' => [...($listed ? ['required_without_all:city_corporation,pouroshova'] : []), ...$text, $known('upazila')],
            'city_corporation' => [...$text, $known('city')],
            'pouroshova' => [...$text, $known('pouroshova')],
            'union_name' => [...$text, function ($attribute, $value, Closure $fail) use ($district, $input, $listed) {
                $upazila = $listed ? $district->children('upazila')->where('name', $input('upozilla'))->first() : null;
                if ($upazila && ! $upazila->children('union')->where('name', $value)->exists()) {
                    $fail(__('Choose one from the list.'));
                }
            }],
            'word_number' => ['bail', 'nullable', 'integer', 'min:1', function ($attribute, $value, Closure $fail) use ($district, $input, $listed) {
                $wards = null;
                foreach ($listed ? ['city_corporation' => 'city', 'pouroshova' => 'pouroshova', 'upozilla' => 'upazila'] : [] as $column => $type) {
                    if ($input($column) && $place = $district->children($type)->where('name', $input($column))->first()) {
                        $wards = $type === 'upazila' ? $place->children('union')->where('name', $input('union_name'))->value('wards') : $place->wards;
                        break;
                    }
                }
                if ($value > ($wards ?? 9)) {
                    $fail(__('Choose one from the list.'));
                }
            }],
            'address' => 'nullable|string|max:500',
        ];
    }

    /** The address columns from a validated form. Only one of the three kinds of place is kept. */
    public static function columns(array $data): array
    {
        $kept = collect(['city_corporation', 'pouroshova', 'upozilla'])->first(fn ($k) => filled($data[$k] ?? null));

        return [
            'division' => $data['division'],
            'district' => $data['district'],
            ...collect(self::PLACES)->map(fn ($type, $column) => $column === $kept ? $data[$column] : null)->all(),
            'union_name' => $kept === 'upozilla' ? ($data['union_name'] ?? null) : null,
            'word_number' => $kept ? ($data['word_number'] ?? null) : null,
            'address' => $data['address'] ?? null,
        ];
    }

    /** Rules for a customer's address: as for a shop, plus who gets the parcel. Expects a normalized phone. */
    public static function deliveryRules(Request $request): array
    {
        return [
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            ...static::rules($request),
            'address' => 'required|string|max:500',
        ];
    }

    /** Place names of a shop, address or order, smallest first, in the language of the page. */
    public static function names(Model $shop): array
    {
        $names = collect([...array_keys(self::PLACES), 'union_name'])->mapWithKeys(fn ($k) => [$k => $shop->$k])->filter();

        if (app()->getLocale() === 'bn' && $names->isNotEmpty() && $district = static::district($shop->district)) {
            $rows = static::where('parent_id', $district->id)->whereIn('name', $names)->get();
            $upazila = $rows->where('type', 'upazila')->firstWhere('name', $shop->upozilla);
            $names = $names->map(fn ($name, $k) => $k === 'union_name'
                ? ($upazila?->children('union')->where('name', $name)->value('bn_name') ?? $name)
                : ($rows->where('type', self::PLACES[$k])->firstWhere('name', $name)?->bn_name ?? $name));
        }

        return [
            isset($names['union_name']) ? __(':name Union', ['name' => $names['union_name']]) : null,
            isset($names['pouroshova']) ? __(':name Pouroshova', ['name' => $names['pouroshova']]) : null,
            $names['city_corporation'] ?? null,
            $names['upozilla'] ?? null,
        ];
    }
}
