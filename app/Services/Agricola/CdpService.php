<?php

namespace App\Services\Agricola;

use App\Errors\BadRequestError;
use App\Errors\NotAcceptable;
use App\Errors\NotFoundError;
use App\Helpers\QueryFilter;
use App\Interfaces\Agricola\CdpServiceInterface;
use App\Models\Agricola\Cdp;
use Illuminate\Http\Request;
use Override;

class CdpService implements CdpServiceInterface
{
    public function createCdp(array $data)
    {
        $cdp = Cdp::create($data);
        return $cdp;
    }

    public function getCdps(?string $limit, ?Request $request = null)
    {
        $query = Cdp::query();
        
        $query->with(['lote', 'crop', 'recipe']);
        $query->orderBy('id', 'DESC');

        QueryFilter::apply($query, $request, like: ['name'], exact: ['lote_id', 'crop_id', 'recipe_id', 'status']);

        // La finca no es columna del CDP: se filtra a traves del lote
        $fincaId = QueryFilter::value($request, 'finca_id');
        if ($fincaId !== null) {
            $query->whereHas('lote', fn ($q) => $q->where('finca_id', $fincaId));
        }

        if ($limit) {
            return $query->paginate($limit);
        }

        return $query->get();
    }

    public function getCdpById(string $id)
    {
        $cdp = Cdp::where('id', '=', $id, null)->first();

        if (!$cdp) throw new NotFoundError("El CDP no existe");

        return $cdp;
    }

    public function getCdpByCode(string $code)
    {
        $cdp = Cdp::where('name', '=', $code, null)->first();

        if (!$cdp) throw new NotFoundError("El CDP no existe");

        return $cdp;
    }

    public function updateCdpById(array $data, string $id)
    {
        $this->getCdpById($id);
        $cdp = Cdp::where('id', '=', $id, null)->update($data);
        return $cdp;
    }

    public function updateCdpByCode(array $data, string $code)
    {
        $this->getCdpByCode($code);
        $cdp = Cdp::where('name', '=', $code, null)->update($data);
        return $cdp;
    }

    #[Override]
    public function explodeCdpTasks(string $code)
    {
        $cdp = $this->getCdpByCode($code);
        if($cdp->status == 1) throw new NotAcceptable("El CDP ya fue confirmado");
        $cdp->status = 1;
        $cdp->save();
        return $cdp;
    }

    #[Override]
    public function cleanCdpTasks(string $code)
    {
        $cdp = $this->getCdpByCode($code);
        $cdp->draftTasks()->delete();
        $cdp->status = 0;
        $cdp->save();
        return true;
    }
}
