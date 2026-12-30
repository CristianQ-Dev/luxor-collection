<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxor Collection - Certificación Logística</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background-color: #f8f9fa; color: #212529; margin: 0; padding: 20px; }
        .dashboard { max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e9ecef; border-radius: 12px; box-shadow: 0 8px 30px rgba(0,0,0,0.05); overflow: hidden; }
        .header { background: #111; color: #d4af37; padding: 25px 20px; text-align: center; border-bottom: 4px solid #d4af37; }
        .header h2 { margin: 0; font-weight: 500; letter-spacing: 1.5px; }
        .content { padding: 30px; }
        .check-item { display: flex; align-items: center; background: #fdfbf7; padding: 16px; margin-bottom: 12px; border-radius: 8px; border-left: 4px solid #d4af37; cursor: pointer; transition: transform 0.2s ease; font-weight: 500; }
        .check-item:hover { transform: translateX(4px); background: #fcf9ee; }
        .check-item input[type="checkbox"] { margin-right: 15px; transform: scale(1.4); accent-color: #111; }
        .upload-zone { border: 2px dashed #d4af37; padding: 30px; text-align: center; background: #fafafa; border-radius: 8px; margin: 25px 0; cursor: pointer; transition: background 0.3s; }
        .upload-zone:hover { background: #fdfdfd; }
        .btn-submit { width: 100%; background: #111; color: #d4af37; padding: 18px; border: none; font-weight: bold; font-size: 1.1em; cursor: pointer; border-radius: 8px; text-transform: uppercase; letter-spacing: 1px; transition: background 0.3s; }
        .btn-submit:hover { background: #222; }
        .btn-submit:disabled { background: #ccc; color: #666; cursor: not-allowed; }
        .console-log { margin-top: 20px; padding: 15px; border-radius: 8px; font-family: monospace; font-size: 0.9em; background: #f8f9fa; border: 1px solid #eee; display: none; }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="header">
        <h2>LUXOR QUALITY ASSURANCE</h2>
    </div>

    <div class="content">
        <form id="qaForm">
            <label class="check-item"><input type="checkbox" class="q-rule"> Acabado pulido espejo y sin rayones</label>
            <label class="check-item"><input type="checkbox" class="q-rule"> Limpieza ultrasónica completada</label>
            <label class="check-item"><input type="checkbox" class="q-rule"> Engaste verificado bajo lupa</label>
            <label class="check-item"><input type="checkbox" class="q-rule"> Certificado Luxor y estuche sellado</label>

            <div class="upload-zone" onclick="document.getElementById('evidence_files').click()">
                <span style="font-size: 2.5em;">📷</span><br>
                <strong style="display:block; margin-top:10px;">ADJUNTAR EVIDENCIAS FOTOGRÁFICAS</strong>
                <span style="color: #6c757d; font-size: 0.85em;">(Requisito obligatorio)</span>
                <input type="file" id="evidence_files" multiple accept="image/*" style="display: none;" onchange="updateUI()">
                <div id="file_counter"></div>
            </div>

            <button type="button" id="btn_process" class="btn-submit" onclick="ejecutarFlujo()">CERTIFICAR Y LIBERAR ORDEN</button>
            <div id="console_output" class="console-log"></div>
        </form>
    </div>
</div>

<script>
    const ORDEN_DE_PRUEBA = 200; // ID de la orden que estás trabajando

    function updateUI() {
        const files = document.getElementById('evidence_files').files;
        const counter = document.getElementById('file_counter');
        counter.innerHTML = files.length > 0 ? `<br><span style="color: #198754; font-weight: bold;">✓ ${files.length} archivo(s) preparado(s)</span>` : "";
    }

    function showLog(message, isError = false) {
        const log = document.getElementById('console_output');
        log.style.display = 'block';
        log.style.color = isError ? '#dc3545' : '#111';
        log.innerHTML += `> ${message}<br>`;
    }

    async function ejecutarFlujo() {
        const checks = document.querySelectorAll('.q-rule');
        const fotos = document.getElementById('evidence_files').files;
        const btn = document.getElementById('btn_process');
        const apiBase = '/public/api/logistica';

        // 1. VALIDACIÓN
        let cumpleCalidad = true;
        checks.forEach(c => { if(!c.checked) cumpleCalidad = false; });

        if (!cumpleCalidad || fotos.length === 0) {
            alert("⚠️ ALERTA DE CALIDAD: Es obligatorio aprobar todos los puntos de inspección y adjuntar evidencia visual.");
            return;
        }

        btn.disabled = true;
        document.getElementById('console_output').innerHTML = ''; // Limpiar consola

        try {
            // PASO 1: Upsert del Checklist
            showLog("Iniciando registro de certificación...");
            const r1 = await fetch(`${apiBase}/checklist.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    orden_id: ORDEN_DE_PRUEBA,
                    inspector_id: 1,
                    items: { pulido: true, limpieza: true, engaste: true, sellado: true },
                    comentarios: "Inspección Luxor aprobada."
                })
            });
            const res1 = await r1.json();
            if(!res1.success) throw new Error("Fallo en Base de Datos: " + res1.error);
            showLog(`✓ Checklist guardado (ID: ${res1.checklist_id})`);

            // PASO 2: Subida de Fotos
            showLog("Transmitiendo evidencias visuales...");
            const fd = new FormData();
            fd.append('checklist_id', res1.checklist_id);
            for(let i=0; i<fotos.length; i++) fd.append('fotos[]', fotos[i]);
            
            const r2 = await fetch(`${apiBase}/checklist_fotos.php`, { method: 'POST', body: fd });
            const res2 = await r2.json();
            if(!res2.success) throw new Error("Fallo en Archivos: " + res2.error);
            showLog(`✓ Evidencias vinculadas correctamente.`);

            // PASO 3: Cambio de Estado
            showLog("Notificando liberación de inventario...");
            const r3 = await fetch(`${apiBase}/actualizar_estado.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orden_id: ORDEN_DE_PRUEBA, estado: 1 })
            });
            const res3 = await r3.json();
            
            if(res3.success) {
                showLog(`✓ ORDEN #${ORDEN_DE_PRUEBA} ACTIVADA CON ÉXITO.`);
                setTimeout(() => {
                    alert("✨ PROCESO COMPLETADO\nLa orden está lista para ser despachada.");
                    window.location.reload();
                }, 500);
            } else {
                throw new Error("Fallo al cambiar estado: " + res3.error);
            }

        } catch (error) {
            showLog(error.message, true);
            alert("Ocurrió un error. Revisa la consola en pantalla.");
            btn.disabled = false;
        }
    }
</script>

</body>
</html>