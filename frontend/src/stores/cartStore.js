import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export const useCartStore = defineStore(
  'cart',
  () => {
    const items = ref([])
    const specialInstructions = ref('')
    const allergyNotes = ref('')
    const guestCount = ref(1)

    const totalItems = computed(() =>
      items.value.reduce((sum, entry) => sum + entry.quantity, 0)
    )

    const subtotal = computed(() =>
      items.value.reduce((sum, entry) => {
        const modPrice = (entry.selectedModifiers || []).reduce(
          (mSum, mod) => mSum + Number(mod.price || 0),
          0
        )
        return sum + (Number(entry.unitPrice) + modPrice) * entry.quantity
      }, 0)
    )

    function addItem(cartLine) {
      const signature = JSON.stringify({
        menuItemId: cartLine.menuItemId,
        selectedModifiers: cartLine.selectedModifiers || [],
        specialNotes: (cartLine.specialNotes || '').trim(),
      })

      const existing = items.value.find((item) => item.signature === signature)
      if (existing) {
        existing.quantity += cartLine.quantity || 1
      } else {
        items.value.push({
          ...cartLine,
          signature,
          quantity: cartLine.quantity || 1,
        })
      }
    }

    function updateQuantity(signature, quantity) {
      if (quantity <= 0) {
        removeItem(signature)
        return
      }
      const target = items.value.find((item) => item.signature === signature)
      if (target) {
        target.quantity = quantity
      }
    }

    function removeItem(signature) {
      items.value = items.value.filter((item) => item.signature !== signature)
    }

    function clearCart() {
      items.value = []
      specialInstructions.value = ''
      allergyNotes.value = ''
      guestCount.value = 1
    }

    return {
      items,
      specialInstructions,
      allergyNotes,
      guestCount,
      totalItems,
      subtotal,
      addItem,
      updateQuantity,
      removeItem,
      clearCart,
    }
  },
  {
    persist: true,
  }
)
