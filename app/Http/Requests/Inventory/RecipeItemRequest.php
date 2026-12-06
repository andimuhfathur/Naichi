<?php
namespace App\Http\Requests\Inventory;
use Illuminate\Foundation\Http\FormRequest;
class RecipeItemRequest extends FormRequest {
 public function authorize(): bool { return true; }
 public function rules(): array { return [
  'ingredient_id'=>['required','integer','exists:ingredients,id'],
  'quantity_required'=>['required','numeric','gt:0'],
  'waste_percentage'=>['nullable','numeric','between:0,100'],
  'notes'=>['nullable','string','max:1000'],
 ]; }
}
