<?php

namespace App\Interfaces\Agricola;

use App\Models\Agricola\WeeklyPlan;
use Illuminate\Http\Request;

interface FincaGroupServiceInterface
{
    public function createFincaGroup(array $data);
    public function getGroups(?string $limit, ?Request $request = null);
    public function getGroupById(string $id);
    public function getGroupByCode(string $code, ?string $weeklyPlanId);
    public function getGroupsSummaryByWeeklyPlan(WeeklyPlan $plan);
}
