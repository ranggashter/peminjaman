import { useState } from 'react'
import { Layout } from '../layout.jsx'
import { useAuth } from '../auth.jsx'
import { apiPost, apiUrl } from '../api.js'

export default function BackupRestore() {
  const { user } = useAuth()
  const [file, setFile] = useState(null)
  const [busy, setBusy] = useState(false)
  const [notice, setNotice] = useState('')
  const [error, setError] = useState('')

  async function onRestore(event) {
    event.preventDefault()
    setNotice('')
    setError('')

    if (!file) {
      setError('Pilih file backup .sql terlebih dahulu.')
      return
    }
    if (!window.confirm('Restore akan menimpa data saat ini. Lanjutkan?')) return

    setBusy(true)
    try {
      const formData = new FormData()
      formData.append('file', file)
      const result = await apiPost('/backup/restore', formData)
      setNotice(`Restore selesai. ${result.executed} statement SQL berhasil dijalankan.`)
      setFile(null)
      event.target.reset()
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Layout role={user?.role} active="backup">
      <header className="flex flex-col gap-2">
        <h1 className="font-headline text-headline-md text-light-on-surface">Backup &amp; Restore Database</h1>
        <p className="font-body text-body-lg text-light-on-surface-variant">Amankan seluruh data ke file <code>.sql</code> dan pulihkan kembali saat diperlukan.</p>
      </header>

      {error && <p role="alert" className="text-label-md text-light-error">{error}</p>}
      {notice && <p role="status" className="text-label-md text-light-success">{notice}</p>}

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <section className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 shadow-sm">
          <div className="flex items-center gap-3">
            <span className="w-12 h-12 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center">
              <span className="material-symbols-outlined" aria-hidden="true">download</span>
            </span>
            <div>
              <h2 className="font-headline text-title-md text-light-on-surface">Download Backup</h2>
              <p className="font-body text-label-md text-light-on-surface-variant">Struktur tabel, data, trigger, dan view.</p>
            </div>
          </div>
          <p className="font-body text-body-md text-light-on-surface-variant">
            File backup berisi seluruh tabel aplikasi dalam bentuk <code>.sql</code>. Simpan file di tempat yang aman dan jangan bagikan ke pihak yang tidak berwenang.
          </p>
          <a href={apiUrl('/backup/download')}
            className="inline-flex items-center justify-center gap-3 min-h-[56px] px-6 py-3 rounded-md bg-light-primary text-light-on-primary font-headline text-label-lg hover:bg-light-primary-container self-start">
            <span className="material-symbols-outlined" aria-hidden="true">download</span>
            <span>Download Backup (.sql)</span>
          </a>
        </section>

        <section className="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 lg:p-8 flex flex-col gap-5 shadow-sm">
          <div className="flex items-center gap-3">
            <span className="w-12 h-12 rounded-md bg-light-error-container text-light-on-error-container flex items-center justify-center">
              <span className="material-symbols-outlined" aria-hidden="true">upload</span>
            </span>
            <div>
              <h2 className="font-headline text-title-md text-light-on-surface">Restore Backup</h2>
              <p className="font-body text-label-md text-light-on-surface-variant">Maksimal 10 MB, format .sql.</p>
            </div>
          </div>
          <p className="font-body text-body-md text-light-on-surface-variant">
            Upload file backup hasil aplikasi ini. <strong>Data yang ada akan ditimpa</strong> sesuai isi file. Selalu unduh backup terbaru sebelum melakukan restore.
          </p>
          <form onSubmit={onRestore} className="flex flex-col gap-4">
            <label className="flex flex-col gap-2">
              <span className="font-headline text-label-lg text-light-on-surface">File Backup</span>
              <input type="file" accept=".sql,.txt" onChange={(event) => setFile(event.target.files?.[0] || null)}
                className="w-full min-h-[48px] px-3 py-2 rounded-md bg-light-surface-container-lowest border-2 border-light-outline-variant font-body text-body-md file:mr-3 file:px-4 file:py-2 file:rounded-md file:border-0 file:bg-light-secondary-container file:text-light-on-secondary-container file:font-headline file:cursor-pointer" />
            </label>
            <button type="submit" disabled={busy}
              className="inline-flex items-center justify-center gap-3 min-h-[56px] px-6 py-3 rounded-md bg-light-error text-light-on-error font-headline text-label-lg hover:opacity-90 disabled:opacity-60 cursor-pointer self-start">
              <span className="material-symbols-outlined" aria-hidden="true">upload</span>
              <span>{busy ? 'Memulihkan…' : 'Restore Sekarang'}</span>
            </button>
          </form>
        </section>
      </div>

      <section className="bg-light-warning-container text-light-on-warning-container rounded-lg p-4 flex gap-3">
        <span className="material-symbols-outlined" aria-hidden="true">info</span>
        <p className="font-body text-label-md">
          Restore hanya untuk admin. Trigger <code>trg_pengembalian_ai</code> ikut dipulihkan bila ada di file backup; bila trigger tidak terpasang, aplikasi tetap memulihkan stok secara manual.
        </p>
      </section>
    </Layout>
  )
}
