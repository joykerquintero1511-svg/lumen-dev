/* =============================================================================
   LUMENDEV · GIMNASIO — ESCÁNER QR (Paso 2)
   =============================================================================
   Estrategia de lectura, en orden de preferencia:
     1. API nativa BarcodeDetector (Chrome/Edge/Android): sin librerías.
     2. jsQR desde CDN (jsdelivr → unpkg) para el resto (Safari/iOS).
     3. Siempre queda la entrada manual de código o la lista de máquinas,
        que no dependen de JavaScript.

   Al leer un QR se navega a escanear.php?qr=CODIGO y el servidor resuelve la
   máquina, crea la sesión del día y redirige a la rutina.
   ============================================================================= */
(function () {
    'use strict';

    var video = document.getElementById('scan-video');
    var canvas = document.getElementById('scan-canvas');
    var placeholder = document.getElementById('scan-placeholder');
    var overlay = document.getElementById('scan-overlay');
    var badge = document.getElementById('scan-badge');
    var estado = document.getElementById('scan-estado');
    var boton = document.getElementById('btn-camara');

    if (!video || !boton || !canvas) {
        return;
    }

    var urlBase = boton.getAttribute('data-url') || 'escanear.php';
    var stream = null;
    var activo = false;
    var detector = null;
    var jsQr = null;
    var bucleEnMarcha = false;

    // -------------------------------------------------------------------------
    // Mensajes de estado
    // -------------------------------------------------------------------------
    function mensaje(texto, tipo) {
        if (!estado) {
            return;
        }
        estado.textContent = texto;
        estado.classList.toggle('is-error', tipo === 'error');
        estado.classList.toggle('is-ok', tipo === 'ok');
    }

    // -------------------------------------------------------------------------
    // Abrir la rutina con el texto leído (código plano o URL del sistema)
    // -------------------------------------------------------------------------
    function abrirCodigo(texto) {
        var limpio = String(texto || '').trim();
        if (!limpio) {
            return;
        }

        if (/^https?:\/\//i.test(limpio)) {
            try {
                var url = new URL(limpio);
                var codigo = url.searchParams.get('qr') || url.searchParams.get('codigo') || url.searchParams.get('code');
                if (codigo) {
                    window.location.href = urlBase + '?qr=' + encodeURIComponent(codigo);
                    return;
                }
            } catch (e) { /* URL inválida: se usa el texto tal cual */ }
        }

        window.location.href = urlBase + '?qr=' + encodeURIComponent(limpio);
    }

    // -------------------------------------------------------------------------
    // Carga diferida de jsQR (con CDN de respaldo)
    // -------------------------------------------------------------------------
    function cargarJsQr() {
        return new Promise(function (resolve, reject) {
            if (window.jsQR) {
                resolve(window.jsQR);
                return;
            }

            var fuentes = [
                'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js',
                'https://unpkg.com/jsqr@1.4.0/dist/jsQR.js'
            ];
            var indice = 0;

            function intentar() {
                if (indice >= fuentes.length) {
                    reject(new Error('No se pudo cargar el lector QR'));
                    return;
                }

                var script = document.createElement('script');
                script.src = fuentes[indice++];
                script.onload = function () {
                    if (window.jsQR) {
                        resolve(window.jsQR);
                    } else {
                        intentar();
                    }
                };
                script.onerror = intentar;
                document.head.appendChild(script);
            }

            intentar();
        });
    }

    function asegurarLector() {
        return cargarJsQr()
            .then(function (lector) { jsQr = lector; })
            .catch(function () { jsQr = null; });
    }

    // -------------------------------------------------------------------------
    // Encendido / apagado de la cámara
    // -------------------------------------------------------------------------
    function detener() {
        activo = false;
        bucleEnMarcha = false;

        if (stream) {
            stream.getTracks().forEach(function (pista) { pista.stop(); });
            stream = null;
        }

        video.srcObject = null;

        if (placeholder) { placeholder.hidden = false; }
        if (overlay) { overlay.hidden = true; }
        if (badge) { badge.hidden = true; }

        boton.innerHTML = '<i class="fa-solid fa-camera" aria-hidden="true"></i> Activar cámara';
    }

    function iniciar() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            mensaje('Este navegador no permite usar la cámara. Escribe el código o elige una máquina.', 'error');
            return;
        }

        var hostLocal = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
        if (!window.isSecureContext && !hostLocal) {
            mensaje('La cámara necesita HTTPS. Escribe el código o elige una máquina.', 'error');
            return;
        }

        mensaje('Pidiendo permiso para usar la cámara…');
        boton.disabled = true;

        navigator.mediaDevices.getUserMedia({
            audio: false,
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            }
        }).then(function (flujo) {
            stream = flujo;
            video.srcObject = flujo;
            video.setAttribute('playsinline', '');
            return video.play();
        }).then(function () {
            activo = true;
            boton.disabled = false;

            if (placeholder) { placeholder.hidden = true; }
            if (overlay) { overlay.hidden = false; }
            if (badge) { badge.hidden = false; }

            boton.innerHTML = '<i class="fa-solid fa-stop" aria-hidden="true"></i> Detener cámara';
            mensaje('Apunta el QR de la máquina al centro del recuadro…');

            detector = null;
            if ('BarcodeDetector' in window) {
                try {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                } catch (e) {
                    detector = null;
                }
            }

            if (!detector) {
                asegurarLector().then(function () {
                    if (!jsQr && activo) {
                        mensaje('No se pudo cargar el lector QR. Escribe el código o elige una máquina.', 'error');
                    }
                });
            }

            if (!bucleEnMarcha) {
                bucleEnMarcha = true;
                bucle();
            }
        }).catch(function (error) {
            boton.disabled = false;
            detener();

            var textos = {
                NotAllowedError: 'Permiso de cámara denegado. Actívalo en el navegador o escribe el código.',
                NotFoundError: 'No se encontró una cámara disponible. Escribe el código o elige una máquina.',
                NotReadableError: 'La cámara está siendo usada por otra aplicación.',
                OverconstrainedError: 'La cámara no soporta la configuración solicitada.'
            };

            mensaje(textos[error && error.name] || 'No se pudo abrir la cámara. Escribe el código o elige una máquina.', 'error');
        });
    }

    // -------------------------------------------------------------------------
    // Bucle de detección
    // -------------------------------------------------------------------------
    function bucle() {
        if (!activo) {
            bucleEnMarcha = false;
            return;
        }

        if (detector) {
            detector.detect(video).then(function (codigos) {
                if (!activo) {
                    return;
                }
                if (codigos && codigos.length > 0 && codigos[0].rawValue) {
                    detener();
                    mensaje('Código detectado. Abriendo la rutina…', 'ok');
                    abrirCodigo(codigos[0].rawValue);
                    return;
                }
                setTimeout(bucle, 180);
            }).catch(function () {
                detector = null;
                asegurarLector().then(bucle);
            });
            return;
        }

        if (jsQr) {
            if (video.readyState >= 2 && video.videoWidth > 0) {
                var ancho = video.videoWidth;
                var alto = video.videoHeight;

                canvas.width = ancho;
                canvas.height = alto;

                var contexto = canvas.getContext('2d', { willReadFrequently: true });
                contexto.drawImage(video, 0, 0, ancho, alto);
                var imagen = contexto.getImageData(0, 0, ancho, alto);
                var resultado = jsQr(imagen.data, ancho, alto, { inversionAttempts: 'attemptBoth' });

                if (resultado && resultado.data) {
                    detener();
                    mensaje('Código detectado. Abriendo la rutina…', 'ok');
                    abrirCodigo(resultado.data);
                    return;
                }
            }
            requestAnimationFrame(bucle);
            return;
        }

        setTimeout(bucle, 200);
    }

    // -------------------------------------------------------------------------
    // Controles
    // -------------------------------------------------------------------------
    boton.addEventListener('click', function () {
        if (activo) {
            detener();
            mensaje('La cámara está apagada. Pulsa «Activar cámara» para empezar.');
        } else {
            iniciar();
        }
    });

    // Liberar la cámara al cambiar de pestaña o salir.
    document.addEventListener('visibilitychange', function () {
        if (document.hidden && activo) {
            detener();
            mensaje('Cámara pausada al salir de la pestaña.');
        }
    });

    window.addEventListener('pagehide', detener);
})();
