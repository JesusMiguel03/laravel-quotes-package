export interface Quote {
  id: number
  quote: string
  author: string
}

export interface PaginatedResponse {
  data: Quote[]
  current_page: number
  per_page: number
  total: number
  last_page: number
}
