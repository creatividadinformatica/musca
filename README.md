# Musca

Una mosca con cerebro de conectoma vigila un sitio web. Siente las fallas como sabores, olores y calor, da la alarma y aprende con premios a distinguir una caída real de un tropiezo.

Experimento del [Lab de Creatividad Informática](https://lab.creatividadinformatica.cl/musca/).

## Cómo funciona

| Falla del sitio | Sentido de Musca | Región del cerebro |
|---|---|---|
| Error 500 o sin respuesta | Gusto amargo | Zona subesofágica |
| Latencia alta | Calor | Cuerno lateral |
| Certificado vencido | Visión borrosa | Lóbulos ópticos |
| Portada alterada | Olor extraño | Lóbulo antenal |

Las señales llegan a la memoria (cuerpo fungiforme), que acumula un impulso de alarma. Si supera el umbral, la mosca da la alarma. Cuando le confirmas una caída real recibe azúcar (dopamina) y refuerza ese sentido; si era una falsa alarma, se vuelve más paciente.

- **Tu copia:** cada visitante sabotea su propia copia del sitio objetivo. Nadie puede botarle el sitio a otro.
- **En vivo** (`/musca/#vivo`): un sitio compartido que todos ven igual. Solo se sabotea con la clave.
- **Vigilante:** un cron que revisa sitios reales aunque nadie tenga la página abierta y avisa por correo o WhatsApp.

Si la página se abre sin el servidor (por ejemplo, como archivo suelto), Musca funciona en modo simulación.

## Estructura

```
public_html/musca/
  index.html            Musca (cerebro, mosca, sabotaje, entrenamiento)
  objetivo/index.php    Sitio objetivo: falla de verdad según la sesión
  api/sabotaje.php      Cambia el estado del objetivo
  api/_lib.php          Funciones compartidas
private/musca/
  config.ejemplo.php    Copiar como config.php
  vigilante.php         Monitor por cron (solo línea de comandos)
```

## Instalación en Hestia

1. Copia `public_html/musca/` a `/home/USUARIO/web/lab.creatividadinformatica.cl/public_html/musca/`.
2. Copia `private/musca/` a `/home/USUARIO/web/lab.creatividadinformatica.cl/private/musca/`.
3. En esa carpeta privada, copia `config.ejemplo.php` como `config.php` y completa la clave del modo en vivo, el correo y, si quieres, WhatsApp.
4. Verifica que el usuario web pueda escribir en `private/musca/datos/` (se crea sola).
5. En Hestia, **Cron Jobs → Add Cron Job**, cada minuto:
   `php /home/USUARIO/web/lab.creatividadinformatica.cl/private/musca/vigilante.php`
6. Abre `https://lab.creatividadinformatica.cl/musca/`. Arriba debe decir "Tu copia · En vivo"; si dice "Simulación", el sitio objetivo no está respondiendo.

Requisitos: PHP 8.1 o superior con cURL.

### WhatsApp

Usa la API de WhatsApp Cloud de Meta. Fuera de la ventana de 24 horas desde tu último mensaje, Meta solo permite enviar **plantillas aprobadas**: crea una con una variable (por ejemplo "Alerta de Musca: {{1}}") y pon su nombre en `plantilla`.

## Créditos

Inspirado en el conectoma de *Drosophila melanogaster* de FlyWire (CC-BY 4.0):

- Dorkenwald et al. *Neuronal wiring diagram of an adult brain.* Nature, 2024.
- Schlegel et al. *Whole-brain annotation and multi-connectome cell typing of Drosophila.* Nature, 2024.
- Shiu et al. *A Drosophila computational brain model reveals sensorimotor processing.* Nature, 2024.

El modelo de Musca sigue la anatomía de esas regiones y rutas, pero está simplificado para correr en el navegador: no es una simulación completa del conectoma.
