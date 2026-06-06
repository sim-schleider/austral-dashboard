<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * @package    block_austral_dashboard
 * @copyright  2026 Cauquén
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Panel de Criticidad';
$string['austral_dashboard'] = 'Panel de Criticidad';
$string['dashboard_title'] = 'Panel de Criticidad';
$string['austral_dashboard:addinstance'] = 'Añadir un nuevo bloque Panel de Criticidad';
$string['nostudents'] = 'No se encontraron estudiantes.';
$string['studentlist'] = 'Todos los estudiantes:';
$string['sortby'] = 'Ordenar por:';
$string['sortnameasc'] = 'Nombre (A-Z)';
$string['sortnamedesc'] = 'Nombre (Z-A)';
$string['sortcritdesc'] = 'Criticidad (Descendente)';
$string['sortcritasc'] = 'Criticidad (Ascendente)';
$string['criticidad'] = 'Criticidad';
$string['notdefined'] = 'No definido';
$string['tabstudents'] = 'Estudiantes';
$string['tabgraphs'] = 'Gráficos';
$string['tabresponses'] = 'Respuestas de Feedback';
$string['selectstudent'] = 'Seleccioná un estudiante de la lista para ver sus respuestas acá.';
$string['nofeedback'] = 'No se encontraron respuestas para este estudiante.';
$string['criticidaddistribution'] = 'Distribución de Criticidad';
$string['feedbackcompletions'] = 'Progreso de Actividades';
$string['viewresponses'] = 'Ver Respuestas';
$string['feedbackactivity'] = 'Feedback';
$string['question'] = 'Pregunta';
$string['response'] = 'Respuesta';
$string['return'] = 'Volver';
$string['critical'] = 'Crítico';
$string['notcritical'] = 'No crítico';
$string['indicatorstate'] = 'Estado por Indicador';
$string['determinedbygrade'] = 'Determinado por Calificación';
$string['determinedbydb'] = 'Determinado por Dealbreaker';
$string['crit_threshold'] = 'Umbral de Criticidad';
$string['threshold_desc'] = 'Valor a partir del cual un estudiante se considera "Crítico".';
$string['indicatorweights'] = 'Pesos por Indicador:';
$string['restoredefault'] = 'Restaurar Default';
$string['confirmreset'] = '¿Estás seguro de que querés volver a los valores por defecto?';
$string['savechanges'] = 'Guardar Cambios';
$string['general'] = 'General';
$string['indicators'] = 'Indicadores';
$string['tutor'] = 'Tutor';
$string['dealbreaker'] = 'Dealbreaker';
$string['listexport'] = 'Exportar datos';