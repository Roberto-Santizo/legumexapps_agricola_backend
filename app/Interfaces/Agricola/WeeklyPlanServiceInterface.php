<?php

namespace App\Interfaces\Agricola;

use Illuminate\Http\Request;

interface WeeklyPlanServiceInterface
{
    public function createWeeklyPlan(array $data);
    public function getWeeklyPlans(?string $limit, mixed $user, ?Request $request = null);
    public function getWeeklyPlanById(string $id);
    public function getWeeklyPlanByParams(array $params);
    public function updateWeeklyPlan(array $data, string $id);
    public function uploadTasksToWeeklyPlan(mixed $file, string $id);
}
