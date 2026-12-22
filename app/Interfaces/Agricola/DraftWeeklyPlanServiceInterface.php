<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface DraftWeeklyPlanServiceInterface
{
    public function createDraftWeeklyPlan(array $data);
    public function getDraftWeeklyPlans(?string $limit, ?Request $request = null);
    public function getDraftWeeklyPlanById(string $id);
    public function updateDraftWeeklyPlanById(array $data, string $id);
    public function deleteDraftWeeklyPlanById(string $id);
}
