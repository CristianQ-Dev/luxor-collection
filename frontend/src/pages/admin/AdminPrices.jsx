import { useState, useEffect } from "react"
import { formatPrice } from "../../data/products.js"
import { adminPricesApi, productsApi } from "../../services/api.js"

export default function AdminPrices() {
  const [loading, setLoading] = useState(true)
  const [estado, setEstado] = useState(null)
  const [productos, setProductos] = useState([])
  const [historial, setHistorial] = useState([])
  const [trm, setTrm] = useState("")
  const [oro, setOro] = useState("")
  const [margen, setMargen] = useState("")
  const [toast, setToast] = useState(null)

  const showToast = (msg, tipo = "success") => {
    setToast({ msg, tipo })
    setTimeout(() => setToast(null), 4000)
  }

  useEffect(() => {
    const fetchData = async () => {
      try {
        setLoading(true)
        const [e, pd, h] = await Promise.all([
          adminPricesApi.getEstado(),
          productsApi.list({ perPage: 1000 }),
          adminPricesApi.getHistorial(),
        ])
        setEstado(e)
        setTrm(e.trm?.toString() || "")
        setOro(e.oro?.toString() || "")
        setMargen(e.margen?.toString() || "")
        setProductos(pd.items || [])
        setHistorial(h)
      } catch (err) {
        console.error("Error cargando datos de precios:", err)
        showToast("Error al cargar datos: " + (err.message || ""), "error")
      } finally {
        setLoading(false)
      }
    }
    fetchData()
  }, [])

  const trmNum = parseFloat(trm) || estado?.trm || 0
  const oroNum = parseFloat(oro) || estado?.oro || 0
  const margenNum = parseFloat(margen) || estado?.margen || 1

  const simularPrecio = (producto) => {
    const peso = producto.peso || 0
    if (!peso || !oroNum || !trmNum) return null
    const precioOroCOP = oroNum * trmNum
    const costBase = peso * precioOroCOP
    return costBase * margenNum
  }

  const handleAplicar = async () => {
    try {
      await adminPricesApi.actualizar({ trm: trmNum, oro: oroNum, margen: margenNum })
      showToast("Precios actualizados exitosamente")
      const e = await adminPricesApi.getEstado()
      setEstado(e)
      setTrm(e.trm?.toString() || "")
      setOro(e.oro?.toString() || "")
      setMargen(e.margen?.toString() || "")
    } catch (err) {
      showToast("Error: " + (err.message || "Intente de nuevo"), "error")
    }
  }

  const handleCancelar = () => {
    setTrm(estado?.trm?.toString() || "")
    setOro(estado?.oro?.toString() || "")
    setMargen(estado?.margen?.toString() || "")
  }

  const cambiosPendientes =
    trm !== (estado?.trm?.toString() || "") ||
    oro !== (estado?.oro?.toString() || "") ||
    margen !== (estado?.margen?.toString() || "")

  if (loading) {
    return (
      <div className="flex items-center justify-center p-12">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-2 border-gold/30 border-t-gold mx-auto mb-4" />
          <p className="text-ink-soft">Cargando datos de precios...</p>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {toast && (
        <div className={`fixed top-4 right-4 z-50 px-6 py-3 rounded-xl shadow-lg text-sm font-medium animate-slide-in ${
          toast.tipo === "error" ? "bg-red-600 text-white" : "bg-emerald-600 text-white"
        }`}>
          {toast.msg}
        </div>
      )}

      {/* Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
          <h1 className="text-2xl font-bold text-ink">Actualización de Precios</h1>
          <p className="text-sm text-ink-soft mt-0.5">TRM, precio del oro y márgenes</p>
        </div>
        {cambiosPendientes && (
          <span className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-100 text-amber-800 rounded-xl text-xs font-medium">
            <span className="w-2 h-2 rounded-full bg-amber-500 animate-pulse" />
            Cambios sin aplicar
          </span>
        )}
      </div>

      {/* Current values summary */}
      <div className="grid grid-cols-3 gap-4">
        <div className="bg-gradient-to-br from-ink to-gray-900 rounded-2xl p-5 text-white">
          <p className="text-xs font-medium uppercase tracking-wider text-gray-400">TRM actual</p>
          <p className="text-2xl font-bold mt-1">$ {Number(estado?.trm || 0).toLocaleString("es-CO")}</p>
          <p className="text-[11px] text-gray-400 mt-1">Peso colombiano por USD</p>
        </div>
        <div className="bg-gradient-to-br from-ink to-gray-900 rounded-2xl p-5 text-white">
          <p className="text-xs font-medium uppercase tracking-wider text-gray-400">Oro / gramo</p>
          <p className="text-2xl font-bold mt-1">USD {Number(estado?.oro || 0).toLocaleString("es-CO", { minimumFractionDigits: 2 })}</p>
          <p className="text-[11px] text-gray-400 mt-1">Precio internacional</p>
        </div>
        <div className="bg-gradient-to-br from-ink to-gray-900 rounded-2xl p-5 text-white">
          <p className="text-xs font-medium uppercase tracking-wider text-gray-400">Margen</p>
          <p className="text-2xl font-bold mt-1">{Number(estado?.margen || 1).toFixed(2)}x</p>
          <p className="text-[11px] text-gray-400 mt-1">Multiplicador sobre costo</p>
        </div>
      </div>

      {/* Price config form */}
      <div className="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div className="px-5 py-4 border-b border-gray-200">
          <div className="flex items-center gap-2.5">
            <div className="p-1.5 rounded-lg bg-gold/10 text-gold-dark">
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <h3 className="font-semibold text-ink">Configurar valores</h3>
          </div>
        </div>
        <div className="p-5">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
              <label className="block text-sm font-medium text-ink-soft mb-1.5">TRM (COP/USD)</label>
              <div className="relative">
                <span className="absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-sm">$</span>
                <input
                  type="number"
                  value={trm}
                  onChange={(e) => setTrm(e.target.value)}
                  className="w-full border border-gray-300 rounded-xl pl-8 pr-3 py-2.5 text-sm focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold/30"
                  step="0.01"
                />
              </div>
              {trm && estado?.trm && (
                <p className={`text-[11px] mt-1 ${parseFloat(trm) !== estado.trm ? "text-amber-600" : "text-emerald-600"}`}>
                  {parseFloat(trm) !== estado.trm
                    ? `${parseFloat(trm) > estado.trm ? "↑" : "↓"} ${Math.abs(((parseFloat(trm) - estado.trm) / estado.trm) * 100).toFixed(2)}% vs actual`
                    : "Sin cambios"}
                </p>
              )}
            </div>
            <div>
              <label className="block text-sm font-medium text-ink-soft mb-1.5">Oro (USD/gramo)</label>
              <div className="relative">
                <span className="absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-sm">$</span>
                <input
                  type="number"
                  value={oro}
                  onChange={(e) => setOro(e.target.value)}
                  className="w-full border border-gray-300 rounded-xl pl-8 pr-3 py-2.5 text-sm focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold/30"
                  step="0.01"
                />
              </div>
              {oro && estado?.oro && (
                <p className={`text-[11px] mt-1 ${parseFloat(oro) !== estado.oro ? "text-amber-600" : "text-emerald-600"}`}>
                  {parseFloat(oro) !== estado.oro
                    ? `${parseFloat(oro) > estado.oro ? "↑" : "↓"} ${Math.abs(((parseFloat(oro) - estado.oro) / estado.oro) * 100).toFixed(2)}% vs actual`
                    : "Sin cambios"}
                </p>
              )}
            </div>
            <div>
              <label className="block text-sm font-medium text-ink-soft mb-1.5">Margen de ganancia</label>
              <input
                type="number"
                value={margen}
                onChange={(e) => setMargen(e.target.value)}
                className="w-full border border-gray-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-gold focus:ring-1 focus:ring-gold/30"
                step="0.01"
                min="1"
              />
              {margen && (
                <p className="text-[11px] mt-1 text-ink-muted">
                  {(parseFloat(margen) * 100 - 100).toFixed(0)}% sobre el costo en oro
                </p>
              )}
            </div>
          </div>

          <div className="flex items-center gap-3 mt-6 pt-5 border-t border-gray-100">
            <button
              onClick={handleAplicar}
              className="px-6 py-2.5 bg-gold text-white rounded-xl text-sm font-medium hover:bg-gold-dark transition-colors disabled:opacity-50"
              disabled={!cambiosPendientes}
            >
              Aplicar cambios
            </button>
            <button
              onClick={handleCancelar}
              className="px-6 py-2.5 border border-gray-300 text-ink-soft rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors disabled:opacity-50"
              disabled={!cambiosPendientes}
            >
              Restaurar valores
            </button>
          </div>
        </div>
      </div>

      {/* Simulation table */}
      <div className="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div className="flex items-center justify-between px-5 py-4 border-b border-gray-200">
          <div className="flex items-center gap-2.5">
            <div className="p-1.5 rounded-lg bg-gold/10 text-gold-dark">
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
              </svg>
            </div>
            <h3 className="font-semibold text-ink text-sm">Simulación de precios</h3>
            <span className="text-[11px] text-ink-muted">{productos.length} productos</span>
          </div>
          {cambiosPendientes && (
            <span className="text-[11px] text-amber-600 font-medium">Mostrando precios simulados</span>
          )}
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-gray-100">
                <th className="px-5 py-3 text-left font-semibold text-ink-soft text-[11px] uppercase tracking-wider">Producto</th>
                <th className="px-5 py-3 text-left font-semibold text-ink-soft text-[11px] uppercase tracking-wider">SKU</th>
                <th className="px-5 py-3 text-right font-semibold text-ink-soft text-[11px] uppercase tracking-wider">Peso</th>
                <th className="px-5 py-3 text-right font-semibold text-ink-soft text-[11px] uppercase tracking-wider">Precio actual</th>
                <th className="px-5 py-3 text-right font-semibold text-ink-soft text-[11px] uppercase tracking-wider">Precio simulado</th>
                <th className="px-5 py-3 text-right font-semibold text-ink-soft text-[11px] uppercase tracking-wider">Diferencia</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {productos.length === 0 ? (
                <tr>
                  <td colSpan={6} className="px-5 py-8 text-center text-ink-soft text-sm">No hay productos disponibles</td>
                </tr>
              ) : (
                productos.slice(0, 10).map((p, i) => {
                  const simulado = simularPrecio(p)
                  const actual = p.precio || 0
                  const diff = simulado ? simulado - actual : 0
                  return (
                    <tr key={p.sku || i} className="hover:bg-gray-50 transition-colors">
                      <td className="px-5 py-3 text-ink font-medium">{p.nombre}</td>
                      <td className="px-5 py-3 text-ink-soft">{p.sku}</td>
                      <td className="px-5 py-3 text-right text-ink-soft">{p.peso ? `${p.peso}g` : "—"}</td>
                      <td className="px-5 py-3 text-right text-ink">{formatPrice(actual)}</td>
                      <td className="px-5 py-3 text-right">
                        {simulado ? (
                          <span className={cambiosPendientes ? "text-gold-dark font-semibold" : "text-ink"}>
                            {formatPrice(simulado)}
                          </span>
                        ) : (
                          <span className="text-ink-muted">—</span>
                        )}
                      </td>
                      <td className="px-5 py-3 text-right">
                        {simulado ? (
                          <span className={`inline-flex items-center gap-1 text-xs font-medium ${
                            diff > 0 ? "text-amber-600" : diff < 0 ? "text-red-600" : "text-emerald-600"
                          }`}>
                            {diff > 0 ? "↑" : diff < 0 ? "↓" : "—"}
                            {diff !== 0 ? formatPrice(Math.abs(diff)) : "$0"}
                          </span>
                        ) : (
                          <span className="text-ink-muted">—</span>
                        )}
                      </td>
                    </tr>
                  )
                })
              )}
            </tbody>
          </table>
          {productos.length > 10 && (
            <p className="text-xs text-ink-muted px-5 py-3 border-t border-gray-100">
              Mostrando 10 de {productos.length} productos
            </p>
          )}
        </div>
      </div>

      {/* Historial */}
      <div className="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div className="flex items-center justify-between px-5 py-4 border-b border-gray-200">
          <div className="flex items-center gap-2.5">
            <div className="p-1.5 rounded-lg bg-gold/10 text-gold-dark">
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <h3 className="font-semibold text-ink text-sm">Historial de cambios</h3>
          </div>
        </div>
        <div className="p-5">
          {historial.length === 0 ? (
            <div className="flex flex-col items-center justify-center py-8 text-ink-muted">
              <svg className="w-8 h-8 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <p className="text-sm">No hay historial de cambios</p>
            </div>
          ) : (
            <div className="space-y-2">
              {historial.map((item, i) => (
                <div key={i} className="flex items-center gap-3 text-sm bg-gray-50 rounded-xl px-4 py-3">
                  <div className="p-1.5 rounded-lg bg-emerald-100 text-emerald-700">
                    <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                    </svg>
                  </div>
                  <span className="text-ink-soft text-xs font-mono">{item.fecha}</span>
                  <span className="text-gray-300">|</span>
                  <span className="text-ink font-medium">TRM $ {Number(item.trm || 0).toLocaleString("es-CO")}</span>
                  <span className="text-gray-300">|</span>
                  <span className="text-ink-soft">Oro USD {Number(item.oro || 0).toFixed(2)}</span>
                  <span className="text-gray-300">|</span>
                  <span className="text-ink-soft">{item.productos_actualizados || item.productos || 0} productos</span>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
