window.checkoutExperience = function checkoutExperience(config) {
    return {
        fields: config.fields,
        checkout: config.checkout,
        departments: [],
        cities: [],
        citySearchAbortController: null,
        isSubmitting: false,
        touched: {},
        serverErrors: config.errors ?? {},
        rules: {
            email: (value) => /\S+@\S+\.\S+/.test(value) ? '' : 'Informe un email valido.',
            nombre: (value) => value.trim() ? '' : 'Informe el nombre.',
            apellidos: (value) => value.trim() ? '' : 'Informe los apellidos.',
            documento: (value) => value.trim() ? '' : 'Informe el documento.',
            direccion: (value) => value.trim() ? '' : 'Informe la direccion.',
            departamento: (value) => value.trim() ? '' : 'Seleccione el departamento.',
            ciudad: (value) => value.trim() ? '' : 'Informe la ciudad.',
            telefono: (value) => value.replace(/\D/g, '').length >= 10 ? '' : 'Informe un telefono valido.',
            forma_pago: (value) => value ? '' : 'Seleccione un metodo de pago.',
        },
        init() {
            this.loadDepartments();
            if (this.fields.departamento) {
                this.loadCities(this.fields.departamento, this.fields.ciudad);
            }
        },
        touch(name) {
            this.touched[name] = true;
        },
        async loadDepartments() {
            try {
                const response = await fetch(config.departmentsUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Checkout-Client': config.publicClient,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                this.departments = await response.json();
            } catch (error) {
                this.departments = [];
            }
        },
        async loadCities(department, query = '') {
            if (!department) {
                this.cities = [];
                return;
            }

            if (this.citySearchAbortController) {
                this.citySearchAbortController.abort();
            }

            this.citySearchAbortController = new AbortController();

            try {
                const url = new URL(config.citiesUrl, window.location.origin);
                url.searchParams.set('department', department);

                if (query.trim().length >= 2) {
                    url.searchParams.set('q', query.trim());
                }

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Checkout-Client': config.publicClient,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: this.citySearchAbortController.signal,
                });

                this.cities = await response.json();
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                this.cities = [];
            }
        },
        onDepartmentChange() {
            this.fields.ciudad = '';
            this.touch('departamento');
            this.loadCities(this.fields.departamento);
        },
        onCityInput() {
            this.loadCities(this.fields.departamento, this.fields.ciudad);
        },
        fieldClasses(name, required = true) {
            const base = 'border bg-slate-50';
            const error = this.fieldError(name);

            if (error) {
                return `${base} border-red-300 text-red-900`;
            }

            if (required && this.touched[name] && !error) {
                return `${base} border-emerald-300 text-slate-900`;
            }

            return `${base} border-slate-200 text-slate-900`;
        },
        fieldError(name) {
            const serverError = this.serverErrors[name]?.[0];

            if (serverError) {
                return serverError;
            }

            if (!this.touched[name]) {
                return '';
            }

            const rule = this.rules[name];

            return rule ? rule(this.fields[name] ?? '') : '';
        },
        validateAll() {
            Object.keys(this.rules).forEach((field) => {
                this.touched[field] = true;
            });

            return Object.keys(this.rules).every((field) => !this.fieldError(field));
        },
        submit() {
            if (!this.validateAll()) {
                return;
            }

            this.isSubmitting = true;
            this.$nextTick(() => this.$refs.form.submit());
        },
        money(value) {
            return new Intl.NumberFormat('es-PY').format(value) + ' Gs.';
        },
    };
};
