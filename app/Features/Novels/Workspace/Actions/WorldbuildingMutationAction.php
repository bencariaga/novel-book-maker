<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Culture;
use App\Models\Item;
use App\Models\Language;
use App\Models\MagicSystem;
use App\Models\Novel;
use App\Models\Organization;
use App\Models\Religion;
use App\Models\Setting;
use App\Models\Species;
use App\Models\Technology;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WorldbuildingMutationAction
{
    public function createSetting(Novel $novel, array $attributes): Setting
    {
        if ($novel->franchise_id === null) {
            throw new InvalidArgumentException('Standalone novels cannot create franchise settings.');
        }

        return DB::transaction(function () use ($novel, $attributes) {
            $setting = Setting::create([
                'franchise_id' => $novel->franchise_id,
                'parent_id' => $this->findParentSettingId($novel, $attributes['parent_id']),
                'name' => $attributes['name'],
                'slug' => Str::slug($attributes['name']),
                'setting_type' => $attributes['type'],
                'summary' => $attributes['summary'],
                'description' => $attributes['description'],
            ]);
            $novel->settings()->syncWithoutDetaching([$setting->id]);

            return $setting;
        });
    }

    public function updateSetting(Novel $novel, int $settingId, array $attributes): Setting
    {
        $setting = $novel->franchise_id === null
            ? $novel->settings()->whereKey($settingId)->firstOrFail()
            : Setting::query()->where('franchise_id', $novel->franchise_id)->findOrFail($settingId);
        $setting->update([
            'name' => $attributes['name'],
            'setting_type' => $attributes['type'],
            'parent_id' => $this->findParentSettingId($novel, $attributes['parent_id']),
            'summary' => $attributes['summary'],
            'description' => $attributes['description'],
        ]);

        return $setting;
    }

    private function findParentSettingId(Novel $novel, ?int $parentId): ?int
    {
        if ($parentId === null) {
            return null;
        }

        return $novel->franchise_id === null
            ? $novel->settings()->whereKey($parentId)->firstOrFail()->id
            : Setting::query()
                ->where('franchise_id', $novel->franchise_id)
                ->findOrFail($parentId)
                ->id;
    }

    public function deleteSetting(Novel $novel, int $settingId): bool
    {
        $setting = $novel->franchise_id === null
            ? $novel->settings()->whereKey($settingId)->first()
            : Setting::query()->where('franchise_id', $novel->franchise_id)->find($settingId);

        if (! $setting) {
            return false;
        }

        $setting->delete();

        return true;
    }

    public function attachSetting(Novel $novel, int $settingId): Setting
    {
        $setting = $novel->franchise_id === null
            ? Setting::query()
                ->whereNull('franchise_id')
                ->whereHas('novels', static fn ($query) => $query
                    ->whereNull('franchise_id')
                    ->where('user_id', $novel->user_id))
                ->findOrFail($settingId)
            : Setting::query()->where('franchise_id', $novel->franchise_id)->findOrFail($settingId);
        $novel->settings()->syncWithoutDetaching([$setting->id]);

        return $setting;
    }

    public function detachSetting(Novel $novel, int $settingId): void
    {
        $novel->settings()->detach($settingId);
    }

    public function addAttribute(Novel $novel, int $settingId, string $name, ?string $value): void
    {
        $setting = $novel->franchise_id === null
            ? $novel->settings()->whereKey($settingId)->firstOrFail()
            : Setting::query()->where('franchise_id', $novel->franchise_id)->findOrFail($settingId);
        $setting
            ->attributes()
            ->create([
                'attribute_name' => $name,
                'attribute_value' => $value,
            ]);
    }

    public function deleteAttribute(Novel $novel, int $settingId, int $attributeId): void
    {
        $setting = $novel->franchise_id === null
            ? $novel->settings()->whereKey($settingId)->firstOrFail()
            : Setting::query()->where('franchise_id', $novel->franchise_id)->findOrFail($settingId);
        $setting->attributes()->whereKey($attributeId)->delete();
    }

    public function createWorldEntity(Novel $novel, string $type, string $name, string $description): void
    {
        if ($novel->franchise_id === null) {
            throw new InvalidArgumentException('Standalone novels cannot create franchise worldbuilding entities.');
        }

        $data = [
            'franchise_id' => $novel->franchise_id,
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $description,
        ];

        match ($type) {
            'culture' => Culture::create($data),
            'species' => Species::create($data),
            'language' => Language::create($data),
            'religion' => Religion::create($data),
            'organization' => Organization::create($data),
            'item' => Item::create($data),
            'technology' => Technology::create($data),
            'magic_system' => MagicSystem::create($data),
            default => throw new InvalidArgumentException("Unsupported world entity type: {$type}"),
        };
    }

    public function deleteWorldEntity(Novel $novel, string $category, int $id): void
    {
        if ($novel->franchise_id === null) {
            throw new InvalidArgumentException('Standalone novels cannot delete franchise worldbuilding entities.');
        }

        $franchiseId = $novel->franchise_id;
        match ($category) {
            'culture' => Culture::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'species' => Species::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'language' => Language::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'religion' => Religion::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'organization' => Organization::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'item' => Item::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'technology' => Technology::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            'magic_system' => MagicSystem::query()->where('franchise_id', $franchiseId)->whereKey($id)->delete(),
            default => throw new InvalidArgumentException("Unsupported world entity category: {$category}"),
        };
    }
}
