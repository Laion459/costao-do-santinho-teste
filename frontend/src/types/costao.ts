export type ApiEnvelope<T> = {
  data: T
}

export type ApiPaginationMeta = {
  current_page: number
  from: number | null
  last_page: number
  path: string
  per_page: number
  to: number | null
  total: number
}

export type ApiPaginationLinks = {
  first: string | null
  last: string | null
  prev: string | null
  next: string | null
}

export type ApiPaginated<T> = {
  data: T[]
  links: ApiPaginationLinks
  meta: ApiPaginationMeta
}

export type Paginated<T> = {
  items: T[]
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type ApiValidationError = {
  message?: string
  errors?: Record<string, string[]>
}

export type Category = {
  id_categoria_planejamento: number
  nome_categoria: string
}

export type CategoryPayload = {
  nome_categoria: string
}

export type Product = {
  id_produto: number
  id_categoria_produto: number
  nome_produto: string
  valor_produto: number
  data_cadastro: string | null
  category?: Category | null
}

export type ProductPayload = {
  id_categoria_produto: number
  nome_produto: string
  valor_produto: number
}

export type ListQuery = {
  search?: string
  page?: number
  perPage?: number
}
