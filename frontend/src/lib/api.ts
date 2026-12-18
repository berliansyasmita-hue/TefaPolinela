import api from "./axios";
import { Product, Category, Tenant, PaginatedResponse, ApiResponse } from "@/types";

export interface GetProductsParams {
  category?: string;
  tenant?: string;
  search?: string;
  page?: number;
}

export const getProducts = async (params?: GetProductsParams): Promise<PaginatedResponse<Product>> => {
  const response = await api.get<PaginatedResponse<Product>>("/products", { params });
  return response.data;
};

export const getProductBySlug = async (slug: string): Promise<Product> => {
  const response = await api.get<ApiResponse<Product>>(`/products/${slug}`);
  return response.data.data;
};

export const getCategories = async (): Promise<Category[]> => {
  const response = await api.get<ApiResponse<Category[]>>("/categories");
  return response.data.data;
};

export const getCategoryBySlug = async (slug: string): Promise<Category> => {
  const response = await api.get<ApiResponse<Category>>(`/categories/${slug}`);
  return response.data.data;
};

export const getTenants = async (): Promise<Tenant[]> => {
  const response = await api.get<ApiResponse<Tenant[]>>("/tenants");
  return response.data.data;
};

export const getTenantBySlug = async (slug: string): Promise<Tenant> => {
  const response = await api.get<ApiResponse<Tenant>>(`/tenants/${slug}`);
  return response.data.data;
};
