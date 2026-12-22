<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface CropServiceInterface
{
    public function createCrop(array $data);
    public function getCrops(string | null $limit, ?Request $request = null);
    public function getCropById(string $id);
    public function updateCropById(array $data, string $id);
}
