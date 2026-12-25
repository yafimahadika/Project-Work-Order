import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { randomUUID, timingSafeEqual } from 'node:crypto';
import http from 'node:http';
import { SocketClient } from '@open-wa/socket-client';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '..');
const envPath = path.join(root, '.env');
const dataDir = path.join(root, '.data');
const statePath = path.join(dataDir, 'conversations.json');

function loadEnv(contents) {
  for (const line of contents.split(/\r?\n/)) {
    const match = line.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/);
    if (match && !process.env[match[1]]) process.env[match[1]] = match[2];
  }
}

loadEnv(await fs.readFile(envPath, 'utf8'));

const config = {
  waUrl: process.env.WA_API_URL || 'http://127.0.0.1:8080',
  waKey: process.env.WA_API_KEY,
  ollamaUrl: process.env.OLLAMA_URL || 'http://127.0.0.1:11434',
  model: process.env.OLLAMA_MODEL || 'qwen2.5:3b',
  laravelUrl: process.env.LARAVEL_URL || 'http://127.0.0.1:8000',
  bridgeToken: process.env.WHATSAPP_BRIDGE_TOKEN,
  testers: new Set((process.env.ALLOWED_TESTERS || '').split(',').map((value) => value.replace(/\D/g, '')).filter(Boolean)),
};
const lastMessageAt = new Map();
const INACTIVITY_TIMEOUT_MS = 15 * 60 * 1000;
const CLOSE_GRACE_PERIOD_MS = 5 * 60 * 1000;
const INACTIVITY_SWEEP_MS = 15 * 1000;

if (!config.waKey || !config.bridgeToken) {
  throw new Error('WA_API_KEY dan WHATSAPP_BRIDGE_TOKEN wajib diisi di whatsapp-bot/.env.');
}
await fs.mkdir(dataDir, { recursive: true });
let conversations = {};
try { conversations = JSON.parse(await fs.readFile(statePath, 'utf8')); } catch (error) {
  if (error.code !== 'ENOENT') throw error;
}

const saveState = async () => {
  const tempPath = `${statePath}.tmp`;
  await fs.writeFile(tempPath, JSON.stringify(conversations, null, 2), { mode: 0o600 });
  await fs.rename(tempPath, statePath);
};

const requiredFields = [
  ['service_number', 'nomor pelanggan atau ID layanan'],
  ['customer_name', 'nama pelanggan'],
  ['service_address', 'alamat pemasangan'],
  ['issue_type', 'pilihan jenis kendala'],
  ['description', 'uraian kendala'],
];

const schema = {
  type: 'object',
  properties: Object.fromEntries(requiredFields.map(([key]) => [key, { type: ['string', 'null'] }])),
  required: requiredFields.map(([key]) => key),
  additionalProperties: false,
};

function phoneFromChatId(chatId = '') {
  return chatId.replace(/@c\.us$|@s\.whatsapp\.net$/i, '').replace(/\D/g, '');
}

function isDirectMessage(message) {
  return !message.fromMe
    && !message.isGroupMsg
    && !message.isStatus
    && !message.isNewsletter
    && !String(message.from || '').endsWith('@g.us');
}

function textOf(message) {
  return String(message.body || message.caption || '').trim();
}

function newConversation(phone) {
  return {
    id: randomUUID(),
    phone,
    answers: Object.fromEntries(requiredFields.map(([key]) => [key, null])),
    messages: [],
    photoBase64: null,
    photoMime: null,
    serviceTypeOptions: [],
    selectedWorkType: null,
    awaitingPhoto: false,
    awaitingConfirmation: false,
    awaitingProfileConfirmation: false,
    awaitingWorkType: false,
    awaitingDescription: false,
    greeted: false,
    seenInboundIds: [],
    lastInboundAt: new Date().toISOString(),
    timeoutPromptedAt: null,
    updatedAt: new Date().toISOString(),
  };
}

function missingFields(answers) {
  return requiredFields.filter(([key]) => !String(answers[key] || '').trim());
}

function formatProfileAddress(profile) {
  let address = String(profile.address || '').trim();
  for (const part of [profile.city, profile.region]) {
    const value = String(part || '').trim();
    if (value && !address.toLocaleLowerCase('id').includes(value.toLocaleLowerCase('id'))) {
      address = [address, value].filter(Boolean).join(', ');
    }
  }
  return address;
}

function summary(state) {
  const a = state.answers;
  return [
    'Ringkasan laporan gangguan:',
    `Nama: ${a.customer_name}`,
    `Nomor pelanggan/ID layanan: ${a.service_number}`,
    `Alamat pemasangan: ${a.service_address}`,
    `Jenis kendala: ${a.issue_type}`,
    `Keterangan kendala: ${a.description}`,
    `Foto pendukung: ${state.photoBase64 ? 'Terlampir' : 'Tidak ada'}`,
    '',
    'Balas YA untuk mengirim laporan ini ke Dispatcher, atau tulis KOREKSI untuk memperbaiki data.',
  ].join('\n');
}

async function extractAnswers(state, latestText) {
  const messages = [
    {
      role: 'system',
      content: [
        'Anda petugas penerima komplain internet MyRepublic. Tugas Anda hanya mengekstrak lima nilai dari percakapan.',
        'Jangan menjawab pertanyaan umum, jangan menambah fakta, dan jangan mengarang data.',
        'Isi hanya informasi yang ditulis pelanggan secara eksplisit. Jika belum jelas, gunakan null.',
        'Bahasa percakapan adalah Bahasa Indonesia. Nomor layanan jangan diubah formatnya.',
        'Pertahankan uraian kendala dengan jelas dan ringkas. Jangan menambah dugaan penyebab atau informasi yang tidak diberikan pelanggan.',
        `Jenis kendala sudah dipilih pelanggan sebagai "${state.selectedWorkType || state.answers.issue_type || ''}" dan tidak boleh diganti.`,
        `Nilai yang sudah tercatat: ${JSON.stringify(state.answers)}.`,
        'Untuk koreksi, perbarui hanya nilai yang secara eksplisit dikoreksi pelanggan.',
        `Keluaran wajib mengikuti JSON Schema ini: ${JSON.stringify(schema)}.`,
      ].join(' '),
    },
    ...state.messages.slice(-8),
    { role: 'user', content: latestText },
  ];

  const response = await fetch(`${config.ollamaUrl}/api/chat`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ model: config.model, messages, format: schema, stream: false, options: { temperature: 0 } }),
    signal: AbortSignal.timeout(90_000),
  });
  if (!response.ok) throw new Error(`Ollama merespons HTTP ${response.status}`);
  const data = await response.json();
  const parsed = JSON.parse(data.message.content);
  for (const [key] of requiredFields) {
    if (typeof parsed[key] === 'string' && parsed[key].trim()) state.answers[key] = parsed[key].trim();
  }
  if (state.selectedWorkType) state.answers.issue_type = state.selectedWorkType;
  state.awaitingDescription = false;
  state.messages.push({ role: 'user', content: latestText });
  state.messages.push({ role: 'assistant', content: data.message.content });
}

async function createWorkOrder(state) {
  const response = await fetch(`${config.laravelUrl}/api/integrations/whatsapp/complaints`, {
    method: 'POST',
    headers: {
      'content-type': 'application/json',
      'accept': 'application/json',
      'X-WhatsApp-Bridge-Token': config.bridgeToken,
    },
    body: JSON.stringify({
      external_reference: state.id,
      sender_phone: state.phone,
      ...state.answers,
      photo_base64: state.photoBase64,
      photo_mime: state.photoMime,
    }),
    signal: AbortSignal.timeout(30_000),
  });
  const result = await response.json().catch(() => ({}));
  if (!response.ok || !result.ok) {
    throw new Error(result.message || `Laravel merespons HTTP ${response.status}`);
  }
  return result;
}

async function lookupCustomer(serviceNumber) {
  const response = await fetch(`${config.laravelUrl}/api/integrations/whatsapp/customer-lookup`, {
    method: 'POST',
    headers: {
      'content-type': 'application/json',
      'accept': 'application/json',
      'X-WhatsApp-Bridge-Token': config.bridgeToken,
    },
    body: JSON.stringify({ service_number: serviceNumber }),
    signal: AbortSignal.timeout(15_000),
  });
  const result = await response.json().catch(() => ({}));
  if (!response.ok || !result.ok) throw new Error(result.message || `Laravel merespons HTTP ${response.status}`);
  return result.registered === true ? result.profile : null;
}

async function fetchServiceTypes() {
  const response = await fetch(`${config.laravelUrl}/api/integrations/whatsapp/service-types`, {
    headers: {
      accept: 'application/json',
      'X-WhatsApp-Bridge-Token': config.bridgeToken,
    },
    signal: AbortSignal.timeout(15_000),
  });
  const result = await response.json().catch(() => ({}));
  if (!response.ok || !result.ok || !Array.isArray(result.service_types)) {
    throw new Error(result.message || `Laravel merespons HTTP ${response.status}`);
  }
  return result.service_types.filter((item) => typeof item.name === 'string' && item.name.trim());
}

function serviceTypePrompt(options) {
  return [
    'Pilih satu jenis kendala yang paling sesuai dengan membalas angkanya:',
    ...options.map((option, index) => `${index + 1}. ${option.name}`),
  ].join('\n');
}

async function reply(client, chatId, content) {
  await client.sendText(chatId, content);
}

function continueMessage(state) {
  if (state.awaitingConfirmation) return summary(state);
  if (state.awaitingProfileConfirmation) {
    return `Kita lanjut dari verifikasi profil. Nama: ${state.answers.customer_name}; ID layanan: ${state.answers.service_number}; alamat: ${state.answers.service_address}. Balas YA jika sesuai atau KOREKSI jika tidak.`;
  }
  if (state.awaitingWorkType) return serviceTypePrompt(state.serviceTypeOptions || []);
  if (state.awaitingDescription) return `Jenis kendala: ${state.selectedWorkType}. Silakan ceritakan kendala yang Anda alami.`;
  if (!state.verifiedServiceNumber) return 'Silakan kirim nomor pelanggan atau ID layanan untuk melanjutkan.';
  if (state.awaitingPhoto) return 'Silakan kirim foto pendukung atau balas LEWATI untuk melanjutkan.';
  const missing = missingFields(state.answers);
  if (missing.length) return `Kita lanjutkan. Mohon informasikan ${missing[0][1]}.`;
  return 'Silakan lanjutkan dengan menceritakan kendala yang dialami.';
}

async function sweepInactiveConversations(client) {
  const now = Date.now();
  let changed = false;

  for (const [phone, state] of Object.entries(conversations)) {
    if (now - (lastMessageAt.get(phone) || 0) < 5000) continue;
    const chatId = state.chatId || `${phone}@c.us`;

    if (state.timeoutPromptedAt) {
      const promptedAt = Date.parse(state.timeoutPromptedAt);
      if (Number.isFinite(promptedAt) && now - promptedAt >= CLOSE_GRACE_PERIOD_MS) {
        try {
          await reply(client, chatId, 'Sesi laporan ditutup karena tidak ada balasan. Jika ada keluhan lain, silakan kirim pesan baru dan kita mulai lagi.');
          delete conversations[phone];
          changed = true;
        } catch (error) {
          console.error('Gagal menutup sesi WhatsApp yang tidak aktif:', error.message);
        }
      }
      continue;
    }

    const lastInboundAt = Date.parse(state.lastInboundAt || state.updatedAt || '');
    if (!Number.isFinite(lastInboundAt) || now - lastInboundAt < INACTIVITY_TIMEOUT_MS) continue;

    try {
      await reply(client, chatId, 'Sudah 15 menit sejak pesan terakhir. Apakah masih ada keluhan yang ingin dilaporkan? Balas MASIH untuk melanjutkan atau TIDAK untuk menutup sesi. Jika tidak ada balasan dalam 5 menit, sesi akan ditutup otomatis.');
      state.timeoutPromptedAt = new Date(now).toISOString();
      changed = true;
    } catch (error) {
      console.error('Gagal mengirim pengingat sesi WhatsApp:', error.message);
    }
  }

  if (changed) await saveState();
}

function startNotificationServer(client) {
  const server = http.createServer(async (request, response) => {
    const respond = (status, body) => {
      response.writeHead(status, { 'content-type': 'application/json; charset=utf-8' });
      response.end(JSON.stringify(body));
    };

    if (request.method !== 'POST' || request.url !== '/send-message') {
      return respond(404, { ok: false, message: 'Not found' });
    }

    const supplied = Buffer.from(String(request.headers['x-whatsapp-bridge-token'] || ''));
    const expected = Buffer.from(config.bridgeToken || '');
    if (supplied.length !== expected.length || !timingSafeEqual(supplied, expected)) {
      return respond(401, { ok: false, message: 'Unauthorized' });
    }

    try {
      let raw = '';
      for await (const chunk of request) {
        raw += chunk.toString('utf8');
        if (raw.length > 16_384) return respond(413, { ok: false, message: 'Payload too large' });
      }
      const payload = JSON.parse(raw);
      let phone = String(payload.phone || '').replace(/\D/g, '');
      const message = String(payload.message || '').trim();
      if (phone.startsWith('0')) phone = `62${phone.slice(1)}`;
      if (phone.startsWith('8')) phone = `62${phone}`;
      if (phone.length < 10 || phone.length > 15 || !message || message.length > 4000) {
        return respond(422, { ok: false, message: 'Nomor atau isi pesan tidak valid.' });
      }

      await client.sendText(`${phone}@c.us`, message);
      return respond(200, { ok: true });
    } catch (error) {
      console.error('Notifikasi WhatsApp pelanggan gagal dikirim:', error.message);
      return respond(503, { ok: false, message: 'WhatsApp belum siap mengirim pesan.' });
    }
  });

  server.on('error', (error) => console.error('Bridge notifikasi WhatsApp gagal berjalan:', error.message));
  server.listen(8787, '127.0.0.1', () => console.log('Bridge notifikasi pelanggan aktif di 127.0.0.1:8787'));
}

async function processMessage(client, message) {
  if (!isDirectMessage(message)) return;
  const chatId = message.from;
  const phone = phoneFromChatId(chatId);
  if (!phone || (config.testers.size > 0 && !config.testers.has(phone))) return;
  const now = Date.now();
  if (now - (lastMessageAt.get(phone) || 0) < 1500) return;
  lastMessageAt.set(phone, now);

  let state = conversations[phone];
  if (!state) state = conversations[phone] = newConversation(phone);
  state.chatId = chatId;
  const inboundId = String(message.id?._serialized || message.id || '');
  state.seenInboundIds ||= [];
  if (inboundId && state.seenInboundIds.includes(inboundId)) return;
  if (inboundId) state.seenInboundIds = [...state.seenInboundIds.slice(-99), inboundId];

  const inboundText = textOf(message);
  const normalized = inboundText.toLocaleLowerCase('id');
  const receivedAt = new Date().toISOString();
  state.updatedAt = receivedAt;
  state.lastInboundAt = receivedAt;

  if (state.timeoutPromptedAt) {
    if (/^(tidak|tidak ada|tidak ada keluhan|sudah tidak|selesai|tutup|tutup sesi)$/i.test(normalized)) {
      await reply(client, chatId, 'Baik, sesi laporan saya tutup. Jika ada keluhan lain, kirim pesan baru dan saya akan membantu dari awal.');
      delete conversations[phone];
      await saveState();
      return;
    }
    if (/^(ya|iya|masih|masih ada|lanjut|lanjutkan|ada)$/i.test(normalized)) {
      state.timeoutPromptedAt = null;
      await saveState();
      return reply(client, chatId, continueMessage(state));
    }
    state.timeoutPromptedAt = null;
  }

  if (['reset', 'ulang', 'mulai ulang', 'batal'].includes(normalized)) {
    conversations[phone] = newConversation(phone);
    conversations[phone].greeted = true;
    await saveState();
    return reply(client, chatId, 'Halo, saya MyRepublic AI, asisten virtual untuk membantu laporan gangguan layanan. Sesi sebelumnya sudah direset. Silakan kirim nomor pelanggan atau ID layanan Anda.');
  }

  if (!state.greeted) {
    state.greeted = true;
    await saveState();
    return reply(client, chatId, 'Halo, saya MyRepublic AI, asisten virtual untuk membantu laporan gangguan layanan. Untuk menemukan data layanan Anda, silakan kirim nomor pelanggan atau ID layanan.');
  }

  if (state.awaitingProfileConfirmation) {
    if (/^(ya|iya|benar|sesuai|betul)$/i.test(normalized)) {
      let options;
      try {
        options = await fetchServiceTypes();
      } catch (error) {
        console.error('Gagal memuat jenis pekerjaan:', error.message);
        return reply(client, chatId, 'Profil sudah terverifikasi, tetapi pilihan jenis pekerjaan belum dapat dimuat. Silakan balas YA untuk mencoba lagi.');
      }
      if (!options.length) {
        return reply(client, chatId, 'Profil sudah terverifikasi, tetapi belum ada jenis pekerjaan aktif. Silakan hubungi Dispatcher.');
      }
      state.awaitingProfileConfirmation = false;
      state.serviceTypeOptions = options;
      state.awaitingWorkType = true;
      state.awaitingDescription = false;
      await saveState();
      return reply(client, chatId, serviceTypePrompt(options));
    }
    if (/^(koreksi|ubah|salah|tidak|bukan)$/i.test(normalized)) {
      state.awaitingProfileConfirmation = false;
      state.verifiedServiceNumber = null;
      state.answers.service_number = null;
      state.answers.customer_name = null;
      state.answers.service_address = null;
      state.answers.issue_type = null;
      state.answers.description = null;
      state.selectedWorkType = null;
      state.serviceTypeOptions = [];
      state.awaitingWorkType = false;
      state.awaitingDescription = false;
      state.messages = [];
      await saveState();
      return reply(client, chatId, 'Baik, silakan kirim kembali nomor pelanggan atau ID layanan yang benar.');
    }
    return reply(client, chatId, 'Apakah nama dan alamat layanan pada profil tersebut sudah benar? Balas YA untuk lanjut atau KOREKSI jika tidak sesuai.');
  }

  if (state.awaitingWorkType) {
    const choice = /^\d+$/.test(inboundText) ? Number(inboundText) - 1 : -1;
    const selected = state.serviceTypeOptions?.[choice];
    if (!selected) return reply(client, chatId, serviceTypePrompt(state.serviceTypeOptions || []));

    state.selectedWorkType = selected.name;
    state.answers.issue_type = selected.name;
    state.awaitingWorkType = false;
    state.awaitingDescription = true;
    await saveState();
    return reply(client, chatId, `Baik, jenis kendala yang dipilih: ${selected.name}. Sekarang ceritakan kendala yang Anda alami, misalnya sejak kapan terjadi dan informasi yang terlihat pada modem jika ada. Contoh: "Internet tidak terhubung sejak pagi dan lampu LOS modem menyala merah."`);
  }

  // Continue older conversations that confirmed their profile before this menu existed.
  if (state.verifiedServiceNumber && !state.selectedWorkType && !state.awaitingWorkType && !state.awaitingConfirmation) {
    try {
      const options = await fetchServiceTypes();
      if (!options.length) return reply(client, chatId, 'Belum ada jenis pekerjaan aktif. Silakan hubungi Dispatcher.');
      state.serviceTypeOptions = options;
      state.awaitingWorkType = true;
      state.awaitingDescription = false;
      await saveState();
      return reply(client, chatId, serviceTypePrompt(options));
    } catch (error) {
      console.error('Gagal memuat jenis pekerjaan:', error.message);
      return reply(client, chatId, 'Pilihan jenis pekerjaan belum dapat dimuat. Silakan coba kirim pesan kembali sebentar lagi.');
    }
  }

  if (!state.verifiedServiceNumber) {
    const serviceNumber = inboundText.match(/\b(?:\d{5,}|CUS-\d{6})\b/i)?.[0];
    if (!serviceNumber) {
      return reply(client, chatId, 'Silakan kirim nomor pelanggan atau ID layanan terlebih dahulu agar saya dapat mencari profil layanan Anda.');
    }
    try {
      const profile = await lookupCustomer(serviceNumber);
      if (!profile) {
        state.unregisteredServiceNumber = serviceNumber;
        await saveState();
        return reply(client, chatId, `Nomor pelanggan/ID layanan ${serviceNumber} belum terdaftar atau tidak aktif. Laporan belum dibuat. Periksa kembali nomornya atau hubungi layanan pelanggan MyRepublic untuk bantuan.`);
      }
      state.answers.service_number = profile.service_number;
      state.answers.customer_name = profile.name;
      state.answers.service_address = formatProfileAddress(profile);
      state.verifiedServiceNumber = profile.service_number;
      state.unregisteredServiceNumber = null;
      state.awaitingProfileConfirmation = true;
      await saveState();
      return reply(client, chatId, [
        'Nomor layanan ditemukan. Mohon pastikan profil berikut milik Anda:',
        `Nama: ${profile.name}`,
        `ID layanan: ${profile.service_number}`,
        `Alamat pemasangan: ${formatProfileAddress(profile)}`,
        '',
        'Balas YA jika sesuai atau KOREKSI jika bukan profil Anda.',
      ].join('\n'));
    } catch (error) {
      console.error('Gagal mencari profil pelanggan:', error.message);
      return reply(client, chatId, 'Maaf, sistem belum dapat memeriksa nomor layanan saat ini. Silakan coba kembali beberapa saat lagi.');
    }
  }

  if (message.mimetype?.startsWith('image/')) {
    if (typeof client.decryptMedia !== 'function') {
      return reply(client, chatId, 'Foto diterima, tetapi fungsi dekripsi media belum tersedia pada runtime OpenWA ini. Silakan lanjut tanpa foto.');
    }
    const dataUrl = await client.decryptMedia(message);
    const encoded = String(dataUrl).split(',')[1] || '';
    const media = Buffer.from(encoded, 'base64');
    if (media.length > 5 * 1024 * 1024) return reply(client, chatId, 'Ukuran foto maksimal 5 MB. Silakan kirim foto yang lebih kecil atau balas LEWATI.');
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(message.mimetype)) {
      return reply(client, chatId, 'Format foto yang didukung JPG, PNG, atau WebP.');
    }
    state.photoBase64 = media.toString('base64');
    state.photoMime = message.mimetype;
    state.awaitingPhoto = false;
    await saveState();
    const missing = missingFields(state.answers);
    if (missing.length) return reply(client, chatId, `Foto sudah disimpan. Mohon informasikan ${missing[0][1]}.`);
    state.awaitingConfirmation = true;
    await saveState();
    return reply(client, chatId, summary(state));
  }

  if (state.awaitingConfirmation && /^(ya|iya|setuju|benar|konfirmasi)$/i.test(normalized)) {
    try {
      const result = await createWorkOrder(state);
      await reply(client, chatId, `Laporan gangguan berhasil dibuat dengan nomor tiket *${result.work_order}*. Simpan nomor ini untuk pengecekan. Dispatcher MyRepublic akan meninjau laporan dan memilih teknisi untuk penanganan.`);
      delete conversations[phone];
      await saveState();
      return;
    } catch (error) {
      console.error('Gagal membuat Work Order dari konfirmasi WhatsApp:', error.message);
      await saveState();
      return reply(client, chatId, 'Maaf, laporan belum berhasil disimpan karena sistem sedang mengalami kendala. Data Anda tetap tersimpan; silakan kirim YA kembali beberapa saat lagi.');
    }
  }

  if (state.awaitingConfirmation && /^(tidak|bukan|koreksi|ubah)$/i.test(normalized)) {
    state.awaitingConfirmation = false;
    await saveState();
    return reply(client, chatId, 'Silakan tulis data yang perlu diperbaiki, lalu saya akan tampilkan ulang ringkasan laporan.');
  }

  if (state.awaitingPhoto && /^(lewati|skip|tidak ada|tidak)$/i.test(normalized)) {
    state.awaitingPhoto = false;
    state.awaitingConfirmation = true;
    await saveState();
    return reply(client, chatId, summary(state));
  }

  let alreadyExtracted = false;
  if (state.unregisteredServiceNumber && state.answers.service_number === state.unregisteredServiceNumber) {
    if (!inboundText) return;
    try {
      await extractAnswers(state, inboundText);
      alreadyExtracted = true;
    } catch (error) {
      console.error('Gagal membaca koreksi ID layanan:', error.message);
      return reply(client, chatId, 'Maaf, saya belum dapat membaca koreksi ID layanan. Kirim nomor pelanggan atau ID layanan yang terdaftar.');
    }
    if (state.answers.service_number === state.unregisteredServiceNumber) {
      await saveState();
      return reply(client, chatId, 'ID layanan tersebut belum terdaftar. Komplain belum dibuat. Silakan kirim ID layanan yang benar, atau hubungi layanan pelanggan untuk registrasi.');
    }
    state.unregisteredServiceNumber = null;
  }

  if (!inboundText) {
    return reply(client, chatId, 'Silakan kirim pesan teks untuk melengkapi data komplain. Foto dapat dikirim setelah data utama lengkap.');
  }

  if (!alreadyExtracted) {
    try {
      await extractAnswers(state, inboundText);
    } catch (error) {
      console.error('Gagal meminta ekstraksi ke Ollama:', error.message);
      await saveState();
      return reply(client, chatId, 'Maaf, layanan AI lokal sedang belum siap. Pastikan Ollama aktif, lalu coba kirim pesan kembali.');
    }
  }

  if (state.answers.service_number && state.verifiedServiceNumber !== state.answers.service_number) {
    try {
      const profile = await lookupCustomer(state.answers.service_number);
      if (!profile) {
        state.unregisteredServiceNumber = state.answers.service_number;
        await saveState();
        return reply(client, chatId, 'Nomor pelanggan atau ID layanan belum terdaftar. Komplain belum dibuat. Mohon periksa dan kirim ID layanan yang benar, atau hubungi layanan pelanggan untuk registrasi.');
      }
      state.verifiedServiceNumber = profile.service_number;
      state.unregisteredServiceNumber = null;
    } catch (error) {
      console.error('Gagal memeriksa ID layanan:', error.message);
      await saveState();
      return reply(client, chatId, 'Saya belum dapat memeriksa ID layanan karena sistem sedang tidak tersedia. Data Anda tetap tersimpan; silakan coba lagi sebentar.');
    }
  }

  const missing = missingFields(state.answers);
  if (missing.length) {
    await saveState();
    const question = missing[0][1];
    return reply(client, chatId, `Terima kasih. Mohon informasikan ${question}.`);
  }

  if (!state.awaitingPhoto && !state.awaitingConfirmation) {
    state.awaitingPhoto = true;
    await saveState();
    return reply(client, chatId, 'Data utama sudah lengkap. Jika ada, silakan kirim foto pendukung sekarang. Jika tidak ada, balas LEWATI.');
  }

  state.awaitingPhoto = false;
  state.awaitingConfirmation = true;
  await saveState();
  return reply(client, chatId, summary(state));
}

async function main() {
  const client = await SocketClient.connect(config.waUrl, config.waKey);
  console.log(`Terhubung ke OpenWA ${config.waUrl}`);
  console.log(`Ollama: ${config.ollamaUrl} (${config.model})`);
  console.log(`Laravel: ${config.laravelUrl}`);
  console.log(config.testers.size ? `Mode uji: ${config.testers.size} nomor diizinkan.` : 'Mode penerimaan: semua chat pribadi dapat mengirim komplain.');

  client.onMessage(async (message) => {
    try {
      await processMessage(client, message);
    } catch (error) {
      console.error('Pesan gagal diproses:', error);
      const chatId = message.from;
      if (isDirectMessage(message) && chatId) {
        try { await reply(client, chatId, 'Maaf, pesan tadi belum dapat diproses. Data percakapan Anda tetap tersimpan; silakan kirim ulang pesan terakhir.'); }
        catch (replyError) { console.error('Gagal mengirim balasan pemulihan:', replyError.message); }
      }
    }
  });

  startNotificationServer(client);
  setInterval(() => {
    sweepInactiveConversations(client).catch((error) => console.error('Pemeriksaan sesi tidak aktif gagal:', error.message));
  }, INACTIVITY_SWEEP_MS);
}

main().catch((error) => {
  console.error('Bot gagal dimulai:', error);
  process.exitCode = 1;
});
