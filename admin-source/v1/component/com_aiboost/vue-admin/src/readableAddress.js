const PERCENT_RUN = /(?:%[0-9A-Fa-f]{2})+/g

const INVISIBLE_OR_SPACE = /[\p{C}\p{Z}]/u

const UTF8_LEADS = [
  { from: 0xc2, to: 0xdf, bytes: 2 },
  { from: 0xe0, to: 0xef, bytes: 3 },
  { from: 0xf0, to: 0xf4, bytes: 4 },
]

function utf8LengthOf(leadByte) {
  const lead = UTF8_LEADS.find((one) => leadByte >= one.from && leadByte <= one.to)
  return lead ? lead.bytes : 0
}

function readablePercentRun(run) {
  const codes = run.match(/%[0-9A-Fa-f]{2}/g)
  let out = ''

  for (let at = 0; at < codes.length;) {
    const span = utf8LengthOf(parseInt(codes[at].slice(1), 16))
    if (span > 0 && at + span <= codes.length) {
      let character = null
      try {
        character = decodeURIComponent(codes.slice(at, at + span).join(''))
      } catch {
        character = null
      }
      if (character !== null && !INVISIBLE_OR_SPACE.test(character)) {
        out += character
        at += span
        continue
      }
    }
    out += codes[at]
    at += 1
  }

  return out
}

export function readableAddress(address) {
  if (address === null || address === undefined) {
    return ''
  }

  return String(address).replace(PERCENT_RUN, readablePercentRun)
}

export function addressForRequest(address) {
  return String(address ?? '').trim().replace(/[^\x21-\x7E]+/gu, (run) => {
    try {
      return encodeURIComponent(run)
    } catch {
      return run
    }
  })
}

export function sameAddress(one, other) {
  return readableAddress(one) === readableAddress(other)
}
