<template>
  <div class="quotes-container">
    <div v-if="loading && !quotes.length" class="loading">Loading...</div>
    <div v-else-if="error" class="error">{{ error }}</div>

    <div v-else class="quotes-grid">
      <div
        v-for="quote in quotes"
        :key="quote.id"
        class="quote-item"
      >
        <QuoteCard :quote="quote" @click="$emit('select', quote.id)" />
      </div>
    </div>

    <div v-if="quotes.length > 0" class="pagination">
      <button 
        class="page-btn" 
        :disabled="pagination.currentPage <= 1"
        @click="goToPage(pagination.currentPage - 1)"
      >
        Previous
      </button>

      <div class="page-numbers">
        <button
          v-for="page in visiblePages"
          :key="page"
          class="page-btn"
          :class="{ active: page === pagination.currentPage }"
          @click="goToPage(page)"
        >
          {{ page }}
        </button>
      </div>

      <button 
        class="page-btn" 
        :disabled="pagination.currentPage >= pagination.lastPage"
        @click="goToPage(pagination.currentPage + 1)"
      >
        Next
      </button>
    </div>

    <div v-if="quotes.length > 0" class="pagination-info">
      Page {{ pagination.currentPage }} of {{ pagination.lastPage }}
      <span class="total">({{ pagination.total }} quotes)</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { useQuotes } from '../composables/useQuotes';
import QuoteCard from './QuoteCard.vue';

const { quotes, loading, error, pagination, fetchQuotes } = useQuotes();

onMounted(() => {
  fetchQuotes();
});

const visiblePages = computed(() => {
  const current = pagination.value.currentPage;
  const last = pagination.value.lastPage;
  const pages: number[] = [];
  
  let start = Math.max(1, current - 2);
  let end = Math.min(last, current + 2);
  
  if (end - start < 4) {
    if (start === 1) {
      end = Math.min(last, start + 4);
    } else {
      start = Math.max(1, end - 4);
    }
  }
  
  for (let i = start; i <= end; i++) {
    pages.push(i);
  }
  
  return pages;
});

const goToPage = async (page: number) => {
  if (page < 1 || page > pagination.value.lastPage) return;
  await fetchQuotes(page, false);
};
</script>

<style scoped>
.quotes-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 1rem;
}

.quotes-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 1rem;
}

.quote-item {
  padding: 0.5rem;
  box-sizing: border-box;
}

.quote-item > * {
  padding: 1.25rem;
  border: 1px solid #e1e5e9;
  border-radius: 12px;
  background: white;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.quote-item > *:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  border-color: #3498db;
}

.pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 0.5rem;
  margin-top: 2rem;
  flex-wrap: wrap;
}

.page-numbers {
  display: flex;
  gap: 0.25rem;
}

.page-btn {
  padding: 0.5rem 1rem;
  border: 1px solid #e1e5e9;
  border-radius: 8px;
  background: white;
  color: #333;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s ease;
}

.page-btn:hover:not(:disabled) {
  background: #3498db;
  color: white;
  border-color: #3498db;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-btn.active {
  background: #3498db;
  color: white;
  border-color: #3498db;
}

.pagination-info {
  text-align: center;
  margin-top: 1rem;
  color: #666;
  font-size: 0.9rem;
}

.pagination-info .total {
  color: #999;
  margin-left: 0.5rem;
}

.loading,
.error {
  text-align: center;
  padding: 3rem 2rem;
  font-size: 1.1rem;
}

.error {
  color: #e74c3c;
  background: linear-gradient(135deg, #fdf2f2, #fef5f5);
  border: 1px solid #fecaca;
  border-radius: 12px;
  margin: 1rem 0;
  box-shadow: 0 2px 8px rgba(231, 76, 60, 0.1);
}

@media (max-width: 768px) {
  .quotes-container {
    padding: 0.5rem;
  }

  .quotes-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .quote-item > * {
    padding: 1rem;
    border-radius: 8px;
  }

  .quote-item > *:hover {
    transform: translateY(-2px);
  }

  .pagination {
    gap: 0.25rem;
  }

  .page-btn {
    padding: 0.4rem 0.75rem;
    font-size: 0.85rem;
  }

  .pagination-info {
    font-size: 0.85rem;
  }

  .loading,
  .error {
    padding: 2rem 1rem;
    font-size: 1rem;
  }
}

@media (max-width: 480px) {
  .quotes-container {
    padding: 0.25rem;
  }

  .quotes-grid {
    gap: 0.5rem;
  }

  .quote-item > * {
    padding: 0.875rem;
    border-radius: 6px;
  }

  .quote-item > *:hover {
    transform: translateY(-1px);
  }

  .pagination {
    gap: 0.25rem;
  }

  .page-btn {
    padding: 0.35rem 0.6rem;
    font-size: 0.8rem;
  }

  .pagination-info {
    font-size: 0.8rem;
  }

  .loading,
  .error {
    padding: 1.5rem 0.75rem;
    font-size: 0.9rem;
  }
}
</style>
