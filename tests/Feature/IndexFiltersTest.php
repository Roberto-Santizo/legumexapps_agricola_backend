<?php

use App\Imports\Agricola\TasksImport;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tymon\JWTAuth\Facades\JWTAuth;

/*
 * No usa RefreshDatabase: la migracion remove_columns_from_users_table no corre en SQLite.
 * La tabla users se crea a mano y el resto sale de las migraciones reales.
 */
beforeEach(function () {
    config(['jwt.secret' => str_repeat('test-secret-', 6)]);

    // routes/api.php usa require_once: las rutas solo se cargan en el primer test del proceso
    if (! collect(Route::getRoutes())->contains(fn ($route) => $route->uri() === 'api/fincas')) {
        Route::prefix('api')->middleware('api')->group(function () {
            require base_path('routes/permissions.php');
            require base_path('routes/agricola.php');
        });
    }

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('username')->unique();
        $table->string('role');
        $table->string('password');
        $table->timestamps();
    });

    foreach ([
        '2026_06_03_210729_create_permissions_table',
        '2026_06_03_211017_create_user_permissions_table',
        '2026_06_04_165149_create_fincas_table',
        '2026_06_04_183633_create_tareas_table',
        '2026_06_05_174736_create_lotes_table',
        '2026_06_05_185335_create_crops_table',
        '2026_06_08_165936_create_recipes_table',
        '2026_06_08_173730_create_plantation_controls_table',
        '2026_06_10_170452_create_weekly_plans_table',
        '2026_06_10_183557_create_finca_groups_table',
        '2026_06_10_190058_create_task_weekly_plans_table',
        '2026_06_10_205633_create_insumos_table',
        '2026_07_13_121300_create_draft_weekly_plans_table',
        '2026_07_17_094403_add_deparment_id_column_to_fincas_table',
    ] as $migration) {
        (require database_path("migrations/{$migration}.php"))->up();
    }

    $insert = function (string $table, array $rows) {
        foreach ($rows as $row) {
            DB::table($table)->insert($row + ['created_at' => now(), 'updated_at' => now()]);
        }
    };

    $insert('permissions', [['name' => 'Finca Norte'], ['name' => 'Finca Sur'], ['name' => 'reportes']]);
    $insert('fincas', [
        ['name' => 'Finca Norte', 'code' => 'FN1', 'terminal_id' => 1],
        ['name' => 'Finca Sur', 'code' => 'FS2', 'terminal_id' => 2],
    ]);
    $insert('tareas', [
        ['name' => 'Riego', 'code' => 'T-10', 'description' => 'x'],
        ['name' => 'Poda', 'code' => 'T-20', 'description' => 'x'],
        ['name' => 'Riego por goteo', 'code' => 'T-21', 'description' => 'x'],
    ]);
    $insert('recipes', [['name' => 'Receta A'], ['name' => 'Mezcla B']]);
    $insert('crops', [['name' => 'Arveja', 'code' => 'ARV'], ['name' => 'Ejote', 'code' => 'EJO']]);
    $insert('insumos', [
        ['name' => 'Urea', 'code' => 'U1', 'measure' => 'Libras'],
        ['name' => 'Cobre', 'code' => 'C1', 'measure' => 'Litros'],
    ]);
    $insert('lotes', [
        ['name' => 'L-100', 'finca_id' => 1, 'total_plants' => 10, 'size' => 1],
        ['name' => 'L-200', 'finca_id' => 2, 'total_plants' => 10, 'size' => 1],
        ['name' => 'L-201', 'finca_id' => 2, 'total_plants' => 10, 'size' => 1],
    ]);
    $insert('finca_groups', [
        ['code' => 'G-A', 'finca_id' => 1, 'lote_id' => 1],
        ['code' => 'G-B', 'finca_id' => 2, 'lote_id' => 2],
        ['code' => 'H-B', 'finca_id' => 2, 'lote_id' => 3],
    ]);
    $cdp = ['start_date' => now(), 'total_plants' => 5];
    $insert('plantation_controls', [
        $cdp + ['name' => 'CDP-1', 'lote_id' => 1, 'recipe_id' => 1, 'crop_id' => 1, 'status' => 0],
        $cdp + ['name' => 'CDP-2', 'lote_id' => 2, 'recipe_id' => 2, 'crop_id' => 1, 'status' => 1],
        $cdp + ['name' => 'XDP-3', 'lote_id' => 3, 'recipe_id' => 2, 'crop_id' => 2, 'status' => 2],
    ]);
    foreach (['weekly_plans', 'draft_weekly_plans'] as $table) {
        $insert($table, [
            ['week' => 1, 'year' => 2026, 'finca_id' => 1],
            ['week' => 1, 'year' => 2025, 'finca_id' => 2],
            ['week' => 12, 'year' => 2026, 'finca_id' => 2],
        ]);
    }

    $this->list = function (string $uri, string $role = 'admin', ?int $permissionId = null) {
        $user = User::create(['name' => $role, 'username' => $role, 'role' => $role, 'password' => 'x']);
        if ($permissionId) {
            $user->permissions()->create(['permission_id' => $permissionId]);
        }

        return $this->withToken(JWTAuth::fromUser($user))->getJson('/api'.$uri)->assertOk();
    };
});

test('filtra el index', function (string $uri, array $ids) {
    $result = collect(($this->list)($uri)->json('data'))->pluck('id')->sort()->values()->all();

    expect($result)->toBe($ids);
})->with([
    ['/permissions', [1, 2, 3]],
    ['/permissions?name=finca', [1, 2]],
    ['/fincas', [1, 2]],
    ['/fincas?name=NORTE', [1]],
    ['/fincas?code=fs', [2]],
    ['/tasks', [1, 2, 3]],
    ['/tasks?task=riego', [1, 3]],
    ['/tasks?name=riego', [1, 3]],
    ['/tasks?code=T-2', [2, 3]],
    ['/tasks?name=riego&code=T-2', [3]],
    ['/recipes', [1, 2]],
    ['/recipes?name=mezcla', [2]],
    ['/crops', [1, 2]],
    ['/crops?name=arv', [1]],
    ['/crops?code=ejo', [2]],
    ['/supplies', [1, 2]],
    ['/supplies?name=urea', [1]],
    ['/supplies?code=c1', [2]],
    ['/supplies?measure=litros', [2]],
    ['/lotes', [1, 2, 3]],
    ['/lotes?name=L-20', [2, 3]],
    ['/lotes?finca_id=1', [1]],
    ['/finca-groups', [1, 2, 3]],
    ['/finca-groups?code=g-', [1, 2]],
    ['/finca-groups?finca_id=2', [2, 3]],
    ['/finca-groups?lote_id=3', [3]],
    ['/cdps', [1, 2, 3]],
    ['/cdps?name=cdp-', [1, 2]],
    ['/cdps?lote_id=2', [2]],
    ['/cdps?crop_id=1', [1, 2]],
    ['/cdps?recipe_id=2', [2, 3]],
    ['/cdps?status=0', [1]],
    ['/cdps?status=2', [3]],
    ['/cdps?finca_id=2', [2, 3]],
    ['/cdps?finca_id=0', []],
    ['/cdps?finca_id=2&crop_id=1', [2]],
    ['/weekly-plans', [1, 2, 3]],
    ['/weekly-plans?week=1', [1, 2]],
    ['/weekly-plans?year=2026', [1, 3]],
    ['/weekly-plans?finca_id=2', [2, 3]],
    ['/weekly-plans?finca_id=2&year=2026&week=12', [3]],
    ['/draft-weekly-plans', [1, 2, 3]],
    ['/draft-weekly-plans?week=1', [1, 2]],
    ['/draft-weekly-plans?year=2026', [1, 3]],
    ['/draft-weekly-plans?finca_id=2', [2, 3]],
    'vacio se ignora' => ['/cdps?name=&status=', [1, 2, 3]],
    'arreglo se ignora' => ['/cdps?name[]=CDP-1', [1, 2, 3]],
    'sin coincidencias' => ['/fincas?name=nada', []],
]);

test('el filtro se aplica antes de paginar', function () {
    ($this->list)('/cdps?finca_id=2&limit=1&page=2')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', 2)
        ->assertJsonPath('total', 2)
        ->assertJsonPath('currentPage', 2)
        ->assertJsonPath('lastPage', 2);
});

test('auxagricola no ve planes de otra finca aunque la pida', function (string $uri, array $ids) {
    $result = collect(($this->list)($uri, 'auxagricola', 1)->json('data'))->pluck('id')->all();

    expect($result)->toBe($ids);
})->with([
    ['/weekly-plans?year=2026', [1]],
    ['/weekly-plans?finca_id=2', []],
]);

test('la carga de tareas desde excel lista sin request', function () {
    (new TasksImport)->collection(collect([
        ['codigo' => 'T-99', 'tarea' => 'Nueva', 'descripcion' => 'x'],
    ]));

    expect(DB::table('tareas')->where('code', 'T-99')->exists())->toBeTrue();
});
