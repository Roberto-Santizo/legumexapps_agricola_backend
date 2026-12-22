<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface SupplyServiceInterface
{
    public function createSupply(array $data);
    public function getSupplies(?string $limit, ?Request $request = null);
    public function getSupplyById(string $id);
    public function getSupplyByCode(string $code);
    public function updateSupplyByCode(array $data, string $code);
}
