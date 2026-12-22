<?php

namespace App\Helpers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class QueryFilter
{
    /**
     * Aplica filtros opcionales tomados de los query params del request.
     *
     * @param  array<int, string>  $like  Columnas con busqueda parcial, sin distinguir mayusculas
     * @param  array<int, string>  $exact  Columnas con comparacion exacta
     */
    public static function apply(Builder $query, ?Request $request, array $like = [], array $exact = []): Builder
    {
        foreach ($like as $column) {
            $value = self::value($request, $column);

            // whereLike sin distinguir mayusculas: LIKE en MySQL, ILIKE en Postgres
            if ($value !== null) {
                $query->whereLike($column, '%'.$value.'%');
            }
        }

        foreach ($exact as $column) {
            $value = self::value($request, $column);

            if ($value !== null) {
                $query->where($column, $value);
            }
        }

        return $query;
    }

    /**
     * Valor del query param, o null si no viene, esta vacio o es un arreglo. "0" es un valor valido.
     */
    public static function value(?Request $request, string $key): ?string
    {
        $value = $request?->query($key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
