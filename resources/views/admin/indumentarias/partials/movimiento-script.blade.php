{{--
    Componente Alpine compartido por los formularios de ingresos, entregas,
    devoluciones y traslados: maneja las líneas de prendas, el selector con
    búsqueda (TomSelect) y el stock disponible en la bodega elegida.

    Config: {
        catalogo:  { id: { n: etiqueta, t: tipo } },
        stock:     { ubicacionId: { indumentariaId: [nuevo, usado] } },
        ubicacion: id de bodega inicial (la de origen en traslados),
        items:     líneas iniciales (old input),
        validarStock: bool → avisa si se pide más de lo disponible,
        conTipo:   bool → la línea elige nuevo / usado,
        urlPendientes: URL con __ID__ para cargar lo que tiene el colaborador (solo devoluciones),
        empleado:  id del colaborador inicial (old input),
    }
--}}
@once
    @push('js')
        <script>
            function movimientoIndumentaria(config) {
                let secuencia = 0;
                // Instancias de TomSelect fuera del estado reactivo de Alpine.
                const selectores = new Map();

                const nuevaLinea = (datos = {}) => ({
                    key: ++secuencia,
                    id: datos.id ? String(datos.id) : '',
                    tipo: datos.tipo ?? 'nuevo',
                    cantidad: datos.cantidad !== undefined && datos.cantidad !== null && datos.cantidad !== '' ? parseInt(datos.cantidad) : 1,
                    reutilizable: datos.reutilizable !== undefined && datos.reutilizable !== null && datos.reutilizable !== '' ? parseInt(datos.reutilizable) : null,
                });

                return {
                    catalogo: config.catalogo ?? {},
                    stock: config.stock ?? {},
                    ubicacion: config.ubicacion ? String(config.ubicacion) : '',
                    validarStock: config.validarStock ?? false,
                    conTipo: config.conTipo ?? false,
                    // Devoluciones: prendas en poder del colaborador.
                    urlPendientes: config.urlPendientes ?? null,
                    listaPendientes: [],
                    empleadoCargado: false,
                    cargandoPendientes: false,
                    items: (config.items?.length ? config.items : [{}]).map(nuevaLinea),
                    enviando: false,

                    init() {
                        // Al cambiar de bodega, los selectores vuelven a pintar el stock de cada opción.
                        this.$watch('ubicacion', () => selectores.forEach((ts) => ts.clearCache()));
                        if (this.urlPendientes && config.empleado) this.cargarPendientes(config.empleado);
                    },

                    /** { indumentariaId: cantidad en poder } solo de prendas con entrega real. */
                    get pendientes() {
                        return Object.fromEntries(this.listaPendientes
                            .filter((p) => p.entregado_real > 0)
                            .map((p) => [String(p.id), p.pendiente]));
                    },

                    /** Prendas que hoy tiene el colaborador (para el panel lateral). */
                    get enPoder() {
                        return this.listaPendientes.filter((p) => p.pendiente > 0);
                    },

                    async cargarPendientes(userId) {
                        if (!this.urlPendientes) return;
                        this.cargandoPendientes = true;
                        try {
                            const r = await fetch(this.urlPendientes.replace('__ID__', userId), { headers: { Accept: 'application/json' } });
                            this.listaPendientes = r.ok ? await r.json() : [];
                            this.empleadoCargado = r.ok;
                        } catch (e) {
                            this.listaPendientes = [];
                            this.empleadoCargado = false;
                        } finally {
                            this.cargandoPendientes = false;
                            selectores.forEach((ts) => ts.clearCache());
                        }
                    },

                    limpiarPendientes() {
                        this.listaPendientes = [];
                        this.empleadoCargado = false;
                        selectores.forEach((ts) => ts.clearCache());
                    },

                    /** Carga en el formulario todo lo que el colaborador tiene en su poder. */
                    devolverTodo() {
                        this.enPoder.forEach((p) => this.agregarPrenda(p.id, p.pendiente));
                    },

                    agregar() {
                        this.items.push(nuevaLinea({ tipo: this.items.at(-1)?.tipo }));
                        this.$nextTick(() => selectores.get(this.items.at(-1).key)?.focus());
                    },

                    quitar(index) {
                        if (this.items.length === 1) {
                            Object.assign(this.items[0], nuevaLinea());
                            selectores.get(this.items[0].key)?.clear(true);
                            return;
                        }
                        const [linea] = this.items.splice(index, 1);
                        selectores.get(linea.key)?.destroy();
                        selectores.delete(linea.key);
                    },

                    /** Pone la prenda en el formulario con la cantidad indicada (reutiliza su línea si ya existe). */
                    agregarPrenda(id, cantidad = 1) {
                        id = String(id);
                        const existente = this.items.find((i) => i.id === id);
                        if (existente) {
                            existente.cantidad = cantidad;
                            existente.reutilizable = cantidad;
                            return;
                        }
                        const vacia = this.items.find((i) => !i.id);
                        const linea = vacia ?? nuevaLinea();
                        Object.assign(linea, { id, cantidad, reutilizable: cantidad });
                        if (!vacia) this.items.push(linea);
                        this.$nextTick(() => selectores.get(linea.key)?.setValue(id, true));
                    },

                    iniciarSelector(el, linea) {
                        const ts = new TomSelect(el, {
                            options: Object.entries(this.catalogo).map(([value, p]) => ({ value, text: p.n, tipo: p.t })),
                            items: linea.id ? [linea.id] : [],
                            valueField: 'value',
                            labelField: 'text',
                            searchField: ['text', 'tipo'],
                            maxOptions: 150,
                            placeholder: 'Buscar prenda…',
                            render: {
                                option: (data, escape) => {
                                    const extra = this.etiquetaOpcion(data.value);
                                    return `<div class="flex items-center justify-between gap-3">
                                        <span><span class="block">${escape(data.text)}</span><span class="text-xs text-gray-400">${escape(data.tipo ?? '')}</span></span>
                                        ${extra ? `<span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold ${extra.clase}">${escape(extra.texto)}</span>` : ''}
                                    </div>`;
                                },
                                no_results: () => '<div class="no-results px-3 py-2 text-sm text-gray-500">Sin resultados</div>',
                            },
                            onChange: (valor) => { linea.id = valor ? String(valor) : ''; },
                        });
                        selectores.set(linea.key, ts);
                    },

                    /** Texto a la derecha de cada opción del selector. */
                    etiquetaOpcion(id) {
                        if (this.urlPendientes) {
                            const p = this.pendientes[id] ?? 0;
                            return p > 0 ? { texto: `Tiene ${p}`, clase: 'bg-indigo-50 text-indigo-700' } : null;
                        }
                        if (!this.validarStock || !this.ubicacion) return null;
                        const [n, u] = this.stock[this.ubicacion]?.[id] ?? [0, 0];
                        if (!n && !u) return { texto: 'Sin stock', clase: 'bg-gray-100 text-gray-400' };
                        return { texto: `N ${n} · U ${u}`, clase: 'bg-emerald-50 text-emerald-700' };
                    },

                    disponible(linea) {
                        if (!linea.id || !this.ubicacion) return null;
                        const par = this.stock[this.ubicacion]?.[linea.id] ?? [0, 0];
                        return par[linea.tipo === 'usado' ? 1 : 0];
                    },

                    /** Total pedido de la misma prenda y tipo (suma líneas repetidas). */
                    solicitado(linea) {
                        return this.items
                            .filter((i) => i.id === linea.id && i.tipo === linea.tipo)
                            .reduce((s, i) => s + (parseInt(i.cantidad) || 0), 0);
                    },

                    excede(linea) {
                        if (this.urlPendientes) {
                            const p = this.pendientes[linea.id];
                            return this.empleadoCargado && p !== undefined && this.solicitado(linea) > p;
                        }
                        if (!this.validarStock || !linea.id || !this.ubicacion) return false;
                        return this.solicitado(linea) > (this.disponible(linea) ?? 0);
                    },

                    duplicada(linea) {
                        return !!linea.id && this.items.filter((i) => i.id === linea.id && (!this.conTipo || i.tipo === linea.tipo)).length > 1;
                    },

                    get lineasValidas() {
                        return this.items.filter((i) => i.id && parseInt(i.cantidad) > 0);
                    },

                    get totalUnidades() {
                        return this.lineasValidas.reduce((s, i) => s + parseInt(i.cantidad), 0);
                    },

                    get hayExcesos() {
                        return this.items.some((i) => this.excede(i));
                    },

                    enviar(evento) {
                        if (this.enviando) return evento.preventDefault();
                        this.enviando = true;
                    },
                };
            }
        </script>
    @endpush
@endonce
