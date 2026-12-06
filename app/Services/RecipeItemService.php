<?php

namespace App\Services;

use App\Models\{Recipe, Ingredient};
use Illuminate\Validation\ValidationException;

class RecipeItemService
{
    public function replace(Recipe $recipe, array $items): void
    {
        if ($recipe->status === 'archived') throw ValidationException::withMessages(['recipe' => ['Resep archived tidak dapat diubah.']]);
        $seen = [];
        foreach ($items as $item) {
            $id = (int)$item['ingredient_id'];
            if (isset($seen[$id])) throw ValidationException::withMessages(['items' => ['Bahan duplikat tidak diperbolehkan.']]);
            $seen[$id] = true;
            $ingredient = Ingredient::findOrFail($id);
            if (!$ingredient->is_active) throw ValidationException::withMessages(['items' => ["Bahan {$ingredient->name} tidak aktif."]]);
        }
        $recipe->items()->delete();
        foreach ($items as $item) $recipe->items()->create($item);
    }
}
