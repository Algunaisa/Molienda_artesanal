/**
 * ============================================================
 *  Molienda Artesanal — Configuración del sitio
 * ============================================================
 *  Edita este archivo para actualizar el contenido dinámico:
 *  redes sociales, WhatsApp, correo y agenda de bazares.
 *
 *  Instagram ya apunta a la cuenta real (@molienda.artesanal).
 *  Facebook y TikTok siguen siendo enlaces de ejemplo
 *  (@moliendaartesanal): cámbialos cuando tengas las cuentas.
 * ============================================================
 */
window.MOLIENDA_CONFIG = {
  redes: {
    instagram: {
      url: "https://www.instagram.com/molienda.artesanal/",
      handle: "@molienda.artesanal"
    },
    facebook: {
      url: "https://www.facebook.com/moliendaartesanal",
      handle: "Molienda Artesanal"
    },
    tiktok: {
      url: "https://www.tiktok.com/@moliendaartesanal",
      handle: "@moliendaartesanal"
    },

    /**
     * WhatsApp: número con lada internacional, solo dígitos.
     * Ejemplo: "5215512345678" (52 = México, 1 + 10 dígitos).
     * Déjalo vacío ("") para ocultar los botones de WhatsApp.
     */
    whatsapp: "",

    /**
     * Correo de contacto. Si está vacío ("") se oculta el botón.
     */
    email: ""
  },

  /**
   * Temporada que se resalta en el sitio:
   * "auto" la calcula según el mes, o fija una:
   * "primavera" | "verano" | "otono" | "invierno"
   */
  temporadaActual: "auto",

  /**
   * Próximos bazares. Si la lista está vacía se muestra el aviso
   * "Estamos confirmando fechas." Para agregar uno, descomenta:
   */
  bazares: [
    // {
    //   dia: "12",
    //   mes: "DIC",
    //   titulo: "Bazar de Temporada",
    //   lugar: "Plaza Central",
    //   ciudad: "CDMX",
    //   horario: "11:00 – 19:00",
    //   mapa: "https://maps.google.com/..." // opcional
    // }
  ]
};
