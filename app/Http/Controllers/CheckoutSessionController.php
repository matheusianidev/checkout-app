<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutSessionController
{
    public function store(Request $request): JsonResponse
    {
        $configuredKey = (string) config('services.checkout.ingest_key');
        $providedKey = (string) $request->header('X-Checkout-Key', '');

        if ($configuredKey === '' || ! hash_equals($configuredKey, $providedKey)) {
            throw ValidationException::withMessages([
                'authorization' => ['Invalid checkout ingest key.'],
            ]);
        }

        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:80'],
            'summary' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'size:3'],
            'shipping.label' => ['nullable', 'string', 'max:80'],
            'shipping.description' => ['nullable', 'string', 'max:120'],
            'shipping.amount' => ['nullable', 'integer', 'min:0'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'customer.nombre' => ['nullable', 'string', 'max:120'],
            'customer.apellidos' => ['nullable', 'string', 'max:120'],
            'customer.documento' => ['nullable', 'string', 'max:30'],
            'customer.direccion' => ['nullable', 'string', 'max:255'],
            'customer.ciudad' => ['nullable', 'string', 'max:120'],
            'customer.telefono' => ['nullable', 'string', 'max:30'],
            'customer.referencia' => ['nullable', 'string', 'max:255'],
            'customer.departamento' => ['nullable', 'string', 'max:80'],
            'customer.pais' => ['nullable', 'string', 'max:80'],
            'payment_methods' => ['nullable', 'array', 'min:1'],
            'payment_methods.*' => ['integer', 'in:9,10,11'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
            'items.*.category' => ['nullable', 'string', 'max:20'],
            'items.*.image_url' => ['nullable', 'url', 'max:500'],
            'items.*.badge' => ['nullable', 'string', 'max:10'],
        ]);

        $normalizedItems = array_map(function (array $item): array {
            $quantity = (int) $item['quantity'];
            $unitPrice = (int) $item['unit_price'];

            return [
                'id' => $item['id'] ?? null,
                'name' => $item['name'],
                'description' => $item['description'] ?? $item['name'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $quantity * $unitPrice,
                'category' => $item['category'] ?? '909',
                'image_url' => $item['image_url'] ?? null,
                'badge' => $item['badge'] ?? Str::upper(Str::substr($item['name'], 0, 2)),
            ];
        }, $validated['items']);

        $subtotal = array_sum(array_column($normalizedItems, 'line_total'));
        $shippingAmount = (int) data_get($validated, 'shipping.amount', 0);
        $token = Str::random(40);
        $ttlMinutes = (int) config('services.checkout.session_ttl', 30);

        $session = [
            'reference' => $validated['reference'],
            'summary' => $validated['summary'] ?? $normalizedItems[0]['name'],
            'currency' => strtoupper((string) ($validated['currency'] ?? 'PYG')),
            'shipping' => [
                'label' => data_get($validated, 'shipping.label', 'Pick-Up Ecommerce'),
                'description' => data_get($validated, 'shipping.description', 'Ciudad del Este'),
                'amount' => $shippingAmount,
            ],
            'customer' => [
                'email' => data_get($validated, 'customer.email', ''),
                'nombre' => data_get($validated, 'customer.nombre', ''),
                'apellidos' => data_get($validated, 'customer.apellidos', ''),
                'documento' => data_get($validated, 'customer.documento', ''),
                'direccion' => data_get($validated, 'customer.direccion', ''),
                'ciudad' => data_get($validated, 'customer.ciudad', ''),
                'telefono' => data_get($validated, 'customer.telefono', ''),
                'referencia' => data_get($validated, 'customer.referencia', ''),
                'departamento' => data_get($validated, 'customer.departamento', ''),
                'pais' => data_get($validated, 'customer.pais', 'Paraguay'),
            ],
            'items' => $normalizedItems,
            'payment_methods' => array_values($validated['payment_methods'] ?? [9, 10, 11]),
            'totals' => [
                'subtotal' => $subtotal,
                'shipping' => $shippingAmount,
                'total' => $subtotal + $shippingAmount,
            ],
            'expires_at' => now()->addMinutes($ttlMinutes)->toIso8601String(),
        ];

        Cache::put('checkout_session:'.$token, $session, now()->addMinutes($ttlMinutes));

        return response()->json([
            'checkout_token' => $token,
            'checkout_url' => route('checkout.show', ['token' => $token]),
            'expires_at' => $session['expires_at'],
            'reference' => $session['reference'],
            'total' => $session['totals']['total'],
        ], 201);
    }
}
