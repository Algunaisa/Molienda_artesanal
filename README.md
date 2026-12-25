# Molienda Artesanal

Sitio web para **Molienda Artesanal**: infusiones y especias artesanales de temporada, molidas en pequeños lotes y vendidas en bazares.

- **Sitio en producción:** <https://molienda-artesanal.nerisatech.com/>
- **Repositorio:** <https://github.com/Algunaisa/Molienda_artesanal>
- **Hosting:** Hostinger (subdominio de `nerisatech.com`, cuenta de NerisaTech)

> **Nota sobre el subdominio:** el nombre correcto es `molienda-artesanal.nerisatech.com` (con guion medio). Los subdominios con guion bajo (`molienda_artesanal`) no son válidos en DNS y no resuelven.

---

## Estado actual

- [x] Sitio estático completo (HTML + CSS + JS, sin frameworks ni build).
- [x] Diseño responsivo (móvil, tableta y escritorio).
- [x] Secciones: portada, redes sociales, temporada, oficio, bazares y contacto.
- [x] Temporada actual detectada automáticamente según el mes.
- [x] Agenda de bazares dinámica (si está vacía muestra "Estamos confirmando fechas").
- [x] Imagen para compartir en redes (`assets/og-image.png`) e ícono para iOS.
- [x] Repositorio en GitHub y script de despliegue por FTP a Hostinger.
- [x] Instagram real configurado: [@molienda.artesanal](https://www.instagram.com/molienda.artesanal/).
- [x] WhatsApp real configurado: 33 2919 3116 (`523329193116` en `js/config.js`); botones y tarjeta abren `wa.me` con mensaje prellenado.
- [ ] **Contenido real pendiente:** cuentas de Facebook y TikTok (las de ejemplo son `@moliendaartesanal`), correo de contacto y dar de alta los próximos bazares en `js/config.js`.
- [ ] (Opcional) Sustituir las ilustraciones por fotografías reales de los productos cuando existan.

---

## Estructura del proyecto

```text
Molienda_artesanal/
├─ index.html                 # Página única (contenido y textos)
├─ css/
│  └─ styles.css              # Estilos, tokens de color y media queries
├─ js/
│  ├─ config.js               # ⚙️ Redes, WhatsApp, correo, temporada y bazares
│  └─ main.js                 # Interacciones (menú, enlaces, agenda, animaciones)
├─ assets/
│  ├─ og-image.png            # Imagen 1200×630 para compartir en redes
│  └─ apple-touch-icon.png    # Ícono 180×180 para iOS
├─ favicon.svg                # Ícono del sitio
├─ robots.txt                 # Indexación para buscadores
├─ sitemap.xml
├─ deploy/
│  ├─ deploy.py               # Despliegue a Hostinger por FTP (+ push a GitHub)
│  ├─ .env.EJEMPLO            # Plantilla de credenciales FTP
│  └─ .env                    # (NO se sube a git) credenciales reales
├─ .gitignore
├─ .gitattributes
└─ README.md
```

---

## Cómo editar el contenido

### 1. Redes sociales, WhatsApp, correo y bazares → `js/config.js`

Casi todo lo que cambia con el tiempo se edita ahí:

```js
window.MOLIENDA_CONFIG = {
  redes: {
    instagram: { url: "https://www.instagram.com/molienda.artesanal/", handle: "@molienda.artesanal" },
    facebook:  { url: "https://www.facebook.com/TU_PAGINA", handle: "Molienda Artesanal" },
    tiktok:    { url: "https://www.tiktok.com/@TU_CUENTA", handle: "@tu_cuenta" },
    whatsapp: "523329193116",    // 33 2919 3116: solo dígitos con lada internacional; "" lo oculta
    email: "hola@tudominio.com"  // "" oculta el botón de correo
  },
  temporadaActual: "auto",       // o "primavera" | "verano" | "otono" | "invierno"
  bazares: [
    {
      dia: "12",
      mes: "DIC",
      titulo: "Bazar de Temporada",
      lugar: "Plaza Central",
      ciudad: "CDMX",
      horario: "11:00 – 19:00",
      mapa: "https://maps.google.com/..." // opcional
    }
  ]
};
```

- **Instagram, Facebook y TikTok** actualizan los enlaces, los textos de usuario visibles, las tarjetas, el footer y los botones que apuntan a cada red.
- **WhatsApp**: si se deja vacío, la tarjeta de WhatsApp lleva a la sección de contacto y se oculta el botón de WhatsApp en contacto y en el footer. Al poner el número, los botones se activan y abren `wa.me` con un mensaje prellenado.
- **Correo**: si está vacío se oculta; si se llena, aparece como botón `mailto:` en contacto.
- **Bazares**: con la lista vacía se muestra el aviso "Estamos confirmando fechas.". Al agregar eventos se genera automáticamente la agenda con fecha, lugar, horario y enlace de mapa opcional.
- **Temporada**: con `"auto"` se resalta la estación según el mes (mar–may primavera, jun–ago verano, sep–nov otoño, dic–feb invierno) en las tarjetas y en las etiquetas de "Temporada actual".

### 2. Textos, secciones y productos → `index.html`

Los textos de la portada, las mezclas de cada temporada, los pasos del oficio, los consejos de bazares y el footer están directamente en `index.html`. Las mezclas por temporada son contenido de ejemplo editable.

### 3. Colores y tipografía → `css/styles.css`

Los colores, fuentes y radios están como variables CSS al inicio del archivo (`:root`). Por ejemplo:

```css
--paper: #F5EFE1;       /* fondo papel */
--ink: #2A231B;         /* texto principal */
--terracotta: #B24A27;  /* acento principal */
--saffron: #E0A23E;     /* acento secundario */
--pine: #223428;        /* verde profundo */
```

Las fuentes (Fraunces y Karla) se cargan desde Google Fonts; si no hay conexión se usan Georgia y la fuente del sistema.

### 4. Imagen para compartir

`assets/og-image.png` es la vista previa que aparece al compartir el enlace en WhatsApp, Facebook, Instagram, etc. Si cambia el nombre, los textos principales o la marca, conviene regenerarla (1200×630 px).

---

## Probarlo en local

No necesita instalación ni `npm`. Desde la carpeta del proyecto:

```powershell
py -m http.server 8080
```

Abre <http://localhost:8080> en el navegador. También se puede abrir `index.html` directamente con doble clic, aunque el servidor local es más fiel al funcionamiento en producción.

---

## Publicar en Hostinger

El despliegue sigue el mismo esquema que **GDLMrClean** (repositorio hermano): GitHub como fuente de verdad y subida por FTP a Hostinger.

### Configuración inicial (una sola vez)

1. En hPanel de Hostinger: **Archivos → Acceso FTP** (o la sección FTP de tu cuenta). Copia host, usuario y contraseña.
2. En la carpeta `deploy/`, copia `.env.EJEMPLO` como `.env` y completa:

   ```env
   FTP_HOST=ftp.nerisatech.com
   FTP_USER=tu_usuario_ftp
   FTP_PASS=tu_contraseña_ftp
   FTP_DIR_PROD=domains/nerisatech.com/public_html/molienda-artesanal
   FTP_SECURE=0
   ```

   - La carpeta raíz del subdominio `molienda-artesanal.nerisatech.com` es normalmente `domains/nerisatech.com/public_html/molienda-artesanal`. Si en hPanel el subdominio apunta a otra carpeta, ajusta `FTP_DIR_PROD`.
   - Si la cuenta exige FTP cifrado, pon `FTP_SECURE=1`.
   - `deploy/.env` está en `.gitignore`: nunca se sube al repositorio.
3. Verifica que `FTP_USER` tenga acceso a la carpeta indicada.

### Día a día

```powershell
# Subir solo por FTP (sin tocar GitHub)
py deploy/deploy.py ftp

# Recomendado: push a GitHub + subida por FTP
py deploy/deploy.py prod
```

El script `deploy/deploy.py`:

- Publica únicamente lo necesario: `index.html`, `css/`, `js/`, `assets/`, `favicon.svg`, `robots.txt` y `sitemap.xml` (no sube `deploy/`, README ni archivos temporales).
- Crea las carpetas remotas que hagan falta.
- Sube primero los recursos y al final `index.html`, para que la página nunca apunte a archivos que aún no están.
- En cada deploy agrega automáticamente `?v=<commit>` a `css/styles.css`, `js/config.js` y `js/main.js` en el `index.html` publicado. Esto evita que la caché de Hostinger (7 días en estáticos) muestre enlaces o estilos viejos después de actualizar.
- Si el push a GitHub falla, avisa y continúa con la subida por FTP.

### Notas de Hostinger

- El subdominio ya existía con la página "Próximamente" de Hostinger. Al subir `index.html` a su carpeta raíz, el sitio real debe tomar su lugar. Si después del despliegue sigues viendo "Próximamente", entra a hPanel y desactiva la página "En construcción" / "Under Construction" del subdominio, o limpia la caché.
- La caché del CDN de Hostinger puede tardar unos minutos en mostrar los cambios.

---

## Checklist antes de compartir el sitio

- [x] Instagram apunta a la cuenta real <https://www.instagram.com/molienda.artesanal/>.
- [ ] Reemplazar las URLs y usuarios de Facebook y TikTok en `js/config.js` por las cuentas reales (o vaciarlas si no existen).
- [x] Número de WhatsApp agregado: 33 2919 3116 (`523329193116` en `js/config.js`).
- [ ] Agregar el correo de contacto en `js/config.js` (o dejarlo vacío si aún no se usa).
- [ ] Capturar la agenda de bazares en `js/config.js`.
- [ ] Revisar las mezclas y textos de temporada en `index.html`.
- [ ] Regenerar `assets/og-image.png` si cambia la marca o el texto principal.
- [ ] Subir con `py deploy/deploy.py prod` y verificar <https://molienda-artesanal.nerisatech.com/>.
- [ ] Compartirán el enlace en la biografía de Instagram/TikTok/Facebook.

---

## Créditos

Hecho con calma para Molienda Artesanal. Desarrollo y despliegue: [NerisaTech](https://nerisatech.com).
