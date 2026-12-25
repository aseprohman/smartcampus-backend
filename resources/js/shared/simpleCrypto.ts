const TOKEN_KEY = 'sm4rtc4mpusK3R3N';
const CIPHER_NAME = 'AES-CBC';
const IV_LENGTH = 16;
const ERROR_MESSAGE = 'File preview not found.';

function throwNotFound(): never {
  throw new Error(ERROR_MESSAGE);
}

function normalizeInput(value: string): string {
  const normalized = String(value ?? '');

  if (normalized === '') {
    throwNotFound();
  }

  return normalized;
}

function textEncoder(): TextEncoder {
  return new TextEncoder();
}

function textDecoder(): TextDecoder {
  return new TextDecoder();
}

function bytesToBinaryString(bytes: Uint8Array): string {
  let binary = '';

  for (let index = 0; index < bytes.length; index += 1) {
    binary += String.fromCharCode(bytes[index]);
  }

  return binary;
}

function binaryStringToBytes(value: string): Uint8Array {
  const bytes = new Uint8Array(value.length);

  for (let index = 0; index < value.length; index += 1) {
    bytes[index] = value.charCodeAt(index);
  }

  return bytes;
}

function base64Encode(bytes: Uint8Array): string {
  if (typeof globalThis.btoa === 'function') {
    return globalThis.btoa(bytesToBinaryString(bytes));
  }

  const buffer = (globalThis as typeof globalThis & {
    Buffer?: { from(value: Uint8Array): { toString(encoding: 'base64'): string } };
  }).Buffer;

  if (buffer) {
    return buffer.from(bytes).toString('base64');
  }

  throwNotFound();
}

function base64Decode(value: string): Uint8Array {
  if (typeof globalThis.atob === 'function') {
    return binaryStringToBytes(globalThis.atob(value));
  }

  const buffer = (globalThis as typeof globalThis & {
    Buffer?: { from(value: string, encoding: 'base64'): Uint8Array };
  }).Buffer;

  if (buffer) {
    return Uint8Array.from(buffer.from(value, 'base64'));
  }

  throwNotFound();
}

export function base64UrlEncode(value: Uint8Array | ArrayBuffer): string {
  const bytes = value instanceof Uint8Array ? value : new Uint8Array(value);

  return base64Encode(bytes)
    .replace(/\+/g, '-')
    .replace(/\//g, '_')
    .replace(/=+$/g, '');
}

export function base64UrlDecode(value: string): Uint8Array {
  const normalized = String(value ?? '').replace(/-/g, '+').replace(/_/g, '/');
  const padded = normalized + '='.repeat((4 - (normalized.length % 4 || 4)) % 4);

  if (padded === '' || !/^[A-Za-z0-9+/]+={0,2}$/.test(padded)) {
    throwNotFound();
  }

  try {
    return base64Decode(padded);
  } catch {
    throwNotFound();
  }
}

async function deriveKey(): Promise<CryptoKey> {
  const subtle = globalThis.crypto?.subtle;

  if (!subtle) {
    throwNotFound();
  }

  const material = await subtle.digest('SHA-256', textEncoder().encode(TOKEN_KEY));

  return subtle.importKey(
    'raw',
    material,
    { name: CIPHER_NAME },
    false,
    ['encrypt', 'decrypt']
  );
}

export async function encrypt(plainText: string): Promise<string> {
  const subtle = globalThis.crypto?.subtle;

  if (!subtle || typeof globalThis.crypto?.getRandomValues !== 'function') {
    throwNotFound();
  }

  const iv = globalThis.crypto.getRandomValues(new Uint8Array(IV_LENGTH));
  const key = await deriveKey();
  const payload = await subtle.encrypt(
    {
      name: CIPHER_NAME,
      iv,
    },
    key,
    textEncoder().encode(String(plainText ?? ''))
  );

  const ciphertext = new Uint8Array(payload);
  const joined = new Uint8Array(iv.length + ciphertext.length);

  joined.set(iv, 0);
  joined.set(ciphertext, iv.length);

  return base64UrlEncode(joined);
}

export async function decrypt(encryptedText: string): Promise<string> {
  const subtle = globalThis.crypto?.subtle;

  if (!subtle) {
    throwNotFound();
  }

  const payload = base64UrlDecode(normalizeInput(encryptedText));

  if (payload.length <= IV_LENGTH) {
    throwNotFound();
  }

  const iv = payload.slice(0, IV_LENGTH);
  const ciphertext = payload.slice(IV_LENGTH);
  const key = await deriveKey();

  try {
    const plaintext = await subtle.decrypt(
      {
        name: CIPHER_NAME,
        iv,
      },
      key,
      ciphertext
    );

    return textDecoder().decode(plaintext);
  } catch {
    throwNotFound();
  }
}

export default {
  encrypt,
  decrypt,
  base64UrlEncode,
  base64UrlDecode,
};
