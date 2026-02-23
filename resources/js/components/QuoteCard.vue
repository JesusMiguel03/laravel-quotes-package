<template>
  <div class="quote-card" @click="$emit('click')">
    <blockquote class="quote-text">
      "{{ quote.quote }}"
    </blockquote>
    <cite class="quote-author">— {{ quote.author }}</cite>
    <span class="quote-id">#{{ quote.id }}</span>
  </div>
</template>

<script setup lang="ts">
import type { Quote } from '../types/quote';

interface Props {
  quote: Quote;
}

defineProps<Props>();

defineEmits<{
  (e: 'click'): void;
}>();
</script>

<style scoped>
.quote-card {
  background: white;
  border-radius: 8px;
  padding: 1.5rem;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
  position: relative;
}

.quote-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.quote-text {
  font-size: 1.125rem;
  line-height: 1.6;
  color: #333;
  margin: 0.5rem 0 1rem 0;
  font-style: italic;
}

.quote-author {
  display: block;
  color: #666;
  font-weight: 500;
}

.quote-id {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
  font-size: 0.75rem;
  color: #999;
  background: #f5f5f5;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
}
</style>