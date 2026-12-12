'use strict';

const state = {
    especialidades: [],
    medicos: [],
    pacienteSeleccionadoReserva: null,
    citas: [],
};

const hoyIso = () => {
    const d = new Date();
    const offset = d.getTimezoneOffset() * 60000;
    return new Date(d.getTime() - offset).toISOString().slice(0, 10);
};

async function api(url, options = {}) {
    const config = {
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        ...options,
    };
    const resp = await fetch(url, config);
    const json = await resp.json().catch(() => ({ ok: false, error: 'Respuesta inválida del servidor' }));
    if (!resp.ok || !json.ok) {
        const msg = json.error || `Error HTTP ${resp.status}`;
        const err = new Error(msg);
        err.status = resp.status;
        throw err;
    }
    return json;
}

function toast(mensaje, tipo = 'ok') {
    const container = document.getElementById('toast-container');
    const div = document.createElement('div');
    const colores = {
        ok: 'bg-emerald-600 text-white border-emerald-700',
        error: 'bg-rose-600 text-white border-rose-700',
        info: 'bg-clinica-700 text-white border-clinica-800',
    };
    div.className = `px-4 py-3 rounded-xl shadow-lg border text-sm font-medium transition transform ${colores[tipo] || colores.info}`;
    div.textContent = mensaje;
    container.appendChild(div);
    setTimeout(() => {
        div.classList.add('opacity-0');
        setTimeout(() => div.remove(), 300);
    }, 4500);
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
        PENDIENTE: 'bg-amber-100 text-amber-800 border-amber-300',
        CONFIRMADA: 'bg-sky-100 text-sky-800 border-sky-300',
        ATENDIDA: 'bg-emerald-100 text-emerald-800 border-emerald-300',
        CANCELADA: 'bg-rose-100 text-rose-800 border-rose-300',
    };
    const cls = mapa[estado] || 'bg-slate-100 text-slate-700 border-slate-300';
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border ${cls}">${escapeHtml(estado)}</span>`;
}

// ---------------- NAVEGACIÓN ----------------
function activarTab(tab) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
    document.getElementById(`tab-${tab}`).classList.remove('hidden');

    document.querySelectorAll('.tab-btn').forEach(b => {
        const activo = b.dataset.tab === tab;
        b.className = activo
            ? 'tab-btn px-4 py-2 rounded-lg text-sm font-semibold bg-white text-clinica-900 shadow-sm whitespace-nowrap flex items-center gap-1.5'
            : 'tab-btn px-4 py-2 rounded-lg text-sm font-medium text-sky-100 hover:bg-white/10 whitespace-nowrap flex items-center gap-1.5';
    });

    if (tab === 'correos') cargarCorreos();
    if (tab === 'pacientes') cargarListaPacientes();
    if (tab === 'reportes') generarReporteDia();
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

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => activarTab(btn.dataset.tab));
    });

    try {
        const health = await api('/api/health');
        const badge = document.getElementById('badge-sistema');
        badge.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-400"></span> Operativo (PHP ${escapeHtml(health.data.php_version)})`;
    } catch (e) {
        const badge = document.getElementById('badge-sistema');
        badge.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-500/30 border border-rose-300/40 text-rose-100 text-xs';
        badge.textContent = 'Error de conexión';
    }

    await cargarCatalogo();
    await Promise.all([cargarCitas(), cargarCorreos(), cargarListaPacientes()]);
    configurarEventos();
}

async function cargarCatalogo() {
    const [resEsp, resMed] = await Promise.all([
        api('/api/especialidades'),
        api('/api/medicos'),
    ]);
    state.especialidades = resEsp.data;
    state.medicos = resMed.data;

    // Select Especialidad en Reserva
    const selEsp = document.getElementById('reserva-especialidad');
    selEsp.innerHTML = '<option value="">Todas las especialidades</option>' +
        state.especialidades.map(e => `<option value="${e.id}">${escapeHtml(e.nombre)} (${escapeHtml(e.tarifa_base_formateada)})</option>`).join('');

    // Select Médicos en Filtros, Reporte y Reprogramación
    const optsMedicos = state.medicos.map(m =>
        `<option value="${m.id}">${escapeHtml(m.nombre_completo)} — ${escapeHtml(m.especialidad.nombre)}</option>`
    ).join('');

    document.getElementById('filtro-citas-medico').innerHTML = '<option value="">Todos los médicos</option>' + optsMedicos;
    document.getElementById('reporte-medico').innerHTML = optsMedicos;
    document.getElementById('reprog-medico').innerHTML = optsMedicos;

    poblarMedicosReserva();
    renderCatalogoTab();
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
        cargarDisponibilidadReserva();
        cotizarReserva();
    } else {
        document.getElementById('reserva-bloques').innerHTML = '<p class="col-span-4 text-xs text-slate-400 p-2">Sin médicos disponibles.</p>';
    }
}

function renderCatalogoTab() {
    const gridEsp = document.getElementById('grid-especialidades');
    gridEsp.innerHTML = state.especialidades.map(e => `
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-900">${escapeHtml(e.nombre)}</h3>
                <p class="text-xs text-slate-500 mt-1">${escapeHtml(e.descripcion)}</p>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-500">Tarifa Base</span>
                <span class="text-base font-extrabold text-clinica-700">${escapeHtml(e.tarifa_base_formateada)}</span>
            </div>
        </div>
    `).join('');

    const tbody = document.getElementById('tabla-medicos');
    tbody.innerHTML = state.medicos.map(m => `
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 font-mono text-xs text-slate-600">${escapeHtml(m.cmp)}</td>
            <td class="px-4 py-3 font-semibold text-slate-900">${escapeHtml(m.nombre_completo)}</td>
            <td class="px-4 py-3">${escapeHtml(m.especialidad.nombre)}</td>
            <td class="px-4 py-3 font-semibold text-clinica-700">${escapeHtml(m.especialidad.tarifa_base_formateada)}</td>
            <td class="px-4 py-3 text-xs">${escapeHtml(m.hora_inicio_jornada)} - ${escapeHtml(m.hora_fin_jornada)}</td>
        </tr>
    `).join('');
}

// ---------------- RESERVA Y DISPONIBILIDAD ----------------
async function buscarPacienteReserva() {
    const dni = document.getElementById('reserva-dni').value.trim();
    const infoBox = document.getElementById('reserva-paciente-info');
    const errBox = document.getElementById('reserva-paciente-error');

    infoBox.classList.add('hidden');
    errBox.classList.add('hidden');
    state.pacienteSeleccionadoReserva = null;

    if (!/^\d{8}$/.test(dni)) {
        toast('Ingrese un DNI válido de 8 dígitos numéricos.', 'error');
        return;
    }

    try {
        const res = await api(`/api/pacientes/dni/${dni}`);
        state.pacienteSeleccionadoReserva = res.data;
        infoBox.innerHTML = `
            <div class="font-bold">${escapeHtml(res.data.nombre_completo)} (DNI ${escapeHtml(res.data.dni)})</div>
            <div>Tel: ${escapeHtml(res.data.telefono)} • Correo: ${escapeHtml(res.data.email)}</div>
        `;
        infoBox.classList.remove('hidden');
    } catch (e) {
        errBox.classList.remove('hidden');
    }
}

async function cargarDisponibilidadReserva() {
    const medicoId = document.getElementById('reserva-medico').value;
    const fecha = document.getElementById('reserva-fecha').value;
    if (!medicoId || !fecha) return;

    document.getElementById('reserva-hora-inicio').value = '';
    const cont = document.getElementById('reserva-bloques');
    cont.innerHTML = '<p class="col-span-4 text-xs text-slate-400 p-2">Cargando bloques de 30 min...</p>';

    try {
        const res = await api(`/api/medicos/${medicoId}/disponibilidad?fecha=${encodeURIComponent(fecha)}`);
        const bloques = res.data.bloques;
        cont.innerHTML = bloques.map(b => {
            if (b.disponible) {
                return `<button type="button" data-hora="${b.hora_inicio}" class="slot-btn px-2 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-300 hover:bg-emerald-600 hover:text-white transition">
                    ${b.hora_inicio}
                </button>`;
            }
            return `<button type="button" disabled title="Ocupado (${escapeHtml(b.cita_codigo)} - ${escapeHtml(b.cita_estado)})"
                class="px-2 py-1.5 rounded-lg text-xs font-medium bg-slate-200 text-slate-400 border border-slate-300 cursor-not-allowed line-through">
                ${b.hora_inicio}
            </button>`;
        }).join('');

        cont.querySelectorAll('.slot-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                cont.querySelectorAll('.slot-btn').forEach(x => {
                    x.classList.remove('bg-clinica-700', 'text-white', 'ring-2', 'ring-clinica-400');
                    x.classList.add('bg-emerald-50', 'text-emerald-800');
                });
                btn.classList.remove('bg-emerald-50', 'text-emerald-800');
                btn.classList.add('bg-clinica-700', 'text-white', 'ring-2', 'ring-clinica-400');
                document.getElementById('reserva-hora-inicio').value = btn.dataset.hora;
            });
        });
    } catch (e) {
        cont.innerHTML = `<p class="col-span-4 text-xs text-rose-600 p-2">${escapeHtml(e.message)}</p>`;
    }
}

async function cotizarReserva() {
    const medicoId = document.getElementById('reserva-medico').value;
    const modalidad = document.getElementById('reserva-modalidad').value;
    if (!medicoId) return;

    try {
        const res = await api('/api/citas/cotizar', {
            method: 'POST',
            body: JSON.stringify({ medico_id: Number(medicoId), modalidad_atencion: modalidad }),
        });
        document.getElementById('cotizacion-base').textContent = res.data.tarifa_base_formateada;
        document.getElementById('cotizacion-final').textContent = res.data.monto_final_formateado;
        document.getElementById('cotizacion-regla').textContent = `${res.data.especialidad} • ${res.data.regla_aplicada}`;
    } catch (e) {
        console.error(e);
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
        toast(`Cita ${res.data.codigo} reservada en estado PENDIENTE (${res.data.monto_final_formateado}).`, 'ok');
        document.getElementById('reserva-observaciones').value = '';
        await Promise.all([cargarDisponibilidadReserva(), cargarCitas()]);
    } catch (e) {
        toast(e.message, 'error');
    }
}

// ---------------- AGENDA Y MÁQUINA DE ESTADOS ----------------
async function cargarCitas() {
    const params = new URLSearchParams();
    const fecha = document.getElementById('filtro-citas-fecha').value;
    const medico = document.getElementById('filtro-citas-medico').value;
    const estado = document.getElementById('filtro-citas-estado').value;
    if (fecha) params.set('fecha', fecha);
    if (medico) params.set('medico_id', medico);
    if (estado) params.set('estado', estado);

    const res = await api('/api/citas?' + params.toString());
    state.citas = res.data;
    const cont = document.getElementById('lista-citas');

    if (state.citas.length === 0) {
        cont.innerHTML = '<div class="text-center py-10 text-sm text-slate-400">No hay citas registradas para los filtros seleccionados.</div>';
        return;
    }

    cont.innerHTML = state.citas.map(c => {
        let acciones = '';
        if (c.estado === 'PENDIENTE') {
            acciones = `
                <button onclick="confirmarCita(${c.id})" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">Confirmar</button>
                <button onclick="abrirModalReprogramar(${c.id})" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">Reprogramar</button>
                <button onclick="cancelarCita(${c.id})" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Cancelar</button>
            `;
        } else if (c.estado === 'CONFIRMADA') {
            acciones = `
                <button onclick="atenderCita(${c.id})" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Marcar Atendida</button>
                <button onclick="abrirModalReprogramar(${c.id})" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">Reprogramar</button>
                <button onclick="cancelarCita(${c.id})" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Cancelar</button>
            `;
        } else {
            acciones = `<span class="text-[11px] font-semibold text-slate-400 italic">Cita cerrada (inmutable en historial)</span>`;
        }

        return `
            <div class="rounded-xl border border-slate-200 p-4 hover:border-clinica-300 transition bg-slate-50/50">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-clinica-800 bg-clinica-100 px-2 py-0.5 rounded">${escapeHtml(c.codigo)}</span>
                        ${badgeEstado(c.estado)}
                        <span class="text-xs font-semibold text-slate-600">${escapeHtml(c.fecha)} • ${escapeHtml(c.hora_inicio)} - ${escapeHtml(c.hora_fin)}</span>
                    </div>
                    <div class="text-sm font-extrabold text-slate-900">
                        ${escapeHtml(c.monto_final_formateado)}
                        <span class="text-[11px] font-normal text-slate-500">(${escapeHtml(c.modalidad_atencion)})</span>
                    </div>
                </div>
                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-1 text-xs text-slate-700">
                    <div><strong>Paciente:</strong> ${escapeHtml(c.paciente.nombre_completo)} (DNI ${escapeHtml(c.paciente.dni)})</div>
                    <div><strong>Médico:</strong> ${escapeHtml(c.medico.nombre_completo)} (${escapeHtml(c.medico.especialidad.nombre)})</div>
                </div>
                ${c.motivo_cancelacion ? `<p class="mt-1.5 text-xs text-rose-700"><strong>Motivo cancelación:</strong> ${escapeHtml(c.motivo_cancelacion)}</p>` : ''}
                ${c.observaciones ? `<p class="mt-1 text-xs text-slate-500"><strong>Obs:</strong> ${escapeHtml(c.observaciones)}</p>` : ''}
                <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex flex-wrap items-center justify-end gap-2">
                    ${acciones}
                </div>
            </div>
        `;
    }).join('');
}

window.confirmarCita = async (id) => {
    try {
        const res = await api(`/api/citas/${id}/confirmar`, { method: 'PUT' });
        toast(`Cita ${res.data.codigo} CONFIRMADA y correo enviado.`, 'ok');
        await Promise.all([cargarCitas(), cargarCorreos(), cargarDisponibilidadReserva()]);
    } catch (e) {
        toast(e.message, 'error');
    }
};

window.atenderCita = async (id) => {
    try {
        const res = await api(`/api/citas/${id}/atender`, { method: 'PUT' });
        toast(`Cita ${res.data.codigo} marcada como ATENDIDA.`, 'ok');
        await Promise.all([cargarCitas(), cargarDisponibilidadReserva()]);
    } catch (e) {
        toast(e.message, 'error');
    }
};

window.cancelarCita = async (id) => {
    const motivo = prompt('Ingrese el motivo de cancelación (el bloque quedará libre y la cita permanecerá en el historial):', 'Cancelada por el paciente');
    if (motivo === null) return;

    try {
        const res = await api(`/api/citas/${id}`, {
            method: 'DELETE',
            body: JSON.stringify({ motivo }),
        });
        toast(`Cita ${res.data.codigo} CANCELADA y correo notificado.`, 'info');
        await Promise.all([cargarCitas(), cargarCorreos(), cargarDisponibilidadReserva()]);
    } catch (e) {
        toast(e.message, 'error');
    }
};

// ---------------- REPROGRAMACIÓN ----------------
window.abrirModalReprogramar = async (id) => {
    const cita = state.citas.find(x => x.id === id);
    if (!cita) return;

    document.getElementById('reprog-cita-id').value = id;
    document.getElementById('reprog-info-actual').textContent =
        `${cita.codigo} • Actual: ${cita.fecha} ${cita.hora_inicio}-${cita.hora_fin} (${cita.medico.nombre_completo})`;
    document.getElementById('reprog-medico').value = cita.medico.id;
    document.getElementById('reprog-fecha').value = cita.fecha;
    document.getElementById('reprog-hora-inicio').value = '';
    document.getElementById('modal-reprogramar').classList.remove('hidden');

    await cargarBloquesReprogramacion();
};

window.cerrarModalReprogramar = () => {
    document.getElementById('modal-reprogramar').classList.add('hidden');
};

async function cargarBloquesReprogramacion() {
    const medicoId = document.getElementById('reprog-medico').value;
    const fecha = document.getElementById('reprog-fecha').value;
    if (!medicoId || !fecha) return;

    const cont = document.getElementById('reprog-bloques');
    const res = await api(`/api/medicos/${medicoId}/disponibilidad?fecha=${encodeURIComponent(fecha)}`);
    cont.innerHTML = res.data.bloques.map(b => `
        <button type="button" data-hora="${b.hora_inicio}"
            class="reprog-slot px-2 py-1.5 rounded-lg text-xs font-semibold border ${
                b.disponible
                    ? 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-600 hover:text-white'
                    : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
            }"
            title="${b.disponible ? 'Bloque libre' : 'Ocupado (al intentar seleccionarlo validará HTTP 409)'}">
            ${b.hora_inicio}
        </button>
    `).join('');

    cont.querySelectorAll('.reprog-slot').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('reprog-hora-inicio').value = btn.dataset.hora;
        });
    });
}

async function confirmarReprogramacion() {
    const id = document.getElementById('reprog-cita-id').value;
    const medicoId = document.getElementById('reprog-medico').value;
    const fecha = document.getElementById('reprog-fecha').value;
    const horaInicio = document.getElementById('reprog-hora-inicio').value.trim();

    if (!horaInicio) {
        toast('Seleccione o ingrese la nueva hora de inicio (HH:MM).', 'error');
        return;
    }

    try {
        const res = await api(`/api/citas/${id}/reprogramar`, {
            method: 'PUT',
            body: JSON.stringify({
                medico_id: Number(medicoId),
                fecha,
                hora_inicio: horaInicio,
            }),
        });
        cerrarModalReprogramar();
        toast(`Cita ${res.data.codigo} REPROGRAMADA y notificación enviada.`, 'ok');
        await Promise.all([cargarCitas(), cargarCorreos(), cargarDisponibilidadReserva()]);
    } catch (e) {
        toast(`Error ${e.status || ''}: ${e.message}`, 'error');
    }
}

// ---------------- PACIENTES ----------------
async function cargarListaPacientes() {
    const filtro = document.getElementById('filtro-lista-dni').value.trim();
    const res = await api('/api/pacientes' + (filtro ? `?dni=${encodeURIComponent(filtro)}` : ''));
    const cont = document.getElementById('lista-pacientes');
    cont.innerHTML = res.data.map(p => `
        <div class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 hover:bg-clinica-50 cursor-pointer"
             onclick="verFichaPaciente('${escapeHtml(p.dni)}')">
            <div>
                <div class="text-sm font-semibold text-slate-900">${escapeHtml(p.nombre_completo)}</div>
                <div class="text-xs text-slate-500">DNI: ${escapeHtml(p.dni)} • ${escapeHtml(p.telefono)}</div>
            </div>
            <span class="text-xs font-bold text-clinica-700">Ver ficha →</span>
        </div>
    `).join('');
}

window.verFichaPaciente = async (dni) => {
    document.getElementById('buscar-dni-ficha').value = dni;
    await buscarFichaPaciente();
};

async function buscarFichaPaciente() {
    const dni = document.getElementById('buscar-dni-ficha').value.trim();
    if (!/^\d{8}$/.test(dni)) {
        toast('Ingrese un DNI válido de 8 dígitos.', 'error');
        return;
    }

    try {
        const res = await api(`/api/pacientes/dni/${dni}`);
        const p = res.data;
        document.getElementById('ficha-paciente-vacia').classList.add('hidden');
        document.getElementById('ficha-paciente-contenido').classList.remove('hidden');

        document.getElementById('ficha-paciente-id').value = p.id;
        document.getElementById('ficha-nombre').textContent = p.nombre_completo;
        document.getElementById('ficha-dni').textContent = `DNI: ${p.dni}`;
        document.getElementById('ficha-telefono').value = p.telefono;
        document.getElementById('ficha-email').value = p.email;
        document.getElementById('ficha-direccion').value = p.direccion;

        const hist = document.getElementById('ficha-historial-citas');
        if (!p.historial_citas || p.historial_citas.length === 0) {
            hist.innerHTML = '<p class="text-xs text-slate-400">El paciente aún no tiene citas registradas.</p>';
        } else {
            hist.innerHTML = p.historial_citas.map(c => `
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-mono font-bold text-clinica-800">${escapeHtml(c.codigo)}</span>
                        ${badgeEstado(c.estado)}
                        <span class="ml-1 font-semibold">${escapeHtml(c.fecha)} ${escapeHtml(c.hora_inicio)}-${escapeHtml(c.hora_fin)}</span>
                        <div class="text-slate-600 mt-0.5">${escapeHtml(c.medico.nombre_completo)} — ${escapeHtml(c.medico.especialidad.nombre)}</div>
                    </div>
                    <div class="font-bold text-slate-900">${escapeHtml(c.monto_final_formateado)} (${escapeHtml(c.modalidad_atencion)})</div>
                </div>
            `).join('');
        }
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function registrarNuevoPaciente(e) {
    e.preventDefault();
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
        toast(`Paciente ${res.data.nombre_completo} registrado.`, 'ok');
        e.target.reset();
        await cargarListaPacientes();
        await verFichaPaciente(res.data.dni);
    } catch (e2) {
        toast(e2.message, 'error');
    }
}

async function actualizarContactoPaciente(e) {
    e.preventDefault();
    const id = document.getElementById('ficha-paciente-id').value;
    const payload = {
        telefono: document.getElementById('ficha-telefono').value.trim(),
        email: document.getElementById('ficha-email').value.trim(),
        direccion: document.getElementById('ficha-direccion').value.trim(),
    };

    try {
        const res = await api(`/api/pacientes/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
        toast('Datos de contacto actualizados correctamente.', 'ok');
        await cargarListaPacientes();
        await verFichaPaciente(res.data.dni);
    } catch (e2) {
        toast(e2.message, 'error');
    }
}

// ---------------- BANDEJA DE CORREOS ----------------
async function cargarCorreos() {
    const res = await api('/api/notificaciones');
    const lista = res.data;
    document.getElementById('badge-correos-count').textContent = lista.length;
    const cont = document.getElementById('lista-correos');

    if (lista.length === 0) {
        cont.innerHTML = '<p class="text-sm text-slate-400">Aún no se han enviado notificaciones.</p>';
        return;
    }

    cont.innerHTML = lista.map(n => {
        const evColor = {
            CONFIRMACION: 'bg-sky-100 text-sky-800',
            REPROGRAMACION: 'bg-amber-100 text-amber-800',
            CANCELACION: 'bg-rose-100 text-rose-800',
        }[n.evento] || 'bg-slate-100 text-slate-700';

        return `
            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/70 space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold ${evColor}">${escapeHtml(n.evento)}</span>
                        <span class="font-bold text-sm text-slate-900">${escapeHtml(n.asunto)}</span>
                    </div>
                    <div class="text-xs text-slate-500">
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">${escapeHtml(n.estado_envio)}</span>
                        <span class="ml-2">${escapeHtml(n.enviado_en)}</span>
                    </div>
                </div>
                <div class="text-xs text-slate-600">
                    <strong>Para:</strong> ${escapeHtml(n.destinatario_nombre)} &lt;${escapeHtml(n.destinatario_email)}&gt;
                </div>
                <pre class="text-xs text-slate-700 bg-white border border-slate-200 rounded-lg p-3 whitespace-pre-wrap font-sans">${escapeHtml(n.cuerpo)}</pre>
                ${n.detalle_error ? `<p class="text-[11px] text-amber-700">Nota SMTP: ${escapeHtml(n.detalle_error)}</p>` : ''}
            </div>
        `;
    }).join('');
}

// ---------------- REPORTE DE CIERRE DEL DÍA ----------------
async function generarReporteDia() {
    const medicoId = document.getElementById('reporte-medico').value;
    const fecha = document.getElementById('reporte-fecha').value;
    if (!medicoId || !fecha) return;

    try {
        const res = await api(`/api/reportes/cierre-dia?medico_id=${medicoId}&fecha=${encodeURIComponent(fecha)}`);
        const d = res.data;
        document.getElementById('kpi-atendidas').textContent = d.total_atendidas;
        document.getElementById('kpi-canceladas').textContent = d.total_canceladas;
        document.getElementById('kpi-monto').textContent = d.monto_total_cobrado_formateado;
        document.getElementById('kpi-activas').textContent = `${d.total_pendientes} / ${d.total_confirmadas}`;

        const tbody = document.getElementById('tabla-reporte-citas');
        if (d.citas.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Sin citas registradas para este médico y fecha.</td></tr>';
            return;
        }
        tbody.innerHTML = d.citas.map(c => `
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-2.5 font-mono text-xs font-bold text-clinica-800">${escapeHtml(c.codigo)}</td>
                <td class="px-4 py-2.5 text-xs font-semibold">${escapeHtml(c.hora_inicio)} - ${escapeHtml(c.hora_fin)}</td>
                <td class="px-4 py-2.5">${escapeHtml(c.paciente.nombre_completo)} <span class="text-xs text-slate-400">(${escapeHtml(c.paciente.dni)})</span></td>
                <td class="px-4 py-2.5 text-xs">${escapeHtml(c.modalidad_atencion)}</td>
                <td class="px-4 py-2.5">${badgeEstado(c.estado)}</td>
                <td class="px-4 py-2.5 text-right font-bold ${c.estado === 'ATENDIDA' ? 'text-emerald-700' : 'text-slate-400'}">${escapeHtml(c.monto_final_formateado)}</td>
            </tr>
        `).join('');
    } catch (e) {
        toast(e.message, 'error');
    }
}

function configurarEventos() {
    document.getElementById('btn-buscar-paciente-reserva').addEventListener('click', buscarPacienteReserva);
    document.getElementById('reserva-especialidad').addEventListener('change', poblarMedicosReserva);
    document.getElementById('reserva-medico').addEventListener('change', () => {
        cargarDisponibilidadReserva();
        cotizarReserva();
    });
    document.getElementById('reserva-fecha').addEventListener('change', cargarDisponibilidadReserva);
    document.getElementById('reserva-modalidad').addEventListener('change', cotizarReserva);
    document.getElementById('btn-reservar-cita').addEventListener('click', reservarCita);

    document.getElementById('btn-refrescar-citas').addEventListener('click', cargarCitas);
    document.getElementById('filtro-citas-fecha').addEventListener('change', cargarCitas);
    document.getElementById('filtro-citas-medico').addEventListener('change', cargarCitas);
    document.getElementById('filtro-citas-estado').addEventListener('change', cargarCitas);

    document.getElementById('reprog-medico').addEventListener('change', cargarBloquesReprogramacion);
    document.getElementById('reprog-fecha').addEventListener('change', cargarBloquesReprogramacion);
    document.getElementById('btn-confirmar-reprogramacion').addEventListener('click', confirmarReprogramacion);

    document.getElementById('form-nuevo-paciente').addEventListener('submit', registrarNuevoPaciente);
    document.getElementById('form-actualizar-contacto').addEventListener('submit', actualizarContactoPaciente);
    document.getElementById('btn-buscar-dni-ficha').addEventListener('click', buscarFichaPaciente);
    document.getElementById('filtro-lista-dni').addEventListener('input', cargarListaPacientes);

    document.getElementById('btn-refrescar-correos').addEventListener('click', cargarCorreos);
    document.getElementById('btn-generar-reporte').addEventListener('click', generarReporteDia);
}

document.addEventListener('DOMContentLoaded', inicializar);
