import { ref } from "vue"
import type { Quote, PaginatedResponse } from "../types/quote"

interface ErrorInfo {
  message: string
  type: "rate_limit" | "general" | "network"
  retryAfter?: number
  countdown?: number
}

export function useQuotes() {
  const quotes = ref<Quote[]>([])
  const currentQuote = ref<Quote | null>(null)
  const loading = ref(false)
  const error = ref<ErrorInfo | null>(null)

  const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    perPage: 10,
    total: 0,
  })

  // Cache for storing ETags and responses
  const cache = new Map<
    string,
    { data: any; etag: string; timestamp: number }
  >()

  // Rate limit countdown timer
  let countdownInterval: ReturnType<typeof setInterval> | null = null

  // Start countdown for rate limit
  const startRateLimitCountdown = (seconds: number) => {
    if (countdownInterval) {
      clearInterval(countdownInterval)
    }

    error.value = {
      message: `Rate limit exceeded.`,
      type: "rate_limit",
      retryAfter: seconds,
      countdown: seconds,
    }

    countdownInterval = setInterval(() => {
      if (
        error.value &&
        error.value.type === "rate_limit" &&
        error.value.countdown !== undefined
      ) {
        error.value.countdown--
        error.value.message = `Rate limit exceeded.`

        if (error.value.countdown <= 0) {
          clearInterval(countdownInterval!)
          error.value = null
        }
      }
    }, 1000)
  }

  const fetchQuotes = async (page = 1, append = false) => {
    loading.value = true
    error.value = null

    try {
      const cacheKey = `quotes_page_${page}`
      const cached = cache.get(cacheKey)

      // Check if we have a fresh cached response
      if (cached && Date.now() - cached.timestamp < 300000) {
        // 5 minutes
        const data = cached.data
        if (append) {
          quotes.value = [...quotes.value, ...data.data]
        } else {
          quotes.value = data.data
        }

        pagination.value = {
          currentPage: data.current_page,
          lastPage: data.last_page,
          perPage: data.per_page,
          total: data.total,
        }
        return
      }

      const response = await fetch(`/api/quotes?page=${page}`, {
        headers: {
          "Cache-Control": "max-age=0",
          "If-None-Match": cached?.etag || "",
        },
      })

      // Handle 304 Not Modified
      if (response.status === 304 && cached) {
        const data = cached.data
        if (append) {
          quotes.value = [...quotes.value, ...data.data]
        } else {
          quotes.value = data.data
        }

        pagination.value = {
          currentPage: data.current_page,
          lastPage: data.last_page,
          perPage: data.per_page,
          total: data.total,
        }
        return
      }

      if (!response.ok) {
        if (response.status === 429) {
          const retryAfter = parseInt(
            response.headers.get("Retry-After") || "30",
          )
          startRateLimitCountdown(retryAfter)
          error.value = {
            message: `Rate limit exceeded.`,
            type: "rate_limit",
            retryAfter,
            countdown: retryAfter,
          }
          return
        }
        throw new Error(`HTTP ${response.status}`)
      }

      const data: PaginatedResponse = await response.json()
      const etag = response.headers.get("ETag")?.replace(/"/g, "") || ""

      // Cache the response
      cache.set(cacheKey, {
        data,
        etag,
        timestamp: Date.now(),
      })

      if (append) {
        quotes.value = [...quotes.value, ...data.data]
      } else {
        quotes.value = data.data
      }

      pagination.value = {
        currentPage: data.current_page,
        lastPage: data.last_page,
        perPage: data.per_page,
        total: data.total,
      }
    } catch (e: any) {
      console.error("Fetch quotes error:", e)

      // Handle different error types
      if (e.message?.includes("Failed to fetch")) {
        error.value = {
          message: "Network error. Please check your connection.",
          type: "network",
        }
      } else {
        error.value = {
          message: "Failed to fetch quotes. Please try again.",
          type: "general",
        }
      }
    } finally {
      loading.value = false
    }
  }

  const fetchQuoteById = async (id: number): Promise<void> => {
    loading.value = true
    error.value = null

    try {
      const cacheKey = `quote_${id}`
      const cached = cache.get(cacheKey)

      // Check if we have a fresh cached response
      if (cached && Date.now() - cached.timestamp < 300000) {
        // 5 minutes
        currentQuote.value = cached.data
        return
      }

      const response = await fetch(`/api/quotes/${id}`, {
        headers: {
          "Cache-Control": "max-age=0",
          "If-None-Match": cached?.etag || "",
        },
      })

      // Handle 304 Not Modified
      if (response.status === 304 && cached) {
        currentQuote.value = cached.data
        return
      }

      if (!response.ok) {
        if (response.status === 429) {
          const retryAfter = parseInt(
            response.headers.get("Retry-After") || "30",
          )
          startRateLimitCountdown(retryAfter)
          error.value = {
            message: `Rate limit exceeded.`,
            type: "rate_limit",
            retryAfter,
            countdown: retryAfter,
          }
          return
        }
        throw new Error(`HTTP ${response.status}`)
      }

      const quote: Quote = await response.json()
      const etag = response.headers.get("ETag")?.replace(/"/g, "") || ""

      // Cache the response
      cache.set(cacheKey, {
        data: quote,
        etag,
        timestamp: Date.now(),
      })

      currentQuote.value = quote
    } catch (e: any) {
      console.error("Fetch quote error:", e)

      // Handle different error types
      if (e.message?.includes("Failed to fetch")) {
        error.value = {
          message: "Network error. Please check your connection.",
          type: "network",
        }
      } else if (e.message?.includes("Rate limit exceeded")) {
        const retryAfter = 30 // Default fallback
        startRateLimitCountdown(retryAfter)
        error.value = {
          message: `Rate limit exceeded.`,
          type: "rate_limit",
          retryAfter,
          countdown: retryAfter,
        }
      } else {
        error.value = {
          message: "Quote not found or rate limited",
          type: "general",
        }
      }
    } finally {
      loading.value = false
    }
  }

  // Clear cache utility
  const clearCache = () => {
    cache.clear()
  }

  // Get cache size for debugging
  const getCacheSize = () => {
    return cache.size
  }

  return {
    quotes,
    currentQuote,
    loading,
    error,
    pagination,
    fetchQuotes,
    fetchQuoteById,
    clearCache,
    getCacheSize,
  }
}
