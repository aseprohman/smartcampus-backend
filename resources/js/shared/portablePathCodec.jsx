const PREFIX = 'skp1.';

function isPlainObject(value) {
  return Object.prototype.toString.call(value) === '[object Object]';
}

function normalizePath(fullPath) {
  const normalized = String(fullPath ?? '').replaceAll('\\', '/').trim();

  if (!normalized || normalized.includes('\0')) {
    throw new Error('File preview not found.');
  }

  const segments = normalized
    .split('/')
    .map((segment) => segment.trim())
    .filter(Boolean);

  if (!segments.length || segments.some((segment) => segment === '.' || segment === '..')) {
    throw new Error('File preview not found.');
  }

  return segments.join('/');
}

function canonicalize(value) {
  if (Array.isArray(value)) {
    return value.map((item) => canonicalize(item));
  }

  if (!isPlainObject(value)) {
    return value;
  }

  return Object.keys(value)
    .sort()
    .reduce((carry, key) => {
      carry[key] = canonicalize(value[key]);
      return carry;
    }, {});
}

function base64UrlEncode(value) {
  const encoded = typeof window !== 'undefined' && typeof window.btoa === 'function'
    ? window.btoa(String.fromCharCode(...new TextEncoder().encode(value)))
    : Buffer.from(value, 'utf8').toString('base64');

  return encoded.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
}

function base64UrlDecode(value) {
  const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
  const padded = normalized + '='.repeat((4 - (normalized.length % 4 || 4)) % 4);

  return typeof window !== 'undefined' && typeof window.atob === 'function'
    ? new TextDecoder().decode(Uint8Array.from(window.atob(padded), (char) => char.charCodeAt(0)))
    : Buffer.from(padded, 'base64').toString('utf8');
}

export function encodePath(fullPath) {
  const payload = canonicalize({
    p: normalizePath(fullPath),
  });

  return `${PREFIX}${base64UrlEncode(JSON.stringify(payload))}`;
}

export function decodePath(token) {
  const normalizedToken = String(token ?? '').trim();

  if (!normalizedToken.startsWith(PREFIX)) {
    throw new Error('File preview not found.');
  }

  const encodedPayload = normalizedToken.slice(PREFIX.length);

  if (!encodedPayload) {
    throw new Error('File preview not found.');
  }

  let payload;

  try {
    payload = JSON.parse(base64UrlDecode(encodedPayload));
  } catch {
    throw new Error('File preview not found.');
  }

  if (!isPlainObject(payload) || typeof payload.p !== 'string') {
    throw new Error('File preview not found.');
  }

  return normalizePath(payload.p);
}

export function buildPreviewUrl(fullPath, options = {}) {
  const mode = String(options.mode ?? 'ori').trim().toLowerCase() || 'ori';
  const basePath = String(options.basePath ?? '/api/shared/preview').replace(/\/+$/g, '');
  const encodedPath = encodePath(fullPath);

  return `${basePath}/${encodedPath}?mode=${encodeURIComponent(mode)}`;
}

export default {
  encodePath,
  decodePath,
  buildPreviewUrl,
};
