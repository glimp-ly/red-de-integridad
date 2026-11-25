<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INFOBRAS - Visualizador JSON API</title>
</head>
<body style="background: #ffffff; color: #000000; font-family: system-ui, sans-serif; padding: 20px;">

    <h2>Buscador de Obras Públicas - INFOBRAS</h2>

    <div style="margin-bottom: 15px;">
        <input type="text" id="cui-input" placeholder="Ingrese CUI" value="2314930" style="padding: 6px 10px; font-size: 15px; width: 250px;">
        <button id="btn-ver-json" style="padding: 6px 14px; font-size: 15px; cursor: pointer;">Ver JSON</button>
    </div>

    <pre id="json-result" style="background: #1e1e1e; color: #d4d4d4; padding: 20px; overflow: auto; min-height: 250px; font-size: 13px; line-height: 1.5; border-radius: 4px;">// Ingrese un CUI y haga clic en "Ver JSON" para consultar /api/infobras/cui/{cui}...</pre>

    <script>
        const cuiInput = document.getElementById('cui-input');
        const btnVerJson = document.getElementById('btn-ver-json');
        const jsonResult = document.getElementById('json-result');

        async function consultarCui() {
            const cui = cuiInput.value.trim();
            if (!cui) {
                jsonResult.textContent = JSON.stringify({ error: "Debe ingresar un CUI" }, null, 4);
                return;
            }

            btnVerJson.disabled = true;
            btnVerJson.textContent = "Consultando...";
            jsonResult.textContent = `Consultando /api/infobras/cui/${cui} ...\n(Esperando respuesta del servidor de Infobras, por favor espere)`;

            try {
                const response = await fetch(`/api/infobras/cui/${encodeURIComponent(cui)}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();
                document.getElementById('json-result').textContent = JSON.stringify(data, null, 4);
            } catch (error) {
                document.getElementById('json-result').textContent = JSON.stringify({
                    error: "Error en la petición o fallo de red",
                    mensaje: error.message
                }, null, 4);
            } finally {
                btnVerJson.disabled = false;
                btnVerJson.textContent = "Ver JSON";
            }
        }

        btnVerJson.addEventListener('click', consultarCui);
        cuiInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                consultarCui();
            }
        });
    </script>

</body>
</html>
