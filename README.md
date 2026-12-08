# Musca

![Musca: sabotaje, cerebro y espécimen](docs/captura.jpg)

Una mosca virtual cuyo cerebro sigue el mapa real de las neuronas de la mosca de la fruta, puesta a vigilar un sitio web. No lee registros: **siente el sitio**. Un error le sabe amargo, la lentitud le quema, un certificado vencido le nubla la vista y una portada alterada le huele extraño. Da la alarma y aprende con premios a distinguir una caída real de un tropiezo. **Nadie le programó cuándo alarmarse.**

Experimento 01 del [Lab de Creatividad Informática](https://lab.creatividadinformatica.cl/). En vivo: [lab.creatividadinformatica.cl/musca](https://lab.creatividadinformatica.cl/musca/).

## Qué la hace distinta

- **Frente a otra IA:** un modelo como los de chat aprende una sola vez, con millones de ejemplos y enormes servidores, y después queda fijo. Musca aprende mientras trabaja, con unas pocas decenas de premios, dentro del navegador. Su cerebro no lo diseñó un ingeniero: copia el cableado real de una mosca.
- **Frente a un programa común:** cualquier programador escribe «avisa después de 3 fallas». En Musca nadie escribe esa regla: la conducta sale de cómo se conectan sus neuronas y se ajusta con premios. Si un negocio tolera más o menos, aprende otro criterio sin cambiar una línea de código.

## Para qué sirve

En este ejemplo vigila un sitio web, pero la idea sirve para cualquier sistema que entregue señales: las ventas de una tienda, la temperatura de una cámara de frío, el consumo eléctrico o los sensores de una obra. Aprende qué es normal para cada empresa y avisa solo cuando importa, con la alarma clásica de respaldo.

## Cómo se entrena

1. Rompe el sitio con un sabotaje (los botones de color son caídas reales; los ámbar, tropiezos que se arreglan solos).
2. Cuando dé la alarma, dile si fue una **caída real** (le das azúcar) o una **falsa alarma**. El aviso trae una pista con el botón que la provocó.
3. Mezcla caídas y tropiezos: aprende a ignorar lo pasajero sin perder lo grave.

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
- **Memoria:** lo que Musca aprende queda guardado en el servidor. La mosca en vivo acumula su entrenamiento con los días, y quienes la miran sin clave la ven aprender en tiempo real. Cada copia nueva de un visitante parte desde la mosca en vivo ya entrenada (hereda su umbral y sensibilidades, sin tocarla) y recuerda mientras tenga la pestaña abierta.
- **Ideas:** al final de la página hay un formulario que envía a `../ideas/enviar.php`, el buzón de ideas del repositorio lab.
- **Vigilante:** un cron que revisa sitios reales aunque nadie tenga la página abierta y avisa por correo o WhatsApp.

Si la página se abre sin el servidor (por ejemplo, como archivo suelto), Musca funciona en modo simulación.

## Estructura

```
public_html/musca/
  index.html            Musca (cerebro, mosca, sabotaje, entrenamiento)
  objetivo/index.php    Sitio objetivo: falla de verdad según la sesión
  api/sabotaje.php      Cambia el estado del objetivo
  api/cerebro.php       Memoria: guarda lo que la mosca aprende
  api/vigilante.php     Monitor por cron (solo línea de comandos)
  api/_lib.php          Funciones compartidas
private/musca/
  config.ejemplo.php    Copiar como config.php en el servidor
```

## Publicación

Musca se publica igual que los demás experimentos: una copia de `public_html/musca/` vive en el repositorio [lab](https://github.com/creatividadinformatica/lab) como `public/musca/`, y el servidor la despliega sola con `deploy.sh` al llegar a `main`.

Configuración única en Hestia (usuario `creatividad`):

1. Crea `/home/creatividad/web/lab.creatividadinformatica.cl/private/musca/config.php` a partir de `config.ejemplo.php` y completa la clave del modo en vivo, el correo y, si quieres, WhatsApp. Sin este archivo Musca funciona igual, pero el modo en vivo queda bloqueado y el vigilante no corre.
2. En **Cron Jobs**, agrega uno cada minuto:
   `php /home/creatividad/web/lab.creatividadinformatica.cl/public_html/musca/api/vigilante.php`
3. Abre `https://lab.creatividadinformatica.cl/musca/`. Arriba debe decir "Tu copia · En vivo"; si dice "Simulación", el sitio objetivo no está respondiendo.

Los datos (estados de cada sesión, límites y memoria del vigilante) se guardan en `private/musca/datos/`, fuera de la parte pública. Requisitos: PHP 8.1 o superior con cURL.

### WhatsApp

Usa la API de WhatsApp Cloud de Meta. Fuera de la ventana de 24 horas desde tu último mensaje, Meta solo permite enviar **plantillas aprobadas**: crea una con una variable (por ejemplo "Alerta de Musca: {{1}}") y pon su nombre en `plantilla`.

## Créditos

Inspirado en el conectoma de *Drosophila melanogaster* de FlyWire (CC-BY 4.0):

- Dorkenwald et al. *Neuronal wiring diagram of an adult brain.* Nature, 2024.
- Schlegel et al. *Whole-brain annotation and multi-connectome cell typing of Drosophila.* Nature, 2024.
- Shiu et al. *A Drosophila computational brain model reveals sensorimotor processing.* Nature, 2024.

El modelo de Musca sigue la anatomía de esas regiones y rutas, pero está simplificado para correr en el navegador: no es una simulación completa del conectoma.
