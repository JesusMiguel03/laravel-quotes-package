// Type declarations for @vueuse/core
declare module '@vueuse/core' {
  import { Ref, ComputedRef } from 'vue'
  import type { Quote } from './quote'

  export interface UseVirtualListItem<T = Quote> {
    data: T
    index: number
  }

  export interface UseVirtualListOptions {
    itemHeight: number
    overscan?: number
  }

  export interface UseVirtualListReturn<T = Quote> {
    list: ComputedRef<UseVirtualListItem<T>[]>
    containerProps: ComputedRef<{
      style: {
        height: string
        overflow: string
      }
    }>
    wrapperProps: ComputedRef<{
      style: {
        transform: string
        height: string
      }
    }>
    scrollTo: (index: number) => void
    scrollToTop: () => void
  }

  export function useVirtualList<T = Quote>(
    items: Ref<T[]>,
    options: UseVirtualListOptions
  ): UseVirtualListReturn<T>
}
