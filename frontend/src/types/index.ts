export interface Tenant {
  id: number;
  name: string;
  slug: string;
  whatsapp_number?: string;
  whatsapp?: string; // backwards compatibility
  logo_url?: string | null;
  description?: string | null;
  wa_message_template?: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  image_url?: string | null;
  products_count?: number;
  created_at?: string;
  updated_at?: string;
}

export interface Product {
  id: number;
  tenant_id: number;
  category_id: number;
  name: string;
  slug: string;
  description?: string | null;
  price: number;
  price_formatted?: string;
  stock: number;
  unit?: string;
  is_available?: boolean;
  image_url?: string | null;
  tenant?: Tenant;
  category?: Category;
  created_at?: string;
  updated_at?: string;
}

export interface CartItem {
  product: Product;
  quantity: number;
}

export interface TenantCartGroup {
  tenant: Tenant;
  items: CartItem[];
  totalPrice: number;
  totalQuantity: number;
}

export interface PaginatedMeta {
  current_page: number;
  from: number | null;
  last_page: number;
  links: {
    url: string | null;
    label: string;
    active: boolean;
  }[];
  path: string;
  per_page: number;
  to: number | null;
  total: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  links?: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
  meta?: PaginatedMeta;
}

export interface ApiResponse<T> {
  data: T;
  message?: string;
}
