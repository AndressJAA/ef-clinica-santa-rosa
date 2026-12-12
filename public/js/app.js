'use strict';

const state = {
    especialidades: [],
    medicos: [],
    pacientes: [],
    citasTodas: [],
    citasVisibles: [],
    notificaciones: [],
    disponibilidadCache: {},
    pacienteSeleccionadoReserva: null,
    fichaActualDni: null,
    tabActual: 'citas',
    ultimaApiRespuesta: null,
};

const hoyIso = () => {
    const d = new Date();
    const offset = d.getTimezoneOffset() * 60000;
    return new Date(d.getTime() - offset).toISOString().slice(0, 10);
};

const formatoSoles = (monto) => `S/ ${Number(monto || 0).toFixed(2)}`;

function actualizarVisorApi(method, url, status, payload) {
    state.ultimaApiRespuesta = { method, url, status, payload };

    const badge = document.getElementById('api-viewer-badge');
    const methodEl = document.getElementById('api-viewer-method');
    const endpointEl = document.getElementById('api-viewer-endpoint');
    const statusEl = document.getElementById('api-viewer-status');
    const jsonEl = document.getElementById('api-viewer-json');
    if (!badge || !methodEl || !endpointEl || !statusEl || !jsonEl) return;

    const esExito = status >= 200 && status < 300;
    const claseEstado = esExito
        ? 'bg-emerald-50 text-emerald-700'
        : 'bg-rose-50 text-rose-600';

    badge.textContent = String(status);
    badge.className = `tabular-nums px-1.5 py-0.5 rounded-full text-[10px] font-semibold ${claseEstado}`;
    methodEl.textContent = method;
    endpointEl.textContent = url;
    statusEl.textContent = String(status);
    statusEl.className = `px-2 py-0.5 rounded-full font-semibold text-[11px] ${claseEstado}`;
    jsonEl.textContent = JSON.stringify(payload, null, 2);
}

async function api(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const config = {
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        ...options,
    };
    const resp = await fetch(url, config);
    const json = await resp.json().catch(() => ({ ok: false, error: 'Respuesta inválida del servidor' }));
    actualizarVisorApi(method, url, resp.status, json);
    if (!resp.ok || !json.ok) {
        const err = new Error(json.error || `Error HTTP ${resp.status}`);
        err.status = resp.status;
        throw err;
    }
    return json;
}

function toast(mensaje, tipo = 'ok') {
    const container = document.getElementById('toast-container');
    const div = document.createElement('div');
    const estilos = {
        ok: 'bg-white/95 text-[#1D1D1F] border-emerald-500/30 shadow-lg ring-1 ring-black/[0.06]',
        error: 'bg-white/95 text-rose-700 border-rose-500/30 shadow-lg ring-1 ring-rose-500/20',
        info: 'bg-white/95 text-[#0071E3] border-[#0071E3]/30 shadow-lg ring-1 ring-[#0071E3]/20',
    };
    const punto = {
        ok: 'bg-[#34C759]',
        error: 'bg-rose-500',
        info: 'bg-[#0071E3]',
    };
    div.className = `pointer-events-auto backdrop-blur-xl px-4 py-3 rounded-2xl border text-xs font-medium flex items-center gap-2.5 transition-all duration-200 ${estilos[tipo] || estilos.info}`;
    div.innerHTML = `<span class="w-2 h-2 rounded-full shrink-0 ${punto[tipo] || punto.info}"></span><span>${escapeHtml(mensaje)}</span>`;
    container.appendChild(div);
    setTimeout(() => {
        div.classList.add('opacity-0', 'translate-y-1');
        setTimeout(() => div.remove(), 220);
    }, 4200);
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function badgeEstado(estado) {
    const mapa = {
        PENDIENTE: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
        CONFIRMADA: 'bg-blue-50 text-[#0071E3] ring-1 ring-blue-200/70',
        ATENDIDA: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        CANCELADA: 'bg-rose-50 text-rose-600 ring-1 ring-rose-200/70',
    };
    const cls = mapa[estado] || 'bg-black/[0.05] text-[#6E6E73]';
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold ${cls}">${escapeHtml(estado)}</span>`;
}

// ---------------- NAVEGACIÓN SEGMENTED CONTROL ----------------
function activarTab(tab) {
    state.tabActual = tab;
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
    document.getElementById(`tab-${tab}`).classList.remove('hidden');

    document.querySelectorAll('.tab-btn').forEach(b => {
        const activo = b.dataset.tab === tab;
        b.className = activo
            ? 'tab-btn px-3.5 py-1.5 rounded-[10px] text-[13px] font-semibold bg-white text-[#1D1D1F] shadow-sm transition-all duration-150 inline-flex items-center gap-1.5'
            : 'tab-btn px-3.5 py-1.5 rounded-[10px] text-[13px] font-medium text-[#6E6E73] hover:text-[#1D1D1F] transition-all duration-150 inline-flex items-center gap-1.5';
    });

    document.querySelectorAll('.tab-btn-mobile').forEach(b => {
        const activo = b.dataset.tab === tab;
        b.className = activo
            ? 'tab-btn-mobile flex-1 px-2.5 py-1.5 rounded-[10px] text-xs font-semibold bg-white text-[#1D1D1F] shadow-sm whitespace-nowrap transition-all duration-150'
            : 'tab-btn-mobile flex-1 px-2.5 py-1.5 rounded-[10px] text-xs font-medium text-[#6E6E73] whitespace-nowrap transition-all duration-150';
    });

    if (tab === 'correos') {
        renderCorreos();
        cargarCorreos(true);
    }
    if (tab === 'pacientes') {
        renderListaPacientes();
        cargarListaPacientes(true);
    }
    if (tab === 'reportes') {
        generarReporteDia();
    }
}

window.irARegistrarPaciente = () => {
    const dni = document.getElementById('reserva-dni').value.trim();
    activarTab('pacientes');
    if (dni) document.getElementById('pac-dni').value = dni;
    document.getElementById('pac-nombres').focus();
};

// ---------------- INICIALIZACIÓN ----------------
async function inicializar() {
    const fechaHoy = hoyIso();
    document.getElementById('reserva-fecha').value = fechaHoy;
    document.getElementById('filtro-citas-fecha').value = '';
    document.getElementById('reporte-fecha').value = fechaHoy;

    document.querySelectorAll('.tab-btn, .tab-btn-mobile').forEach(btn => {
        btn.addEventListener('click', () => activarTab(btn.dataset.tab));
    });

    configurarEventos();

    // Carga inicial paralela de catálogo, citas, pacientes y correos
    try {
        const [healthRes, espRes, medRes, citasRes, pacRes, corrRes] = await Promise.all([
            api('/api/health'),
            api('/api/especialidades'),
            api('/api/medicos'),
            api('/api/citas'),
            api('/api/pacientes'),
            api('/api/notificaciones'),
        ]);

        const badge = document.getElementById('badge-sistema');
        badge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-[#34C759]"></span> PHP ${escapeHtml(healthRes.data.php_version)}`;

        state.especialidades = espRes.data;
        state.medicos = medRes.data;
        state.citasTodas = citasRes.data;
        state.pacientes = pacRes.data;
        state.notificaciones = corrRes.data;

        poblarSelectsCatalogo();
        renderCatalogoTab();
        aplicarFiltrosCitasEnMemoria();
        renderListaPacientes();
        renderCorreos();
    } catch (e) {
        const badge = document.getElementById('badge-sistema');
        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-600 text-[11px] font-medium';
        badge.textContent = 'Sin conexión';
        toast(e.message, 'error');
    }
}

function poblarSelectsCatalogo() {
    const selEsp = document.getElementById('reserva-especialidad');
    selEsp.innerHTML = '<option value="">Todas las especialidades</option>' +
        state.especialidades.map(e => `<option value="${e.id}">${escapeHtml(e.nombre)} (${escapeHtml(e.tarifa_base_formateada)})</option>`).join('');

    const optsMedicos = state.medicos.map(m =>
        `<option value="${m.id}">${escapeHtml(m.nombre_completo)} — ${escapeHtml(m.especialidad.nombre)}</option>`
    ).join('');

    document.getElementById('filtro-citas-medico').innerHTML = '<option value="">Todos los médicos</option>' + optsMedicos;
    document.getElementById('reporte-medico').innerHTML = optsMedicos;
    document.getElementById('reprog-medico').innerHTML = optsMedicos;

    poblarMedicosReserva();
}

function poblarMedicosReserva() {
    const espId = document.getElementById('reserva-especialidad').value;
    const filtrados = espId
        ? state.medicos.filter(m => String(m.especialidad.id) === String(espId))
        : state.medicos;

    const selMed = document.getElementById('reserva-medico');
    selMed.innerHTML = filtrados.map(m =>
        `<option value="${m.id}">${escapeHtml(m.nombre_completo)} (${escapeHtml(m.especialidad.nombre)})</option>`
    ).join('');

    if (filtrados.length > 0) {
        cotizarReservaInstantanea();
        cargarDisponibilidadReserva();
    } else {
        document.getElementById('reserva-bloques').innerHTML = '<p class="col-span-4 text-xs text-[#6E6E73] p-2">Sin médicos disponibles.</p>';
    }
}

function renderCatalogoTab() {
    const gridEsp = document.getElementById('grid-especialidades');
    gridEsp.innerHTML = state.especialidades.map(e => `
        <div class="apple-card rounded-2xl p-4 flex flex-col justify-between">
            <div>
                <h3 class="font-semibold text-sm text-[#1D1D1F]">${escapeHtml(e.nombre)}</h3>
                <p class="text-xs text-[#6E6E73] mt-1 leading-relaxed">${escapeHtml(e.descripcion)}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-black/[0.06] flex items-center justify-between">
                <span class="text-[11px] font-medium text-[#6E6E73]">Tarifa Base</span>
                <span class="tabular-nums text-sm font-bold text-[#0071E3]">${escapeHtml(e.tarifa_base_formateada)}</span>
            </div>
        </div>
    `).join('');

    const tbody = document.getElementById('tabla-medicos');
    tbody.innerHTML = state.medicos.map(m => `
        <tr class="hover:bg-[#F5F5F7]/70 transition-colors">
            <td class="py-3 pr-4 tabular-nums text-xs font-medium text-[#6E6E73]">${escapeHtml(m.cmp)}</td>
            <td class="py-3 px-4 font-semibold text-[#1D1D1F]">${escapeHtml(m.nombre_completo)}</td>
            <td class="py-3 px-4 text-[#6E6E73]">${escapeHtml(m.especialidad.nombre)}</td>
            <td class="py-3 px-4 tabular-nums font-semibold text-[#0071E3]">${escapeHtml(m.especialidad.tarifa_base_formateada)}</td>
            <td class="py-3 pl-4 tabular-nums text-xs text-[#6E6E73]">${escapeHtml(m.hora_inicio_jornada)} – ${escapeHtml(m.hora_fin_jornada)}</td>
        </tr>
    `).join('');
}

// ---------------- CÁLCULO DE TARIFA INSTANTÁNEO EN CLIENTE (0ms) ----------------
function cotizarReservaInstantanea() {
    const medicoId = Number(document.getElementById('reserva-medico').value);
    const modalidad = document.getElementById('reserva-modalidad').value;
    const medico = state.medicos.find(m => Number(m.id) === medicoId);
    if (!medico || !medico.especialidad) return;

    const tarifaBase = Number(medico.especialidad.tarifa_base);
    let montoFinal = tarifaBase;
    let regla = 'Tarifa Particular (100% de la tarifa base)';

    if (modalidad === 'CONVENIO') {
        montoFinal = Math.round(tarifaBase * 80) / 100;
        regla = 'Tarifa Convenio (20% de descuento sobre la tarifa base)';
    } else if (modalidad === 'SEGURO') {
        montoFinal = 30.00;
        regla = 'Tarifa Seguro (monto fijo de S/ 30.00)';
    }

    document.getElementById('cotizacion-base').textContent = formatoSoles(tarifaBase);
    document.getElementById('cotizacion-final').textContent = formatoSoles(montoFinal);
    document.getElementById('cotizacion-regla').textContent = `${medico.especialidad.nombre} · ${regla}`;
}

// ---------------- RESERVA Y DISPONIBILIDAD CON CACHÉ ----------------
async function buscarPacienteReserva() {
    const dni = document.getElementById('reserva-dni').value.trim();
    const infoBox = document.getElementById('reserva-paciente-info');
    const errBox = document.getElementById('reserva-paciente-error');

    if (!/^\d{8}$/.test(dni)) {
        toast('Ingrese un DNI válido de 8 dígitos numéricos.', 'error');
        return;
    }

    const mostrarPaciente = (p) => {
        state.pacienteSeleccionadoReserva = p;
        errBox.classList.add('hidden');
        infoBox.innerHTML = `
            <div class="font-semibold">${escapeHtml(p.nombre_completo)} <span class="tabular-nums text-emerald-700">(DNI ${escapeHtml(p.dni)})</span></div>
            <div class="mt-0.5 tabular-nums text-emerald-800/90">${escapeHtml(p.telefono)} · ${escapeHtml(p.email)}</div>
        `;
        infoBox.classList.remove('hidden');
    };

    // 1) Búsqueda instantánea en caché local (0ms)
    const enCache = state.pacientes.find(p => p.dni === dni);
    if (enCache) {
        mostrarPaciente(enCache);
    } else {
        infoBox.classList.add('hidden');
        errBox.classList.add('hidden');
        state.pacienteSeleccionadoReserva = null;
    }

    // 2) Sincronización en segundo plano
    try {
        const res = await api(`/api/pacientes/dni/${dni}`);
        upsertPacienteEnCache(res.data);
        mostrarPaciente(res.data);
    } catch (e) {
        if (!enCache) {
            infoBox.classList.add('hidden');
            errBox.classList.remove('hidden');
            document.getElementById('reserva-inline-registro').classList.remove('hidden');
        }
    }
}

async function registrarPacienteInline() {
    const dni = document.getElementById('reserva-dni').value.trim();
    const nombres = document.getElementById('inline-pac-nombres').value.trim();
    const apellidos = document.getElementById('inline-pac-apellidos').value.trim();
    const telefono = document.getElementById('inline-pac-telefono').value.trim();
    const email = document.getElementById('inline-pac-email').value.trim();
    const direccion = document.getElementById('inline-pac-direccion').value.trim() || 'Chincha Alta';

    if (!/^\d{8}$/.test(dni)) {
        toast('Ingrese un DNI válido de 8 dígitos antes de registrar.', 'error');
        return;
    }
    if (!nombres || !apellidos || !telefono || !email) {
        toast('Complete Nombres, Apellidos, Teléfono y Correo del paciente.', 'error');
        return;
    }

    const btn = document.getElementById('btn-guardar-paciente-inline');
    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        const res = await api('/api/pacientes', {
            method: 'POST',
            body: JSON.stringify({ dni, nombres, apellidos, telefono, email, direccion }),
        });

        const paciente = res.data;
        upsertPacienteEnCache(paciente);
        renderListaPacientes();
        state.pacienteSeleccionadoReserva = paciente;

        document.getElementById('reserva-paciente-error').classList.add('hidden');
        const infoBox = document.getElementById('reserva-paciente-info');
        infoBox.innerHTML = `
            <div class="font-semibold">${escapeHtml(paciente.nombre_completo)} <span class="tabular-nums text-emerald-700">(DNI ${escapeHtml(paciente.dni)})</span></div>
            <div class="mt-0.5 tabular-nums text-emerald-800/90">${escapeHtml(paciente.telefono)} · ${escapeHtml(paciente.email)}</div>
        `;
        infoBox.classList.remove('hidden');

        document.getElementById('inline-pac-nombres').value = '';
        document.getElementById('inline-pac-apellidos').value = '';
        document.getElementById('inline-pac-telefono').value = '';
        document.getElementById('inline-pac-email').value = '';

        toast(`Paciente ${paciente.nombre_completo} registrado y seleccionado.`, 'ok');
    } catch (e) {
        toast(e.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = texto;
    }
}

function renderBloquesReserva(bloques) {
    const cont = document.getElementById('reserva-bloques');
    const horaSeleccionada = document.getElementById('reserva-hora-inicio').value;

    cont.innerHTML = bloques.map(b => {
        if (b.disponible) {
            const activo = horaSeleccionada === b.hora_inicio;
            return `<button type="button" data-hora="${b.hora_inicio}"
                class="slot-btn tabular-nums px-2 py-2 rounded-xl text-xs font-semibold transition-all duration-150 active:scale-[0.97] ${
                    activo
                        ? 'bg-[#0071E3] text-white shadow-sm'
                        : 'bg-white text-[#1D1D1F] border border-black/[0.06] hover:border-[#0071E3]/50 hover:text-[#0071E3]'
                }">
                ${b.hora_inicio}
            </button>`;
        }
        return `<button type="button" disabled title="Ocupado (${escapeHtml(b.cita_codigo)} · ${escapeHtml(b.cita_estado)})"
            class="tabular-nums px-2 py-2 rounded-xl text-xs font-medium bg-[#E5E5EA]/70 text-[#6E6E73]/60 cursor-not-allowed line-through">
            ${b.hora_inicio}
        </button>`;
    }).join('');

    cont.querySelectorAll('.slot-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('reserva-hora-inicio').value = btn.dataset.hora;
            renderBloquesReserva(bloques);
        });
    });
}

async function cargarDisponibilidadReserva() {
    const medicoId = document.getElementById('reserva-medico').value;
    const fecha = document.getElementById('reserva-fecha').value;
    if (!medicoId || !fecha) return;

    document.getElementById('reserva-hora-inicio').value = '';
    const clave = `${medicoId}_${fecha}`;
    const cont = document.getElementById('reserva-bloques');

    // Render instantáneo si existe en caché
    if (state.disponibilidadCache[clave]) {
        renderBloquesReserva(state.disponibilidadCache[clave]);
    } else {
        cont.innerHTML = '<p class="col-span-4 text-xs text-[#6E6E73] p-2">Cargando horarios...</p>';
    }

    try {
        const res = await api(`/api/medicos/${medicoId}/disponibilidad?fecha=${encodeURIComponent(fecha)}`);
        state.disponibilidadCache[clave] = res.data.bloques;
        if (document.getElementById('reserva-medico').value === String(medicoId) &&
            document.getElementById('reserva-fecha').value === fecha) {
            renderBloquesReserva(res.data.bloques);
        }
    } catch (e) {
        if (!state.disponibilidadCache[clave]) {
            cont.innerHTML = `<p class="col-span-4 text-xs text-rose-600 p-2">${escapeHtml(e.message)}</p>`;
        }
    }
}

async function reservarCita() {
    const dni = document.getElementById('reserva-dni').value.trim();
    const medicoId = document.getElementById('reserva-medico').value;
    const fecha = document.getElementById('reserva-fecha').value;
    const horaInicio = document.getElementById('reserva-hora-inicio').value;
    const modalidad = document.getElementById('reserva-modalidad').value;
    const observaciones = document.getElementById('reserva-observaciones').value.trim();

    if (!state.pacienteSeleccionadoReserva && !/^\d{8}$/.test(dni)) {
        toast('Primero localice un paciente válido por DNI (8 dígitos).', 'error');
        return;
    }
    if (!horaInicio) {
        toast('Seleccione un bloque horario libre de 30 minutos.', 'error');
        return;
    }

    const btn = document.getElementById('btn-reservar-cita');
    const textoOriginal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        const payload = {
            medico_id: Number(medicoId),
            fecha,
            hora_inicio: horaInicio,
            modalidad_atencion: modalidad,
            observaciones,
        };
        if (state.pacienteSeleccionadoReserva) {
            payload.paciente_id = state.pacienteSeleccionadoReserva.id;
        } else {
            payload.dni = dni;
        }

        const res = await api('/api/citas', {
            method: 'POST',
            body: JSON.stringify(payload),
        });

        const nuevaCita = res.data;
        upsertCitaEnCache(nuevaCita);
        actualizarSlotEnCache(nuevaCita.medico.id, nuevaCita.fecha, nuevaCita.hora_inicio, false, nuevaCita);

        document.getElementById('reserva-observaciones').value = '';
        document.getElementById('reserva-hora-inicio').value = '';

        const clave = `${nuevaCita.medico.id}_${nuevaCita.fecha}`;
        if (state.disponibilidadCache[clave]) {
            renderBloquesReserva(state.disponibilidadCache[clave]);
        }
        aplicarFiltrosCitasEnMemoria();

        toast(`Cita ${nuevaCita.codigo} reservada (${nuevaCita.monto_final_formateado}).`, 'ok');
    } catch (e) {
        toast(e.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = textoOriginal;
    }
}

// ---------------- AGENDA Y ACTUALIZACIÓN QUIRÚRGICA EN DOM ----------------
function upsertCitaEnCache(cita) {
    const idx = state.citasTodas.findIndex(x => Number(x.id) === Number(cita.id));
    if (idx >= 0) {
        state.citasTodas[idx] = cita;
    } else {
        state.citasTodas.unshift(cita);
        state.citasTodas.sort((a, b) => (b.fecha_hora_inicio || '').localeCompare(a.fecha_hora_inicio || ''));
    }
}

function upsertPacienteEnCache(paciente) {
    const limpio = { ...paciente };
    delete limpio.historial_citas;
    const idx = state.pacientes.findIndex(x => Number(x.id) === Number(limpio.id));
    if (idx >= 0) {
        state.pacientes[idx] = limpio;
    } else {
        state.pacientes.push(limpio);
        state.pacientes.sort((a, b) => a.apellidos.localeCompare(b.apellidos));
    }
}

function actualizarSlotEnCache(medicoId, fecha, horaInicio, disponible, cita = null) {
    const clave = `${medicoId}_${fecha}`;
    const bloques = state.disponibilidadCache[clave];
    if (!bloques) return;

    const bloque = bloques.find(b => b.hora_inicio === horaInicio);
    if (!bloque) return;

    bloque.disponible = disponible;
    bloque.estado_bloque = disponible ? 'LIBRE' : 'OCUPADO';
    bloque.cita_codigo = disponible ? null : cita?.codigo || null;
    bloque.cita_estado = disponible ? null : cita?.estado || null;

    if (document.getElementById('reserva-medico').value === String(medicoId) &&
        document.getElementById('reserva-fecha').value === fecha) {
        renderBloquesReserva(bloques);
    }
}

function aplicarFiltrosCitasEnMemoria() {
    const fecha = document.getElementById('filtro-citas-fecha').value;
    const medicoId = document.getElementById('filtro-citas-medico').value;
    const estado = document.getElementById('filtro-citas-estado').value;

    state.citasVisibles = state.citasTodas.filter(c => {
        if (fecha && c.fecha !== fecha) return false;
        if (medicoId && String(c.medico.id) !== String(medicoId)) return false;
        if (estado && c.estado !== estado) return false;
        return true;
    });

    renderListaCitas();
}

async function cargarCitasDesdeServidor() {
    const res = await api('/api/citas');
    state.citasTodas = res.data;
    aplicarFiltrosCitasEnMemoria();
}

function renderTarjetaCitaHtml(c) {
    let acciones = '';
    if (c.estado === 'PENDIENTE') {
        acciones = `
            <button type="button" onclick="confirmarCita(${c.id}, this)" class="px-3 py-1.5 rounded-xl bg-[#0071E3] hover:bg-[#0077ED] text-white text-xs font-semibold transition-all duration-150 active:scale-[0.97] disabled:opacity-60">Confirmar</button>
            <button type="button" onclick="abrirModalReprogramar(${c.id})" class="px-3 py-1.5 rounded-xl bg-[#F5F5F7] hover:bg-[#E5E5EA] text-[#1D1D1F] text-xs font-semibold transition-all duration-150 active:scale-[0.97]">Reprogramar</button>
            <button type="button" onclick="cancelarCita(${c.id}, this)" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold transition-all duration-150 active:scale-[0.97] disabled:opacity-60">Cancelar</button>
        `;
    } else if (c.estado === 'CONFIRMADA') {
        acciones = `
            <button type="button" onclick="atenderCita(${c.id}, this)" class="px-3 py-1.5 rounded-xl bg-[#34C759] hover:bg-[#2EB850] text-white text-xs font-semibold transition-all duration-150 active:scale-[0.97] disabled:opacity-60">Marcar Atendida</button>
            <button type="button" onclick="abrirModalReprogramar(${c.id})" class="px-3 py-1.5 rounded-xl bg-[#F5F5F7] hover:bg-[#E5E5EA] text-[#1D1D1F] text-xs font-semibold transition-all duration-150 active:scale-[0.97]">Reprogramar</button>
            <button type="button" onclick="cancelarCita(${c.id}, this)" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold transition-all duration-150 active:scale-[0.97] disabled:opacity-60">Cancelar</button>
        `;
    } else {
        acciones = `<span class="text-[11px] font-medium text-[#6E6E73]">Cerrada (inmutable en historial)</span>`;
    }

    return `
        <div id="cita-card-${c.id}" class="rounded-2xl border border-black/[0.06] bg-white p-4 transition-all duration-150 hover:shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="tabular-nums text-[11px] font-semibold text-[#0071E3] bg-[#0071E3]/10 px-2.5 py-0.5 rounded-full">${escapeHtml(c.codigo)}</span>
                    ${badgeEstado(c.estado)}
                    <span class="tabular-nums text-xs font-medium text-[#6E6E73]">${escapeHtml(c.fecha)} · ${escapeHtml(c.hora_inicio)} – ${escapeHtml(c.hora_fin)}</span>
                </div>
                <div class="tabular-nums text-sm font-bold text-[#1D1D1F]">
                    ${escapeHtml(c.monto_final_formateado)}
                    <span class="text-[11px] font-normal text-[#6E6E73]">(${escapeHtml(c.modalidad_atencion)})</span>
                </div>
            </div>
            <div class="mt-2.5 grid grid-cols-1 sm:grid-cols-2 gap-1 text-xs text-[#1D1D1F]">
                <div><span class="text-[#6E6E73]">Paciente:</span> <span class="font-medium">${escapeHtml(c.paciente.nombre_completo)}</span> <span class="tabular-nums text-[#6E6E73]">(${escapeHtml(c.paciente.dni)})</span></div>
                <div><span class="text-[#6E6E73]">Médico:</span> <span class="font-medium">${escapeHtml(c.medico.nombre_completo)}</span> <span class="text-[#6E6E73]">(${escapeHtml(c.medico.especialidad.nombre)})</span></div>
            </div>
            ${c.motivo_cancelacion ? `<p class="mt-1.5 text-xs text-rose-600">Motivo: ${escapeHtml(c.motivo_cancelacion)}</p>` : ''}
            ${c.observaciones ? `<p class="mt-1 text-xs text-[#6E6E73]">Obs: ${escapeHtml(c.observaciones)}</p>` : ''}
            <div class="mt-3 pt-3 border-t border-black/[0.05] flex flex-wrap items-center justify-end gap-2">
                ${acciones}
            </div>
        </div>
    `;
}

function renderListaCitas() {
    const cont = document.getElementById('lista-citas');
    if (state.citasVisibles.length === 0) {
        cont.innerHTML = '<div class="text-center py-12 text-xs text-[#6E6E73]">No hay citas para los filtros seleccionados.</div>';
        return;
    }
    cont.innerHTML = state.citasVisibles.map(renderTarjetaCitaHtml).join('');
}

function actualizarTarjetaCitaEnDom(citaActualizada) {
    upsertCitaEnCache(citaActualizada);
    const filtroEstado = document.getElementById('filtro-citas-estado').value;
    const card = document.getElementById(`cita-card-${citaActualizada.id}`);

    if (card && (!filtroEstado || citaActualizada.estado === filtroEstado)) {
        card.outerHTML = renderTarjetaCitaHtml(citaActualizada);
    } else {
        aplicarFiltrosCitasEnMemoria();
    }
}

window.confirmarCita = async (id, btn) => {
    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';
    try {
        const res = await api(`/api/citas/${id}/confirmar`, { method: 'PUT' });
        actualizarTarjetaCitaEnDom(res.data);
        actualizarSlotEnCache(res.data.medico.id, res.data.fecha, res.data.hora_inicio, false, res.data);
        toast(`Cita ${res.data.codigo} confirmada y notificada.`, 'ok');
        cargarCorreos(true);
    } catch (e) {
        toast(e.message, 'error');
        btn.disabled = false;
        btn.textContent = texto;
    }
};

window.atenderCita = async (id, btn) => {
    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';
    try {
        const res = await api(`/api/citas/${id}/atender`, { method: 'PUT' });
        actualizarTarjetaCitaEnDom(res.data);
        actualizarSlotEnCache(res.data.medico.id, res.data.fecha, res.data.hora_inicio, true);
        toast(`Cita ${res.data.codigo} marcada como atendida.`, 'ok');
    } catch (e) {
        toast(e.message, 'error');
        btn.disabled = false;
        btn.textContent = texto;
    }
};

window.cancelarCita = async (id, btn) => {
    const motivo = prompt('Motivo de cancelación (el bloque quedará libre y la cita permanecerá en el historial):', 'Cancelada por el paciente');
    if (motivo === null) return;

    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';
    try {
        const res = await api(`/api/citas/${id}`, {
            method: 'DELETE',
            body: JSON.stringify({ motivo }),
        });
        actualizarTarjetaCitaEnDom(res.data);
        actualizarSlotEnCache(res.data.medico.id, res.data.fecha, res.data.hora_inicio, true);
        toast(`Cita ${res.data.codigo} cancelada y horario liberado.`, 'info');
        cargarCorreos(true);
    } catch (e) {
        toast(e.message, 'error');
        btn.disabled = false;
        btn.textContent = texto;
    }
};

// ---------------- REPROGRAMACIÓN ----------------
window.abrirModalReprogramar = async (id) => {
    const cita = state.citasTodas.find(x => Number(x.id) === Number(id));
    if (!cita) return;

    document.getElementById('reprog-cita-id').value = id;
    document.getElementById('reprog-info-actual').textContent =
        `${cita.codigo} · Actual: ${cita.fecha} ${cita.hora_inicio}–${cita.hora_fin} (${cita.medico.nombre_completo})`;
    document.getElementById('reprog-medico').value = cita.medico.id;
    document.getElementById('reprog-fecha').value = cita.fecha;
    document.getElementById('reprog-hora-inicio').value = '';
    document.getElementById('modal-reprogramar').classList.remove('hidden');

    await cargarBloquesReprogramacion();
};

window.cerrarModalReprogramar = () => {
    document.getElementById('modal-reprogramar').classList.add('hidden');
};

function renderBloquesReprogramacion(bloques) {
    const cont = document.getElementById('reprog-bloques');
    const horaElegida = document.getElementById('reprog-hora-inicio').value.trim();

    cont.innerHTML = bloques.map(b => {
        const seleccionado = horaElegida === b.hora_inicio;
        if (b.disponible) {
            return `<button type="button" data-hora="${b.hora_inicio}"
                class="reprog-slot tabular-nums px-2 py-1.5 rounded-xl text-xs font-semibold border transition-all duration-150 active:scale-[0.97] ${
                    seleccionado
                        ? 'bg-[#34C759] text-white border-[#34C759] shadow-sm'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200/80 hover:bg-emerald-500 hover:text-white'
                }"
                title="Bloque libre de 30 minutos">
                ${b.hora_inicio}
            </button>`;
        }

        return `<button type="button" data-hora="${b.hora_inicio}"
            class="reprog-slot tabular-nums px-2 py-1.5 rounded-xl text-xs font-medium border transition-all duration-150 line-through ${
                seleccionado
                    ? 'bg-[#6E6E73] text-white border-[#6E6E73]'
                    : 'bg-[#E5E5EA]/90 text-[#6E6E73] border-black/[0.05] hover:bg-[#D1D1D6]'
            }"
            title="Ocupado (${escapeHtml(b.cita_codigo || '')} · al confirmar validará HTTP 409)">
            ${b.hora_inicio}
        </button>`;
    }).join('');

    cont.querySelectorAll('.reprog-slot').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('reprog-hora-inicio').value = btn.dataset.hora;
            renderBloquesReprogramacion(bloques);
        });
    });
}

async function cargarBloquesReprogramacion() {
    const medicoId = document.getElementById('reprog-medico').value;
    const fecha = document.getElementById('reprog-fecha').value;
    if (!medicoId || !fecha) return;

    const clave = `${medicoId}_${fecha}`;
    if (state.disponibilidadCache[clave]) {
        renderBloquesReprogramacion(state.disponibilidadCache[clave]);
    }

    const res = await api(`/api/medicos/${medicoId}/disponibilidad?fecha=${encodeURIComponent(fecha)}`);
    state.disponibilidadCache[clave] = res.data.bloques;
    renderBloquesReprogramacion(res.data.bloques);
}

async function confirmarReprogramacion() {
    const id = Number(document.getElementById('reprog-cita-id').value);
    const medicoId = Number(document.getElementById('reprog-medico').value);
    const fecha = document.getElementById('reprog-fecha').value;
    const horaInicio = document.getElementById('reprog-hora-inicio').value.trim();

    if (!horaInicio) {
        toast('Seleccione o ingrese la nueva hora de inicio (HH:MM).', 'error');
        return;
    }

    const citaAnterior = state.citasTodas.find(x => Number(x.id) === id);
    const btn = document.getElementById('btn-confirmar-reprogramacion');
    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        const res = await api(`/api/citas/${id}/reprogramar`, {
            method: 'PUT',
            body: JSON.stringify({ medico_id: medicoId, fecha, hora_inicio: horaInicio }),
        });

        const citaNueva = res.data;
        if (citaAnterior) {
            actualizarSlotEnCache(citaAnterior.medico.id, citaAnterior.fecha, citaAnterior.hora_inicio, true);
        }
        actualizarSlotEnCache(citaNueva.medico.id, citaNueva.fecha, citaNueva.hora_inicio, false, citaNueva);
        actualizarTarjetaCitaEnDom(citaNueva);

        cerrarModalReprogramar();
        toast(`Cita ${citaNueva.codigo} reprogramada y notificada.`, 'ok');
        cargarCorreos(true);
    } catch (e) {
        toast(`Error ${e.status || ''}: ${e.message}`, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = texto;
    }
}

// ---------------- PACIENTES CON CACHÉ EN MEMORIA ----------------
function renderListaPacientes() {
    const filtro = document.getElementById('filtro-lista-dni').value.trim();
    const filtrados = filtro
        ? state.pacientes.filter(p => p.dni.startsWith(filtro))
        : state.pacientes;

    const cont = document.getElementById('lista-pacientes');
    if (filtrados.length === 0) {
        cont.innerHTML = '<p class="text-xs text-[#6E6E73] py-4 text-center">Sin coincidencias.</p>';
        return;
    }
    cont.innerHTML = filtrados.map(p => `
        <div class="flex items-center justify-between p-3 rounded-xl border border-black/[0.05] bg-[#F5F5F7]/60 hover:bg-[#F5F5F7] cursor-pointer transition-all duration-150"
             onclick="verFichaPaciente('${escapeHtml(p.dni)}')">
            <div>
                <div class="text-sm font-medium text-[#1D1D1F]">${escapeHtml(p.nombre_completo)}</div>
                <div class="tabular-nums text-xs text-[#6E6E73]">DNI ${escapeHtml(p.dni)} · ${escapeHtml(p.telefono)}</div>
            </div>
            <span class="text-xs font-semibold text-[#0071E3]">Abrir →</span>
        </div>
    `).join('');
}

async function cargarListaPacientes(silencioso = false) {
    if (!silencioso) renderListaPacientes();
    try {
        const res = await api('/api/pacientes');
        state.pacientes = res.data;
        renderListaPacientes();
    } catch (e) {
        if (!silencioso) toast(e.message, 'error');
    }
}

window.verFichaPaciente = async (dni) => {
    document.getElementById('buscar-dni-ficha').value = dni;
    await buscarFichaPaciente();
};

function renderFichaPaciente(p, historial) {
    state.fichaActualDni = p.dni;
    document.getElementById('ficha-paciente-vacia').classList.add('hidden');
    document.getElementById('ficha-paciente-contenido').classList.remove('hidden');

    document.getElementById('ficha-paciente-id').value = p.id;
    document.getElementById('ficha-nombre').textContent = p.nombre_completo;
    document.getElementById('ficha-dni').textContent = `DNI ${p.dni}`;
    document.getElementById('ficha-telefono').value = p.telefono;
    document.getElementById('ficha-email').value = p.email;
    document.getElementById('ficha-direccion').value = p.direccion;

    const hist = document.getElementById('ficha-historial-citas');
    if (!historial || historial.length === 0) {
        hist.innerHTML = '<p class="text-xs text-[#6E6E73]">El paciente aún no tiene citas registradas.</p>';
        return;
    }
    hist.innerHTML = historial.map(c => `
        <div class="p-3 rounded-xl border border-black/[0.06] bg-[#F5F5F7]/60 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div>
                <span class="tabular-nums font-semibold text-[#0071E3]">${escapeHtml(c.codigo)}</span>
                ${badgeEstado(c.estado)}
                <span class="tabular-nums ml-1 font-medium text-[#1D1D1F]">${escapeHtml(c.fecha)} ${escapeHtml(c.hora_inicio)}–${escapeHtml(c.hora_fin)}</span>
                <div class="text-[#6E6E73] mt-0.5">${escapeHtml(c.medico.nombre_completo)} · ${escapeHtml(c.medico.especialidad.nombre)}</div>
            </div>
            <div class="tabular-nums font-semibold text-[#1D1D1F]">${escapeHtml(c.monto_final_formateado)} <span class="font-normal text-[#6E6E73]">(${escapeHtml(c.modalidad_atencion)})</span></div>
        </div>
    `).join('');
}

async function buscarFichaPaciente() {
    const dni = document.getElementById('buscar-dni-ficha').value.trim();
    if (!/^\d{8}$/.test(dni)) {
        toast('Ingrese un DNI válido de 8 dígitos.', 'error');
        return;
    }

    // 1) Mostrar ficha instantáneamente desde caché en memoria (0ms)
    const enCache = state.pacientes.find(p => p.dni === dni);
    if (enCache) {
        const historialLocal = state.citasTodas.filter(c => Number(c.paciente.id) === Number(enCache.id));
        renderFichaPaciente(enCache, historialLocal);
    }

    // 2) Refrescar en segundo plano desde la API
    try {
        const res = await api(`/api/pacientes/dni/${dni}`);
        const p = res.data;
        upsertPacienteEnCache(p);
        renderListaPacientes();
        if (document.getElementById('buscar-dni-ficha').value.trim() === dni) {
            renderFichaPaciente(p, p.historial_citas || []);
        }
    } catch (e) {
        if (!enCache) toast(e.message, 'error');
    }
}

async function registrarNuevoPaciente(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-registrar-paciente');
    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    const payload = {
        dni: document.getElementById('pac-dni').value.trim(),
        nombres: document.getElementById('pac-nombres').value.trim(),
        apellidos: document.getElementById('pac-apellidos').value.trim(),
        telefono: document.getElementById('pac-telefono').value.trim(),
        email: document.getElementById('pac-email').value.trim(),
        direccion: document.getElementById('pac-direccion').value.trim(),
    };

    try {
        const res = await api('/api/pacientes', { method: 'POST', body: JSON.stringify(payload) });
        upsertPacienteEnCache(res.data);
        renderListaPacientes();
        renderFichaPaciente(res.data, []);
        e.target.reset();
        toast(`Paciente ${res.data.nombre_completo} registrado.`, 'ok');
    } catch (e2) {
        toast(e2.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = texto;
    }
}

async function actualizarContactoPaciente(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-guardar-contacto');
    const texto = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    const id = document.getElementById('ficha-paciente-id').value;
    const payload = {
        telefono: document.getElementById('ficha-telefono').value.trim(),
        email: document.getElementById('ficha-email').value.trim(),
        direccion: document.getElementById('ficha-direccion').value.trim(),
    };

    try {
        const res = await api(`/api/pacientes/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
        upsertPacienteEnCache(res.data);
        renderListaPacientes();
        const historialLocal = state.citasTodas.filter(c => Number(c.paciente.id) === Number(res.data.id));
        renderFichaPaciente(res.data, historialLocal);
        toast('Contacto actualizado correctamente.', 'ok');
    } catch (e2) {
        toast(e2.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = texto;
    }
}

// ---------------- BANDEJA DE CORREOS ----------------
function renderCorreos() {
    const lista = state.notificaciones;
    document.getElementById('badge-correos-count').textContent = lista.length;
    const cont = document.getElementById('lista-correos');

    if (lista.length === 0) {
        cont.innerHTML = '<p class="text-xs text-[#6E6E73] py-6 text-center">Aún no se han enviado notificaciones.</p>';
        return;
    }

    cont.innerHTML = lista.map(n => {
        const evColor = {
            CONFIRMACION: 'bg-blue-50 text-[#0071E3] ring-1 ring-blue-200/70',
            REPROGRAMACION: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
            CANCELACION: 'bg-rose-50 text-rose-600 ring-1 ring-rose-200/70',
        }[n.evento] || 'bg-black/[0.05] text-[#6E6E73]';

        return `
            <div class="rounded-2xl border border-black/[0.06] p-4 bg-[#F5F5F7]/60 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold ${evColor}">${escapeHtml(n.evento)}</span>
                        <span class="font-semibold text-sm text-[#1D1D1F]">${escapeHtml(n.asunto)}</span>
                    </div>
                    <div class="tabular-nums text-[11px] text-[#6E6E73] flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-medium">${escapeHtml(n.estado_envio)}</span>
                        <span>${escapeHtml(n.enviado_en)}</span>
                    </div>
                </div>
                <div class="text-xs text-[#6E6E73]">
                    Para: <span class="text-[#1D1D1F] font-medium">${escapeHtml(n.destinatario_nombre)}</span> &lt;${escapeHtml(n.destinatario_email)}&gt;
                </div>
                <pre class="text-xs text-[#1D1D1F] bg-white border border-black/[0.05] rounded-xl p-3 whitespace-pre-wrap font-sans leading-relaxed">${escapeHtml(n.cuerpo)}</pre>
                ${n.detalle_error ? `<p class="text-[11px] text-amber-700">Nota SMTP: ${escapeHtml(n.detalle_error)}</p>` : ''}
            </div>
        `;
    }).join('');
}

async function cargarCorreos(silencioso = false) {
    try {
        const res = await api('/api/notificaciones');
        state.notificaciones = res.data;
        renderCorreos();
    } catch (e) {
        if (!silencioso) toast(e.message, 'error');
    }
}

// ---------------- REPORTE DE CIERRE DEL DÍA ----------------
async function generarReporteDia() {
    const medicoId = document.getElementById('reporte-medico').value;
    const fecha = document.getElementById('reporte-fecha').value;
    if (!medicoId || !fecha) return;

    // 1) Pre-cálculo instantáneo desde state.citasTodas (0ms)
    const citasLocales = state.citasTodas
        .filter(c => String(c.medico.id) === String(medicoId) && c.fecha === fecha)
        .sort((a, b) => a.hora_inicio.localeCompare(b.hora_inicio));

    if (citasLocales.length > 0) {
        const atendidas = citasLocales.filter(c => c.estado === 'ATENDIDA');
        const canceladas = citasLocales.filter(c => c.estado === 'CANCELADA').length;
        const pendientes = citasLocales.filter(c => c.estado === 'PENDIENTE').length;
        const confirmadas = citasLocales.filter(c => c.estado === 'CONFIRMADA').length;
        const monto = atendidas.reduce((acc, c) => acc + Number(c.monto_final || 0), 0);

        pintarReporte({
            total_atendidas: atendidas.length,
            total_canceladas: canceladas,
            total_pendientes: pendientes,
            total_confirmadas: confirmadas,
            monto_total_cobrado_formateado: formatoSoles(monto),
            citas: citasLocales,
        });
    }

    // 2) Confirmación oficial desde API
    try {
        const res = await api(`/api/reportes/cierre-dia?medico_id=${medicoId}&fecha=${encodeURIComponent(fecha)}`);
        pintarReporte(res.data);
    } catch (e) {
        toast(e.message, 'error');
    }
}

function pintarReporte(d) {
    document.getElementById('kpi-atendidas').textContent = d.total_atendidas;
    document.getElementById('kpi-canceladas').textContent = d.total_canceladas;
    document.getElementById('kpi-monto').textContent = d.monto_total_cobrado_formateado;
    document.getElementById('kpi-activas').textContent = `${d.total_pendientes} / ${d.total_confirmadas}`;

    const tbody = document.getElementById('tabla-reporte-citas');
    if (!d.citas || d.citas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-10 text-center text-xs text-[#6E6E73]">Sin citas registradas para este médico y fecha.</td></tr>';
        return;
    }
    tbody.innerHTML = d.citas.map(c => `
        <tr class="hover:bg-[#F5F5F7]/70 transition-colors">
            <td class="py-3 pr-4 tabular-nums text-xs font-semibold text-[#0071E3]">${escapeHtml(c.codigo)}</td>
            <td class="py-3 px-4 tabular-nums text-xs font-medium text-[#1D1D1F]">${escapeHtml(c.hora_inicio)} – ${escapeHtml(c.hora_fin)}</td>
            <td class="py-3 px-4 text-[#1D1D1F]">${escapeHtml(c.paciente.nombre_completo)} <span class="tabular-nums text-xs text-[#6E6E73]">(${escapeHtml(c.paciente.dni)})</span></td>
            <td class="py-3 px-4 text-xs text-[#6E6E73]">${escapeHtml(c.modalidad_atencion)}</td>
            <td class="py-3 px-4">${badgeEstado(c.estado)}</td>
            <td class="py-3 pl-4 tabular-nums text-right font-semibold ${c.estado === 'ATENDIDA' ? 'text-[#34C759]' : 'text-[#6E6E73]'}">${escapeHtml(c.monto_final_formateado)}</td>
        </tr>
    `).join('');
}

function configurarEventos() {
    document.getElementById('btn-buscar-paciente-reserva').addEventListener('click', buscarPacienteReserva);
    document.getElementById('reserva-dni').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarPacienteReserva();
        }
    });
    document.getElementById('btn-toggle-inline-registro').addEventListener('click', () => {
        document.getElementById('reserva-inline-registro').classList.toggle('hidden');
    });
    document.getElementById('btn-guardar-paciente-inline').addEventListener('click', registrarPacienteInline);

    document.getElementById('reserva-especialidad').addEventListener('change', poblarMedicosReserva);
    document.getElementById('reserva-medico').addEventListener('change', () => {
        cotizarReservaInstantanea();
        cargarDisponibilidadReserva();
    });
    document.getElementById('reserva-fecha').addEventListener('change', cargarDisponibilidadReserva);
    document.getElementById('reserva-modalidad').addEventListener('change', cotizarReservaInstantanea);
    document.getElementById('btn-reservar-cita').addEventListener('click', reservarCita);

    document.getElementById('btn-refrescar-citas').addEventListener('click', cargarCitasDesdeServidor);
    document.getElementById('filtro-citas-fecha').addEventListener('change', aplicarFiltrosCitasEnMemoria);
    document.getElementById('filtro-citas-medico').addEventListener('change', aplicarFiltrosCitasEnMemoria);
    document.getElementById('filtro-citas-estado').addEventListener('change', aplicarFiltrosCitasEnMemoria);

    document.getElementById('reprog-medico').addEventListener('change', cargarBloquesReprogramacion);
    document.getElementById('reprog-fecha').addEventListener('change', cargarBloquesReprogramacion);
    document.getElementById('btn-confirmar-reprogramacion').addEventListener('click', confirmarReprogramacion);

    document.getElementById('form-nuevo-paciente').addEventListener('submit', registrarNuevoPaciente);
    document.getElementById('form-actualizar-contacto').addEventListener('submit', actualizarContactoPaciente);
    document.getElementById('btn-buscar-dni-ficha').addEventListener('click', buscarFichaPaciente);
    document.getElementById('filtro-lista-dni').addEventListener('input', renderListaPacientes);

    document.getElementById('btn-refrescar-correos').addEventListener('click', () => cargarCorreos(false));
    document.getElementById('btn-generar-reporte').addEventListener('click', generarReporteDia);

    document.getElementById('btn-toggle-api-viewer').addEventListener('click', () => {
        document.getElementById('api-viewer-panel').classList.toggle('hidden');
    });
}

document.addEventListener('DOMContentLoaded', inicializar);
