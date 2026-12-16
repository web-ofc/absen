/**
 * Haadhir face-service
 *
 * Menghitung vektor wajah (128 angka) dari foto absen aplikasi mobile memakai model
 * face-api yang SAMA dengan absen web (public/models: tiny face detector + 68 landmark +
 * face recognition). Hasilnya dibandingkan Laravel dengan users.face_descriptor (wajah web).
 *
 * Default hanya mendengarkan 127.0.0.1 (di Docker: FACE_SERVICE_HOST=0.0.0.0 + port dipetakan ke 127.0.0.1).
 * Tanpa modul native TensorFlow: backend WebAssembly.
 *
 *   GET  /health                       -> { ok: true, backend }
 *   POST /descriptor  { "path": "..." } -> { faces, descriptor|null, score, width, height }
 */
const http = require('http');
const path = require('path');
const sharp = require('sharp');
const faceapi = require('@vladmandic/face-api/dist/face-api.node-wasm.js');
const wasm = require('@tensorflow/tfjs-backend-wasm');

const HOST = process.env.FACE_SERVICE_HOST || '127.0.0.1';
const PORT = Number(process.env.FACE_SERVICE_PORT || 3910);
const MODELS = process.env.FACE_SERVICE_MODELS || path.join(__dirname, '..', 'public', 'models');
const MAX_SIDE = 1024;
const tf = faceapi.tf;

let ready = false;

async function boot() {
  wasm.setWasmPaths(path.join(path.dirname(require.resolve('@tensorflow/tfjs-backend-wasm')), path.sep));
  await tf.setBackend('wasm');
  await tf.ready();
  await faceapi.nets.tinyFaceDetector.loadFromDisk(MODELS);
  await faceapi.nets.faceLandmark68Net.loadFromDisk(MODELS);
  await faceapi.nets.faceRecognitionNet.loadFromDisk(MODELS);
  ready = true;
  console.log(`face-service siap di http://${HOST}:${PORT} (backend ${tf.getBackend()}, model ${MODELS})`);
}

/** Baca foto (otomatis tegak sesuai EXIF), kecilkan bila terlalu besar, jadikan tensor RGB. */
async function loadImage(file) {
  // failOn 'none': foto JPEG yang sedikit rusak / tidak standar tetap dibaca (libvips bawaan terlalu ketat).
  const { data, info } = await sharp(file, { failOn: 'none' })
    .rotate()
    .resize({ width: MAX_SIDE, height: MAX_SIDE, fit: 'inside', withoutEnlargement: true })
    .removeAlpha()
    .raw()
    .toBuffer({ resolveWithObject: true });
  return { tensor: tf.tensor3d(new Uint8Array(data), [info.height, info.width, 3], 'int32'), width: info.width, height: info.height };
}

async function describe(file) {
  const { tensor, width, height } = await loadImage(file);
  try {
    let faces = [];
    // Ukuran input detektor dicoba dari kecil ke besar seperti web (160/224), plus 416 untuk foto penuh.
    for (const inputSize of [224, 320, 416]) {
      faces = await faceapi
        .detectAllFaces(tensor, new faceapi.TinyFaceDetectorOptions({ inputSize, scoreThreshold: 0.4 }))
        .withFaceLandmarks()
        .withFaceDescriptors();
      if (faces.length > 0) break;
    }
    if (faces.length === 0) {
      return { faces: 0, descriptor: null, score: null, width, height };
    }
    // Wajah terbesar = wajah utama di depan kamera.
    const main = faces.reduce((a, b) => (b.detection.box.area > a.detection.box.area ? b : a));
    return {
      faces: faces.length,
      descriptor: Array.from(main.descriptor),
      score: Number(main.detection.score.toFixed(4)),
      width,
      height,
    };
  } finally {
    tensor.dispose();
  }
}

function send(res, status, body) {
  res.writeHead(status, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify(body));
}

const server = http.createServer((req, res) => {
  if (req.method === 'GET' && req.url === '/health') {
    return send(res, ready ? 200 : 503, { ok: ready, backend: ready ? tf.getBackend() : null });
  }
  if (req.method !== 'POST' || req.url !== '/descriptor') {
    return send(res, 404, { error: 'not_found' });
  }
  if (!ready) {
    return send(res, 503, { error: 'not_ready' });
  }

  let raw = '';
  req.on('data', (chunk) => {
    raw += chunk;
    if (raw.length > 4096) req.destroy();
  });
  req.on('end', async () => {
    const started = Date.now();
    try {
      const { path: file } = JSON.parse(raw || '{}');
      if (typeof file !== 'string' || file.length === 0) {
        return send(res, 422, { error: 'path_required' });
      }
      const result = await describe(file);
      send(res, 200, { ...result, ms: Date.now() - started });
    } catch (e) {
      console.error('describe gagal:', e.message);
      send(res, 500, { error: 'describe_failed', message: e.message });
    }
  });
});

boot()
  .then(() => server.listen(PORT, HOST))
  .catch((e) => {
    console.error('face-service gagal start:', e);
    process.exit(1);
  });
