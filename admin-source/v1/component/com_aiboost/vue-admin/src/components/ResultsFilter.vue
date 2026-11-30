<template>
  <div class="ab-results-filter" role="tablist" :aria-label="abT('COM_AIBOOST_RESULTSFILTER_ARIA')">
    <button v-for="chip in chips" :key="chip.key"
            type="button" role="tab"
            :class="['ab-results-filter__chip', 'ab-results-filter__chip--' + (chip.tone || 'all'),
                     { 'is-active': modelValue === chip.key }]"
            :aria-selected="modelValue === chip.key ? 'true' : 'false'"
            @click="$emit('update:modelValue', chip.key)">
      <span class="ab-results-filter__dot" aria-hidden="true"></span>
      <span class="ab-results-filter__label">{{ chip.label }}</span>
      <span v-if="chip.count !== null && chip.count !== undefined"
            class="ab-results-filter__count">{{ chip.count }}</span>
    </button>
  </div>
</template>

<script>
export default {
  name: 'ResultsFilter',
  props: {
    modelValue: { type: String, default: '' },
    chips: { type: Array, required: true },
  },
  emits: ['update:modelValue'],
}
</script>

<style>
.ab-results-filter {
  display: flex;
  flex-wrap: wrap;
  gap: var(--ab-space-2);
  padding: var(--ab-space-2) 0 var(--ab-space-3);
  margin-bottom: var(--ab-space-3);
}
.ab-results-filter__chip {
  display: inline-flex;
  align-items: center;
  gap: .45em;
  font-family: var(--ab-font-mono);
  font-size: .8rem;
  font-weight: var(--ab-font-weight-semibold);
  letter-spacing: -.03rem;
  color: var(--ab-text-muted);
  background: transparent;
  border: 1px solid var(--ab-border);
  border-radius: var(--ab-radius-pill);
  padding: .4rem .85rem;
  cursor: pointer;
  white-space: nowrap;
  transition: background .12s, color .12s, border-color .12s;
}
.ab-results-filter__chip:hover {
  color: var(--ab-text);
  border-color: var(--ab-primary);
}
.ab-results-filter__dot {
  display: inline-block;
  width: .5em;
  height: .5em;
  border-radius: var(--ab-radius-pill);
  background: currentColor;
  flex: none;
}
.ab-results-filter__chip--all .ab-results-filter__dot,
.ab-results-filter__chip--actionable .ab-results-filter__dot {
  display: none;
}
.ab-results-filter__count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 1.4em;
  padding: 0 .35em;
  border-radius: var(--ab-radius-pill);
  background: var(--ab-bg-muted);
  color: var(--ab-text);
  font-size: var(--ab-font-size-dense);
}

.ab-results-filter__chip--critical .ab-results-filter__dot,
.ab-results-filter__chip--error .ab-results-filter__dot { color: var(--ab-danger); }
.ab-results-filter__chip--warning .ab-results-filter__dot { color: var(--ab-warning); }
.ab-results-filter__chip--info .ab-results-filter__dot { color: var(--ab-info); }
.ab-results-filter__chip--pass .ab-results-filter__dot,
.ab-results-filter__chip--ok .ab-results-filter__dot { color: var(--ab-success); }

.ab-results-filter__chip.is-active {
  color: var(--ab-primary);
  background: var(--ab-primary-soft);
  border-color: var(--ab-primary);
}
.ab-results-filter__chip--critical.is-active,
.ab-results-filter__chip--error.is-active {
  color: var(--ab-danger);
  background: var(--ab-danger-soft);
  border-color: var(--ab-danger);
}
.ab-results-filter__chip--warning.is-active {
  color: var(--ab-warning-hover);
  background: var(--ab-warning-soft);
  border-color: var(--ab-warning);
}
.ab-results-filter__chip--info.is-active {
  color: var(--ab-info);
  background: var(--ab-info-soft);
  border-color: var(--ab-info);
}
.ab-results-filter__chip--pass.is-active,
.ab-results-filter__chip--ok.is-active {
  color: var(--ab-success);
  background: var(--ab-success-soft);
  border-color: var(--ab-success);
}
.ab-results-filter__chip.is-active .ab-results-filter__count {
  background: var(--ab-surface);
}
</style>
