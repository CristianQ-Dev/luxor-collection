import { useState, useEffect } from "react"
import { Link, useNavigate } from "react-router-dom"
import { useCart } from "../contexts/CartContext.jsx"
import { useAuth } from "../contexts/AuthContext.jsx"
import { formatPrice } from "../data/products.js"
import { ordersApi, citiesApi, kycApi } from "../services/api.js"
import ChatButton from "../components/common/ChatButton.jsx"

// Modal de verificacion de seguridad (KYC)
function SecurityVerificationModal({ onClose, onSubmit, user }) {
  const [file, setFile] = useState(null)
  const [tipoDocumento, setTipoDocumento] = useState("CC")
  const [numeroDocumento, setNumeroDocumento] = useState("")
  const [status, setStatus] = useState("idle") // idle, uploading, success, error
  const [errorMsg, setErrorMsg] = useState("")
  const [existingDocs, setExistingDocs] = useState([])
  const [docsLoaded, setDocsLoaded] = useState(false)
  const [cambiandoDoc, setCambiandoDoc] = useState(false)

  useEffect(() => {
    if (!user?.id) return
    kycApi.misDocumentos(user.id).then((docs) => {
      const validos = docs.filter(d => d.tipo_documento && d.numero_documento)
      setExistingDocs(validos)
      setDocsLoaded(true)
      if (validos.length > 0) {
        const latest = validos.reduce((a, b) => new Date(a.creado_en || 0) > new Date(b.creado_en || 0) ? a : b)
        setTipoDocumento(latest.tipo_documento === "Pasaporte" ? "PA" : latest.tipo_documento)
        setNumeroDocumento(latest.numero_documento)
      }
    }).catch(() => setDocsLoaded(true))
  }, [user?.id])

  const docExistente = existingDocs.find(d =>
    d.tipo_documento && d.numero_documento && d.documento_ruta
  )

  const handleFileChange = (e) => {
    const selectedFile = e.target.files?.[0]
    if (selectedFile) setFile(selectedFile)
  }

  const handleDrop = (e) => {
    e.preventDefault()
    const droppedFile = e.dataTransfer.files?.[0]
    if (droppedFile) setFile(droppedFile)
  }

  const handleSubmit = async () => {
    if (!numeroDocumento) return
    if (!file && !docExistente) return
    setStatus("uploading")
    setErrorMsg("")
    try {
      await onSubmit(file, tipoDocumento, numeroDocumento, docExistente?.id)
      setStatus("success")
    } catch (err) {
      setErrorMsg(err.message || "Error al enviar el documento")
      setStatus("error")
    }
  }

  if (status === "success") {
    return (
      <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div className="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
          <div className="text-center">
            <div className="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
              <svg className="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
              </svg>
            </div>
            <h2 className="font-bold text-lg text-gray-800 mb-2">DOCUMENTO RECIBIDO</h2>
            <p className="text-gray-600 text-sm mb-4">
              Hemos recibido tu documento de identidad. Nuestro equipo lo verificará en las
              próximas horas. Una vez aprobado, podrás completar tu compra desde la sección
              de historial de compras.
            </p>
            <button
              onClick={onClose}
              className="w-full bg-gold text-white py-2 rounded-full font-semibold hover:bg-gold-dark transition-colors"
            >
              Entendido
            </button>
          </div>
        </div>
      </div>
    )
  }

  const canSubmit = numeroDocumento.length >= 5 && status !== "uploading" && (file || docExistente)

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div className="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
        <div className="flex items-center gap-2 text-amber-600 mb-4">
          <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          <h2 className="font-bold text-lg">VERIFICACION DE SEGURIDAD REQUERIDA</h2>
        </div>

        <p className="text-gray-600 text-sm mb-4">
          Para compras superiores a <span className="font-bold">$5.000.000</span>, es necesario realizar un proceso de
          verificacion de identidad. Este procedimiento toma menos de 2 minutos y garantiza
          la seguridad de la transaccion tanto para el cliente como para la plataforma.
        </p>

        <div className="bg-amber-100 text-amber-700 rounded-full px-4 py-2 text-center font-semibold mb-4">
          ESTADO: Pendiente de documento
        </div>

        {/* Tipo de documento */}
        <div className="mb-4">
          <label className="block text-sm text-gray-600 mb-1">Tipo de documento</label>
          <select
            value={tipoDocumento}
            onChange={(e) => setTipoDocumento(e.target.value)}
            className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold bg-white"
          >
            <option value="CC">Cédula de Ciudadanía</option>
            <option value="CE">Cédula de Extranjería</option>
            <option value="Pasaporte">Pasaporte</option>
            <option value="NIT">NIT</option>
          </select>
        </div>

        {/* Numero de documento */}
        <div className="mb-4">
          <label className="block text-sm text-gray-600 mb-1">Número de documento</label>
          <input
            type="text"
            value={numeroDocumento}
            onChange={(e) => setNumeroDocumento(e.target.value)}
            className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
            placeholder="Ej: 1234567890"
            required
            minLength={5}
          />
        </div>

        {docExistente && !file && !cambiandoDoc ? (
          <div className="border-2 border-emerald-300 bg-emerald-50 rounded-xl p-6 text-center">
            <div className="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-3">
              <svg className="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <p className="text-emerald-800 font-semibold">Documento ya registrado</p>
            <p className="text-emerald-600 text-sm mt-1">Tienes un documento en tus archivos. Confirma para usarlo o selecciona uno nuevo.</p>
            <button
              onClick={() => setCambiandoDoc(true)}
              className="mt-3 text-xs text-gold hover:underline font-medium"
            >
              Cambiar archivo
            </button>
          </div>
        ) : (
          <div
            className="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center"
            onDrop={handleDrop}
            onDragOver={(e) => e.preventDefault()}
          >
            <p className="text-gray-600 mb-3">Arrastra tu cédula o pasaporte</p>
            <label className="bg-gold text-white px-6 py-2 rounded-full cursor-pointer hover:bg-gold-dark transition-colors inline-block">
              Seleccionar archivo
              <input type="file" className="hidden" accept="image/*,.pdf" onChange={handleFileChange} />
            </label>
            <p className="text-xs text-gray-500 mt-2">JPG, PNG o PDF (max 5MB)</p>
            {file && (
              <p className="text-emerald-600 mt-2 text-sm">Archivo seleccionado: {file.name}</p>
            )}
          </div>
        )}

        {errorMsg && (
          <div className="mt-3 bg-red-100 text-red-700 p-3 rounded-lg text-sm">
            {errorMsg}
          </div>
        )}

        <div className="flex gap-3 mt-6">
          <button
            onClick={onClose}
            disabled={status === "uploading"}
            className="flex-1 border border-gray-300 text-gray-700 py-2 rounded-full hover:bg-gray-50 transition-colors disabled:opacity-50"
          >
            Cancelar
          </button>
          <button
            onClick={handleSubmit}
            disabled={!canSubmit}
            className={`flex-1 py-2 rounded-full font-semibold transition-colors flex items-center justify-center gap-2 ${
              canSubmit
                ? "bg-emerald-500 text-white hover:bg-emerald-600"
                : "bg-gray-200 text-gray-400 cursor-not-allowed"
            }`}
          >
            {status === "uploading" ? (
              <>
                <svg className="animate-spin h-4 w-4" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" fill="none" />
                  <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Enviando...
              </>
            ) : "ENVIAR DOCUMENTO"}
          </button>
        </div>
      </div>
    </div>
  )
}

export default function CheckoutPage() {
  const navigate = useNavigate()
  const { user, isAuthenticated, login, register } = useAuth()
  const { items, subtotal, seguro, envio, total, itemCount, clearCart } = useCart()

  const [step, setStep] = useState(1)
  const [showKYC, setShowKYC] = useState(false)
  const [kycStatus, setKycStatus] = useState(null) // null | 'checking' | 'none' | 'pending' | 'approved'
  const [kycPendingMsg, setKycPendingMsg] = useState("")
  const [processing, setProcessing] = useState(false)
  const [showAuthModal, setShowAuthModal] = useState(false)
  const [authMode, setAuthMode] = useState("login")
  const [authForm, setAuthForm] = useState({ email: "", password: "", name: "" })
  const [authError, setAuthError] = useState("")
  const [authLoading, setAuthLoading] = useState(false)
  const [availableCities, setAvailableCities] = useState([])
  const [loadingCities, setLoadingCities] = useState(true)
  const [citiesError, setCitiesError] = useState("")
  const [zoneError, setZoneError] = useState("")
  const [formData, setFormData] = useState({
    departamento: "Antioquia",
    ciudad: "Medellin",
    direccion: "",
    telefono: "",
    metodoPago: "contraentrega",
  })
  const [verifyingZone, setVerifyingZone] = useState(false)
  const [zoneVerified, setZoneVerified] = useState(false)

  useEffect(() => {
    const fetchCities = async () => {
      try {
        const cities = await citiesApi.listar()
        setAvailableCities(cities)
        if (cities.length > 0) {
          setFormData(prev => ({
            ...prev,
            ciudad: cities[0].ciudad,
            departamento: cities[0].departamento,
          }))
        }
      } catch (err) {
        console.error("Error cargando ciudades:", err)
        setCitiesError("No se pudieron cargar las ciudades. Verifica que el servidor backend esté corriendo.")
      } finally {
        setLoadingCities(false)
      }
    }
    fetchCities()
  }, [])

  // Manejo de autenticación en modal
  const handleAuthSubmit = async (e) => {
    e.preventDefault()
    setAuthError("")
    setAuthLoading(true)
    
    try {
      let authUser
      if (authMode === "login") {
        const response = await login({ 
          email: authForm.email, 
          password: authForm.password 
        })
        authUser = response.user
      } else {
        const response = await register({ 
          name: authForm.name,
          email: authForm.email, 
          password: authForm.password 
        })
        authUser = response.user
      }
      setShowAuthModal(false)
      setAuthForm({ email: "", password: "", name: "" })

      if (total > 5_000_000) {
        try {
          const result = await kycApi.getEstado(authUser.id)
          const estado = result?.data?.estado

          if (estado === "aprobado") {
            await processOrder(authUser)
            return
          }

          if (estado && ["pendiente_documento", "documento_subido", "en_revision"].includes(estado)) {
            const labels = {
              pendiente_documento: "Pendiente de documento",
              documento_subido: "Documento recibido, en espera de revisión",
              en_revision: "Documento en revisión por nuestro equipo",
            }
            setKycStatus("pending")
            setKycPendingMsg(labels[estado] || "Solicitud KYC en proceso")
            return
          }

          setKycStatus("none")
          setShowKYC(true)
        } catch {
          setShowKYC(true)
        }
      } else {
        await processOrder(authUser)
      }
    } catch (err) {
      setAuthError(err.message || "Error en autenticación")
    } finally {
      setAuthLoading(false)
    }
  }

  // Verificar zona contra el backend
  const handleVerifyZone = async () => {
    setVerifyingZone(true)
    setZoneVerified(false)
    setZoneError("")
    try {
      const result = await citiesApi.validarCOD(formData.ciudad)
      if (result.disponible) {
        setZoneVerified(true)
      } else {
        setZoneError(result.mensaje || "COD no disponible en esta ciudad")
      }
    } catch (err) {
      setZoneError("Error al verificar la zona. Intenta de nuevo.")
    } finally {
      setVerifyingZone(false)
    }
  }

  const handleContinue = async () => {
    if (!user) {
      setShowAuthModal(true)
      setAuthMode("login")
      return
    }

    if (total <= 5_000_000) {
      processOrder()
      return
    }

    setKycStatus("checking")
    try {
      const result = await kycApi.getEstado(user.id)
      const solicitud = result?.data
      const estado = solicitud?.estado

      if (estado === "aprobado") {
        setKycStatus("approved")
        processOrder()
        return
      }

      if (estado && ["pendiente_documento", "documento_subido", "en_revision"].includes(estado)) {
        const labels = {
          pendiente_documento: "Pendiente de documento",
          documento_subido: "Documento recibido, en espera de revisión",
          en_revision: "Documento en revisión por nuestro equipo",
        }
        setKycStatus("pending")
        setKycPendingMsg(labels[estado] || "Solicitud KYC en proceso")
        return
      }

      setKycStatus("none")
      setShowKYC(true)
    } catch {
      setKycStatus(null)
      setShowKYC(true)
    }
  }

  const handleKYCSubmit = async (file, tipoDocumento, numeroDocumento, docExistenteId) => {
    if (!user) return
    if (file) {
      await kycApi.uploadDocumento(user.id, tipoDocumento, numeroDocumento, file, total)
    } else if (docExistenteId) {
      await kycApi.reutilizarDocumento(user.id, docExistenteId, total)
    }
    setKycStatus("pending")
    setKycPendingMsg("Documento recibido, en espera de revisión")
  }

  const processOrder = async (overrideUser = null) => {
    const currentUser = overrideUser || user
    if (!currentUser || (!isAuthenticated && !overrideUser)) {
      setShowAuthModal(true)
      setAuthMode("login")
      return
    }

    setProcessing(true)
    try {
      const result = await ordersApi.create({
        usuarioId: currentUser.id,
        items: items.map(item => ({
          product: item.product,
          cantidad: item.quantity || 1,
        })),
        metodoPago: formData.metodoPago,
        checkout: {
          nombre: currentUser.name || currentUser.nombre,
          email: currentUser.email,
          telefono: formData.telefono,
          direccion: formData.direccion,
          ciudad: formData.ciudad,
          departamento: formData.departamento,
        },
      })

      if (result.ok || result.orden_id) {
        clearCart()
        navigate(`/pedido-confirmado/${result.orden_id}`, {
          state: {
            orden: result,
            numeroOrden: result.numero_orden,
          },
        })
      } else if (result.requires_kyc) {
        const labels = {
          pendiente_documento: "Pendiente de documento",
          documento_subido: "Documento recibido, en espera de revisión",
          en_revision: "Documento en revisión por nuestro equipo",
        }
        setKycStatus("pending")
        setKycPendingMsg(labels[result.estado_kyc] || "Solicitud KYC en proceso")
      } else {
        alert(result.error || "Error al procesar la orden")
      }
    } catch (error) {
      console.error("Error al crear orden:", error)
      if (error.message?.includes("KYC")) {
        setKycStatus("pending")
        setKycPendingMsg("Se requiere verificación KYC para completar la compra")
      } else {
        alert("Error al procesar la orden. Intenta de nuevo.")
      }
    } finally {
      setProcessing(false)
    }
  }

  if (items.length === 0) {
    navigate("/carrito")
    return null
  }

  return (
    <div className="min-h-screen bg-background">
      {showKYC && <SecurityVerificationModal onClose={() => setShowKYC(false)} onSubmit={handleKYCSubmit} user={user} />}

      {/* Header */}
      <header className="bg-white border-b border-gray-200 px-4 py-4">
        <div className="max-w-4xl mx-auto flex items-center justify-between">
          <div className="flex items-center gap-3">
            <Link to="/">
              <div className="w-12 h-12 flex items-center justify-center">
                <span className="font-serif text-3xl text-gold font-bold">L</span>
                <span className="font-serif text-3xl text-gold-dark font-light -ml-1">C</span>
              </div>
            </Link>
            <h1 className="font-serif text-xl text-gray-800">CHECKOUT - Paso {step} de 3</h1>
          </div>
          <Link to="/cuenta" className="text-gray-600 hover:text-gray-800">
            <svg className="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
          </Link>
        </div>
      </header>

      <main className="max-w-4xl mx-auto px-4 py-6">
        <div className="grid md:grid-cols-3 gap-6">
          {/* Resumen lateral */}
          <div className="md:col-span-1">
            <div className="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
              <h3 className="font-serif text-gray-800 uppercase mb-3">Resumen de compra</h3>
              <p className="text-gray-600">{itemCount} Productos</p>
              <p className="text-xl font-bold text-gray-900 mt-2">TOTAL A PAGAR: {formatPrice(total)}</p>
            </div>
          </div>

          {/* Formulario */}
          <div className="md:col-span-2 space-y-6">
            {/* Datos de envio */}
            <div className="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
              <h3 className="font-serif text-lg text-gray-800 uppercase mb-4">Datos de envio</h3>

              <div className="grid grid-cols-2 gap-4 mb-4">
                <div>
                  <label className="block text-sm text-gray-600 mb-1">Ciudad de entrega:</label>
                  {citiesError && (
                    <div className="bg-red-50 border border-red-300 rounded-lg p-2 mb-2">
                      <p className="text-red-700 text-xs">{citiesError}</p>
                    </div>
                  )}
                  <select
                    value={formData.ciudad}
                    onChange={(e) => {
                      const ciudad = availableCities.find(c => c.ciudad === e.target.value)
                      setFormData({ ...formData, ciudad: e.target.value, departamento: ciudad?.departamento || "" })
                      setZoneVerified(false)
                      setZoneError("")
                    }}
                    disabled={loadingCities || zoneVerified}
                    className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold bg-white"
                  >
                    {loadingCities ? (
                      <option>Cargando ciudades...</option>
                    ) : availableCities.length === 0 ? (
                      <option value="">No hay ciudades disponibles</option>
                    ) : (
                      availableCities.map((c) => (
                        <option key={c.ciudad} value={c.ciudad}>
                          {c.ciudad} - {c.departamento}
                        </option>
                      ))
                    )}
                  </select>
                </div>
                <div>
                  <label className="block text-sm text-gray-600 mb-1">Departamento:</label>
                  <p className="font-medium text-gray-800 mt-2">{formData.departamento || "—"}</p>
                </div>
              </div>

              {formData.metodoPago === "contraentrega" && !zoneVerified ? (
                <div className="mb-4">
                  <div className="bg-amber-50 border-2 border-amber-400 rounded-xl p-4 mb-3">
                    <p className="text-amber-800 font-semibold mb-1">
                      ⚠️ Verificacion de zona requerida
                    </p>
                    <p className="text-amber-700 text-sm">
                      Antes de continuar con pago contra entrega, debes verificar que realizamos envios a tu ciudad.
                    </p>
                  </div>
                  {zoneError && (
                    <div className="bg-red-50 border border-red-300 rounded-lg p-3 mb-3">
                      <p className="text-red-700 text-sm font-medium">{zoneError}</p>
                      <p className="text-red-600 text-xs mt-1">Selecciona otra ciudad o cambia el metodo de pago.</p>
                    </div>
                  )}
                  <button
                    onClick={handleVerifyZone}
                    disabled={verifyingZone || !formData.ciudad}
                    className="w-full bg-amber-500 text-white py-3 rounded-full font-semibold hover:bg-amber-600 disabled:bg-gray-300 disabled:text-gray-500 transition-colors"
                  >
                    {verifyingZone ? (
                      <span className="flex items-center justify-center gap-2">
                        <svg className="animate-spin h-4 w-4" viewBox="0 0 24 24">
                          <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" fill="none" />
                          <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        Verificando disponibilidad...
                      </span>
                    ) : "Verificar zona de entrega"}
                  </button>
                </div>
              ) : formData.metodoPago === "contraentrega" && zoneVerified ? (
                <div className="bg-emerald-50 border-2 border-emerald-400 rounded-xl p-4 mb-4">
                  <div className="flex items-center gap-2 text-emerald-700 mb-1">
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span className="font-bold">Zona verificada exitosamente</span>
                  </div>
                  <p className="text-emerald-600 text-sm ml-8">
                    Realizamos envios a <strong>{formData.ciudad}, {formData.departamento}</strong>. 
                    Pago contra entrega disponible.
                  </p>
                  <button
                    onClick={() => { setZoneVerified(false); setZoneError("") }}
                    className="mt-2 text-xs text-emerald-600 underline ml-8 hover:text-emerald-800"
                  >
                    Cambiar ciudad
                  </button>
                </div>
              ) : formData.metodoPago !== "contraentrega" ? (
                <div className="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-4">
                  <p className="text-blue-700 text-sm">
                    💳 Pago con <strong>{formData.metodoPago === "tarjeta" ? "tarjeta de crédito" : "transferencia bancaria"}</strong>. 
                    No requiere verificación de zona.
                  </p>
                </div>
              ) : null}

              <div className="space-y-4">
                <div>
                  <label className="block text-sm text-gray-600 mb-1">Direccion de entrega:</label>
                  <input
                    type="text"
                    value={formData.direccion}
                    onChange={(e) => setFormData({ ...formData, direccion: e.target.value })}
                    className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
                    placeholder="Calle, numero, apto..."
                    required
                  />
                </div>
                <div>
                  <label className="block text-sm text-gray-600 mb-1">Telefono de contacto:</label>
                  <input
                    type="tel"
                    value={formData.telefono}
                    onChange={(e) => setFormData({ ...formData, telefono: e.target.value })}
                    className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
                    placeholder="300 123 4567"
                    required
                  />
                </div>
              </div>
            </div>

            {/* Metodo de pago */}
            <div className="bg-gray-100 rounded-xl p-6">
              <h3 className="font-serif text-lg text-gray-800 uppercase mb-4 text-center">Metodo de pago</h3>

              <div className="space-y-3">
                <label className="flex items-center gap-3 cursor-pointer">
                  <input
                    type="radio"
                    name="metodoPago"
                    value="contraentrega"
                    checked={formData.metodoPago === "contraentrega"}
                    onChange={(e) => setFormData({ ...formData, metodoPago: e.target.value })}
                    className="w-4 h-4 text-gray-800"
                  />
                  <span className="font-medium">Pago contra entrega - Sin costo adicional</span>
                </label>
                <label className="flex items-center gap-3 cursor-pointer">
                  <input
                    type="radio"
                    name="metodoPago"
                    value="tarjeta"
                    checked={formData.metodoPago === "tarjeta"}
                    onChange={(e) => setFormData({ ...formData, metodoPago: e.target.value })}
                    className="w-4 h-4 text-gray-800"
                  />
                  <span>Tarjeta de credito</span>
                </label>
                <label className="flex items-center gap-3 cursor-pointer">
                  <input
                    type="radio"
                    name="metodoPago"
                    value="transferencia"
                    checked={formData.metodoPago === "transferencia"}
                    onChange={(e) => setFormData({ ...formData, metodoPago: e.target.value })}
                    className="w-4 h-4 text-gray-800"
                  />
                  <span>Transferencia bancaria</span>
                </label>
              </div>
            </div>

            {/* Boton continuar */}
            <button
              onClick={handleContinue}
              disabled={
                !formData.direccion || !formData.telefono || processing ||
                kycStatus === "checking" ||
                (formData.metodoPago === "contraentrega" && !zoneVerified)
              }
              className={`w-full py-3 rounded-full font-semibold flex items-center justify-center gap-2 transition-colors ${
                formData.direccion && formData.telefono && !processing &&
                kycStatus !== "checking" &&
                (formData.metodoPago !== "contraentrega" || zoneVerified)
                  ? "bg-teal-500 text-white hover:bg-teal-600"
                  : "bg-gray-300 text-gray-500 cursor-not-allowed"
              }`}
            >
              {processing ? "Procesando..." : kycStatus === "checking" ? "Verificando..." : "Continuar"}
              {!processing && (
                <span className="flex items-center">
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M17 8l4 4m0 0l-4 4m4-4H3" />
                  </svg>
                </span>
              )}
            </button>
            
            {/* Estado de KYC pendiente */}
            {kycStatus === "pending" && (
              <div className="mt-3 bg-amber-50 border-2 border-amber-400 rounded-xl p-4">
                <div className="flex items-start gap-3">
                  <svg className="w-6 h-6 text-amber-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                  </svg>
                  <div>
                    <p className="font-bold text-amber-800">VERIFICACION KYC EN PROCESO</p>
                    <p className="text-amber-700 text-sm mt-1">{kycPendingMsg}</p>
                    <p className="text-amber-600 text-xs mt-2">
                      Recibirás un correo cuando tu verificación sea aprobada. Luego podrás completar esta compra desde la sección "Mis Pedidos" en tu cuenta.
                    </p>
                  </div>
                </div>
              </div>
            )}

            {kycStatus === "checking" && (
              <div className="mt-3 bg-blue-50 border border-blue-200 rounded-xl p-4">
                <div className="flex items-center gap-2">
                  <svg className="animate-spin h-4 w-4 text-blue-500" viewBox="0 0 24 24">
                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" fill="none" />
                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                  </svg>
                  <p className="text-blue-700 text-sm">Verificando estado de seguridad...</p>
                </div>
              </div>
            )}

            {/* Mensajes de validación */}
            {(!formData.direccion || !formData.telefono || (formData.metodoPago === "contraentrega" && !zoneVerified)) && (
              <div className="mt-3 text-sm bg-amber-50 border border-amber-200 p-4 rounded-xl">
                <p className="font-bold text-amber-800 mb-2">Campos pendientes para continuar:</p>
                <ul className="space-y-1.5 text-amber-700">
                  {!formData.direccion && <li className="flex items-center gap-2">📍 <span>Completar dirección de entrega</span></li>}
                  {!formData.telefono && <li className="flex items-center gap-2">📞 <span>Completar teléfono de contacto</span></li>}
                  {formData.metodoPago === "contraentrega" && !zoneVerified && (
                    <li className="flex items-center gap-2">✅ <span><strong>Verificar zona de entrega</strong> — Haz clic en "Verificar zona de entrega" arriba</span></li>
                  )}
                </ul>
              </div>
            )}
          </div>
        </div>
      </main>

      {/* Modal de Autenticación */}
      {showAuthModal && (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
          <div className="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h2 className="font-serif text-xl text-gray-800 mb-4">
              {authMode === "login" ? "Iniciar sesión" : "Crear cuenta"}
            </h2>
            
            {authError && (
              <div className="bg-red-100 text-red-600 p-3 rounded-lg mb-4 text-sm">
                {authError}
              </div>
            )}
            
<form onSubmit={handleAuthSubmit} className="space-y-4">
              {authMode === "registro" && (
                <div>
                  <label className="block text-sm text-gray-600 mb-1">Nombre completo *</label>
                  <input
                    type="text"
                    value={authForm.name}
                    onChange={(e) => setAuthForm({ ...authForm, name: e.target.value })}
                    className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
                    placeholder="Ej: Juan Pérez"
                    required
                    minLength={3}
                  />
                </div>
              )}
              
              <div>
                <label className="block text-sm text-gray-600 mb-1">Correo electrónico *</label>
                <input
                  type="email"
                  value={authForm.email}
                  onChange={(e) => setAuthForm({ ...authForm, email: e.target.value })}
                  className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
                  placeholder="tu@email.com"
                  required
                />
              </div>
              
              <div>
                <label className="block text-sm text-gray-600 mb-1">Contraseña *</label>
                <input
                  type="password"
                  value={authForm.password}
                  onChange={(e) => setAuthForm({ ...authForm, password: e.target.value })}
                  className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
                  placeholder="Mín 8 caracteres, mayúscula, minúscula, número y símbolo"
                  required
                  minLength={8}
                />
                <p className="text-xs text-gray-500 mt-1">Debe tener mayúscula, minúscula, número y símbolo</p>
              </div>

              <button
                type="submit"
                disabled={authLoading}
                className="w-full bg-gold text-white py-3 rounded-full font-semibold hover:bg-gold-dark disabled:opacity-60"
              >
                {authLoading ? "Procesando..." : authMode === "login" ? "Iniciar sesión" : "Registrarse"}
              </button>
            </form>

            <div className="mt-4 text-center">
              {authMode === "login" ? (
                <p className="text-sm text-gray-600">
                  ¿No tienes cuenta?{" "}
                  <button 
                    onClick={() => { setAuthMode("registro"); setAuthError("") }}
                    className="text-gold hover:underline font-medium"
                  >
                    Regístrate aquí
                  </button>
                </p>
              ) : (
                <p className="text-sm text-gray-600">
                  ¿Ya tienes cuenta?{" "}
                  <button 
                    onClick={() => { setAuthMode("login"); setAuthError("") }}
                    className="text-gold hover:underline font-medium"
                  >
                    Inicia sesión
                  </button>
                </p>
              )}
            </div>

            <button
              onClick={() => setShowAuthModal(false)}
              className="mt-4 w-full border border-gray-300 text-gray-700 py-2 rounded-full hover:bg-gray-50"
            >
              Cancelar
            </button>
          </div>
        </div>
      )}

      <ChatButton />
    </div>
  )
}
