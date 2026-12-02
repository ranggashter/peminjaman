import { useEffect, useRef, useState } from 'react'

/**
 * Komponen input scanner barcode serbaguna:
 * - Mendukung scanner USB/Bluetooth (keyboard-wedge: ketik cepat + Enter)
 * - Mendukung input manual kode unit / barcode
 * - Mendukung scan kamera (jika browser menyediakan BarcodeDetector API)
 */
export default function BarcodeScanBar({
  onScan,
  placeholder = 'Scan barcode unit (mis. ALT-001-U01) lalu tekan Enter',
  hint = 'Scanner USB / ketik kode lalu Enter',
  buttonLabel = 'Scan',
  autoFocus = false,
}) {
  const [value, setValue] = useState('')
  const [camOpen, setCamOpen] = useState(false)
  const [camError, setCamError] = useState('')
  const videoRef = useRef(null)
  const streamRef = useRef(null)
  const timerRef = useRef(null)

  function submitCode(code) {
    const clean = String(code || '').trim().replace(/^\*+/, '').replace(/\*+$/, '')
    if (!clean) return
    onScan(clean)
    setValue('')
  }

  function handleKeyDown(event) {
    if (event.key !== 'Enter') return
    event.preventDefault()
    submitCode(value)
  }

  function stopCamera() {
    if (timerRef.current) {
      clearInterval(timerRef.current)
      timerRef.current = null
    }
    if (streamRef.current) {
      streamRef.current.getTracks().forEach((t) => t.stop())
      streamRef.current = null
    }
    setCamOpen(false)
  }

  useEffect(() => () => stopCamera(), [])

  async function startCamera() {
    setCamError('')
    if (typeof window === 'undefined' || !('BarcodeDetector' in window)) {
      setCamError('Browser ini belum mendukung BarcodeDetector kamera. Gunakan scanner USB atau ketik kode label secara manual.')
      setCamOpen(true)
      return
    }
    if (!navigator.mediaDevices?.getUserMedia) {
      setCamError('Kamera tidak tersedia atau akses diblokir (butuh HTTPS / localhost).')
      setCamOpen(true)
      return
    }

    setCamOpen(true)
    try {
      const detector = new window.BarcodeDetector({
        formats: ['code_39', 'code_128', 'ean_13', 'qr_code'],
      })
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment' },
        audio: false,
      })
      streamRef.current = stream
      if (videoRef.current) {
        videoRef.current.srcObject = stream
        await videoRef.current.play()
      }
      timerRef.current = setInterval(async () => {
        if (!videoRef.current || videoRef.current.readyState < 2) return
        try {
          const codes = await detector.detect(videoRef.current)
          if (codes.length > 0 && codes[0].rawValue) {
            const detected = codes[0].rawValue
            stopCamera()
            submitCode(detected)
          }
        } catch {
          // Abaikan frame yang gagal terbaca.
        }
      }, 280)
    } catch (err) {
      setCamError('Tidak dapat membuka kamera: ' + (err?.message || 'izin ditolak.'))
    }
  }

  return (
    <div className="flex flex-col gap-2">
      <div className="bg-light-secondary-container text-light-on-secondary-container rounded-lg p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <span className="material-symbols-outlined shrink-0" aria-hidden="true">barcode_scan</span>
        <input
          value={value}
          onChange={(e) => setValue(e.target.value)}
          onKeyDown={handleKeyDown}
          autoFocus={autoFocus}
          placeholder={placeholder}
          className="flex-1 min-h-[48px] px-4 py-2 rounded-md bg-white text-light-on-surface border-2 border-light-outline-variant font-body text-body-md focus:border-light-primary focus:outline-none"
        />
        <div className="flex items-center gap-2 shrink-0">
          <button
            type="button"
            onClick={() => submitCode(value)}
            className="min-h-[44px] px-4 rounded-md bg-light-primary text-light-on-primary font-headline text-label-md hover:bg-light-primary-container cursor-pointer"
          >
            {buttonLabel}
          </button>
          <button
            type="button"
            onClick={camOpen ? stopCamera : startCamera}
            className="inline-flex items-center gap-1 min-h-[44px] px-3 rounded-md bg-white text-light-primary border border-light-outline-variant font-headline text-label-md hover:bg-light-surface-container-low cursor-pointer"
            title="Scan lewat kamera"
          >
            <span className="material-symbols-outlined text-title-md" aria-hidden="true">photo_camera</span>
            <span>Kamera</span>
          </button>
        </div>
        <span className="font-body text-label-sm opacity-90">{hint}</span>
      </div>

      {camOpen && (
        <div className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-4 flex flex-col gap-3 max-w-md">
          <div className="flex items-center justify-between">
            <strong className="font-headline text-label-lg">Scan Kamera (Code 39)</strong>
            <button type="button" onClick={stopCamera} className="text-label-md text-light-error hover:underline cursor-pointer">Tutup</button>
          </div>
          {camError ? (
            <p className="text-label-md text-light-error">{camError}</p>
          ) : (
            <video ref={videoRef} playsInline muted className="w-full rounded-md bg-black aspect-video object-cover" />
          )}
        </div>
      )}
    </div>
  )
}
