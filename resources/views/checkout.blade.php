<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Testeshop</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://unpkg.com/@alpinejs/mask@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top,#dbeafe_0%,#f8fbff_34%,#f4f7fb_100%)] text-slate-900 antialiased">
    @php
        $customer = $checkout['customer'];
        $prefill = [
            'email' => old('email', $customer['email']),
            'nombre' => old('nombre', $customer['nombre']),
            'apellidos' => old('apellidos', $customer['apellidos']),
            'documento' => old('documento', $customer['documento']),
            'direccion' => old('direccion', $customer['direccion']),
            'referencia' => old('referencia', $customer['referencia']),
            'pais' => old('pais', $customer['pais']),
            'departamento' => old('departamento', $customer['departamento']),
            'ciudad' => old('ciudad', $customer['ciudad']),
            'telefono' => old('telefono', $customer['telefono']),
            'forma_pago' => old('forma_pago', $paymentOptions[0]['id'] ?? null),
        ];
    @endphp

    <div class="mx-auto flex min-h-screen w-full max-w-7xl flex-col px-5 py-6 lg:px-8 lg:py-8">
        <header class="mb-8 border-b border-white/70 pb-6">
            <div class="text-xs font-semibold uppercase tracking-[0.32em] text-sky-600">Checkout seguro</div>
            <div class="mt-3 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="text-3xl font-semibold tracking-tight text-slate-950">
                        teste<span class="font-light text-sky-700">shop</span>
                    </div>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                        Flujo preparado para recibir una sesion segura desde la API de origen y finalizar el pago con Pagopar.
                    </p>
                </div>


            </div>
        </header>

        @if ($errors->has('pagamento'))
            <div class="mb-6 rounded-3xl border border-red-200 bg-red-50/90 px-5 py-4 text-sm text-red-700 shadow-sm">
                {{ $errors->first('pagamento') }}
            </div>
        @endif

        <main
            x-data="checkoutExperience({
                fields: @js($prefill),
                errors: @js($errors->messages()),
                paymentMethods: @js(array_column($paymentOptions, 'id')),
                checkout: @js($checkout),
                departmentsUrl: '/api/public/paraguay/departments',
                citiesUrl: '/api/public/paraguay/cities',
                publicClient: 'checkout-web',
            })"
            class="grid flex-1 gap-8 lg:grid-cols-[minmax(0,1.4fr)_380px]"
        >
            <form id="checkout-form" x-ref="form" x-on:submit.prevent="submit" action="/processar-pagamento" method="POST" class="space-y-6">
                @csrf
                <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">

                <section class="overflow-hidden rounded-[28px] border border-white/80 bg-white/80 shadow-[0_24px_60px_-32px_rgba(15,23,42,0.28)] backdrop-blur">
                    <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
                        <div class="flex items-center gap-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-sky-100 text-sm font-semibold text-sky-700">1</span>
                            <div>
                                <h2 class="text-xl font-semibold tracking-tight text-slate-950">Direccion de envio</h2>
                                <p class="mt-1 text-sm text-slate-500">Los datos pueden venir precargados por la API y aqui solo se validan antes del pago.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-5 px-6 py-6 sm:grid-cols-2 sm:px-8">
                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="email">Direccion de email</label>
                            <input id="email" x-model="fields.email" x-on:blur="touch('email')" type="email" name="email" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('email')" placeholder="Direccion de email" required>
                            <p x-show="fieldError('email')" x-text="fieldError('email')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="nombre">Nombre</label>
                            <input id="nombre" x-model="fields.nombre" x-on:blur="touch('nombre')" x-on:input="$el.value = $el.value.replace(/[^a-zA-Z\s]/g, ''); fields.nombre = $el.value" type="text" name="nombre" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('nombre')" placeholder="Su nombre" required>
                            <p x-show="fieldError('nombre')" x-text="fieldError('nombre')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="apellidos">Apellidos</label>
                            <input id="apellidos" x-model="fields.apellidos" x-on:blur="touch('apellidos')" x-on:input="$el.value = $el.value.replace(/[^a-zA-Z\s]/g, ''); fields.apellidos = $el.value" type="text" name="apellidos" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('apellidos')" placeholder="Tu apellido" required>
                            <p x-show="fieldError('apellidos')" x-text="fieldError('apellidos')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="documento">C.I./RUC</label>
                            <input id="documento" x-model="fields.documento" x-on:blur="touch('documento')" x-on:input="$el.value = $el.value.replace(/[^0-9-]/g, ''); fields.documento = $el.value" type="text" name="documento" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('documento')" placeholder="Ej: 1234567 ou 80012345-6" required>
                            <p x-show="fieldError('documento')" x-text="fieldError('documento')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="direccion">Direccion</label>
                            <input id="direccion" x-model="fields.direccion" x-on:blur="touch('direccion')" type="text" name="direccion" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('direccion')" placeholder="Informa tu direccion" required>
                            <p x-show="fieldError('direccion')" x-text="fieldError('direccion')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="referencia">Referencia</label>
                            <input id="referencia" x-model="fields.referencia" x-on:blur="touch('referencia')" type="text" name="referencia" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('referencia', false)" placeholder="Ex: 123">
                            <p x-show="fieldError('referencia')" x-text="fieldError('referencia')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="pais">Pais</label>
                            <select id="pais" x-model="fields.pais" x-on:blur="touch('pais')" name="pais" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('pais', false)">
                                <option value="Paraguay">Paraguay</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="departamento">Departamento</label>
                            <select id="departamento" x-model="fields.departamento" x-on:change="onDepartmentChange()" x-on:blur="touch('departamento')" name="departamento" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('departamento')" required>
                                <option value="">Por favor seleccione</option>
                                <template x-for="department in departments" :key="department.id">
                                    <option :value="department.id" x-text="department.name"></option>
                                </template>
                            </select>
                            <p x-show="fieldError('departamento')" x-text="fieldError('departamento')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="ciudad">Ciudad</label>
                            <input id="ciudad" x-model="fields.ciudad" x-on:input="onCityInput()" x-on:blur="touch('ciudad')" type="text" name="ciudad" list="paraguay-cities" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('ciudad')" placeholder="Informar la ciudad" required>
                            <datalist id="paraguay-cities">
                                <template x-for="city in cities" :key="city">
                                    <option :value="city"></option>
                                </template>
                            </datalist>
                            <p x-show="fieldError('ciudad')" x-text="fieldError('ciudad')" class="mt-2 text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700" for="telefono">Numero de telefono</label>
                            <input id="telefono" x-model="fields.telefono" x-on:blur="touch('telefono')" x-mask="(0999) 999-999" type="text" name="telefono" class="h-12 w-full rounded-2xl px-4 text-slate-900 outline-none transition focus:bg-white focus:ring-4 focus:ring-sky-100" :class="fieldClasses('telefono')" placeholder="(09__) ___-___" required>
                            <p x-show="fieldError('telefono')" x-text="fieldError('telefono')" class="mt-2 text-sm text-red-600"></p>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-[28px] border border-white/80 bg-white/80 shadow-[0_24px_60px_-32px_rgba(15,23,42,0.28)] backdrop-blur">
                    <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
                        <div class="flex items-center gap-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-sky-100 text-sm font-semibold text-sky-700">2</span>
                            <div>
                                <h2 class="text-xl font-semibold tracking-tight text-slate-950">Metodo de envio</h2>
                                <p class="mt-1 text-sm text-slate-500">Configurado desde la sesion del checkout para mantener consistencia con el pedido de origen.</p>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-6 sm:px-8">
                        <label class="flex cursor-pointer items-center justify-between rounded-[24px] border border-sky-200 bg-sky-50/80 px-5 py-5 transition hover:border-sky-300 hover:bg-sky-50">
                            <div class="flex items-center gap-4">
                                <input type="radio" name="envio" value="pick_up_cde" checked class="h-4 w-4 border-sky-300 text-sky-600 focus:ring-sky-500">
                                <div>
                                    <div class="font-medium text-slate-900">{{ $checkout['shipping']['label'] }}</div>
                                    <div class="mt-1 text-sm text-slate-500">{{ $checkout['shipping']['description'] }}</div>
                                </div>
                            </div>
                            <span class="rounded-full bg-white px-3 py-1 text-sm font-semibold text-sky-700 shadow-sm" x-text="money(checkout.shipping.amount)"></span>
                        </label>
                    </div>
                </section>

                <section class="overflow-hidden rounded-[28px] border border-white/80 bg-white/80 shadow-[0_24px_60px_-32px_rgba(15,23,42,0.28)] backdrop-blur">
                    <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
                        <div class="flex items-center gap-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-sky-100 text-sm font-semibold text-sky-700">3</span>
                            <div>
                                <h2 class="text-xl font-semibold tracking-tight text-slate-950">Metodos de pago</h2>
                                <p class="mt-1 text-sm text-slate-500">Solo aparecen las opciones liberadas por la API de origen para esta sesion.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 px-6 py-6 sm:px-8">
                        @foreach ($paymentOptions as $option)
                            <label class="flex cursor-pointer items-center justify-between rounded-[24px] border border-slate-200 bg-slate-50/80 px-5 py-5 transition hover:border-sky-300 hover:bg-white">
                                <div class="flex items-center gap-4">
                                    <input x-model="fields.forma_pago" x-on:blur="touch('forma_pago')" type="radio" name="forma_pago" value="{{ $option['id'] }}" class="h-4 w-4 border-sky-300 text-sky-600 focus:ring-sky-500" required>
                                    <div>
                                        <div class="font-medium text-slate-900">{{ $option['label'] }}</div>
                                        <div class="mt-1 text-sm text-slate-500">{{ $option['description'] }}</div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                        <p x-show="fieldError('forma_pago')" x-text="fieldError('forma_pago')" class="text-sm text-red-600"></p>
                    </div>
                </section>
            </form>

            <aside class="lg:sticky lg:top-8 lg:self-start">
                <section class="overflow-hidden rounded-[32px] border border-sky-100 bg-slate-950 text-white shadow-[0_24px_70px_-36px_rgba(2,132,199,0.7)]">
                    <div class="border-b border-white/10 px-6 py-6">
                        <div class="text-xs font-semibold uppercase tracking-[0.28em] text-sky-300">Resumen</div>
                        <h2 class="mt-3 text-2xl font-semibold tracking-tight">Pedido actual</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-300" x-text="checkout.summary"></p>
                    </div>

                    <div class="space-y-6 px-6 py-6">
                        <template x-for="item in checkout.items" :key="item.name + item.quantity">
                            <div class="rounded-[28px] border border-white/10 bg-white/5 p-5">
                                <div class="flex gap-4">
                                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-500/15 text-lg font-semibold text-sky-200" x-text="item.badge"></div>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-base font-semibold leading-6 text-white" x-text="item.name"></h3>
                                        <p class="mt-1 text-sm text-slate-300">
                                            Cantidad: <span x-text="item.quantity"></span>
                                        </p>
                                        <p class="mt-3 text-lg font-semibold text-sky-300" x-text="money(item.line_total)"></p>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div class="space-y-3 rounded-[28px] border border-white/10 bg-white/5 p-5 text-sm text-slate-300">
                            <div class="flex items-center justify-between">
                                <span>Subtotal del carrito</span>
                                <span class="font-medium text-white" x-text="money(checkout.totals.subtotal)"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Envio</span>
                                <span class="font-medium text-white" x-text="money(checkout.totals.shipping)"></span>
                            </div>
                            <div class="h-px bg-white/10"></div>
                            <div class="flex items-center justify-between text-base">
                                <span>Total del pedido</span>
                                <span class="text-xl font-semibold text-sky-300" x-text="money(checkout.totals.total)"></span>
                            </div>
                        </div>

                        <button type="submit" form="checkout-form" :disabled="isSubmitting" class="flex w-full items-center justify-center gap-3 rounded-full bg-sky-500 px-5 py-4 text-base font-semibold text-white shadow-[0_18px_36px_-20px_rgba(14,165,233,0.95)] transition hover:bg-sky-400 disabled:cursor-not-allowed disabled:bg-sky-300">
                            <svg x-show="isSubmitting" class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity="0.25" stroke-width="4"></circle>
                                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="4" stroke-linecap="round"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Iniciando pago...' : 'Realizar pedido'"></span>
                        </button>

                        <p class="text-xs leading-5 text-slate-400">
                            Al continuar, seras redirigido a Pagopar para completar la autorizacion del pago.
                        </p>
                    </div>
                </section>
            </aside>
        </main>
    </div>
</body>
</html>
