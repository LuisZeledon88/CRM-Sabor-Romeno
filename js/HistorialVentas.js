// js/HistorialVentas.js
// Script para cargar y mostrar el historial de ventas de forma segura

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', function() {
    if (!localStorage.getItem('currentUser')) {
        window.location.href = 'autenticacion.html';
        return;
    }

    fetch('php/historialVentas.php')
        .then(response => {
            if (response.status === 401) {
                localStorage.removeItem('currentUser');
                window.location.href = 'autenticacion.html';
                return null;
            }
            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;

            const analisis = data.totales;
            const analisisDiv = document.getElementById('analisisVentas');
            analisisDiv.innerHTML = `
                <div class="analisis-cards-flex">
                    <div class="analisis-card card-dia">
                        <i class="fas fa-calendar-day"></i>
                        <div><span>Hoy</span></div>
                        <div class="analisis-monto">₡${parseFloat(analisis.dia || 0).toLocaleString('es-CR')}</div>
                    </div>
                    <div class="analisis-card card-mes">
                        <i class="fas fa-calendar-alt"></i>
                        <div><span>Mes</span></div>
                        <div class="analisis-monto">₡${parseFloat(analisis.mes || 0).toLocaleString('es-CR')}</div>
                    </div>
                    <div class="analisis-card card-anio">
                        <i class="fas fa-calendar"></i>
                        <div><span>Año</span></div>
                        <div class="analisis-monto">₡${parseFloat(analisis.anio || 0).toLocaleString('es-CR')}</div>
                    </div>
                </div>
            `;

            let resumenHtml = '<div class="resumen-ventas">';
            resumenHtml += '<h3>Ventas por Día</h3><table class="ventas-table"><thead><tr><th>Fecha</th><th>Total</th></tr></thead><tbody>';
            (data.resumen.dias || []).forEach(dia => {
                resumenHtml += `<tr><td>${escapeHtml(dia.dia)}</td><td>₡${parseFloat(dia.total || 0).toLocaleString('es-CR')}</td></tr>`;
            });
            resumenHtml += '</tbody></table>';

            resumenHtml += '<h3>Ventas por Semana</h3><table class="ventas-table"><thead><tr><th>Año</th><th>Semana</th><th>Total</th></tr></thead><tbody>';
            (data.resumen.semanas || []).forEach(semana => {
                resumenHtml += `<tr><td>${escapeHtml(semana.anio)}</td><td>${escapeHtml(semana.semana)}</td><td>₡${parseFloat(semana.total || 0).toLocaleString('es-CR')}</td></tr>`;
            });
            resumenHtml += '</tbody></table>';

            resumenHtml += '<h3>Ventas por Año</h3><table class="ventas-table"><thead><tr><th>Año</th><th>Total</th></tr></thead><tbody>';
            (data.resumen.anios || []).forEach(anio => {
                resumenHtml += `<tr><td>${escapeHtml(anio.anio)}</td><td>₡${parseFloat(anio.total || 0).toLocaleString('es-CR')}</td></tr>`;
            });
            resumenHtml += '</tbody></table>';
            resumenHtml += '</div>';

            document.getElementById('resumenVentasContainer').innerHTML = resumenHtml;

            const ventas = data.historial;
            const contenedor = document.getElementById('ventasEstadisticas');
            if (!Array.isArray(ventas) || ventas.length === 0) {
                contenedor.innerHTML = '<p>No hay ventas registradas.</p>';
                return;
            }
            let html = '<table class="ventas-table"><thead><tr><th>Fecha</th><th>Cliente</th><th>Monto</th></tr></thead><tbody>';
            ventas.forEach(venta => {
                html += `<tr><td>${escapeHtml(venta.fecha)}</td><td>${escapeHtml(venta.cliente || 'Cliente eliminado')}</td><td>₡${parseFloat(venta.monto || 0).toLocaleString('es-CR')}</td></tr>`;
            });
            html += '</tbody></table>';
            contenedor.innerHTML = html;
        })
        .catch(() => {
            document.getElementById('ventasEstadisticas').innerHTML = '<p>Error al cargar el historial de ventas.</p>';
        });
});
