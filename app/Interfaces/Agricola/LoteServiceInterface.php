<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface LoteServiceInterface
{
    public function createLote(array $data);
    public function getLotes(?string $limit, ?Request $request = null);
    public function getLoteById(string $id);
    public function getLoteByCode(string $code);
    public function updateLoteByCode(array $data, string $code);
}
