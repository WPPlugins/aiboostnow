export const schemaDetailsMixin = {
  computed: {
    detailKeysTheEmitterPublishesForThisType() {
      const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
      const published = boot.businessTypes || {}
      const details = published.details || {}
      const stored = String(this.s.schema_type ?? '')
      return details[stored] || details[published.defaultType] || []
    },
  },

  methods: {
    isType(t) { return this.s.schema_type === t },

    applies(key) {
      return this.detailKeysTheEmitterPublishesForThisType.indexOf(key) !== -1
    },

    appliesAny(keys) {
      return keys.some(key => this.applies(key))
    },
  },
}
