import { create } from "zustand";
import { persist, createJSONStorage } from "zustand/middleware";
import { Product, CartItem, Tenant, TenantCartGroup } from "@/types";
import { OrderCustomerInfo } from "@/lib/whatsapp";

const FALLBACK_TENANT: Tenant = {
  id: 0,
  name: "Unit TEFA Polinela",
  slug: "unit-tefa-polinela",
  whatsapp_number: "6281234567890",
};

interface CartState {
  items: CartItem[];
  customerInfo: OrderCustomerInfo;
  setCustomerInfo: (info: Partial<OrderCustomerInfo>) => void;
  addToCart: (product: Product, quantity?: number) => { addedQty: number; capped: boolean };
  removeFromCart: (productId: number) => void;
  updateQuantity: (productId: number, quantity: number) => void;
  clearCart: () => void;
  clearTenantItems: (tenantId: number) => void;
  
  // Selectors / Helpers
  getTotalItems: () => number;
  getTotalPrice: () => number;
  getItemQuantity: (productId: number) => number;
  getTenantGroups: () => TenantCartGroup[];
}

export const useCartStore = create<CartState>()(
  persist(
    (set, get) => ({
      items: [],
      customerInfo: {
        customerName: "",
        customerPhone: "",
        deliveryMethod: "Ambil di Unit TEFA (Kampus Polinela)",
        campusLocation: "",
        notes: "",
      },

      setCustomerInfo: (info: Partial<OrderCustomerInfo>) => {
        set((state) => ({
          customerInfo: { ...state.customerInfo, ...info },
        }));
      },

      addToCart: (product: Product, quantity = 1) => {
        const existingItem = get().items.find(
          (item) => item.product.id === product.id
        );
        const currentQty = existingItem ? existingItem.quantity : 0;
        const targetQty = Math.min(currentQty + quantity, product.stock);
        const addedQty = Math.max(0, targetQty - currentQty);
        const capped = currentQty + quantity > product.stock;

        if (addedQty === 0) {
          return { addedQty: 0, capped: true };
        }

        set((state) => {
          const existingIndex = state.items.findIndex(
            (item) => item.product.id === product.id
          );

          if (existingIndex > -1) {
            const updated = [...state.items];
            updated[existingIndex] = {
              ...updated[existingIndex],
              quantity: targetQty,
            };
            return { items: updated };
          }

          return {
            items: [
              ...state.items,
              { product, quantity: targetQty },
            ],
          };
        });

        return { addedQty, capped };
      },

      removeFromCart: (productId: number) => {
        set((state) => ({
          items: state.items.filter((item) => item.product.id !== productId),
        }));
      },

      updateQuantity: (productId: number, quantity: number) => {
        if (quantity <= 0) {
          get().removeFromCart(productId);
          return;
        }

        set((state) => ({
          items: state.items.map((item) => {
            if (item.product.id === productId) {
              return {
                ...item,
                quantity: Math.min(quantity, item.product.stock),
              };
            }
            return item;
          }),
        }));
      },

      clearCart: () => {
        set({ items: [] });
      },

      clearTenantItems: (tenantId: number) => {
        set((state) => ({
          items: state.items.filter((item) => item.product.tenant_id !== tenantId),
        }));
      },

      getTotalItems: () => {
        return get().items.reduce((total, item) => total + item.quantity, 0);
      },

      getTotalPrice: () => {
        return get().items.reduce(
          (total, item) => total + item.product.price * item.quantity,
          0
        );
      },

      getItemQuantity: (productId: number) => {
        return get().items.find((item) => item.product.id === productId)?.quantity ?? 0;
      },

      getTenantGroups: () => {
        const items = get().items;
        const groupsMap = new Map<number, TenantCartGroup>();

        for (const item of items) {
          const tenant = item.product.tenant ?? {
            ...FALLBACK_TENANT,
            id: item.product.tenant_id || 0,
          };

          if (!groupsMap.has(tenant.id)) {
            groupsMap.set(tenant.id, {
              tenant,
              items: [],
              totalPrice: 0,
              totalQuantity: 0,
            });
          }

          const group = groupsMap.get(tenant.id)!;
          group.items.push(item);
          group.totalPrice += item.product.price * item.quantity;
          group.totalQuantity += item.quantity;
        }

        return Array.from(groupsMap.values());
      },
    }),
    {
      name: "tefa-cart-storage",
      storage: createJSONStorage(() => localStorage),
    }
  )
);
