<?php

namespace App\Services;

use App\Models\{Menu, Recipe, RecipeItem, Ingredient};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecipeService
{
    public function __construct(private RecipeItemService $itemService) {}
    public function create(array $data, int $userId): Recipe
    {
        return DB::transaction(function () use ($data, $userId) {
            Menu::query()->findOrFail($data['menu_id']);
            $version = (int)Recipe::where('menu_id', $data['menu_id'])->max('version') + 1;
            $recipe = Recipe::create(['menu_id' => $data['menu_id'], 'version' => $version, 'yield_portions' => $data['yield_portions'], 'status' => 'draft', 'notes' => $data['notes'] ?? null, 'created_by' => $userId]);
            $this->itemService->replace($recipe, $data['items']);
            return $recipe->fresh()->load('menu', 'items.ingredient.baseUnit');
        }, 3);
    }
    public function update(Recipe $recipe, array $data): Recipe
    {
        return DB::transaction(function () use ($recipe, $data) {
            $recipe = Recipe::whereKey($recipe->id)->lockForUpdate()->firstOrFail();
            if ($recipe->status === 'archived') throw ValidationException::withMessages(['recipe' => ['Resep archived tidak dapat diedit.']]);
            $recipe->update(['yield_portions' => $data['yield_portions'] ?? $recipe->yield_portions, 'notes' => array_key_exists('notes', $data) ? $data['notes'] : $recipe->notes]);
            if (array_key_exists('items', $data)) $this->itemService->replace($recipe, $data['items']);
            return $recipe->fresh()->load('menu', 'items.ingredient.baseUnit');
        }, 3);
    }
    public function activate(Recipe $recipe): Recipe
    {
        return DB::transaction(function () use ($recipe) {
            $recipe = Recipe::whereKey($recipe->id)->lockForUpdate()->firstOrFail();
            if (!$recipe->items()->exists()) throw ValidationException::withMessages(['items' => ['Resep harus memiliki minimal satu bahan.']]);
            Recipe::where('menu_id', $recipe->menu_id)->where('status', 'active')->where('id', '<>', $recipe->id)->update(['status' => 'archived']);
            $recipe->update(['status' => 'active']);
            return $recipe->fresh()->load('menu', 'items.ingredient.baseUnit');
        }, 3);
    }
    public function archive(Recipe $recipe): Recipe
    {
        $recipe->update(['status' => 'archived']);
        return $recipe->fresh();
    }
}
