import { useEffect, useState } from "react"
import { adminOrdersApi } from "../../services/api.js"
import { formatPrice } from "../../data/products.js"

const ESTADOS_VALIDOS = ["confirmado", "en_preparacion", "en_transito", "entregado"]

function transicionValida(desde, hacia) {
  const idxDesde = ESTADOS_VALIDOS.indexOf(desde)
  const idxHacia = ESTADOS_VALIDOS.indexOf(hacia)
  if (idxDesde === -1) return true
  return idxHacia >= idxDesde
}

export default function AdminOrders() {
  const [ordenes, setOrdenes] = useState([])
  const [loading, setLoading] = useState(true)
  const [selectedOrder, setSelectedOrder] = useState(null)
  const [filterEstado, setFilterEstado] = useState("todos")
  const [guiaInput, setGuiaInput] = useState("")

  // Auto-generar número de guía cuando se selecciona una orden en preparación
  useEffect(() => {
    if (selectedOrder?.estado === "en_preparacion") {
      const guiaSugerida = selectedOrder.guia_transporte || `GUA-${selectedOrder.id}`
      setGuiaInput(guiaSugerida)
    }
  }, [selectedOrder])

  useEffect(() => {
    const fetchOrdenes = async () => {
      try {
        setLoading(true)
        const data = await adminOrdersApi.list()
        if (data && data.items && Array.isArray(data.items)) {
          setOrdenes(data.items)
          if (data.items.length > 0) {
            setSelectedOrder(data.items[0])
          }
        }
      } catch (err) {
        console.error("Error cargando órdenes:", err)
      } finally {
        setLoading(false)
      }
    }

    fetchOrdenes()
  }, [])

  const filteredOrdenes = filterEstado === "todos" 
    ? ordenes 
    : ordenes.filter(o => o.estado === filterEstado)

  const handleChangeEstado = async (nuevoEstado) => {
    if (!selectedOrder) return

    if (!transicionValida(selectedOrder.estado, nuevoEstado)) {
      alert(`No puedes cambiar de "${selectedOrder.estado}" a "${nuevoEstado}". Los estados deben seguir el orden: confirmado → en_preparacion → en_transito → entregado`)
      return
    }

    const guia = nuevoEstado === "en_transito" ? guiaInput.trim() : null
    if (nuevoEstado === "en_transito" && !guia) {
      alert("Debes ingresar un número de guía de transporte antes de marcar como en tránsito")
      return
    }

    try {
      await adminOrdersApi.updateEstado(selectedOrder.id, nuevoEstado, guia)
      
      const updated = { ...selectedOrder, estado: nuevoEstado }
      if (guia) updated.guia_transporte = guia
      setSelectedOrder(updated)
      setOrdenes(ordenes.map(o => o.id === selectedOrder.id ? updated : o))
      setGuiaInput("")
      
      alert(`Orden #${selectedOrder.id} actualizada a estado: ${nuevoEstado}`)
    } catch (err) {
      console.error("Error actualizando orden:", err)
      alert("Error al actualizar la orden: " + (err.message || "Intenta de nuevo"))
    }
  }

  return (
    <div className="space-y-6">
      {/* Filtros */}
      <div className="flex gap-2">
        {["todos", "confirmado", "en_preparacion", "en_transito", "entregado"].map((estado) => (
          <button
            key={estado}
            onClick={() => setFilterEstado(estado)}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
              filterEstado === estado
                ? "bg-blue-600 text-white"
                : "bg-white text-gray-700 border border-gray-300 hover:bg-gray-50"
            }`}
          >
            {estado === "todos" ? "Todas" : estado.replace("_", " ").toUpperCase()}
          </button>
        ))}
      </div>

      <div className="grid grid-cols-3 gap-6">
        {/* Lista de órdenes */}
        <div className="col-span-1">
          <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div className="px-4 py-3 border-b border-gray-200 bg-gray-50">
              <h3 className="font-semibold text-gray-800">Órdenes ({filteredOrdenes.length})</h3>
            </div>
            <div className="max-h-[600px] overflow-y-auto">
              {loading ? (
                <div className="p-4 text-center text-gray-500">Cargando...</div>
              ) : filteredOrdenes.length === 0 ? (
                <div className="p-4 text-center text-gray-500 text-sm">No hay órdenes</div>
              ) : (
                <ul className="divide-y divide-gray-100">
                  {filteredOrdenes.map((orden) => (
                    <li key={orden.id}>
                      <button
                        onClick={() => setSelectedOrder(orden)}
                        className={`w-full text-left px-4 py-3 hover:bg-gray-50 transition-colors ${
                          selectedOrder?.id === orden.id ? "bg-blue-50 border-l-2 border-l-blue-600" : ""
                        }`}
                      >
                        <p className="font-medium text-sm text-gray-800">#{orden.id}</p>
                        <p className="text-xs text-gray-500">{orden.cliente || "Cliente"}</p>
                        <span className={`inline-block text-xs px-2 py-1 rounded mt-1 ${
                          orden.estado === "entregado" ? "bg-green-100 text-green-700" :
                          orden.estado === "en_transito" ? "bg-blue-100 text-blue-700" :
                          orden.estado === "en_preparacion" ? "bg-yellow-100 text-yellow-700" :
                          "bg-gray-100 text-gray-700"
                        }`}>
                          {orden.estado?.replace("_", " ").toUpperCase()}
                        </span>
                      </button>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </div>

        {/* Detalle de orden seleccionada */}
        <div className="col-span-2">
          {selectedOrder ? (
            <div className="bg-white rounded-xl border border-gray-200 p-6 space-y-6">
              <div>
                <h2 className="text-xl font-semibold text-gray-800 mb-2">
                  Orden #{selectedOrder.id}
                </h2>
                <p className="text-gray-600">Cliente: {selectedOrder.cliente || selectedOrder.nombre || "N/A"}</p>
                {selectedOrder.email && <p className="text-gray-600">Email: {selectedOrder.email}</p>}
                {selectedOrder.telefono && <p className="text-gray-600">Teléfono: {selectedOrder.telefono}</p>}
              </div>

              {/* Productos en la orden */}
              {selectedOrder.items && selectedOrder.items.length > 0 && (
                <div>
                  <h3 className="font-semibold text-gray-800 mb-3">Productos</h3>
                  <div className="space-y-2 bg-gray-50 p-4 rounded-lg">
                    {selectedOrder.items.map((item, i) => (
                      <div key={i} className="flex justify-between text-sm">
                        <span>{item.nombre || "Producto"} x {item.cantidad || 1}</span>
                        <span className="font-medium">{formatPrice(item.precio * (item.cantidad || 1))}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {/* Estado y acciones */}
              <div className="border-t border-gray-200 pt-4">
                <h3 className="font-semibold text-gray-800 mb-3">Cambiar Estado</h3>
                <div className="flex flex-wrap gap-2 mb-3">
                  {ESTADOS_VALIDOS.map((estado) => {
                    const disabled = !transicionValida(selectedOrder.estado, estado) || selectedOrder.estado === estado
                    return (
                      <button
                        key={estado}
                        onClick={() => handleChangeEstado(estado)}
                        disabled={disabled}
                        className={`px-3 py-2 text-sm rounded-lg transition-colors ${
                          selectedOrder.estado === estado
                            ? "bg-blue-600 text-white"
                            : disabled
                            ? "bg-gray-100 text-gray-400 cursor-not-allowed"
                            : "bg-gray-200 text-gray-700 hover:bg-gray-300"
                        }`}
                      >
                        {estado.replace("_", " ").toUpperCase()}
                      </button>
                    )
                  })}
                </div>
                {selectedOrder.estado === "en_preparacion" && (
                  <div>
                    <label className="block text-sm text-gray-600 mb-1">Número de Guía de Transporte</label>
                    <div className="flex gap-2">
                      <input
                        type="text"
                        value={guiaInput}
                        onChange={(e) => setGuiaInput(e.target.value)}
                        placeholder="Ej: GUA-12345"
                        className="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-600"
                      />
                    </div>
                    <p className="text-xs text-gray-400 mt-1">
                      Se auto-generó <strong>{guiaInput || "—"}</strong>. Puedes cambiarlo si tienes una guía real de la transportadora.
                    </p>
                  </div>
                )}
              </div>

              {/* Total */}
              {selectedOrder.total && (
                <div className="bg-blue-50 p-4 rounded-lg border border-blue-200">
                  <p className="text-sm text-gray-600">Total de la orden:</p>
                  <p className="text-2xl font-bold text-blue-600">{formatPrice(selectedOrder.total)}</p>
                </div>
              )}
            </div>
          ) : (
            <div className="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-500">
              Selecciona una orden para ver detalles
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
