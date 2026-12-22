<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface CdpServiceInterface
{
    public function createCdp(array $data);
    public function getCdps(string | null $limit, ?Request $request = null);
    public function getCdpById(string $id);
    public function getCdpByCode(string $code);
    public function updateCdpById(array $data, string $id);
    public function updateCdpByCode(array $data, string $code);
    public function explodeCdpTasks(string $code);
    public function cleanCdpTasks(string $code);
}
