<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface FincaServiceInterface
{
    public function createFinca(array $data);
    public function getFincas(string | null $limit, ?Request $request = null);
    public function getFincaById(string $id);
    public function getFincaByCode(string $code);
    public function updateFincaByCode(array $data, string $code);
}
