/* =============================================================================
   LUMENDEV · GIMNASIO — REGISTRO DE SERIES (Paso 2)
   =============================================================================
   Se comunica con api/entrenamiento.php (POST + CSRF) y repinta el estado
   sin recargar la página. Si el JavaScript falla, la rutina sigue siendo
   consultable y los botones están deshabilitados hasta marcar una serie.
   ============================================================================= */
(function () {
    'use strict';

    var tracker = document.getElementById('tracker');
    if (!tracker) {
        return;
    }

    var endpoint = tracker.getAttribute('data-endpoint');
    var csrf = tracker.getAttribute('data-csrf');
    var sesionId = tracker.getAttribute('data-sesion');
    var total = parseInt(tracker.getAttribute('data-total'), 10) || 4;
    var completadas = parseInt(tracker.getAttribute('data-completadas'), 10) || 0;
    var esNueva = tracker.getAttribute('data-nueva') === '1';

    var anillo = document.getElementById('tracker-ring');
    var contador = document.getElementById('tracker-count');
    var contadorEtiqueta = document.getElementById('tracker-count-label');
    var porcentaje = document.getElementById('tracker-percent');
    var panelCompleto = document.getElementById('tracker-done');
    var pista = document.getElementById('tracker-hint');
    var series = Array.prototype.slice.call(document.querySelectorAll('.gym-serie'));
    var toast = document.getElementById('gym-toast');

    var botones = {
        completar: document.getElementById('btn-completar'),
        deshacer: document.getElementById('btn-deshacer'),
        reiniciar: document.getElementById('btn-reiniciar')
    };

    var enviando = false;
    var temporizadorAviso = null;

    // -------------------------------------------------------------------------
    // Avisos flotantes (toast)
    // -------------------------------------------------------------------------
    function aviso(texto, tipo) {
        if (!toast) {
            return;
        }
        toast.textContent = texto;
        toast.className = 'gym-toast is-visible' + (tipo === 'error' ? ' gym-toast--error' : '');
        clearTimeout(temporizadorAviso);
        temporizadorAviso = setTimeout(function () {
            toast.className = 'gym-toast';
        }, 2800);
    }

    // -------------------------------------------------------------------------
    // Pintar el estado
    // -------------------------------------------------------------------------
    function pintar(nuevoTotal) {
        completadas = Math.max(0, Math.min(total, nuevoTotal));
        var pct = Math.round(completadas / total * 100);
        var terminada = completadas >= total;

        if (anillo) {
            anillo.style.setProperty('--pct', pct);
        }
        if (contador) {
            contador.textContent = completadas;
        }
        if (contadorEtiqueta) {
            contadorEtiqueta.textContent = 'de ' + total + ' series';
        }
        if (porcentaje) {
            porcentaje.textContent = pct + '% completado';
        }

        series.forEach(function (bloque) {
            var valor = parseInt(bloque.getAttribute('data-valor'), 10);
            var hecha = valor <= completadas;
            bloque.classList.toggle('is-done', hecha);
            bloque.setAttribute('aria-pressed', hecha ? 'true' : 'false');
        });

        if (panelCompleto) {
            panelCompleto.hidden = !terminada;
        }

        tracker.classList.toggle('gym-tracker--done', terminada);

        if (pista) {
            pista.textContent = terminada
                ? 'Rutina completa. Puedes deshacer una serie o escanear otra máquina.'
                : 'Toca una serie para marcarla completa. Toca la última marcada para deshacer.';
        }

        if (botones.completar) {
            botones.completar.disabled = terminada;
        }
    }

    function bloquear(estado) {
        enviando = estado;
        Object.keys(botones).forEach(function (clave) {
            if (botones[clave]) {
                botones[clave].disabled = estado;
            }
        });
        series.forEach(function (bloque) {
            bloque.disabled = estado;
        });
    }

    // -------------------------------------------------------------------------
    // Llamada al API
    // -------------------------------------------------------------------------
    function enviar(accion, valor) {
        var cuerpo = new URLSearchParams();
        cuerpo.set('accion', accion);
        cuerpo.set('sesion_id', sesionId);
        if (valor !== null && valor !== undefined) {
            cuerpo.set('valor', valor);
        }

        return fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-Token': csrf
            },
            body: cuerpo.toString()
        }).then(function (respuesta) {
            return respuesta.json().then(function (datos) {
                return { estado: respuesta.status, datos: datos };
            });
        }).then(function (resultado) {
            if (!resultado.datos || !resultado.datos.ok) {
                var error = (resultado.datos && resultado.datos.error) || 'No se pudo guardar el cambio.';

                if (resultado.datos && resultado.datos.login) {
                    window.location.href = 'login.php';
                    return null;
                }
                if (resultado.datos && resultado.datos.instalar) {
                    window.location.href = 'instalar.php';
                    return null;
                }

                aviso(error, 'error');
                return null;
            }

            return resultado.datos.sesion;
        }).catch(function () {
            aviso('Sin conexión. Revisa tu internet e intenta de nuevo.', 'error');
            return null;
        });
    }

    function ejecutar(accion, valor, textoOk) {
        if (enviando) {
            return;
        }

        bloquear(true);
        enviar(accion, valor).then(function (sesion) {
            bloquear(false);

            if (!sesion) {
                // Se restaura el estado real que ya está en pantalla.
                pintar(completadas);
                return;
            }

            pintar(sesion.series_completadas);

            if (textoOk) {
                aviso(textoOk, 'ok');
            }

            if (sesion.completada) {
                aviso('¡Rutina completada! 💪', 'ok');
            }
        });
    }

    // -------------------------------------------------------------------------
    // Eventos
    // -------------------------------------------------------------------------
    if (botones.completar) {
        botones.completar.addEventListener('click', function () {
            ejecutar('completar', null, 'Serie completada');
        });
    }

    if (botones.deshacer) {
        botones.deshacer.addEventListener('click', function () {
            if (completadas === 0) {
                aviso('No hay series marcadas para deshacer.', 'error');
                return;
            }
            ejecutar('deshacer', null, 'Serie desmarcada');
        });
    }

    if (botones.reiniciar) {
        botones.reiniciar.addEventListener('click', function () {
            if (completadas === 0) {
                return;
            }
            if (!window.confirm('¿Reiniciar las series de esta máquina? Se marcarán 0 de ' + total + '.')) {
                return;
            }
            ejecutar('reiniciar', null, 'Series reiniciadas');
        });
    }

    series.forEach(function (bloque) {
        bloque.addEventListener('click', function () {
            var valor = parseInt(bloque.getAttribute('data-valor'), 10);

            // Tocar la última serie marcada la deshace (comportamiento esperado).
            if (valor === completadas) {
                ejecutar('deshacer', null, 'Serie desmarcada');
                return;
            }

            ejecutar('fijar', valor, 'Marcadas ' + valor + ' de ' + total + ' series');
        });
    });

    // Estado inicial + bienvenida si se acaba de escanear la máquina.
    pintar(completadas);

    if (esNueva) {
        aviso('Rutina iniciada. ¡A entrenar! 💪', 'ok');
    }
})();
