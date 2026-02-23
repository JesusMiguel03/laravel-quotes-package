<template>
  <div class="app">
    <header class="header">
      <h1>Quotes Collection</h1>
      <div class="search-box">
        <input v-model="searchId" type="number" placeholder="Enter quote ID..." @keyup.enter="searchQuote" />
        <button @click="searchQuote" class="btn-search">Search</button>
      </div>
    </header>

    <main class="main">
      <!-- Single Quote View -->
      <div v-if="currentQuote" class="single-view">
        <button @click="currentQuote = null" class="btn-back">← Back to list</button>
        <QuoteCard :quote="currentQuote" />
      </div>

      <!-- List View -->
      <div v-else>
        <QuoteList @select="fetchQuoteById" />
      </div>
    </main>

    <div v-if="loading" class="loading-overlay">
      <div class="spinner">Loading...</div>
    </div>

    <div v-if="error" class="error-message" :class="`error-${error.type}`">
      <div class="error-content">
        <div class="error-icon">
          <span v-if="error.type === 'rate_limit'">⏱️</span>
          <span v-else-if="error.type === 'network'">🌐</span>
          <span v-else>⚠️</span>
        </div>
        <div class="error-text">
          <div class="error-message-text">{{ error.message }}</div>
          <div v-if="error.type === 'rate_limit' && error.countdown !== undefined && error.countdown > 0" class="countdown">
            Retrying in {{ error.countdown }} {{ error.countdown === 1 ? 'second' : 'seconds' }}...
          </div>
        </div>
      </div>
      <button @click="error = null" class="error-dismiss">×</button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import QuoteList from './components/QuoteList.vue';
import QuoteCard from './components/QuoteCard.vue';
import { useQuotes } from './composables/useQuotes.ts';

const { loading, error, currentQuote, fetchQuoteById: fetchById } = useQuotes();
const searchId = ref('');

const fetchQuoteById = async (id: number) => {
  await fetchById(id);
};

const searchQuote = () => {
  const id = parseInt(searchId.value);
  if (id > 0) {
    fetchQuoteById(id);
    searchId.value = '';
  }
};
</script>

<style>
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  background: #f5f5f5;
  color: #333;
}

.app {
  max-width: 1200px;
  margin: 0 auto;
  padding: 1rem;
  min-height: 100vh;
}

.header {
  text-align: center;
  margin-bottom: 2rem;
  padding: 0 1rem;
}

.header h1 {
  color: #2c3e50;
  margin-bottom: 1rem;
  font-size: 2.5rem;
  font-weight: 700;
}

.search-box {
  display: flex;
  gap: 0.5rem;
  justify-content: center;
  max-width: 400px;
  margin: 0 auto;
}

.search-box input {
  flex: 1;
  padding: 0.75rem 1rem;
  border: 2px solid #ddd;
  border-radius: 8px;
  font-size: 1rem;
  transition: all 0.2s ease;
}

.search-box input:focus {
  outline: none;
  border-color: #3498db;
  box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.btn-search {
  padding: 0.75rem 1.5rem;
  background: #3498db;
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 1rem;
  font-weight: 500;
  transition: all 0.2s ease;
}

.btn-search:hover {
  background: #2980b9;
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
}

.btn-search:active {
  transform: translateY(0);
}

.main {
  margin-bottom: 2rem;
}

.single-view {
  max-width: 800px;
  margin: 0 auto;
}

.btn-back {
  margin-bottom: 1rem;
  padding: 0.75rem 1.5rem;
  background: transparent;
  border: 2px solid #ddd;
  border-radius: 8px;
  cursor: pointer;
  font-size: 1rem;
  transition: all 0.2s ease;
}

.btn-back:hover {
  border-color: #3498db;
  color: #3498db;
  background: rgba(52, 152, 219, 0.05);
}

.loading-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(255, 255, 255, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  backdrop-filter: blur(4px);
}

.spinner {
  padding: 1.5rem 2rem;
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  font-size: 1.1rem;
  color: #666;
}

.error-message {
  position: fixed;
  bottom: 2rem;
  right: 2rem;
  padding: 1rem;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 1rem;
  min-width: 300px;
  max-width: 500px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
  backdrop-filter: blur(12px);
  animation: slideIn 0.3s ease-out;
  z-index: 1001;
}

.error-message.error-rate_limit {
  background: linear-gradient(135deg, #f39c12, #e67e22);
  color: white;
}

.error-message.error-network {
  background: linear-gradient(135deg, #3498db, #2980b9);
  color: white;
}

.error-message.error-general {
  background: linear-gradient(135deg, #e74c3c, #c0392b);
  color: white;
}

.error-content {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex: 1;
}

.error-icon {
  font-size: 1.5rem;
  animation: pulse 2s infinite;
  flex-shrink: 0;
}

.error-text {
  flex: 1;
  min-width: 0;
}

.error-message-text {
  font-weight: 500;
  margin-bottom: 0.25rem;
  line-height: 1.4;
}

.countdown {
  font-size: 0.875rem;
  opacity: 0.9;
  font-style: italic;
}

.error-dismiss {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  padding: 0.5rem;
  border-radius: 50%;
  cursor: pointer;
  font-size: 1.2rem;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.error-dismiss:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: scale(1.1);
}

@keyframes slideIn {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.1);
  }
}

/* Responsive Design */
@media (max-width: 768px) {
  .app {
    padding: 0.5rem;
  }
  
  .header {
    margin-bottom: 1.5rem;
    padding: 0 0.5rem;
  }
  
  .header h1 {
    font-size: 2rem;
    margin-bottom: 0.75rem;
  }
  
  .search-box {
    max-width: 100%;
    flex-direction: column;
    gap: 0.75rem;
  }
  
  .search-box input {
    padding: 0.875rem 1rem;
    font-size: 1rem;
  }
  
  .btn-search {
    padding: 0.875rem 1.5rem;
    font-size: 1rem;
  }
  
  .main {
    margin-bottom: 1rem;
  }
  
  .single-view {
    max-width: 100%;
  }
  
  .btn-back {
    width: 100%;
    margin-bottom: 1rem;
    padding: 0.875rem 1.5rem;
  }
  
  .error-message {
    bottom: 1rem;
    right: 1rem;
    left: 1rem;
    min-width: auto;
    max-width: none;
  }
  
  .error-content {
    gap: 0.5rem;
  }
  
  .error-icon {
    font-size: 1.25rem;
  }
  
  .error-message-text {
    font-size: 0.9rem;
  }
  
  .countdown {
    font-size: 0.8rem;
  }
  
  .error-dismiss {
    width: 28px;
    height: 28px;
    font-size: 1rem;
  }
}

@media (max-width: 480px) {
  .app {
    padding: 0.25rem;
  }
  
  .header h1 {
    font-size: 1.75rem;
  }
  
  .search-box input {
    padding: 0.75rem;
  }
  
  .btn-search {
    padding: 0.75rem 1rem;
  }
  
  .error-message {
    bottom: 0.5rem;
    right: 0.5rem;
    left: 0.5rem;
    padding: 0.875rem;
  }
  
  .error-icon {
    font-size: 1.125rem;
  }
  
  .error-message-text {
    font-size: 0.875rem;
  }
  
  .countdown {
    font-size: 0.75rem;
  }
  
  .spinner {
    padding: 1rem 1.5rem;
    font-size: 1rem;
  }
}

/* Tablet adjustments */
@media (min-width: 769px) and (max-width: 1024px) {
  .app {
    padding: 1.5rem;
  }
  
  .header h1 {
    font-size: 2.25rem;
  }
  
  .search-box {
    max-width: 500px;
  }
  
  .error-message {
    max-width: 450px;
  }
}

/* Large desktop optimizations */
@media (min-width: 1201px) {
  .app {
    padding: 2rem;
  }
  
  .header h1 {
    font-size: 2.75rem;
  }
  
  .search-box {
    max-width: 450px;
  }
}
</style>