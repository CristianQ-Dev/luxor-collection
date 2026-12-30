import { useState, useEffect, useRef } from "react"
import { Link, useNavigate } from "react-router-dom"
import { useAuth } from "../contexts/AuthContext.jsx"
import { formatPrice } from "../data/products.js"
import { ordersApi, kycApi, setUser, clientesApi } from "../services/api.js"
import ChatButton from "../components/common/ChatButton.jsx"
import Logo from "../components/brand/Logo.jsx"

// Tabs
const TABS = [
  { id: "pedidos", label: "Mis Pedidos" },
  { id: "documentos", label: "Mis Documentos" },
  { id: "datos", label: "Mis Datos" },
]

// Tab: Mis Pedidos
function TabPedidos({ pedidos = [], loading = false }) {
  if (loading) {
    return (
      <div className="text-center py-8">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-gold mx-auto mb-2"></div>
        <p className="text-gray-600">Cargando pedidos...</p>
      </div>
    )
  }

  return (
    <div className="space-y-4">
      {pedidos.length === 0 ? (
        <div className="text-center py-8 text-gray-600">
          No tienes pedidos aún
        </div>
      ) : (
        pedidos.map((pedido) => (
          <div key={pedido.id} className="bg-cream rounded-xl p-4">
            <div className="flex justify-between items-start mb-2">
              <div>
                <p className="font-semibold text-gray-800">
                  Pedido #{pedido.numero_orden || pedido.id} - {pedido.fecha ? new Date(pedido.fecha).toLocaleDateString("es-CO") : "Sin fecha"}
                </p>
                <p className="text-gray-600 text-sm">{pedido.productos || "Productos"}</p>
                <p className="font-bold text-gray-900">Total: {formatPrice(pedido.total)}</p>
              </div>
              <Link
                to={`/rastrear/${pedido.guia || pedido.guia_transporte || `GUA-${pedido.id}`}`}
                className="text-teal-600 text-sm hover:underline"
              >
                Rastrear
              </Link>
            </div>
          </div>
        ))
      )}
    </div>
  )
}

// Tab: Mis Documentos (gestión de documentos personales: KYC, cédula, pasaporte)
function TabDocumentos() {
  const { user } = useAuth()
  const fileInputRef = useRef(null)
  const [documentos, setDocumentos] = useState([])
  const [loading, setLoading] = useState(true)
  const [uploading, setUploading] = useState(false)
  const [uploadMsg, setUploadMsg] = useState("")
  const [uploadMsgType, setUploadMsgType] = useState("success")
  const [formData, setFormData] = useState({
    tipoDocumento: "CC",
    numeroDocumento: "",
  })
  const [selectedFile, setSelectedFile] = useState(null)
  const [reemplazandoId, setReemplazandoId] = useState(null)
  const replaceInputRef = useRef(null)

  const TIPOS_DOCUMENTO = [
    { value: "CC", label: "Cédula de Ciudadanía" },
    { value: "CE", label: "Cédula de Extranjería" },
    { value: "PA", label: "Pasaporte" },
    { value: "NIT", label: "NIT" },
  ]

  const fetchDocumentos = async () => {
    if (!user?.id) return
    try {
      setLoading(true)
      const data = await kycApi.misDocumentos(user.id)
      setDocumentos(Array.isArray(data) ? data : [])
    } catch (err) {
      console.error("Error cargando documentos:", err)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    fetchDocumentos()
  }, [user?.id])

  const handleFileChange = (e) => {
    setSelectedFile(e.target.files[0])
  }

  const handleUpload = async () => {
    if (!selectedFile || !formData.numeroDocumento.trim()) {
      setUploadMsg("Selecciona un archivo y completa el número de documento")
      setUploadMsgType("error")
      return
    }
    setUploading(true)
    setUploadMsg("")
    try {
      const result = await kycApi.uploadDocumento(
        user.id,
        formData.tipoDocumento,
        formData.numeroDocumento.trim(),
        selectedFile
      )
      if (result.ok || result.kyc_id) {
        setUploadMsg("Documento subido correctamente. Queda pendiente de revisión.")
        setUploadMsgType("success")
        setFormData({ tipoDocumento: "CC", numeroDocumento: "" })
        setSelectedFile(null)
        if (fileInputRef.current) fileInputRef.current.value = ""
        fetchDocumentos()
      } else {
        setUploadMsg(result.error || "Error al subir el documento")
        setUploadMsgType("error")
      }
    } catch (err) {
      setUploadMsg(err.message || "Error al subir el documento")
      setUploadMsgType("error")
    } finally {
      setUploading(false)
    }
  }

  const handleDocumentClick = async (doc) => {
    try {
      const blob = await kycApi.getDocumentoBlob(doc.id)
      const url = URL.createObjectURL(blob)
      window.open(url, "_blank")
      setTimeout(() => URL.revokeObjectURL(url), 60000)
    } catch (err) {
      console.error("Error al abrir el documento:", err)
      setUploadMsg("No se pudo abrir el documento: " + err.message)
      setUploadMsgType("error")
    }
  }

  const handleEliminar = async (doc) => {
    if (!window.confirm(`¿Eliminar documento ${TIPOS_DOCUMENTO.find(t => t.value === doc.tipo_documento)?.label || doc.tipo_documento} N° ${doc.numero_documento}?`)) return
    try {
      await kycApi.eliminarDocumento(doc.id)
      setUploadMsg("Documento eliminado correctamente")
      setUploadMsgType("success")
      fetchDocumentos()
    } catch (err) {
      setUploadMsg("Error al eliminar: " + err.message)
      setUploadMsgType("error")
    }
  }

  const handleReemplazarClick = (docId) => {
    setReemplazandoId(docId)
    setTimeout(() => replaceInputRef.current?.click(), 100)
  }

  const handleReemplazarFile = async (e) => {
    const file = e.target.files?.[0]
    if (!file || !reemplazandoId) return
    try {
      setUploadMsg("Reemplazando documento...")
      setUploadMsgType("success")
      await kycApi.reemplazarDocumento(reemplazandoId, file)
      setUploadMsg("Documento reemplazado correctamente")
      setUploadMsgType("success")
      setReemplazandoId(null)
      fetchDocumentos()
    } catch (err) {
      setUploadMsg("Error al reemplazar: " + err.message)
      setUploadMsgType("error")
    }
    if (e.target) e.target.value = ""
  }

  const getEstadoBadge = (estado) => {
    const styles = {
      aprobado: "bg-green-100 text-green-700",
      rechazado: "bg-red-100 text-red-700",
      en_revision: "bg-yellow-100 text-yellow-700",
      documento_subido: "bg-blue-100 text-blue-700",
      pendiente_documento: "bg-gray-100 text-gray-700",
    }
    const labels = {
      aprobado: "Aprobado",
      rechazado: "Rechazado",
      en_revision: "En Revisión",
      documento_subido: "Documento Subido",
      pendiente_documento: "Pendiente",
    }
    return (
      <span className={`inline-block px-3 py-1 rounded-full text-xs font-medium ${styles[estado] || "bg-gray-100 text-gray-700"}`}>
        {labels[estado] || estado}
      </span>
    )
  }

  const kycAprobado = documentos.some(d => d.estado === "aprobado")

  return (
    <div className="space-y-6">
      {kycAprobado && (
        <div className="bg-emerald-50 border-2 border-emerald-400 rounded-xl p-4">
          <div className="flex items-start gap-3">
            <svg className="w-6 h-6 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
              <p className="font-bold text-emerald-800">VERIFICACION APROBADA</p>
              <p className="text-emerald-700 text-sm mt-1">
                Tu identidad fue verificada exitosamente. Ya puedes completar tus compras superiores a $5.000.000.
              </p>
              <Link
                to="/carrito"
                className="inline-block mt-2 bg-emerald-500 text-white px-5 py-1.5 rounded-full text-sm font-semibold hover:bg-emerald-600 transition-colors"
              >
                Ir al carrito
              </Link>
            </div>
          </div>
        </div>
      )}

      {/* Subir nuevo documento */}
      <div className="bg-white rounded-xl p-6 border border-gray-200">
        <h3 className="font-semibold text-gray-800 mb-4">Subir un documento</h3>

        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm text-gray-600 mb-1">Tipo de documento</label>
              <select
                value={formData.tipoDocumento}
                onChange={(e) => setFormData({ ...formData, tipoDocumento: e.target.value })}
                className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-gold"
              >
                {TIPOS_DOCUMENTO.map(t => (
                  <option key={t.value} value={t.value}>{t.label}</option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-sm text-gray-600 mb-1">Número de documento</label>
              <input
                type="text"
                value={formData.numeroDocumento}
                onChange={(e) => setFormData({ ...formData, numeroDocumento: e.target.value })}
                className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-gold"
                placeholder="Ej: 1234567890"
              />
            </div>
          </div>

          <div>
            <label className="block text-sm text-gray-600 mb-1">Archivo (imagen o PDF, max 5MB)</label>
            <input
              ref={fileInputRef}
              type="file"
              accept="image/*,.pdf"
              onChange={handleFileChange}
              className="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gold file:text-white hover:file:bg-gold-dark"
            />
            {selectedFile && (
              <p className="text-xs text-gray-500 mt-1">Archivo seleccionado: {selectedFile.name}</p>
            )}
          </div>

          {uploadMsg && (
            <div className={`text-sm p-3 rounded-lg ${uploadMsgType === "success" ? "bg-green-50 text-green-700" : "bg-red-50 text-red-700"}`}>
              {uploadMsg}
            </div>
          )}

          <button
            onClick={handleUpload}
            disabled={uploading || !selectedFile}
            className="w-full bg-gold text-white py-2 rounded-full font-semibold hover:bg-gold-dark transition-colors disabled:opacity-60"
          >
            {uploading ? "Subiendo..." : "Subir documento"}
          </button>
        </div>
      </div>

      {/* Lista de documentos subidos */}
      <div className="bg-white rounded-xl border border-gray-200">
        <div className="px-4 py-3 border-b border-gray-200 bg-gray-50">
          <h3 className="font-semibold text-gray-800">Mis documentos ({documentos.length})</h3>
        </div>
        {loading ? (
          <div className="p-6 text-center text-gray-500">Cargando documentos...</div>
        ) : documentos.length === 0 ? (
          <div className="p-6 text-center text-gray-500 text-sm">No has subido documentos aún</div>
        ) : (
          <>
          <input
            ref={replaceInputRef}
            type="file"
            accept="image/*,.pdf"
            onChange={handleReemplazarFile}
            className="hidden"
          />
          <ul className="divide-y divide-gray-100">
            {documentos.map((doc) => (
              <li
                key={doc.id}
                className="px-4 py-3 flex items-center justify-between hover:bg-gold/5 transition-colors group"
              >
                <div
                  onClick={() => handleDocumentClick(doc)}
                  className="flex items-center gap-3 min-w-0 cursor-pointer flex-1"
                >
                  <svg className="w-5 h-5 text-gold shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                  </svg>
                  <div className="min-w-0">
                    <p className="text-sm font-medium text-gray-800 truncate">
                      {TIPOS_DOCUMENTO.find(t => t.value === doc.tipo_documento)?.label || doc.tipo_documento || "Documento"}
                    </p>
                    <p className="text-xs text-gray-500 truncate">
                      N°: {doc.numero_documento || "N/A"} — {doc.creado_en ? new Date(doc.creado_en).toLocaleDateString("es-CO") : ""}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-1 shrink-0">
                  {getEstadoBadge(doc.estado)}
                  <button
                    onClick={(e) => { e.stopPropagation(); handleReemplazarClick(doc.id) }}
                    className="ml-2 p-1.5 rounded-lg text-gray-400 hover:text-gold hover:bg-gold/10 transition-colors"
                    title="Cambiar archivo"
                  >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                  </button>
                  <button
                    onClick={(e) => { e.stopPropagation(); handleEliminar(doc) }}
                    className="p-1.5 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red/10 transition-colors"
                    title="Eliminar documento"
                  >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </li>
            ))}
          </ul>
          </>
        )}
      </div>
    </div>
  )
}

// Tab: Mis Datos
function TabDatos({ userInfo, onUserUpdated }) {
  const [formData, setFormData] = useState({
    nombre: userInfo?.name || userInfo?.nombre || "Usuario",
    email: userInfo?.email || "",
    telefono: userInfo?.telefono || "",
    direccion: userInfo?.direccion || "",
  })
  const [saving, setSaving] = useState(false)
  const [message, setMessage] = useState("")

  const handleSave = async () => {
    setSaving(true)
    setMessage("")
    try {
      await clientesApi.miPerfil(formData)
      const updatedUser = { ...userInfo, ...formData, name: formData.nombre }
      setUser(updatedUser)
      onUserUpdated?.(updatedUser)
      setMessage("Datos guardados correctamente.")
    } catch (error) {
      setMessage(error.message || "No se pudieron guardar los datos.")
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="space-y-4">
      <div>
        <label className="block text-sm text-gray-600 mb-1">Nombre completo</label>
        <input
          type="text"
          value={formData.nombre}
          onChange={(e) => setFormData({ ...formData, nombre: e.target.value })}
          className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
        />
      </div>
      <div>
        <label className="block text-sm text-gray-600 mb-1">Email</label>
        <input
          type="email"
          value={formData.email}
          disabled
          className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold bg-gray-50"
        />
        <p className="text-xs text-gray-500 mt-1">El email no se puede cambiar</p>
      </div>
      <div>
        <label className="block text-sm text-gray-600 mb-1">Teléfono</label>
        <input
          type="tel"
          value={formData.telefono}
          onChange={(e) => setFormData({ ...formData, telefono: e.target.value })}
          className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
        />
      </div>
      <div>
        <label className="block text-sm text-gray-600 mb-1">Dirección</label>
        <input
          type="text"
          value={formData.direccion}
          onChange={(e) => setFormData({ ...formData, direccion: e.target.value })}
          className="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-gold"
        />
      </div>
      <button
        onClick={handleSave}
        disabled={saving}
        className="w-full bg-gold text-white py-3 rounded-full font-semibold hover:bg-gold-dark transition-colors mt-4 disabled:opacity-60"
      >
        {saving ? "Guardando..." : "Guardar cambios"}
      </button>
      {message && <p className="text-sm text-gray-600 text-center">{message}</p>}
    </div>
  )
}

export default function AccountPage() {
  const navigate = useNavigate()
  const { user, logout } = useAuth()
  const [localUser, setLocalUser] = useState(user)
  const [activeTab, setActiveTab] = useState("pedidos")
  const [pedidos, setPedidos] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    if (!user) {
      navigate("/login", { state: { from: location } })
      return
    }

    const fetchPedidos = async () => {
      try {
        setLoading(true)
        const data = await ordersApi.list(user.id)
        if (data) {
          setPedidos(Array.isArray(data) ? data : [])
        }
      } catch (err) {
        console.error("Error cargando pedidos:", err)
      } finally {
        setLoading(false)
      }
    }

    setLocalUser(user)
    fetchPedidos()
  }, [user, navigate])

  const handleLogout = async () => {
    await logout()
    navigate("/")
  }

  if (!user) {
    return null
  }

  return (
    <div className="min-h-screen bg-background">
      {/* Header */}
      <header className="bg-white border-b border-gray-200 px-4 py-4">
        <div className="max-w-4xl mx-auto flex items-center justify-between">
          <div className="flex items-center gap-3">
            <Link to="/">
              <Logo size={48} />
            </Link>
            <div>
              <h1 className="font-serif text-xl text-gray-800 underline decoration-gold">Mi cuenta</h1>
              <p className="text-sm text-gray-600">{localUser?.email}</p>
            </div>
          </div>
          <div className="flex items-center gap-3">
            <button
              onClick={handleLogout}
              className="bg-orange-400 text-white px-4 py-1.5 rounded-full text-sm font-semibold hover:bg-orange-500 transition-colors"
            >
              Cerrar sesión
            </button>
            <svg className="w-7 h-7 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
          </div>
        </div>
      </header>

      <main className="max-w-4xl mx-auto px-4 py-6">
        {/* Tabs */}
        <div className="flex gap-2 mb-6">
          {TABS.map((tab) => (
            <button
              key={tab.id}
              onClick={() => setActiveTab(tab.id)}
              className={`px-4 py-2 rounded-full text-sm font-medium transition-colors ${
                activeTab === tab.id
                  ? "bg-gray-200 text-gray-800 border-2 border-gray-800"
                  : "bg-white text-gray-600 border border-gray-200 hover:bg-gray-50"
              }`}
            >
              {tab.label}
            </button>
          ))}
        </div>

        {/* Content */}
        {activeTab === "pedidos" && <TabPedidos pedidos={pedidos} loading={loading} />}
        {activeTab === "documentos" && <TabDocumentos />}
        {activeTab === "datos" && <TabDatos userInfo={localUser || user} onUserUpdated={setLocalUser} />}
      </main>

      <ChatButton />
    </div>
  )
}
