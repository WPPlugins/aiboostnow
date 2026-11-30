import { reactive } from 'vue'

const ALWAYS = () => true

function identityOf(keyOf, row) {
  const key = keyOf(row)

  return typeof key === 'string' && key.trim() !== '' ? key : null
}

function demand(key) {
  if (key !== null) {
    return key
  }

  throw new TypeError('ab-row-disclosure-needs-an-identity')
}

/**
 * @param  {function(Object): string} keyOf the identity of the thing a row is about
 * @param  {function(Object): boolean} [opens] false for a row with nothing behind it
 * @returns {{isOpen: function, toggle: function, open: function, close: function,
 *            opens: function, openCount: function, openKeys: function}}
 */
export function rowDisclosure(keyOf, opens = ALWAYS) {
  const held = reactive(new Set())

  return {
    opens(row) {
      return opens(row) === true
    },

    isOpen(row) {
      const key = identityOf(keyOf, row)

      return key !== null && opens(row) === true && held.has(key)
    },

    open(row) {
      const key = demand(identityOf(keyOf, row))
      if (opens(row) === true) {
        held.add(key)
      }

      return this.isOpen(row)
    },

    close(row) {
      held.delete(demand(identityOf(keyOf, row)))

      return false
    },

    toggle(row) {
      const key = demand(identityOf(keyOf, row))

      return held.has(key) ? this.close(row) : this.open(row)
    },

    /**
     * @returns {Object} the WHOLE control contract a row element binds, so that no screen can
     *   write half of it: open class, focus, expanded state, and the click and key handlers
     */
    bind(row) {
      const can = opens(row) === true
      const open = this.isOpen(row)
      const hit = () => this.toggle(row)

      return {
        class: { 'is-open': open },
        tabindex: can ? 0 : null,
        'aria-expanded': can ? String(open) : null,
        onClick: can ? hit : null,
        onKeydown: can
          ? (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') return
            event.preventDefault()
            hit()
          }
          : null,
      }
    },

    openCount() {
      return held.size
    },

    openKeys() {
      return [...held]
    },
  }
}
