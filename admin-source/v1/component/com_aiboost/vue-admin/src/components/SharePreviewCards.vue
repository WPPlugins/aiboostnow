<!--
  AI Boost — SharePreviewCards (order 0326)

  The two social-share preview cards (Facebook / LinkedIn and X / Twitter),
  extracted from SocialTab so the Social settings tab AND the Site Audit ▸ Output
  Preview screen render the SAME cards from ONE source — never a second copy.

  Purely presentational: it draws ONLY the tags a page actually published (the
  `tags` map, keyed og:title / og:image / twitter:* …). It never falls back to a
  form value — that duplication is exactly what made the old preview lie. A slot
  the page did not emit reads as absent, never as content. A published image that
  will not load shows a placeholder (not the browser's broken-image glyph) and is
  tracked BY URL so the flag self-corrects when a different page is read.

  It emits `image-status` ({ image, broken }) so each host screen can render its
  own "no thumbnail" / "image will not load" notice in its own wording.

  i18n (order 0285 run 10): converted in the SAME batch as its host screen, Site
  Audit ▸ Output Preview, because its cards render INSIDE that screen — leaving
  them English would have left a half-translated page (rule 7, one rendered
  screen, one batch). Its other consumer, the Social settings tab, was already
  fully converted, so this completes that screen too. The keys therefore carry
  this component's OWN "sharepreview" key prefix, never an Output-Preview-only
  one — two screens share this markup. (The prefixes are spelled in lower case
  in prose on purpose: audit-language-keys.py reads an ALL-CAPS stem in a
  comment as a referenced key and fails Guard 1 on it — skill L149/L158.)
-->
<template>
  <div class="ab-preview-grid">
    <div class="ab-preview-card">
      <div class="ab-preview-card__label">{{ abT('COM_AIBOOST_SHAREPREVIEW_FB_LABEL') }}</div>
      <div class="ab-fb-card">
        <div class="ab-fb-card__image">
          <img v-if="image && !fbBroken" :key="image"
            :src="image" :alt="imageAlt" @error="onFbError(image)">
          <div v-else class="ab-fb-card__placeholder">
            {{ fbBroken
              ? abT('COM_AIBOOST_SHAREPREVIEW_IMAGE_BROKEN')
              : abT('COM_AIBOOST_SHAREPREVIEW_IMAGE_NONE') }}
          </div>
        </div>
        <div class="ab-fb-card__body">
          <div class="ab-fb-card__domain">{{ domain }}</div>
          <div class="ab-fb-card__title" :class="{ 'ab-preview-missing': !title }">
            {{ title || abT('COM_AIBOOST_SHAREPREVIEW_NO_OG_TITLE') }}
          </div>
          <div class="ab-fb-card__desc" :class="{ 'ab-preview-missing': !description }">
            {{ description || abT('COM_AIBOOST_SHAREPREVIEW_NO_OG_DESC') }}
          </div>
        </div>
      </div>
    </div>

    <div class="ab-preview-card">
      <div class="ab-preview-card__label">{{ abT('COM_AIBOOST_SHAREPREVIEW_X_LABEL') }}</div>
      <div class="ab-tw-card">
        <div class="ab-tw-card__image">
          <img v-if="twImage && !twBroken" :key="twImage"
            :src="twImage" :alt="imageAlt" @error="onTwError(twImage)">
          <div v-else class="ab-fb-card__placeholder">
            {{ twBroken
              ? abT('COM_AIBOOST_SHAREPREVIEW_IMAGE_BROKEN')
              : abT('COM_AIBOOST_SHAREPREVIEW_IMAGE_NONE') }}
          </div>
        </div>
        <div class="ab-tw-card__body">
          <div class="ab-tw-card__title" :class="{ 'ab-preview-missing': !twTitle }">
            {{ twTitle || abT('COM_AIBOOST_SHAREPREVIEW_NO_TW_TITLE') }}
          </div>
          <div class="ab-tw-card__desc" :class="{ 'ab-preview-missing': !twDescription }">
            {{ twDescription || abT('COM_AIBOOST_SHAREPREVIEW_NO_TW_DESC') }}
          </div>
          <div class="ab-tw-card__domain">{{ domain }}<span v-if="twSite"> · {{ twSite }}</span></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'SharePreviewCards',
  props: {
    tags:   { type: Object, default: () => ({}) },
    source: { type: String, default: '' },
  },
  emits: ['image-status'],
  data() {
    return { fbBrokenSrc: '', twBrokenSrc: '' }
  },
  computed: {
    image()          { return this.tags['og:image'] || '' },
    twImage()        { return this.tags['twitter:image'] || this.tags['og:image'] || '' },
    imageAlt()       { return this.tags['og:image:alt'] || '' },
    title()          { return this.tags['og:title'] || '' },
    description()    { return this.tags['og:description'] || '' },
    twTitle()        { return this.tags['twitter:title'] || this.tags['og:title'] || '' },
    twDescription()  { return this.tags['twitter:description'] || this.tags['og:description'] || '' },
    twSite()         { return this.tags['twitter:site'] || '' },
    domain() {
      const url = this.tags['og:url'] || this.source || ''
      return String(url).replace(/^https?:\/\//, '').split('/')[0] || ''
    },
    fbBroken() { return !!this.image && this.fbBrokenSrc === this.image },
    twBroken() { return !!this.twImage && this.twBrokenSrc === this.twImage },
  },
  watch: {
    tags() {
      this.fbBrokenSrc = ''
      this.twBrokenSrc = ''
      this.$nextTick(() => this.emitStatus())
    },
  },
  mounted() {
    this.emitStatus()
  },
  methods: {
    onFbError(url) { this.fbBrokenSrc = url; this.emitStatus() },
    onTwError(url) { this.twBrokenSrc = url; this.emitStatus() },
    emitStatus() { this.$emit('image-status', { image: this.image, broken: this.fbBroken }) },
  },
}
</script>

<style scoped>
.ab-preview-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: var(--ab-space-4);
}
.ab-preview-card__label {
  font-family: var(--ab-font-mono);
  font-size: var(--ab-font-size-xs);
  font-weight: var(--ab-font-weight-semibold);
  letter-spacing: 0;
  color: var(--ab-text-muted);
  margin-bottom: 6px;
}
.ab-fb-card, .ab-tw-card {
  border: 1px solid var(--ab-border);
  border-radius: var(--ab-radius);
  overflow: hidden;
  background: var(--ab-surface);
}
.ab-fb-card__image, .ab-tw-card__image {
  width: 100%;
  aspect-ratio: 1200 / 630;
  background: var(--ab-border);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.ab-fb-card__image img, .ab-tw-card__image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ab-fb-card__placeholder {
  color: var(--ab-text-muted);
  font-size: var(--ab-font-size-xs);
  font-family: var(--ab-font-mono);
}
.ab-fb-card__body, .ab-tw-card__body {
  padding: 10px 12px;
}
.ab-fb-card__domain {
  font-size: var(--ab-font-size-xs);
  color: var(--ab-text-muted);
  margin-bottom: 2px;
}
.ab-fb-card__title, .ab-tw-card__title {
  font-weight: 600;
  font-size: var(--ab-font-size-sm);
  color: var(--ab-text);
  margin-bottom: 4px;
}
.ab-fb-card__desc, .ab-tw-card__desc {
  font-size: var(--ab-font-size-xs);
  color: var(--ab-text-muted);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.ab-tw-card {
  border-radius: 16px;
}
.ab-tw-card__domain {
  font-size: var(--ab-font-size-xs);
  color: var(--ab-text-muted);
  margin-top: 4px;
}
.ab-preview-missing {
  color: var(--ab-text-muted);
  font-style: italic;
  font-weight: 400;
}
</style>
