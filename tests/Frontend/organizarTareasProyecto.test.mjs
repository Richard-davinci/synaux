import test from 'node:test';
import assert from 'node:assert/strict';
import {hoyProyecto, organizarTareas, tareaVencida} from '../../resources/js/support/organizarTareasProyecto.js';

// El orden original y las fechas civiles se prueban sin necesitar un navegador.
const tareas = [
    {id: 1, assigned_to: 5, completed: false, priority: 'baja', due_date: '2026-11-30'},
    {id: 2, assigned_to: 6, completed: false, priority: 'alta', due_date: '2026-11-28'},
    {id: 3, assigned_to: null, completed: true, priority: 'alta', due_date: '2026-11-27'},
    {id: 4, assigned_to: 5, completed: false, priority: 'media', due_date: null},
];
const ids = resultado => resultado.map(tarea => tarea.id);
const hoy = '2026-11-29';

test('conserva el orden original y ordena por prioridad o fecha sin mutar las tareas', () => {
    assert.deepEqual(ids(organizarTareas(tareas, {hoy})), [1, 2, 3, 4]);
    assert.deepEqual(ids(organizarTareas(tareas, {orden: 'prioridad', hoy})), [2, 3, 4, 1]);
    assert.deepEqual(ids(organizarTareas(tareas, {orden: 'fecha', hoy})), [3, 2, 1, 4]);
    assert.deepEqual(ids(tareas), [1, 2, 3, 4]);
});

test('combina prioridad, estado, responsable y vencimiento', () => {
    assert.deepEqual(ids(organizarTareas(tareas, {vencimiento: 'vencidas', hoy})), [2]);
    assert.deepEqual(ids(organizarTareas(tareas, {prioridad: 'alta', estado: 'pendientes', hoy})), [2]);
    assert.deepEqual(ids(organizarTareas(tareas, {responsable: 'propias', usuarioId: 5, hoy})), [1, 4]);
    assert.deepEqual(ids(organizarTareas(tareas, {responsable: 'sin_asignar', hoy})), [3]);
    assert.deepEqual(ids(organizarTareas(tareas, {vencimiento: 'sin_fecha', hoy})), [4]);
    assert.deepEqual(ids(organizarTareas(tareas, {responsable: 'propias', usuarioId: null, hoy})), []);
});

test('una tarea completada no está vencida y hoy usa Buenos Aires', () => {
    assert.equal(tareaVencida(tareas[1], hoy), true);
    assert.equal(tareaVencida(tareas[2], hoy), false);
    assert.equal(hoyProyecto(new Date('2026-11-29T02:00:00Z')), '2026-11-28');
    assert.equal(hoyProyecto(new Date('2026-11-29T04:00:00Z')), '2026-11-29');
});
