<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface RecipeServiceInterface
{
    public function createRecipe(array $data);
    public function getRecipes(string | null $limit, ?Request $request = null);
    public function getRecipeById(string $id);
    public function updateRecipeById(array $data, string $id);
}
