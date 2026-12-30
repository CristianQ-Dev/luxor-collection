import { createContext, useContext, useState, useEffect } from "react"

const CartContext = createContext(null)

export function CartProvider({ children }) {
  const [items, setItems] = useState([])
  const [reservationEnd, setReservationEnd] = useState(null)

  // Calcular tiempo restante de reserva
  const getTimeRemaining = () => {
    if (!reservationEnd) return null
    const diff = reservationEnd - Date.now()
    if (diff <= 0) return null
    return {
      minutes: Math.floor(diff / 60000),
      seconds: Math.floor((diff % 60000) / 1000),
    }
  }

  // Agregar item al carrito
  const addItem = (product, selectedOption, quantity = 1) => {
    const existingIndex = items.findIndex(
      (item) => item.product.id === product.id && item.selectedOption === selectedOption
    )

    if (existingIndex >= 0) {
      setItems((prev) => {
        const updated = [...prev]
        updated[existingIndex] = {
          ...updated[existingIndex],
          quantity: (updated[existingIndex].quantity || 1) + quantity,
        }
        return updated
      })
    } else {
      setItems((prev) => [
        ...prev,
        {
          id: `${product.id}-${selectedOption}-${Date.now()}`,
          product,
          selectedOption,
          quantity,
          addedAt: Date.now(),
        },
      ])
    }

    setReservationEnd(Date.now() + 15 * 60 * 1000)
  }

  // Remover item
  const removeItem = (itemId) => {
    setItems((prev) => prev.filter((item) => item.id !== itemId))
  }

  // Actualizar cantidad de un item
  const updateQuantity = (itemId, newQuantity) => {
    if (newQuantity < 1) return
    setItems((prev) =>
      prev.map((item) =>
        item.id === itemId ? { ...item, quantity: newQuantity } : item
      )
    )
  }

  // Extender reserva 5 minutos
  const extendReservation = () => {
    setReservationEnd((prev) => (prev ? prev + 5 * 60 * 1000 : Date.now() + 5 * 60 * 1000))
  }

  // Limpiar carrito
  const clearCart = () => {
    setItems([])
    setReservationEnd(null)
  }

  // Calcular totales
  const subtotal = items.reduce((sum, item) => sum + item.product.precio * (item.quantity || 1), 0)
  const seguro = Math.round(subtotal * 0.01) // 1% de seguro
  const envio = subtotal > 500000 ? 0 : 15000 // Gratis si > 500k
  const total = subtotal + seguro + envio
  const itemCount = items.reduce((sum, item) => sum + (item.quantity || 1), 0)

  const value = {
    items,
    addItem,
    removeItem,
    updateQuantity,
    extendReservation,
    clearCart,
    getTimeRemaining,
    reservationEnd,
    subtotal,
    seguro,
    envio,
    total,
    itemCount,
  }

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}

export function useCart() {
  const context = useContext(CartContext)
  if (!context) {
    throw new Error("useCart must be used within a CartProvider")
  }
  return context
}
