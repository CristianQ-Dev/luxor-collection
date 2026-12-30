import { useState, useRef, useEffect } from "react"
import { MessageCircle, X, Send } from "lucide-react"

const TEMAS = [
  {
    palabras: ["hola", "buenas", "buen dia", "buenas tardes", "buenas noches", "que tal", "saludos"],
    respuesta: "¡Hola! Soy el asistente de Luxor Collection. Cuéntame, ¿qué estás buscando hoy?",
    sugerencias: ["Ver productos", "Medios de pago", "Envíos", "Garantía"],
  },
  {
    palabras: ["anillo", "anillos", "argolla", "sortija"],
    respuesta: "¡Tenemos una hermosa colección de anillos! Disponibles en oro 18k, 24k y oro blanco. ¿Te gustaría conocer las tallas disponibles o ver algún diseño en especial?",
    sugerencias: ["Tallas disponibles", "Ver anillos", "Precios"],
  },
  {
    palabras: ["cadena", "cadenas", "eslabón", "eslabon", "gargantilla"],
    respuesta: "Contamos con cadenas de oro en varios largos: desde 35 cm (gargantilla) hasta 60 cm. ¿Qué largo prefieres?",
    sugerencias: ["Largos disponibles", "Ver cadenas", "Precios"],
  },
  {
    palabras: ["reloj", "relojes", "rolex", "omega", "tag heuer"],
    respuesta: "Tenemos relojes de lujo de las mejores marcas: Rolex, Omega, Tag Heuer y más. ¿Buscas algún modelo en particular?",
    sugerencias: ["Ver relojes", "Precios", "Garantía"],
  },
  {
    palabras: ["perfume", "perfumes", "colonia", "fragancia"],
    respuesta: "Manejamos perfumes de alta gama como Creed, Chanel y otras casas reconocidas. ¿Buscas algo para hombre o mujer?",
    sugerencias: ["Ver perfumes", "Precios", "Envíos"],
  },
  {
    palabras: ["talla", "tallas", "medida", "numero", "número", "grande", "pequeño"],
    respuesta: "Manejamos tallas de anillo desde la 14 hasta la 21. Si no encuentras tu talla, podemos evaluar opciones especiales.",
    sugerencias: ["Ver anillos", "Largos de cadena", "Contactar asesor"],
  },
  {
    palabras: ["largo", "largos", "35", "40", "45", "50", "60", "centímetros", "cm"],
    respuesta: "Nuestras cadenas vienen en estos largos:\n• 35 cm – Ajustada al cuello\n• 40 cm – Base del cuello\n• 45 cm – Caída media (la más popular)\n• 50 cm – Caída baja\n• 60 cm – Caída larga\n¿Cuál te llama más la atención?",
    sugerencias: ["Ver cadenas", "Precios", "Materiales"],
  },
  {
    palabras: ["oro", "18k", "24k", "quilates", "ley"],
    respuesta: "Trabajamos con oro 18k (750/1000) y 24k (999/1000), además de oro blanco. Todos nuestros productos cuentan con certificado de autenticidad y pureza.",
    sugerencias: ["Ver productos", "Precios", "Garantía"],
  },
  {
    palabras: ["plata", "925", "sterling"],
    respuesta: "Sí, manejamos joyas en plata 925 (sterling). Es una excelente opción con gran calidad y brillo. ¿Te gustaría ver nuestras piezas en plata?",
    sugerencias: ["Ver productos", "Precios"],
  },
  {
    palabras: ["precio", "precios", "costo", "costos", "valor", "cuanto", "cuánto", "cuesta", "vale", "económico", "barato", "caro"],
    respuesta: "Nuestros precios varían según el material, peso y diseño. Tenemos opciones desde $200.000 COP hasta piezas exclusivas de alta joyería. ¿Te gustaría ver productos dentro de un rango de precio específico?",
    sugerencias: ["Menos de $1.000.000", "Entre $1M y $3M", "Más de $3.000.000"],
  },
  {
    palabras: ["envío", "envios", "domicilio", "entrega", "enviar", "llegar"],
    respuesta: "Hacemos envíos a todo Colombia. El envío es GRATIS para compras mayores a $500.000 COP. Para compras menores, el costo de envío es de $15.000 COP. El tiempo de entrega es de 2 a 5 días hábiles según la ubicación.",
    sugerencias: ["Rastrear pedido", "Formas de pago", "Comprar ahora"],
  },
  {
    palabras: ["pago", "pagos", "tarjeta", "transferencia", "contra entrega", "nequi", "daviplata", "efectivo", "bancolombia", "credito", "crédito", "debito", "débito"],
    respuesta: "Aceptamos varios métodos de pago:\n• 💳 Tarjeta débito/crédito\n• 🏦 Transferencia bancaria\n• 💵 Pago contra entrega\n• 📱 Nequi y Daviplata\n¿Cuál te queda más cómodo?",
    sugerencias: ["Comprar ahora", "Envíos", "Garantía"],
  },
  {
    palabras: ["garantía", "garantia", "certificado", "autenticidad", "original"],
    respuesta: "Todos nuestros productos cuentan con garantía de autenticidad y certificado de pureza. Respalda cada compra con total tranquilidad. ¿Te gustaría saber más detalles sobre nuestra política de garantía?",
    sugerencias: ["Devoluciones", "Comprar ahora", "Contactar asesor"],
  },
  {
    palabras: ["devolución", "devolucion", "cambio", "reembolso", "cancelar"],
    respuesta: "Aceptamos cambios y devoluciones dentro de los primeros 15 días. El producto debe estar en su estado original. ¿Quieres iniciar un proceso de devolución o cambio?",
    sugerencias: ["Contactar asesor", "Garantía", "Comprar ahora"],
  },
  {
    palabras: ["stock", "disponible", "disponibilidad", "agotado", "hay"],
    respuesta: "Puedes verificar la disponibilidad de cada producto directamente en la ficha del artículo. Si ves que está agotado, escríbenos y podemos evaluar opciones o tiempos de reposición.",
    sugerencias: ["Ver productos", "Contactar asesor"],
  },
  {
    palabras: ["rastrear", "guia", "guía", "seguimiento", "pedido", "donde esta", "dónde está"],
    respuesta: "Puedes rastrear tu pedido en nuestra página de rastreo. Solo necesitas el número de guía que te enviamos al confirmar el envío. ¿Tienes tu número de guía a la mano?",
    sugerencias: ["Ir a rastreo", "Contactar asesor"],
  },
  {
    palabras: ["taller", "medida", "personalizado", "diseño", "especial", "a medida"],
    respuesta: "Sí, trabajamos diseños personalizados y ajustes especiales. Contáctanos directamente y te asesoramos con un experto en joyería.",
    sugerencias: ["Contactar asesor", "Ver productos", "Precios"],
  },
  {
    palabras: ["asesor", "persona", "humano", "agente", "hablar", "telefono", "llamar", "whatsapp"],
    respuesta: "Claro, te comunico con un asesor especializado. Mientras tanto, ¿hay algo más en lo que pueda ayudarte?",
    sugerencias: [],
    derivar: true,
  },
]

const RESPUESTA_GENERICA = {
  respuesta: "¡Gracias por tu mensaje! Para poder ayudarte mejor, ¿podrías contarme un poco más sobre lo que necesitas? Puedo orientarte sobre productos, precios, envíos, pagos y más.",
  sugerencias: ["Ver productos", "Medios de pago", "Envíos", "Hablar con asesor"],
}

function buscarIntencion(texto) {
  const t = texto.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "")
  for (const tema of TEMAS) {
    for (const palabra of tema.palabras) {
      if (t.includes(palabra)) return tema
    }
  }
  return null
}

export default function ChatButton() {
  const [isOpen, setIsOpen] = useState(false)
  const [mensaje, setMensaje] = useState("")
  const [mensajes, setMensajes] = useState([
    { tipo: "sistema", texto: "👋 ¡Hola! Soy el asistente de Luxor Collection. ¿En qué puedo ayudarte hoy?", hora: "Ahora" }
  ])
  const [ultimoTema, setUltimoTema] = useState(null)
  const messagesEndRef = useRef(null)

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: "smooth" })
  }

  useEffect(() => {
    if (isOpen) scrollToBottom()
  }, [mensajes, isOpen])

  const agregarMensaje = (tipo, texto) => {
    setMensajes(prev => [...prev, { tipo, texto, hora: tipo === "usuario" ? "Ahora" : "Hace un momento" }])
  }

  const procesarRespuesta = (intencion) => {
    setUltimoTema(intencion)
    setTimeout(() => {
      agregarMensaje("sistema", intencion.respuesta)
      scrollToBottom()
    }, 800)
  }

  const handleEnviar = (e) => {
    e.preventDefault()
    if (!mensaje.trim()) return

    const texto = mensaje.trim()
    agregarMensaje("usuario", texto)
    setMensaje("")

    const intencion = buscarIntencion(texto)
    if (intencion) {
      procesarRespuesta(intencion)
    } else {
      procesarRespuesta(RESPUESTA_GENERICA)
    }
  }

  const handleSugerencia = (texto) => {
    agregarMensaje("usuario", texto)
    setMensaje("")

    const intencion = buscarIntencion(texto)
    if (intencion) {
      procesarRespuesta(intencion)
    } else {
      procesarRespuesta(RESPUESTA_GENERICA)
    }
  }

  return (
    <>
      <button
        type="button"
        onClick={() => setIsOpen(true)}
        className="fixed bottom-6 right-6 z-30 flex items-center gap-3 rounded-full bg-gradient-to-r from-[#B8860B] to-[#DAA520] px-5 py-3 text-sm font-medium text-white shadow-lg shadow-[#DAA520]/20 transition-all duration-300 hover:scale-[1.03] hover:shadow-xl hover:shadow-[#DAA520]/30 active:scale-95 animate-fade-in-up"
        style={{ animationDelay: "0.6s" }}
      >
        <div className="relative">
          <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none">
            <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z" fill="currentColor" />
          </svg>
          <span className="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full bg-emerald-400 animate-pulse shadow-sm" />
        </div>
        <span className="leading-tight text-left">
          <span className="block text-[13px] font-semibold tracking-wide">Conserje</span>
          <span className="block text-[10px] tracking-wide opacity-80">Siempre disponible</span>
        </span>
      </button>

      {isOpen && (
        <div className="fixed bottom-6 right-6 z-40 w-80 bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
          <div className="bg-gradient-to-r from-[#B8860B] to-[#DAA520] px-4 py-3.5 flex items-center justify-between">
            <div className="flex items-center gap-2.5">
              <div className="w-9 h-9 bg-white/20 rounded-full flex items-center justify-center backdrop-blur-sm">
                <svg className="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none">
                  <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z" fill="currentColor" />
                </svg>
              </div>
              <div>
                <h3 className="text-white font-semibold text-sm tracking-wide">Conserje Luxor</h3>
                <p className="text-white/80 text-[11px] flex items-center gap-1">
                  <span className="w-1.5 h-1.5 rounded-full bg-emerald-300" />
                  En línea
                </p>
              </div>
            </div>
            <button onClick={() => setIsOpen(false)} className="text-white/80 hover:text-white transition-colors p-1 rounded-full hover:bg-white/10">
              <X className="h-4 w-4" />
            </button>
          </div>

          <div className="h-72 p-4 overflow-y-auto bg-gray-50">
            {mensajes.map((msg, index) => (
              <div key={index} className={`mb-3 ${msg.tipo === "usuario" ? "flex justify-end" : ""}`}>
                <div className={`max-w-[85%] rounded-2xl p-3 ${
                  msg.tipo === "usuario" 
                    ? "bg-[#B8860B] text-white rounded-tr-none" 
                    : "bg-white border border-gray-200 rounded-tl-none"
                }`}>
                  <p className="text-sm whitespace-pre-line">{msg.texto}</p>
                </div>
                <p className={`text-xs mt-1 ${msg.tipo === "usuario" ? "text-right" : "text-gray-400"}`}>
                  {msg.hora}
                </p>
              </div>
            ))}
            <div ref={messagesEndRef} />
          </div>

          {/* Sugerencias */}
          {ultimoTema && ultimoTema.sugerencias.length > 0 && (
            <div className="px-3 pb-2 bg-gray-50 flex flex-wrap gap-1.5">
              {ultimoTema.sugerencias.map((sug, i) => (
                <button
                  key={i}
                  onClick={() => handleSugerencia(sug)}
                  className="text-xs bg-white border border-gray-300 rounded-full px-3 py-1.5 text-gray-700 hover:border-[#B8860B] hover:text-[#B8860B] transition"
                >
                  {sug}
                </button>
              ))}
            </div>
          )}

          <form onSubmit={handleEnviar} className="p-3 border-t bg-white">
            <div className="flex gap-2">
              <input
                type="text"
                value={mensaje}
                onChange={(e) => setMensaje(e.target.value)}
                placeholder="Escribe tu mensaje..."
                className="flex-1 border border-gray-300 rounded-full px-4 py-2 text-sm focus:outline-none focus:border-[#B8860B]"
              />
              <button
                type="submit"
                disabled={!mensaje.trim()}
                className="bg-[#B8860B] text-white rounded-full p-2 hover:bg-[#9A7209] disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <Send className="h-5 w-5" />
              </button>
            </div>
            <p className="text-xs text-gray-400 mt-2 text-center">
              Respuesta en minutos | Available 24/7
            </p>
          </form>
        </div>
      )}
    </>
  )
}
