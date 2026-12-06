<?php
namespace App\Http\Requests\Inventory;
use Illuminate\Foundation\Http\FormRequest;
class StoreStockAdjustmentRequest extends FormRequest {
 public function authorize(): bool { return true; }
 public function rules(): array { return ['ingredient_id'=>['required','integer','exists:ingredients,id'],'quantity'=>['required','numeric','gt:0'],'direction'=>['required','in:in,out'],'reason'=>['required','string','min:5','max:2000']]; }
}
