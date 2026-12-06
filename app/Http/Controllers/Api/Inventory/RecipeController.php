<?php
namespace App\Http\Controllers\Api\Inventory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\{StoreRecipeRequest,UpdateRecipeRequest};
use App\Http\Resources\Inventory\RecipeResource;
use App\Models\Recipe;
use App\Services\RecipeService;
use Illuminate\Http\Request;
class RecipeController extends Controller {
 public function __construct(private RecipeService $service) {}
 public function index(Request $request) { $q=Recipe::with('menu','items.ingredient.baseUnit')->latest(); if($request->filled('menu_id'))$q->where('menu_id',$request->integer('menu_id')); if($request->filled('status'))$q->where('status',$request->string('status')); return RecipeResource::collection($q->paginate(20)); }
 public function show(Recipe $recipe) { return new RecipeResource($recipe->load('menu','items.ingredient.baseUnit')); }
 public function store(StoreRecipeRequest $request) { return response()->json(['message'=>'Resep berhasil dibuat.','data'=>new RecipeResource($this->service->create($request->validated(),$request->user()->id))],201); }
 public function update(UpdateRecipeRequest $request,Recipe $recipe) { return new RecipeResource($this->service->update($recipe,$request->validated())); }
 public function activate(Recipe $recipe) { return new RecipeResource($this->service->activate($recipe)); }
 public function archive(Recipe $recipe) { return new RecipeResource($this->service->archive($recipe)); }
}
