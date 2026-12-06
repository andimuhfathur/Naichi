<?php
namespace App\Http\Requests\Inventory;
use Illuminate\Foundation\Http\FormRequest;
class RecipeRequest extends FormRequest {
 public function authorize(): bool { return true; }
 public function rules(): array { return [
  'menu_id'=>['required','integer','exists:menus,id'],
  'yield_portions'=>['required','numeric','gt:0'],
  'notes'=>['nullable','string','max:5000'],
  'items'=>['required','array','min:1'],
  'items.*.ingredient_id'=>['required','integer','distinct','exists:ingredients,id'],
  'items.*.quantity_required'=>['required','numeric','gt:0'],
  'items.*.waste_percentage'=>['nullable','numeric','between:0,100'],
  'items.*.notes'=>['nullable','string','max:1000'],
 ]; }
}
