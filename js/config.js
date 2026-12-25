/**
 * ============================================================
 *  Molienda Artesanal — Configuración del sitio
 * ============================================================
 *  Edita este archivo para actualizar el contenido dinámico:
 *  redes sociales, WhatsApp, correo y agenda de bazares.
 *
 *  Instagram ya apunta a la cuenta real (@molienda.artesanal) y
 *  WhatsApp al número real 33 2919 3116. Facebook y TikTok siguen
 *  siendo enlaces de ejemplo (@moliendaartesanal): cámbialos cuando
 *  tengas esas cuentas.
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
     * 52 = México + 10 dígitos. El número real 33 2919 3116 queda
     * como "523329193116". Déjalo vacío ("") para ocultar los botones.
     */
    whatsapp: "523329193116",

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
