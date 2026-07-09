<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController
{
    public function show(?string $token = null): View
    {
        $checkout = $this->resolveCheckout($token);

        abort_if($checkout === null, 404);

        return view('checkout', [
            'checkout' => $checkout,
            'checkoutToken' => $token,
            'paymentOptions' => $this->paymentOptions($checkout['payment_methods']),
        ]);
    }

    public function processar(Request $request): RedirectResponse
    {
        $checkoutToken = $request->string('checkout_token')->toString() ?: null;
        $checkout = $this->resolveCheckout($checkoutToken);

        if ($checkout === null) {
            return back()->withErrors([
                'pagamento' => 'A sessao do checkout expirou. Gere uma nova sessao a partir da API de origem.',
            ])->withInput();
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'nombre' => ['required', 'string', 'max:120'],
            'apellidos' => ['required', 'string', 'max:120'],
            'documento' => ['required', 'string', 'max:30'],
            'direccion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:120'],
            'telefono' => ['required', 'string', 'max:30'],
            'forma_pago' => ['required', 'integer', Rule::in($checkout['payment_methods'])],
            'referencia' => ['nullable', 'string', 'max:255'],
            'checkout_token' => ['nullable', 'string'],
        ]);

        $privateKey = (string) config('services.pagopar.private_key');
        $publicKey = (string) config('services.pagopar.public_key');
        $apiUrl = (string) config('services.pagopar.api_url');
        $checkoutUrl = (string) config('services.pagopar.checkout_url');

        if ($privateKey === '' || $publicKey === '') {
            Log::error('Pagopar credentials are missing.');

            return back()->withErrors([
                'pagamento' => 'A integracao de pagamento nao esta configurada.',
            ])->withInput();
        }

        $customer = [
            'email' => $validated['email'],
            'nombre' => $validated['nombre'],
            'apellidos' => $validated['apellidos'],
            'documento' => $validated['documento'],
            'direccion' => $validated['direccion'],
            'ciudad' => $validated['ciudad'],
            'telefono' => $validated['telefono'],
            'referencia' => $validated['referencia'] ?? '',
        ];

        $idPedidoComercio = $checkout['reference'].'-'.Str::upper((string) Str::ulid());
        $montoTotal = (int) $checkout['totals']['total'];
        $tokenSeguranca = sha1($privateKey.$idPedidoComercio.(string) $montoTotal);
        $nombreCompleto = trim($customer['nombre'].' '.$customer['apellidos']);

        $payload = [
            'token' => $tokenSeguranca,
            'comprador' => [
                'ruc' => '',
                'email' => $customer['email'],
                'ciudad' => '1',
                'nombre' => $nombreCompleto,
                'telefono' => $customer['telefono'],
                'direccion' => $customer['direccion'],
                'documento' => $customer['documento'],
                'coordenadas' => '',
                'razon_social' => $nombreCompleto,
                'tipo_documento' => 'CI',
                'direccion_referencia' => $customer['referencia'],
            ],
            'public_key' => $publicKey,
            'monto_total' => $montoTotal,
            'tipo_pedido' => 'VENTA-COMERCIO',
            'compras_items' => array_map(function (array $item) use ($publicKey): array {
                return [
                    'ciudad' => '1',
                    'nombre' => $item['name'],
                    'cantidad' => $item['quantity'],
                    'categoria' => (string) ($item['category'] ?? '909'),
                    'public_key' => $publicKey,
                    'url_imagen' => $item['image_url'] ?? '',
                    'descripcion' => $item['description'] ?? $item['name'],
                    'id_producto' => $item['id'] ?? 1,
                    'precio_total' => $item['line_total'],
                    'vendedor_telefono' => '',
                    'vendedor_direccion' => '',
                    'vendedor_direccion_referencia' => '',
                    'vendedor_direccion_coordenadas' => '',
                ];
            }, $checkout['items']),
            'fecha_maxima_pago' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'id_pedido_comercio' => $idPedidoComercio,
            'descripcion_resumen' => $checkout['summary'],
            'forma_pago' => (int) $validated['forma_pago'],
        ];

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($apiUrl, $payload)
                ->throw();
        } catch (RequestException $exception) {
            Log::error('Pagopar request failed.', [
                'pedido' => $idPedidoComercio,
                'status' => optional($exception->response)->status(),
                'response' => optional($exception->response)->json(),
            ]);

            return back()->withErrors([
                'pagamento' => 'Nao foi possivel iniciar o pagamento agora. Tente novamente em instantes.',
            ])->withInput();
        }

        $data = $response->json();

        if (($data['respuesta'] ?? false) === true && isset($data['resultado'][0]['data'])) {
            $hashTransacao = $data['resultado'][0]['data'];

            return redirect()->away($checkoutUrl."/{$hashTransacao}?forma_pago=".$validated['forma_pago']);
        }

        Log::warning('Pagopar returned an unexpected response.', [
            'pedido' => $idPedidoComercio,
            'response' => $data,
        ]);

        return back()->withErrors([
            'pagamento' => 'A Pagopar retornou uma resposta inesperada para esta tentativa.',
        ])->withInput();
    }

    private function resolveCheckout(?string $token): ?array
    {
        if ($token === null || $token === '') {
            return $this->demoCheckout();
        }

        return Cache::get($this->cacheKey($token));
    }

    private function cacheKey(string $token): string
    {
        return 'checkout_session:'.$token;
    }

    private function demoCheckout(): array
    {
        $item = [
            'id' => 1,
            'name' => 'Tratamiento Capilar Revlon Uniq One All in One 150ml',
            'description' => 'Tratamiento Capilar',
            'quantity' => 1,
            'unit_price' => 74514,
            'line_total' => 74514,
            'category' => '909',
            'image_url' => null,
            'badge' => 'R1',
        ];

        return [
            'reference' => 'DEMO-'.now()->format('YmdHis'),
            'summary' => $item['name'],
            'currency' => 'PYG',
            'shipping' => [
                'label' => 'Pick-Up Ecommerce',
                'description' => 'Ciudad del Este',
                'amount' => 0,
            ],
            'customer' => [
                'email' => '',
                'nombre' => '',
                'apellidos' => '',
                'documento' => '',
                'direccion' => '',
                'ciudad' => '',
                'telefono' => '',
                'referencia' => '',
                'departamento' => '',
                'pais' => 'Paraguay',
            ],
            'items' => [$item],
            'payment_methods' => [9, 10, 11],
            'totals' => [
                'subtotal' => 74514,
                'shipping' => 0,
                'total' => 74514,
            ],
        ];
    }

    private function paymentOptions(array $allowedMethods): array
    {
        $catalog = [
            11 => [
                'id' => 11,
                'label' => 'Transferencia Bancaria',
                'description' => 'Acreditacion segun validacion bancaria.',
            ],
            10 => [
                'id' => 10,
                'label' => 'Giros Tigo',
                'description' => 'Pago instantaneo con confirmacion externa.',
            ],
            9 => [
                'id' => 9,
                'label' => 'Tarjeta de Credito',
                'description' => 'Procesamiento seguro con redireccion a Pagopar.',
            ],
        ];

        return array_values(array_filter(
            array_map(fn (int $methodId) => $catalog[$methodId] ?? null, $allowedMethods)
        ));
    }
}
