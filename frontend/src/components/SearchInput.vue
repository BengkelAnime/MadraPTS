<template>
  <div class="search-field" :style="{ minWidth: width }">
    <span class="search-field-icon" aria-hidden="true">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
    </span>
    <input
      :value="modelValue"
      :placeholder="placeholder"
      type="text"
      autocomplete="off"
      @input="$emit('update:modelValue', $event.target.value)"
      @keydown.esc="$emit('update:modelValue', '')"
    />
    <button
      v-if="modelValue"
      type="button"
      class="search-field-clear"
      title="Bersihkan pencarian (Esc)"
      @click="$emit('update:modelValue', '')"
    >&times;</button>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Cari data...' },
  width: { type: String, default: '230px' },
});
defineEmits(['update:modelValue']);
</script>
