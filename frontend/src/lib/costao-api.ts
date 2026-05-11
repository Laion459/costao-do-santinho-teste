import axios, { AxiosError } from 'axios'
import type {
  ApiEnvelope,
  ApiPaginated,
  Category,
  CategoryPayload,
  ListQuery,
  Paginated,
  Product,
  ProductPayload,
  ApiValidationError
} from 'src/types/costao'

const baseURL = process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api'

export const costaoApi = axios.create({
  baseURL,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json'
  },
  timeout: 15000
})

export class CostaoApiError extends Error {
  status: number
  validation: Record<string, string[]> | null

  constructor(message: string, status: number, validation: Record<string, string[]> | null = null) {
    super(message)
    this.name = 'CostaoApiError'
    this.status = status
    this.validation = validation
  }
}

function unwrap(error: unknown): never {
  if (error instanceof AxiosError) {
    const status = error.response?.status ?? 0
    const data = error.response?.data as ApiValidationError | undefined
    const message = data?.message ?? error.message ?? 'Erro de rede'
    const validation = data?.errors ?? null
    throw new CostaoApiError(message, status, validation)
  }
  if (error instanceof Error) {
    throw new CostaoApiError(error.message, 0)
  }
  throw new CostaoApiError('Erro desconhecido', 0)
}

function toListParams(query: ListQuery = {}): Record<string, string | number> {
  const params: Record<string, string | number> = {}
  if (query.search) params.search = query.search
  if (query.page !== undefined) params.page = query.page
  if (query.perPage !== undefined) params.per_page = query.perPage

  return params
}

function adaptPaginated<T>(payload: ApiPaginated<T>): Paginated<T> {
  return {
    items: payload.data,
    total: payload.meta.total,
    page: payload.meta.current_page,
    perPage: payload.meta.per_page,
    lastPage: payload.meta.last_page
  }
}

export const categoriesApi = {
  async listAll(search?: string): Promise<Category[]> {
    try {
      const res = await costaoApi.get<ApiEnvelope<Category[]>>('/categories', {
        params: toListParams({ search, perPage: 0 })
      })

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async paginate(query: ListQuery = {}): Promise<Paginated<Category>> {
    try {
      const res = await costaoApi.get<ApiPaginated<Category>>('/categories', {
        params: toListParams(query)
      })

      return adaptPaginated(res.data)
    } catch (e) {
      unwrap(e)
    }
  },

  async get(id: number): Promise<Category> {
    try {
      const res = await costaoApi.get<ApiEnvelope<Category>>(`/categories/${id}`)

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async create(payload: CategoryPayload): Promise<Category> {
    try {
      const res = await costaoApi.post<ApiEnvelope<Category>>('/categories', payload)

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async update(id: number, payload: Partial<CategoryPayload>): Promise<Category> {
    try {
      const res = await costaoApi.put<ApiEnvelope<Category>>(`/categories/${id}`, payload)

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async remove(id: number): Promise<void> {
    try {
      await costaoApi.delete(`/categories/${id}`)
    } catch (e) {
      unwrap(e)
    }
  }
}

export const productsApi = {
  async paginate(query: ListQuery = {}): Promise<Paginated<Product>> {
    try {
      const res = await costaoApi.get<ApiPaginated<Product>>('/products', {
        params: toListParams(query)
      })

      return adaptPaginated(res.data)
    } catch (e) {
      unwrap(e)
    }
  },

  async get(id: number): Promise<Product> {
    try {
      const res = await costaoApi.get<ApiEnvelope<Product>>(`/products/${id}`)

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async create(payload: ProductPayload): Promise<Product> {
    try {
      const res = await costaoApi.post<ApiEnvelope<Product>>('/products', payload)

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async update(id: number, payload: Partial<ProductPayload>): Promise<Product> {
    try {
      const res = await costaoApi.put<ApiEnvelope<Product>>(`/products/${id}`, payload)

      return res.data.data
    } catch (e) {
      unwrap(e)
    }
  },

  async remove(id: number): Promise<void> {
    try {
      await costaoApi.delete(`/products/${id}`)
    } catch (e) {
      unwrap(e)
    }
  }
}

export function formatBRL(value: number): string {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value)
}
