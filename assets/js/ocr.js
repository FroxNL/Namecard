/* global Tesseract */
/**
 * Card OCR seam.
 *
 * CardOcr.recognize(file, hooks) preprocesses the photo, then calls the
 * active engine. The only shipped engine is the in-browser Tesseract worker
 * (Korean + English). A future server engine can be added beside it and
 * selected with `activeEngine`. Do not put a cloud API key in this file.
 * Nothing here calls a paid service.
 */
(function () {
  const activeEngine = 'tesseract';

  const engines = {
    tesseract: {
      id: 'tesseract-browser-kor-eng',
      recognize: recognizeWithTesseract,
    },
  };

  let workerPromise = null;
  let progressHook = null;

  async function recognize(file, hooks) {
    const engine = engines[activeEngine];
    if (!engine) {
      throw new Error('ocr engine missing');
    }
    hooks?.onProgress?.({ status: 'preparing' });
    const prepared = await preprocess(file);
    try {
      return await withTimeout(engine.recognize(prepared, hooks), 90000);
    } catch (err) {
      workerPromise = null;
      throw err;
    }
  }

  function withTimeout(promise, ms) {
    return new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(new Error('timeout')), ms);
      promise.then(
        (value) => {
          clearTimeout(timer);
          resolve(value);
        },
        (err) => {
          clearTimeout(timer);
          reject(err);
        }
      );
    });
  }

  async function preprocess(file) {
    const bitmap = await loadOriented(file);
    const long = Math.max(bitmap.width, bitmap.height);
    let scale = 1;
    if (long > 1800) scale = 1800 / long;
    else if (long < 1000 && long > 0) scale = Math.min(2, 1400 / long);
    const w = Math.max(1, Math.round(bitmap.width * scale));
    const h = Math.max(1, Math.round(bitmap.height * scale));
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(bitmap, 0, 0, w, h);
    const image = ctx.getImageData(0, 0, w, h);
    stretchContrast(image);
    ctx.putImageData(image, 0, 0);
    if (bitmap.close) bitmap.close();
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
    if (!blob) throw new Error('preprocess failed');
    return blob;
  }

  async function loadOriented(file) {
    if (window.createImageBitmap) {
      try {
        return await createImageBitmap(file, { imageOrientation: 'from-image' });
      } catch (err) {
        return createImageBitmap(file);
      }
    }
    const url = URL.createObjectURL(file);
    try {
      const img = await new Promise((resolve, reject) => {
        const el = new Image();
        el.onload = () => resolve(el);
        el.onerror = () => reject(new Error('image'));
        el.src = url;
      });
      return img;
    } finally {
      URL.revokeObjectURL(url);
    }
  }

  function stretchContrast(image) {
    const d = image.data;
    const hist = new Uint32Array(256);
    const pixels = d.length / 4;
    for (let i = 0; i < d.length; i += 4) {
      const y = (d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114) | 0;
      hist[y] += 1;
    }
    let low = 0;
    let high = 255;
    let seen = 0;
    const lowCut = pixels * 0.02;
    for (let i = 0; i < 256; i += 1) {
      seen += hist[i];
      if (seen >= lowCut) {
        low = i;
        break;
      }
    }
    seen = 0;
    for (let i = 255; i >= 0; i -= 1) {
      seen += hist[i];
      if (seen >= pixels * 0.02) {
        high = i;
        break;
      }
    }
    const alreadyCrisp = high - low > 170;
    if (alreadyCrisp) {
      low = 0;
      high = 255;
    } else if (high - low < 24) {
      low = 0;
      high = 255;
    }
    const scale = 255 / Math.max(1, high - low);
    for (let i = 0; i < d.length; i += 4) {
      let y = d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114;
      if (!alreadyCrisp) y = (y - low) * scale;
      y = y < 0 ? 0 : y > 255 ? 255 : y;
      d[i] = d[i + 1] = d[i + 2] = y;
    }
  }

  function worker() {
    if (!workerPromise) {
      workerPromise = createWorker();
    }
    return workerPromise;
  }

  async function createWorker() {
    if (!window.Tesseract) {
      throw new Error('tesseract missing');
    }
    const cores = [
      'https://cdn.jsdelivr.net/npm/tesseract.js-core@5.1.1/tesseract-core-simd-lstm.wasm.js',
      'https://cdn.jsdelivr.net/npm/tesseract.js-core@5.1.1/tesseract-core-lstm.wasm.js',
    ];
    let lastError = null;
    for (const corePath of cores) {
      try {
        const created = await Tesseract.createWorker('kor+eng', 1, {
          workerPath: 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/worker.min.js',
          corePath,
          langPath: 'https://tessdata.projectnaptha.com/4.0.0',
          gzip: true,
          logger: (message) => {
            if (progressHook) progressHook(message);
          },
        });
        await created.setParameters({
          tessedit_pageseg_mode: '6',
          preserve_interword_spaces: '1',
        });
        return created;
      } catch (err) {
        lastError = err;
        workerPromise = null;
      }
    }
    throw lastError || new Error('worker');
  }

  async function recognizeWithTesseract(blob, hooks) {
    progressHook = hooks?.onProgress || null;
    try {
      const runner = await worker();
      const result = await runner.recognize(blob);
      const text = (result?.data?.text || '').trim();
      const confidence = typeof result?.data?.confidence === 'number' ? result.data.confidence : null;
      return { text, confidence, engine: 'tesseract-browser-kor-eng' };
    } finally {
      progressHook = null;
    }
  }

  window.CardOcr = { recognize, preprocess, engines, activeEngine };
})();
