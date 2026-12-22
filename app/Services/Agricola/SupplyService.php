<?php

namespace App\Services\Agricola;

use App\Errors\NotFoundError;
use App\Helpers\QueryFilter;
use App\Interfaces\Agricola\SupplyServiceInterface;
use App\Models\Agricola\Supply;
use Illuminate\Http\Request;
use Override;

class SupplyService implements SupplyServiceInterface
{
    #[Override]
    public function createSupply(array $data)
    {
        $supply = Supply::create($data);
        return $supply;
    }

    #[Override]
    public function getSupplies(?string $limit, ?Request $request = null)
    {
        $query = Supply::query();
        $query->orderBy('id', 'DESC');

        QueryFilter::apply($query, $request, like: ['name', 'code', 'measure']);

        if ($limit) return $query->paginate($limit);

        return $query->get();
    }

    #[Override]
    public function getSupplyById(string $id)
    {
        $supply = Supply::find($id, ['id', 'name', 'code', 'measure']);
        if (!$supply) throw new NotFoundError("Insumo no Encontrado");
        return $supply;
    }

    #[Override]
    public function getSupplyByCode(string $code)
    {
        $supply = Supply::where('code', '=', $code, null)->first();
        if (!$supply) throw new NotFoundError("Insumo no Encontrado");
        return $supply;
    }

    #[Override]
    public function updateSupplyByCode(array $data, string $code)
    {
        $this->getSupplyByCode($code);
        $supply = Supply::where('code', '=', $code, null)->update($data);
        return $supply;
    }
}
