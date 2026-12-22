<?php
namespace App\Interfaces\Permissions;

use Illuminate\Http\Request;

interface PermissionServiceInterface
{
    public function createPermission(array $data);
    public function getPermissions(?string $limit, ?Request $request = null);
    public function getPermissionById(string $id);
    public function updatePermissionById(array $data, string $id);
}