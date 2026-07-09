<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParaguayLocationController
{
    public function departments(): JsonResponse
    {
        $departments = collect(config('paraguay_locations.departments'))
            ->map(fn (array $department, string $slug) => [
                'id' => $slug,
                'name' => $department['name'],
            ])
            ->values();

        return response()->json($departments);
    }

    public function cities(Request $request): JsonResponse
    {
        $department = trim((string) $request->query('department', ''));
        $query = mb_strtolower(trim((string) $request->query('q', '')));

        if ($department === '' || ! config()->has("paraguay_locations.departments.{$department}")) {
            return response()->json([]);
        }

        $cities = collect(config("paraguay_locations.departments.{$department}.cities", []))
            ->when($query !== '', function ($collection) use ($query) {
                return $collection->filter(fn (string $city) => str_contains(mb_strtolower($city), $query));
            })
            ->values();

        return response()->json($cities);
    }
}
