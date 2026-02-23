<template>
  <div class="pagination">
    <button :disabled="currentPage === 1" @click="changePage(currentPage - 1)" class="btn btn-prev">
      Previous
    </button>

    <span class="page-info">
      Page {{ currentPage }} of {{ lastPage }}
    </span>

    <button :disabled="currentPage === lastPage" @click="changePage(currentPage + 1)" class="btn btn-next">
      Next
    </button>
  </div>
</template>

<script setup lang="ts">
interface Props {
  currentPage: number;
  lastPage: number;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  (e: 'change', page: number): void;
}>();

const changePage = (page: number) => {
  if (page >= 1 && page <= props.lastPage) {
    emit('change', page);
  }
};
</script>

<style scoped>
.pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 1rem;
  margin-top: 2rem;
  padding: 1rem;
}

.btn {
  padding: 0.5rem 1rem;
  border: 1px solid #ddd;
  background: white;
  cursor: pointer;
  border-radius: 4px;
  transition: all 0.2s;
}

.btn:hover:not(:disabled) {
  background: #f0f0f0;
  border-color: #999;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-info {
  font-weight: 500;
  color: #666;
}
</style>